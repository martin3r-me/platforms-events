<?php

namespace Platform\Events\Services;

use Illuminate\Support\Facades\Auth;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\InvoiceItem;
use Platform\Events\Models\Quote;

/**
 * Baut die besonderen Belegarten als lokale Entwuerfe auf: Abschlag
 * (Teilrechnung) aus dem Angebot, Abzug der Teilrechnungen auf der
 * Schlussrechnung, Gutschrift zu einer Rechnung.
 *
 * Hier entsteht nichts in easybill und nichts wird festgeschrieben - das
 * bleibt der ausdrueckliche Schritt "An easybill uebergeben" bzw.
 * "Abschliessen" in der Rechnungsliste.
 */
class RechnungsAufbau
{
    /**
     * Abschlagsrechnung (a conto): eine Teilrechnung ueber einen Prozentsatz
     * des aktuellen Angebots, je Steuersatz eine Position.
     */
    public function abschlagAusAngebot(Event $event, float $prozent): Invoice
    {
        if ($prozent <= 0 || $prozent > 100) {
            throw new \InvalidArgumentException('Der Abschlag muss zwischen 0 und 100 % liegen.');
        }
        $summen = array_filter(QuoteInvoiceConverter::summenJeSteuersatz($event), fn ($n) => $n != 0.0);
        if (!$summen) {
            throw new \RuntimeException('Das Angebot hat keine Positionen mit Preis – daraus lässt sich kein Abschlag bilden.');
        }

        $invoice = $this->entwurf($event, 'teilrechnung', [
            'quote_id' => Quote::where('event_id', $event->id)->where('is_current', true)->latest('version')->value('id'),
        ]);

        $anteil = rtrim(rtrim(number_format($prozent, 2, ',', ''), '0'), ',');
        $sort = 0;
        foreach ($summen as $rate => $netto) {
            $betrag = round($netto * $prozent / 100, 2);
            $this->position($invoice, [
                'gruppe'     => 'Abschlag',
                'name'       => 'Abschlag ' . $anteil . ' % gemäß Angebot' . (count($summen) > 1 ? ' (' . $rate . ' % MwSt)' : ''),
                'quantity'   => 1,
                'unit_price' => $betrag,
                'total'      => $betrag,
                'mwst_rate'  => (int) $rate,
                'sort_order' => ++$sort,
            ]);
        }
        $invoice->recalculate();

        return $invoice->fresh();
    }

    /**
     * Abzugspositionen der Schlussrechnung neu aufbauen: je abgeschlossener,
     * nicht stornierter Teilrechnung des Events eine negative Position je
     * Steuersatz (netto). Bestehende Abzugspositionen werden ersetzt, von
     * Hand eingetragene Positionen bleiben unberuehrt.
     *
     * @return int Anzahl abgezogener Teilrechnungen
     */
    public function teilrechnungenAbziehen(Invoice $schluss): int
    {
        InvoiceItem::where('invoice_id', $schluss->id)->whereNotNull('related_invoice_id')->delete();

        $teilrechnungen = $this->abziehbareTeilrechnungen($schluss);
        $sort = (int) InvoiceItem::where('invoice_id', $schluss->id)->max('sort_order');

        foreach ($teilrechnungen as $teil) {
            $netto = array_filter($teil->nettoJeSteuersatz(), fn ($n) => $n != 0.0);
            foreach ($netto as $rate => $betrag) {
                $this->position($schluss, [
                    'related_invoice_id' => $teil->id,
                    'gruppe'     => 'Teilrechnungen',
                    'name'       => 'abzüglich Teilrechnung ' . $teil->anzeigeNummer()
                        . ($teil->invoice_date ? ' vom ' . $teil->invoice_date->format('d.m.Y') : '')
                        . (count($netto) > 1 ? ' (' . $rate . ' % MwSt)' : ''),
                    'quantity'   => 1,
                    'unit_price' => -$betrag,
                    'total'      => -$betrag,
                    'mwst_rate'  => (int) $rate,
                    'sort_order' => ++$sort,
                ]);
            }
        }
        $schluss->recalculate();

        return $teilrechnungen->count();
    }

    /** Teilrechnungen des Events, die auf der Schlussrechnung abzuziehen sind. */
    public function abziehbareTeilrechnungen(Invoice $schluss)
    {
        return Invoice::where('event_id', $schluss->event_id)
            ->where('type', 'teilrechnung')
            ->where('id', '!=', $schluss->id)
            ->orderBy('invoice_date')->orderBy('id')
            ->get()
            ->filter(fn (Invoice $i) => $i->istAbgeschlossen())
            ->values();
    }

    /**
     * Gutschrift zu einer abgeschlossenen Rechnung: uebernimmt deren
     * Positionen und Rabatt als Entwurf. Fuer eine Teilgutschrift werden die
     * Positionen im Entwurf gekuerzt.
     */
    public function gutschriftZu(Invoice $rechnung): Invoice
    {
        if (!$rechnung->istAbgeschlossen() || in_array($rechnung->type, ['gutschrift', 'storno'], true)) {
            throw new \RuntimeException('Eine Gutschrift gibt es nur zu einer abgeschlossenen Rechnung.');
        }

        $gutschrift = $this->entwurf($rechnung->event, 'gutschrift', [
            'related_invoice_id' => $rechnung->id,
            'customer_company'   => $rechnung->customer_company,
            'customer_contact'   => $rechnung->customer_contact,
            'discount'           => $rechnung->discount,
            'discount_type'      => $rechnung->discount_type,
            'text_prefix'        => 'Gutschrift zur Rechnung ' . $rechnung->anzeigeNummer()
                . ($rechnung->invoice_date ? ' vom ' . $rechnung->invoice_date->format('d.m.Y') : '') . '.',
        ]);

        foreach ($rechnung->items()->get() as $item) {
            $this->position($gutschrift, [
                'gruppe' => $item->gruppe, 'name' => $item->name, 'description' => $item->description,
                'quantity' => $item->quantity, 'quantity2' => $item->quantity2, 'gebinde' => $item->gebinde,
                'unit_price' => $item->unit_price, 'discount' => $item->discount, 'discount_type' => $item->discount_type,
                'mwst_rate' => $item->mwst_rate, 'total' => $item->total, 'sort_order' => $item->sort_order,
            ]);
        }
        $gutschrift->recalculate();

        return $gutschrift->fresh();
    }

    /** Leerer lokaler Entwurf einer Belegart, mit den Stammdaten des Events. */
    public function entwurf(Event $event, string $type, array $mehr = []): Invoice
    {
        return Invoice::create($mehr + [
            'team_id'          => $event->team_id,
            'user_id'          => Auth::id(),
            'event_id'         => $event->id,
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
    }

    private function position(Invoice $invoice, array $daten): InvoiceItem
    {
        return InvoiceItem::create($daten + [
            'team_id'    => $invoice->team_id,
            'user_id'    => Auth::id(),
            'invoice_id' => $invoice->id,
        ]);
    }
}
