<?php

namespace Platform\Events\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

class InvoiceItem extends Model
{
    use SoftDeletes;

    protected $table = 'events_invoice_items';

    protected $fillable = [
        'uuid', 'user_id', 'team_id',
        'invoice_id', 'article_id', 'related_invoice_id',
        'gruppe', 'name', 'description',
        'quantity', 'quantity2', 'gebinde',
        'unit_price', 'discount', 'discount_type', 'mwst_rate', 'total',
        'sort_order',
    ];

    protected $casts = [
        'uuid'       => 'string',
        'quantity'   => 'decimal:2',
        'quantity2'  => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount'   => 'decimal:2',
        'total'      => 'decimal:2',
        'mwst_rate'  => 'integer',
        'related_invoice_id' => 'integer',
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
        });
    }

    /** Menge inkl. zweiter Menge (z. B. 2 Personen x 3 Tage). */
    public static function menge(float $quantity, float $quantity2): float
    {
        return $quantity2 > 0 ? $quantity * $quantity2 : $quantity;
    }

    /** Rabatt in Euro auf einen Zeilenbetrag. */
    public static function rabattBetrag(float $basis, float $discount, ?string $type): float
    {
        if ($discount <= 0) {
            return 0.0;
        }
        $betrag = $type === 'amount' ? $discount : round($basis * $discount / 100, 2);

        return min($betrag, max($basis, 0.0));
    }

    /** Zeilenbetrag netto: Menge x Einzelpreis, abzueglich Rabatt. */
    public static function berechne(float $quantity, float $quantity2, float $unitPrice, float $discount = 0, ?string $type = 'percent'): float
    {
        $basis = round(self::menge($quantity, $quantity2) * $unitPrice, 2);

        return round($basis - self::rabattBetrag($basis, $discount, $type), 2);
    }

    /** Zeilenbetrag vor Rabatt. */
    public function basis(): float
    {
        return round(self::menge((float) $this->quantity, (float) $this->quantity2) * (float) $this->unit_price, 2);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
