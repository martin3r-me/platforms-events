<?php

namespace Platform\Events\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Symfony\Component\Uid\UuidV7;

/**
 * @ai.description Rechnung zu einem Event mit Typ (rechnung|teilrechnung|schlussrechnung|gutschrift|storno). Lokal nur Entwurf mit Positionen; Belegnummer, PDF, Versand und Zahlungen kommen aus easybill (easybill_document_id, easybill_state).
 */
class Invoice extends Model
{
    use SoftDeletes;

    protected $table = 'events_invoices';

    protected $fillable = [
        'uuid', 'user_id', 'team_id',
        'event_id', 'quote_id',
        'invoice_number', 'type', 'status',
        'customer_company', 'customer_contact', 'customer_address', 'customer_city',
        'invoice_date', 'due_date', 'payment_date', 'payment_reference',
        'netto', 'mwst_7', 'mwst_19', 'brutto',
        'discount', 'discount_type', 'cash_allowance', 'cash_allowance_days',
        'notes', 'text_prefix', 'internal_notes',
        'cost_center', 'cost_carrier',
        'related_invoice_id',
        'easybill_document_id', 'easybill_customer_id', 'easybill_connection_id',
        'easybill_state', 'easybill_synced_at', 'easybill_dirty_at',
        'pdf_snapshot', 'token',
        'version', 'parent_id', 'is_current',
        'view_count', 'last_viewed_at',
        'sent_at', 'reminded_at', 'reminder_level',
        'created_by',
    ];

    protected $casts = [
        'uuid'           => 'string',
        'invoice_date'   => 'date',
        'due_date'       => 'date',
        'payment_date'   => 'date',
        'sent_at'        => 'datetime',
        'reminded_at'    => 'datetime',
        'last_viewed_at' => 'datetime',
        'easybill_synced_at'     => 'datetime',
        'easybill_dirty_at'      => 'datetime',
        'easybill_document_id'   => 'integer',
        'easybill_customer_id'   => 'integer',
        'easybill_connection_id' => 'integer',
        'is_current'     => 'boolean',
        'netto'          => 'decimal:2',
        'mwst_7'         => 'decimal:2',
        'mwst_19'        => 'decimal:2',
        'brutto'         => 'decimal:2',
        'discount'       => 'decimal:2',
        'cash_allowance' => 'decimal:2',
        'cash_allowance_days' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                do {
                    $uuid = UuidV7::generate();
                } while (self::where('uuid', $uuid)->exists());
                $model->uuid = $uuid;
            }
            if (empty($model->token)) {
                $model->token = Str::random(48);
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function relatedInvoice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_invoice_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function getRootParentId(): int
    {
        return $this->parent_id ?? $this->id;
    }

    /** Lokaler Entwurf: noch nicht an easybill uebergeben, Positionen bearbeitbar. */
    public function istLokalerEntwurf(): bool
    {
        return !$this->easybill_document_id && $this->status === 'draft';
    }

    /** In easybill angelegt, dort aber noch Entwurf (keine Nummer, nichts festgeschrieben). */
    public function istEntwurfInEasybill(): bool
    {
        return (bool) $this->easybill_document_id && $this->easybill_state === 'draft';
    }

    /**
     * Positionen und Belegdaten sind aenderbar, solange nichts festgeschrieben
     * ist: als lokaler Entwurf und auch noch als Entwurf in easybill.
     */
    public function istBearbeitbar(): bool
    {
        return $this->istLokalerEntwurf() || $this->istEntwurfInEasybill();
    }

    /** Lokale Aenderungen, die noch nicht in easybill stehen. */
    public function hatOffeneAenderungen(): bool
    {
        return $this->istEntwurfInEasybill() && $this->easybill_dirty_at !== null;
    }

    /**
     * Beleg aus der Zeit vor easybill: lokal gestellt (eigene Nummer), nie
     * uebergeben. Bleibt lesbar, wird aber nicht mehr veraendert.
     */
    public function istAltbeleg(): bool
    {
        return !$this->easybill_document_id && $this->status !== 'draft';
    }

    /** Belegnummer fuer Anzeige und Protokoll - Entwuerfe haben noch keine. */
    public function anzeigeNummer(): string
    {
        return $this->invoice_number ?: 'Entwurf';
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    /** Summe der Positionen vor dem Gesamtrabatt. */
    public function zwischensumme(): float
    {
        return round((float) $this->items()->sum('total'), 2);
    }

    /** Gesamtrabatt in Euro (auf die Zwischensumme). */
    public function gesamtrabatt(?float $zwischensumme = null): float
    {
        $basis = $zwischensumme ?? $this->zwischensumme();

        return InvoiceItem::rabattBetrag($basis, (float) $this->discount, $this->discount_type);
    }

    /**
     * In easybill festgeschrieben und nicht storniert - eine echte Forderung.
     * Altbelege zaehlen mit, wenn sie gestellt (nicht Entwurf, nicht storniert) sind.
     */
    public function istAbgeschlossen(): bool
    {
        if ($this->easybill_document_id) {
            return $this->easybill_state === 'done' && $this->status !== 'cancelled';
        }

        return in_array($this->status, ['sent', 'paid', 'overdue'], true);
    }

    /**
     * Netto je Steuersatz, nach dem Gesamtrabatt des Belegs.
     * Ein Gesamtrabatt verteilt sich anteilig auf die Steuersaetze - so
     * rechnet auch easybill.
     *
     * @return array<int, float> [Steuersatz => Netto]
     */
    public function nettoJeSteuersatz(): array
    {
        $items = $this->items()->get();
        $summe = round((float) $items->sum('total'), 2);
        $faktor = $summe != 0.0 ? ($summe - $this->gesamtrabatt($summe)) / $summe : 1.0;

        return $items->groupBy(fn ($i) => (int) $i->mwst_rate)
            ->map(fn ($gruppe) => round((float) $gruppe->sum('total') * $faktor, 2))
            ->sortKeys()
            ->all();
    }

    /** Totale aus Items neu berechnen (siehe nettoJeSteuersatz). */
    public function recalculate(): void
    {
        $netto = $this->nettoJeSteuersatz();
        $netto7  = (float) ($netto[7] ?? 0);
        $netto19 = (float) ($netto[19] ?? 0);
        $gesamt  = round(array_sum($netto), 2);

        $this->update([
            'netto'   => $gesamt,
            'mwst_7'  => round($netto7 * 0.07, 2),
            'mwst_19' => round($netto19 * 0.19, 2),
            'brutto'  => round($gesamt + $netto7 * 0.07 + $netto19 * 0.19, 2),
        ]);
    }
}
