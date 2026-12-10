<?php

namespace Platform\Events\Services;

use Illuminate\Support\Facades\Auth;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\InvoiceItem;
use Platform\Events\Models\Quote;
use Platform\Events\Models\QuoteItem;

/**
 * Erzeugt Rechnungen aus dem aktuellen Angebotsstand eines Events —
 * das Pendant zu QuoteOrderConverter (Quote -> Order) fuer die Strecke
 * Quote -> Invoice.
 *
 * Quelle sind die QuoteItems/QuotePositions ueber alle EventDays (dort
 * haengt der Angebotsstand; Quote-Dokumente sind Versionen/Snapshots).
 * Text-Bausteine (Positions-Gruppen ohne Preis) werden uebersprungen —
 * eine Rechnung enthaelt nur abrechenbare Posten.
 */
class QuoteInvoiceConverter
{
    /**
     * Komplett-Pfad: legt einen lokalen Entwurf an (ohne Belegnummer - die
     * entsteht in easybill) und uebernimmt alle
     * abrechenbaren Angebots-Positionen. Fuer Livewire UND Tool.
     *
     * @return array{invoice: Invoice, items: int, skipped_bausteine: int}
     */
    public static function createFromEvent(Event $event, string $type = 'rechnung'): array
    {
        $invoice = Invoice::create([
            'team_id'          => $event->team_id,
            'user_id'          => Auth::id(),
            'event_id'         => $event->id,
            // Aktuelle Angebots-Version merken: liegt sie in easybill, wird die
            // Rechnung dort auf das Angebot bezogen (EasybillBridge::belegDaten).
            'quote_id'         => Quote::where('event_id', $event->id)->where('is_current', true)->latest('version')->value('id'),
            'type'             => $type,
            'status'           => 'draft',
            'customer_company' => $event->invoice_to ?: $event->customer ?: '',
            'customer_contact' => $event->invoice_contact ?: '',
            'invoice_date'     => now(),
            'due_date'         => now()->addDays(14),
            'cost_center'      => $event->cost_center ?: '',
            'cost_carrier'     => $event->cost_carrier ?: '',
            'version'          => 1,
            'is_current'       => true,
            'created_by'       => Auth::user()?->name,
        ]);

        $result = self::fillFromEvent($invoice, $event);

        return array_merge(['invoice' => $invoice->fresh()], $result);
    }

    /**
     * Uebernimmt alle abrechenbaren QuotePositions des Events als
     * InvoiceItems in die gegebene Rechnung (additiv, an bestehende Items
     * angehaengt) und stoesst recalculate() an.
     *
     * @return array{items: int, skipped_bausteine: int}
     */
    public static function fillFromEvent(Invoice $invoice, Event $event): array
    {
        ['zeilen' => $zeilen, 'skipped' => $skipped] = self::zeilen($event);

        $maxSort = (int) InvoiceItem::where('invoice_id', $invoice->id)->max('sort_order');
        foreach ($zeilen as $zeile) {
            InvoiceItem::create($zeile + [
                'team_id'    => $invoice->team_id,
                'user_id'    => Auth::id(),
                'invoice_id' => $invoice->id,
                'sort_order' => ++$maxSort,
            ]);
        }

        $invoice->recalculate();

        return ['items' => count($zeilen), 'skipped_bausteine' => $skipped];
    }

    /**
     * Netto des aktuellen Angebotsstands je Steuersatz - Grundlage fuer eine
     * Abschlagsrechnung ("50 % vom Angebot").
     *
     * @return array<int, float> [Steuersatz => Netto]
     */
    public static function summenJeSteuersatz(Event $event): array
    {
        return collect(self::zeilen($event)['zeilen'])
            ->groupBy('mwst_rate')
            ->map(fn ($gruppe) => round((float) $gruppe->sum('total'), 2))
            ->sortKeys()
            ->all();
    }

    /**
     * Abrechenbare Angebots-Positionen des Events als Rechnungszeilen (netto),
     * in der Reihenfolge Tag, Vorgang, Position. Text-Bausteine fallen weg.
     *
     * @return array{zeilen: array<int, array<string, mixed>>, skipped: int}
     */
    protected static function zeilen(Event $event): array
    {
        $dayIds = $event->days()->orderBy('sort_order')->pluck('id');

        $quoteItems = QuoteItem::whereIn('event_day_id', $dayIds)
            ->with('posList')
            ->get()
            // Reihenfolge: Tag (wie days-Sortierung), dann Vorgang
            ->sortBy([
                fn ($a, $b) => $dayIds->search($a->event_day_id) <=> $dayIds->search($b->event_day_id),
                fn ($a, $b) => $a->sort_order <=> $b->sort_order,
            ])
            ->values();

        $bausteinNames = collect(SettingsService::bausteine($event->team_id))
            ->map(fn ($b) => mb_strtolower(trim((string) ($b['name'] ?? ''))))
            ->filter()
            ->all();
        $isBaustein = fn ($gruppe) => in_array(mb_strtolower(trim((string) $gruppe)), $bausteinNames, true);

        // Rechnungspositionen sind immer netto. Steht das Angebot im
        // Brutto-Modus, werden Preis und Gesamt hier zurueckgerechnet.
        $brutto = (string) ($event->quote_price_mode ?? 'netto') === 'brutto';

        $zeilen = [];
        $skipped = 0;

        foreach ($quoteItems as $quoteItem) {
            foreach ($quoteItem->posList as $pos) {
                if ($isBaustein($pos->gruppe)) {
                    $skipped++;
                    continue;
                }

                $rate = self::mwstRate($pos->mwst);
                $teiler = $brutto && $rate > 0 ? 1 + $rate / 100 : 1;

                $zeilen[] = [
                    'gruppe'      => (string) ($pos->gruppe ?? ''),
                    'name'        => (string) ($pos->name ?? ''),
                    'description' => (string) ($pos->inhalt ?? ''),
                    'quantity'    => (float) ($pos->anz ?? 1),
                    'quantity2'   => (float) ($pos->anz2 ?? 0),
                    'gebinde'     => (string) ($pos->gebinde ?? ''),
                    'unit_price'  => round((float) ($pos->preis ?? 0) / $teiler, 2),
                    'mwst_rate'   => $rate,
                    'total'       => round((float) ($pos->gesamt ?? 0) / $teiler, 2),
                ];
            }
        }

        return ['zeilen' => $zeilen, 'skipped' => $skipped];
    }

    /**
     * QuotePosition-MwSt ("0%" | "7%" | "19%") -> InvoiceItem-Rate (int).
     */
    protected static function mwstRate(?string $mwst): int
    {
        $digits = (int) preg_replace('/\D/', '', (string) $mwst);

        return in_array($digits, [0, 7, 19], true) ? $digits : 19;
    }
}
