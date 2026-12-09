<?php

namespace Platform\Events\Livewire\Detail;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Events\Models\Event;
use Platform\Events\Models\FlatRateApplication;
use Platform\Events\Models\FlatRateRule;
use Platform\Events\Models\OrderItem;
use Platform\Events\Models\QuoteItem;
use Platform\Events\Services\ActivityLogger;
use Platform\Events\Services\FlatRateApplicator;

class Calculation extends Component
{
    public int $eventId;

    public array $openKat = [];
    public array $openApp = [];

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
    }

    public function toggleKat(string $key): void
    {
        $this->openKat[$key] = !($this->openKat[$key] ?? false);
    }

    public function toggleApp(int $id): void
    {
        $this->openApp[$id] = !($this->openApp[$id] ?? false);
    }

    protected function event(): Event
    {
        $event = Event::findOrFail($this->eventId);
        $team = Auth::user()->currentTeam;
        if ($event->team_id !== $team?->id) abort(403);
        return $event;
    }

    public function reapplyFlatRate(int $applicationId): void
    {
        $event = $this->event();
        $app = FlatRateApplication::where('team_id', $event->team_id)
            ->whereNull('superseded_at')
            ->with(['rule', 'quoteItem'])
            ->find($applicationId);
        if (!$app || !$app->rule || !$app->quoteItem) return;

        try {
            $result = FlatRateApplicator::apply($app->rule, $app->quoteItem);
        } catch (\RuntimeException $e) {
            session()->flash('calcError', $e->getMessage());
            return;
        }

        ActivityLogger::log(
            $event,
            'quote',
            'Pauschale "' . $app->rule->name . '" neu berechnet: ' . number_format($result['value'], 2, ',', '.') . ' €'
        );
    }

    public function removeFlatRate(int $applicationId): void
    {
        $event = $this->event();
        $app = FlatRateApplication::where('team_id', $event->team_id)
            ->whereNull('superseded_at')
            ->with(['rule'])
            ->find($applicationId);
        if (!$app) return;

        $ruleName = $app->rule?->name ?? 'Regel';
        FlatRateApplicator::remove($app);
        ActivityLogger::log($event, 'quote', 'Pauschale "' . $ruleName . '" entfernt.');
    }

    public function render()
    {
        $event = $this->event();
        $event->load(['days' => fn ($q) => $q->orderBy('sort_order')]);

        $dayIds = $event->days->pluck('id');
        $quoteItems = QuoteItem::whereIn('event_day_id', $dayIds)->get();
        $orderItems = OrderItem::whereIn('event_day_id', $dayIds)->get();
        $daysById = $event->days->keyBy('id');

        // Aktive Pauschal-Anwendungen fuer alle QuoteItems dieses Events
        $flatRateApplications = FlatRateApplication::whereIn('quote_item_id', $quoteItems->pluck('id'))
            ->whereNull('superseded_at')
            ->with(['rule:id,name,formula,output_gruppe,output_mwst', 'quoteItem.eventDay:id,datum,day_of_week', 'quotePosition'])
            ->orderBy('created_at')
            ->get();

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
                $rev = $qi ? (float) $qi->umsatz : 0.0;
                $cost = $oi ? (float) $oi->einkauf : 0.0;
                if ($rev === 0.0 && $cost === 0.0) continue;
                $rows[] = [
                    'day_label' => $day->label ?? ($day->day_of_week . ' ' . $day->datum?->format('d.m.')),
                    'datum'     => $day->datum?->format('d.m.Y') ?? '—',
                    'articles'  => $qi?->artikel ?? 0,
                    'positionen'=> $qi?->positionen ?? 0,
                    'revenue'   => $rev,
                    'cost'      => $cost,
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
                'dbPct'  => $umsatz > 0 ? ($db / $umsatz) * 100 : 0,
            ];
        }

        $gesamtUmsatz = array_sum(array_column($kategorien, 'umsatz'));
        $gesamtEk     = array_sum(array_column($kategorien, 'ek'));
        $gesamtDb     = $gesamtUmsatz - $gesamtEk;
        $gesamtDbPct  = $gesamtUmsatz > 0 ? ($gesamtDb / $gesamtUmsatz) * 100 : 0;

        return view('events::livewire.detail.calculation', [
            'event'        => $event,
            'kategorien'   => $kategorien,
            'gesamtUmsatz' => $gesamtUmsatz,
            'gesamtEk'     => $gesamtEk,
            'gesamtDb'     => $gesamtDb,
            'gesamtDbPct'  => $gesamtDbPct,
            'flatRateApplications' => $flatRateApplications,
        ]);
    }
}
