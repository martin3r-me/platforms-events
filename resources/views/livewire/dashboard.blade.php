<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Events" icon="heroicon-o-home" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Events', 'href' => route('events.dashboard'), 'icon' => 'calendar-days'],
            ['label' => 'Dashboard'],
        ]">
            <x-nx-button variant="secondary" :href="route('events.manage')" wire:navigate>
                <span class="flex items-center gap-2">
                    @svg('heroicon-o-list-bullet', 'w-4 h-4')
                    Alle Veranstaltungen
                </span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container>
        <div class="space-y-6">
            {{-- Kennzahlen: dieselben Kacheln wie im PausePlus-Dashboard
                 (x-nx-stat im Raster), damit beide Module gleich beginnen. --}}
            <x-nx-stat-grid>
                <x-nx-stat label="Veranstaltungen" :value="(string) $totalEvents" hint="insgesamt"
                    icon="heroicon-o-calendar-days" accent="var(--nx-accent)"
                    :href="route('events.manage')" wire:navigate />
                <x-nx-stat label="Laufend" :value="(string) $running" hint="heute aktiv"
                    icon="heroicon-o-play" :accent="$running > 0 ? 'var(--nx-success)' : 'var(--nx-muted)'" />
                <x-nx-stat label="Bevorstehend" :value="(string) $upcoming" hint="in der Zukunft"
                    icon="heroicon-o-clock" accent="var(--nx-info)" />
                <x-nx-stat label="Vergangen" :value="(string) $past" hint="abgeschlossen"
                    icon="heroicon-o-archive-box" accent="var(--nx-muted)" />
            </x-nx-stat-grid>

            {{-- Wiedervorlage-Cockpit: Optionsfristen / Follow-ups / Angebots-Ablauf --}}
            @php
                $resubToday = now()->toDateString();
                $resubTotal = $resubmission['options']->count() + $resubmission['followUps']->count() + $resubmission['quotes']->count();
            @endphp
            @if($resubTotal > 0)
                <x-nx-section icon="heroicon-o-bell-alert" title="Wiedervorlage" :hint="$resubTotal">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

                        {{-- Spalte 1: Ablaufende Raum-Optionen --}}
                        <x-nx-card flush>
                            <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                                @svg('heroicon-o-building-office-2', 'w-4 h-4 text-[color:var(--nx-muted)]')
                                <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Ablaufende Raum-Optionen</h2>
                            </div>
                            <div class="px-4 py-2">
                            @forelse($resubmission['options'] as $b)
                                @php $expired = $b->option_until->toDateString() < $resubToday; @endphp
                                <a href="{{ route('events.show', ['slug' => $b->event->slug]) }}?tab=buchungen" wire:navigate
                                   class="flex items-center gap-2 py-1.5 border-b border-[color:var(--nx-line)] last:border-0 no-underline hover:bg-[color:var(--nx-hover)] rounded px-1 -mx-1">
                                    <span class="text-[0.62rem] font-mono font-bold {{ $expired ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-warning)]' }} w-14 flex-shrink-0">
                                        {{ $b->option_until->format('d.m.') }}
                                    </span>
                                    <span class="text-[0.62rem] font-mono font-bold text-[color:var(--nx-text)] flex-shrink-0">{{ $b->location?->kuerzel ?: $b->raum ?: '—' }}</span>
                                    <span class="text-[0.62rem] text-[color:var(--nx-muted)] truncate flex-1">{{ $b->event->name ?: $b->event->event_number }}</span>
                                    <span class="text-[0.55rem] font-bold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $expired ? 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]' : 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]' }}">
                                        {{ $expired ? 'abgelaufen' : $b->optionsrang }}
                                    </span>
                                </a>
                            @empty
                                <p class="text-xs text-[color:var(--nx-muted)] m-0 py-1">Keine Optionsfristen in den nächsten 7 Tagen.</p>
                            @endforelse
                            </div>
                        </x-nx-card>

                        {{-- Spalte 2: Faellige Follow-ups --}}
                        <x-nx-card flush>
                            <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                                @svg('heroicon-o-bell', 'w-4 h-4 text-[color:var(--nx-muted)]')
                                <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Fällige Follow-ups</h2>
                            </div>
                            <div class="px-4 py-2">
                            @forelse($resubmission['followUps'] as $e)
                                @php $expired = $e->follow_up_date->toDateString() < $resubToday; @endphp
                                <a href="{{ route('events.show', ['slug' => $e->slug]) }}" wire:navigate
                                   class="flex items-center gap-2 py-1.5 border-b border-[color:var(--nx-line)] last:border-0 no-underline hover:bg-[color:var(--nx-hover)] rounded px-1 -mx-1">
                                    <span class="text-[0.62rem] font-mono font-bold {{ $expired ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-warning)]' }} w-14 flex-shrink-0">
                                        {{ $e->follow_up_date->format('d.m.') }}
                                    </span>
                                    <span class="text-[0.62rem] text-[color:var(--nx-text)] font-semibold truncate flex-1"
                                          title="{{ $e->follow_up_note }}">{{ $e->name ?: $e->event_number }}</span>
                                    @if($e->follow_up_note)
                                        <span class="text-[0.58rem] text-[color:var(--nx-muted)] truncate max-w-[40%]">{{ $e->follow_up_note }}</span>
                                    @endif
                                </a>
                            @empty
                                <p class="text-xs text-[color:var(--nx-muted)] m-0 py-1">Keine fälligen Follow-ups.</p>
                            @endforelse
                            </div>
                        </x-nx-card>

                        {{-- Spalte 3: Ablaufende Angebote --}}
                        <x-nx-card flush>
                            <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                                @svg('heroicon-o-document-duplicate', 'w-4 h-4 text-[color:var(--nx-muted)]')
                                <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Ablaufende Angebote</h2>
                            </div>
                            <div class="px-4 py-2">
                            @forelse($resubmission['quotes'] as $q)
                                @php $expired = $q->valid_until->toDateString() < $resubToday; @endphp
                                <a href="{{ route('events.show', ['slug' => $q->event->slug]) }}?tab=angebote" wire:navigate
                                   class="flex items-center gap-2 py-1.5 border-b border-[color:var(--nx-line)] last:border-0 no-underline hover:bg-[color:var(--nx-hover)] rounded px-1 -mx-1">
                                    <span class="text-[0.62rem] font-mono font-bold {{ $expired ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-warning)]' }} w-14 flex-shrink-0">
                                        {{ $q->valid_until->format('d.m.') }}
                                    </span>
                                    <span class="text-[0.62rem] text-[color:var(--nx-text)] font-semibold truncate flex-1">{{ $q->event->name ?: $q->event->event_number }}</span>
                                    <span class="text-[0.55rem] font-bold px-1.5 py-0.5 rounded-full flex-shrink-0 {{ $expired ? 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]' : 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]' }}">
                                        {{ $expired ? 'abgelaufen' : 'versendet' }}
                                    </span>
                                </a>
                            @empty
                                <p class="text-xs text-[color:var(--nx-muted)] m-0 py-1">Keine ablaufenden Angebote.</p>
                            @endforelse
                            </div>
                        </x-nx-card>
                    </div>
                </x-nx-section>
            @endif

            {{-- Anstehende Veranstaltungen --}}
            @if($upcomingEvents->isNotEmpty())
                @php
                    $monthShort = ['', 'Jan', 'Feb', 'Mrz', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];
                    $today = now()->toDateString();
                @endphp

                <div>
                    <h2 class="text-sm font-semibold text-[color:var(--nx-text)] mb-3">Anstehende Veranstaltungen</h2>
                    <div class="space-y-2">
                        @foreach($upcomingEvents as $event)
                            @php
                                $sFarbe = \Platform\Events\Support\StatusFarbe::kraeftig($event->status);
                                $dateDay   = $event->start_date?->format('d');
                                $dateMonth = $event->start_date ? $monthShort[(int) $event->start_date->format('m')] : '';
                                $dateYear  = $event->start_date?->format('Y');
                                $endLabel  = null;
                                if ($event->end_date && $event->start_date && $event->end_date != $event->start_date) {
                                    $endDay = $event->end_date->format('d');
                                    $endMonthShort = $monthShort[(int) $event->end_date->format('m')] ?? '';
                                    $endYear = $event->end_date->format('Y');
                                    if ($endYear !== $dateYear) {
                                        $endLabel = $endDay . '. ' . $endMonthShort . ' ' . $endYear;
                                    } elseif ($endMonthShort !== $dateMonth) {
                                        $endLabel = $endDay . '. ' . $endMonthShort;
                                    } else {
                                        $endLabel = $endDay . '. ' . $dateMonth;
                                    }
                                }
                                $isRunning = $event->start_date && $event->start_date->toDateString() <= $today
                                    && (!$event->end_date || $event->end_date->toDateString() >= $today);

                                $paxValues = $event->days->flatMap(fn ($d) => [
                                    $d->pers_von !== null && $d->pers_von !== '' ? (int) $d->pers_von : null,
                                    $d->pers_bis !== null && $d->pers_bis !== '' ? (int) $d->pers_bis : null,
                                ])->filter(fn ($v) => $v !== null && $v > 0)->values();
                                $paxMin = $paxValues->min();
                                $paxMax = $paxValues->max();
                                $paxLabel = null;
                                if ($paxMin !== null && $paxMax !== null) {
                                    $paxLabel = $paxMin === $paxMax
                                        ? number_format($paxMin, 0, ',', '.') . ' Pers.'
                                        : number_format($paxMin, 0, ',', '.') . '–' . number_format($paxMax, 0, ',', '.') . ' Pers.';
                                }
                                $customerLabel = $customerLabels[$event->id] ?? null;
                            @endphp

                            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] border-l-4 rounded-lg overflow-hidden hover:bg-[color:var(--nx-hover)] transition" style="border-left-color: {{ $sFarbe }}">
                                <div class="flex items-stretch">
                                    {{-- Datum --}}
                                    <a href="{{ route('events.show', ['slug' => $event->slug]) }}" wire:navigate
                                       class="flex flex-col items-center justify-center px-5 py-3 bg-[color:var(--nx-bg)] min-w-[96px] text-center hover:bg-[color:var(--nx-hover)] no-underline">
                                        @if($dateDay)
                                            <span class="text-[1.5rem] font-bold text-[color:var(--nx-text)] leading-none">{{ $dateDay }}</span>
                                            <span class="text-[0.6rem] font-semibold text-[color:var(--nx-muted)] mt-0.5 uppercase tracking-wider">{{ $dateMonth }} {{ $dateYear }}</span>
                                            @if($endLabel)
                                                <span class="text-[0.6rem] text-[color:var(--nx-muted)] mt-0.5 whitespace-nowrap">&rarr; {{ $endLabel }}</span>
                                            @endif
                                        @else
                                            <span class="text-[0.65rem] text-[color:var(--nx-muted)] italic">kein Datum</span>
                                        @endif
                                    </a>

                                    {{-- Titel + Meta --}}
                                    <div class="flex-1 min-w-0 px-4 py-3 flex flex-col justify-center gap-0.5">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <a href="{{ route('events.show', ['slug' => $event->slug]) }}" wire:navigate
                                               class="text-[0.6rem] font-mono font-bold text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] no-underline">
                                                {{ $event->event_number }}
                                            </a>
                                            @if($event->event_type)
                                                <span class="text-[0.55rem] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]">{{ $event->event_type }}</span>
                                            @endif
                                            @if($isRunning)
                                                <span class="text-[0.55rem] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]">Laufend</span>
                                            @endif
                                        </div>
                                        <a href="{{ route('events.show', ['slug' => $event->slug]) }}" wire:navigate
                                           class="text-sm font-bold text-[color:var(--nx-text)] hover:text-[color:var(--nx-text)] no-underline truncate flex items-center gap-1.5">
                                            @if($event->is_highlight)
                                                <span class="text-[color:var(--nx-warning)] flex-shrink-0" title="Highlight">
                                                    @svg('heroicon-s-star', 'w-3.5 h-3.5')
                                                </span>
                                            @endif
                                            <span class="truncate">{{ $event->name ?: 'Unbenannte Veranstaltung' }}</span>
                                        </a>
                                        <div class="flex items-center gap-3 text-[0.65rem] text-[color:var(--nx-muted)] flex-wrap">
                                            @if($customerLabel)
                                                <span class="flex items-center gap-1">
                                                    @svg('heroicon-o-user', 'w-3 h-3')
                                                    {{ $customerLabel }}
                                                </span>
                                            @endif
                                            @if($event->location)
                                                <span class="flex items-center gap-1">
                                                    @svg('heroicon-o-map-pin', 'w-3 h-3')
                                                    {{ $event->location }}
                                                </span>
                                            @endif
                                            @if($paxLabel)
                                                <span class="flex items-center gap-1">
                                                    @svg('heroicon-o-users', 'w-3 h-3')
                                                    {{ $paxLabel }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Status --}}
                                    <div class="hidden sm:flex items-center px-4">
                                        <span class="inline-flex items-center gap-1.5 text-[0.65rem] font-semibold text-[color:var(--nx-text)]">
                                            <span class="w-2 h-2 rounded-full" style="background: {{ $sFarbe }}"></span>
                                            {{ $event->status ?: 'Option' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($upcomingEvents->count() >= 20)
                        <div class="mt-4 text-center">
                            <x-nx-button variant="secondary" :href="route('events.manage')" wire:navigate>
                                Alle Veranstaltungen anzeigen
                            </x-nx-button>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </x-ui-page-container>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Schnellzugriff" width="w-80" :defaultOpen="true" side="left">
            <div class="p-6 space-y-6">
                <div>
                    <h3 class="text-sm font-semibold text-[color:var(--nx-text)] mb-3">Aktionen</h3>
                    <div class="space-y-2">
                        <x-nx-button variant="secondary" :href="route('events.manage')" wire:navigate class="w-full">
                            <span class="flex items-center gap-2">
                                @svg('heroicon-o-list-bullet', 'w-4 h-4')
                                Veranstaltungen
                            </span>
                        </x-nx-button>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-[color:var(--nx-text)] mb-3">Schnellstatistiken</h3>
                    <div class="space-y-3">
                        <div class="p-3 bg-[color:var(--nx-hover)] rounded-lg border border-[color:var(--nx-line)]">
                            <div class="text-xs text-[color:var(--nx-muted)]">Events gesamt</div>
                            <div class="text-lg font-bold text-[color:var(--nx-text)]">{{ $totalEvents }}</div>
                        </div>
                        <div class="p-3 bg-[color:var(--nx-hover)] rounded-lg border border-[color:var(--nx-line)]">
                            <div class="text-xs text-[color:var(--nx-muted)]">Bevorstehend</div>
                            <div class="text-lg font-bold text-[color:var(--nx-text)]">{{ $upcoming }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    <x-slot name="activity">
        <x-ui-page-sidebar title="Aktivitäten" width="w-80" :defaultOpen="false" storeKey="activityOpen" side="right">
            <div class="p-4 space-y-4">
                <div class="text-sm text-[color:var(--nx-muted)]">Letzte Aktivitäten</div>
                <div class="space-y-3 text-sm">
                    <div class="p-2 rounded border border-[color:var(--nx-line)] bg-[color:var(--nx-hover)]">
                        <div class="font-medium text-[color:var(--nx-text)] truncate">Dashboard geladen</div>
                        <div class="text-[color:var(--nx-muted)]">vor 1 Minute</div>
                    </div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
