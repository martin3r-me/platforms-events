<?php

namespace Platform\Events\Livewire\Detail;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Events\Models\Event;
use Platform\Events\Models\OrderItem;
use Platform\Events\Models\OrderPosition;
use Platform\Events\Models\QuoteItem;
use Platform\Events\Models\QuotePosition;
use Platform\Events\Services\ActivityLogger;

class Calculation extends Component
{
    public int $eventId;

    public array $openKat = [];

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
    }

    public function toggleKat(string $key): void
    {
        $this->openKat[$key] = !($this->openKat[$key] ?? false);
    }

    /**
     * Alle Bereiche auf einmal auf- oder zuklappen. Die Schluessel kommen aus
     * der Ansicht - dort stehen sie schon, und render() baut sie ohnehin aus
     * den Vorgaengen zusammen.
     */
    public function setAlleKat(array $keys, bool $offen): void
    {
        foreach ($keys as $key) {
            $this->openKat[(string) $key] = $offen;
        }
    }

    /**
     * Netto-Betraege je Vorgang.
     *
     * Der Schalter Netto/Brutto schreibt die Preise wirklich um: bei "brutto"
     * steckt die MwSt in `gesamt` bzw. `ek` (siehe Quotes::updateQuotePriceMode
     * und Orders::updateOrderPriceMode). Die Summe im Vorgang ist dann brutto -
     * sie dem Einkauf gegenueberzustellen, der seinen eigenen Modus hat, ergibt
     * einen Deckungsbeitrag, den es nicht gibt.
     *
     * Deshalb wird dort, wo brutto eingestellt ist, aus den Positionen
     * zurueckgerechnet - Position fuer Position mit ihrem eigenen Satz, nicht
     * pauschal mit dem Satz des Vorgangs: in einem Vorgang stehen 7% und 19%
     * nebeneinander.
     *
     * @param  \Illuminate\Support\Collection  $items   Vorgaenge
     * @param  array<int,bool>                 $brutto  je Vorgangs-Id: brutto?
     * @param  string                          $feld    Summenfeld im Vorgang
     * @param  class-string                    $posKlasse
     * @param  string                          $fk      Fremdschluessel der Position
     * @return array<int,float>                je Vorgangs-Id der Netto-Betrag
     */
    protected function nettoJeVorgang($items, array $brutto, string $feld, string $posKlasse, string $fk): array
    {
        $netto = [];
        $zuRechnen = [];
        foreach ($items as $item) {
            $netto[$item->id] = (float) $item->{$feld};
            if ($brutto[$item->id] ?? false) {
                $zuRechnen[] = $item->id;
            }
        }
        if (empty($zuRechnen)) {
            return $netto;
        }

        $positionen = $posKlasse::whereIn($fk, $zuRechnen)->get(['id', $fk, 'mwst', 'gesamt']);
        foreach ($zuRechnen as $id) {
            $netto[$id] = 0.0;
        }
        foreach ($positionen as $pos) {
            $satz = (float) filter_var((string) ($pos->mwst ?? '0%'), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            $wert = (float) $pos->gesamt;
            $netto[$pos->{$fk}] += $satz > 0 ? $wert / (1 + $satz / 100) : $wert;
        }

        return $netto;
    }

    protected function event(): Event
    {
        $event = Event::findOrFail($this->eventId);
        $team = Auth::user()->currentTeam;
        if ($event->team_id !== $team?->id) abort(403);
        return $event;
    }

    public function render()
    {
        $event = $this->event();
        $event->load(['days' => fn ($q) => $q->orderBy('sort_order')]);

        $dayIds = $event->days->pluck('id');
        $quoteItems = QuoteItem::whereIn('event_day_id', $dayIds)->get();
        $orderItems = OrderItem::whereIn('event_day_id', $dayIds)->get();

        // Angebot: der Modus haengt am Event. Bestellung: an jedem Vorgang.
        $quoteBrutto = (string) ($event->quote_price_mode ?? 'netto') === 'brutto';
        $umsatzNetto = $this->nettoJeVorgang(
            $quoteItems,
            $quoteItems->mapWithKeys(fn ($i) => [$i->id => $quoteBrutto])->all(),
            'umsatz', QuotePosition::class, 'quote_item_id'
        );
        $ekNetto = $this->nettoJeVorgang(
            $orderItems,
            $orderItems->mapWithKeys(fn ($i) => [$i->id => (string) ($i->price_mode ?? 'netto') === 'brutto'])->all(),
            'einkauf', OrderPosition::class, 'order_item_id'
        );
        $warBrutto = $quoteBrutto || $orderItems->contains(fn ($i) => (string) ($i->price_mode ?? 'netto') === 'brutto');

        // Kategorie-Farben aus der nx-Tonpalette (gedaempfte Toene fuer
        // Kennzeichnung, nicht fuer Status). Als Hex und nicht als CSS-Variable,
        // weil die Ansicht daraus mit Alpha-Suffix (…55) einen Rahmen baut.
        $colorMap = [
            'speisen'   => ['label' => 'Speisen',   'color' => '#4f9d69', 'bg' => '#edf5f0'],
            'getränke'  => ['label' => 'Getränke',  'color' => '#4a8dbf', 'bg' => '#edf4f9'],
            'personal'  => ['label' => 'Personal',  'color' => '#8b6fc0', 'bg' => '#f3f1f9'],
            'equipment' => ['label' => 'Equipment', 'color' => '#cb7b2e', 'bg' => '#faf2ea'],
            'technik'   => ['label' => 'Technik',   'color' => '#3d9797', 'bg' => '#ecf5f5'],
            'sonstiges' => ['label' => 'Sonstiges', 'color' => '#8a8a86', 'bg' => '#f3f3f3'],
        ];
        $fallbackColors = ['#4f9d69', '#4a8dbf', '#8b6fc0', '#cb7b2e', '#3d9797', '#c15b58', '#8a8a86'];

        $typs = collect($quoteItems->pluck('typ'))
            ->merge($orderItems->pluck('typ'))
            ->filter()
            ->unique()
            ->values();

        $kategorien = [];
        $fbIdx = 0;
        foreach ($typs as $typ) {
            $key = strtolower($typ);
            $meta = $colorMap[$key] ?? null;
            if (!$meta) {
                $color = $fallbackColors[$fbIdx++ % count($fallbackColors)];
                $meta = ['label' => $typ, 'color' => $color, 'bg' => $color . '0F'];
            }

            $rows = [];
            foreach ($event->days as $day) {
                $qi = $quoteItems->first(fn ($i) => $i->event_day_id === $day->id && strcasecmp($i->typ, $typ) === 0);
                $oi = $orderItems->first(fn ($i) => $i->event_day_id === $day->id && strcasecmp($i->typ, $typ) === 0);
                $rev = $qi ? ($umsatzNetto[$qi->id] ?? (float) $qi->umsatz) : 0.0;
                $cost = $oi ? ($ekNetto[$oi->id] ?? (float) $oi->einkauf) : 0.0;
                if ($rev === 0.0 && $cost === 0.0) continue;
                // Personen des Tages: die obere Schaetzung, sonst die untere.
                $pax = (int) preg_replace('/[^0-9]/', '', (string) ($day->pers_bis ?: $day->pers_von));
                $rows[] = [
                    'day_id'    => $day->id,
                    'day_label' => $day->label ?? ($day->day_of_week . ' ' . $day->datum?->format('d.m.')),
                    'datum'     => $day->datum?->format('d.m.Y') ?? '—',
                    'articles'  => $qi?->artikel ?? 0,
                    'positionen'=> $qi?->positionen ?? 0,
                    'pax'       => $pax,
                    'proKopf'   => $pax > 0 ? $rev / $pax : null,
                    'revenue'   => $rev,
                    'cost'      => $cost,
                    // Umsatz ohne Einkauf ist kein Deckungsbeitrag von 100%,
                    // sondern meist eine Bestellung, die noch fehlt.
                    'ohneEk'    => $rev > 0 && $cost == 0.0,
                    'margin'    => $rev - $cost,
                    'marginPct' => $rev > 0 ? (($rev - $cost) / $rev) * 100 : 0,
                ];
            }
            $umsatz = array_sum(array_column($rows, 'revenue'));
            $ek = array_sum(array_column($rows, 'cost'));
            $db = $umsatz - $ek;
            $kategorien[] = [
                'key'    => $key,
                'label'  => $meta['label'],
                'color'  => $meta['color'],
                'bg'     => $meta['bg'],
                'open'   => $this->openKat[$key] ?? ($key === strtolower((string) $typs->first())),
                'rows'   => $rows,
                'umsatz' => $umsatz,
                'ek'     => $ek,
                'db'     => $db,
                'ohneEk' => $umsatz > 0 && $ek == 0.0,
                'dbPct'  => $umsatz > 0 ? ($db / $umsatz) * 100 : 0,
            ];
        }

        $gesamtUmsatz = array_sum(array_column($kategorien, 'umsatz'));
        $gesamtEk     = array_sum(array_column($kategorien, 'ek'));
        $gesamtDb     = $gesamtUmsatz - $gesamtEk;
        $gesamtDbPct  = $gesamtUmsatz > 0 ? ($gesamtDb / $gesamtUmsatz) * 100 : 0;

        // Gaeste: je Tag gezaehlt. Ueber mehrere Tage ist das die Summe der
        // Gaeste-Tage - "Umsatz je Gast" meint damit je Gast und Tag.
        $gesamtPax = 0;
        foreach ($event->days as $d) {
            $gesamtPax += (int) preg_replace('/[^0-9]/', '', (string) ($d->pers_bis ?: $d->pers_von));
        }

        return view('events::livewire.detail.calculation', [
            'event'        => $event,
            'kategorien'   => $kategorien,
            'gesamtUmsatz' => $gesamtUmsatz,
            'gesamtEk'     => $gesamtEk,
            'gesamtDb'     => $gesamtDb,
            'gesamtDbPct'  => $gesamtDbPct,
            'gesamtPax'    => $gesamtPax,
            'warBrutto'    => $warBrutto,
        ]);
    }
}
