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

            {{-- Zwei Karten nebeneinander wie im PausePlus-Dashboard: links, was
                 als Naechstes ansteht, rechts, was zuletzt rausgegangen ist.

                 Beide stehen auch dann da, wenn nichts drin ist. Vorher
                 verschwand die ganze Liste, sobald kein Termin mehr in der
                 Zukunft lag - das Dashboard sah dann aus, als fehle etwas. --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

                <x-nx-card flush>
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                        @svg('heroicon-o-calendar-days', 'w-4 h-4 text-[color:var(--nx-muted)]')
                        <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Nächste Veranstaltungen</h2>
                        <a href="{{ route('events.manage') }}" wire:navigate class="ml-auto text-xs text-[color:var(--nx-muted)] transition-colors hover:text-[color:var(--nx-text)]">Alle</a>
                    </div>
                    <div>
                        @forelse($upcomingEvents->take(6) as $event)
                            @php
                                $sFarbe = \Platform\Events\Support\StatusFarbe::kraeftig($event->status);
                                $kunde  = $customerLabels[$event->id] ?? null;
                            @endphp
                            <a href="{{ route('events.show', ['slug' => $event->slug]) }}" wire:navigate wire:key="dash-ev-{{ $event->id }}"
                                class="flex items-center justify-between gap-3 border-b border-[color:var(--nx-line)] px-4 py-2.5 no-underline transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $sFarbe }}"></span>
                                        <span class="truncate text-sm font-medium text-[color:var(--nx-text)]">{{ $event->name ?: $event->event_number }}</span>
                                    </div>
                                    <p class="m-0 mt-0.5 text-xs text-[color:var(--nx-muted)]">
                                        {{ $event->start_date?->locale('de')->isoFormat('dd, D. MMM YYYY') }}@if ($kunde) · {{ $kunde }}@endif
                                    </p>
                                </div>
                                <span class="shrink-0 whitespace-nowrap text-xs text-[color:var(--nx-faint)]">{{ $event->status ?: 'Option' }}</span>
                            </a>
                        @empty
                            <x-nx-empty icon="heroicon-o-calendar-days">
                                Keine kommende Veranstaltung
                                <x-slot name="action">
                                    <a href="{{ route('events.manage') }}" wire:navigate class="text-xs text-[color:var(--nx-text)] hover:underline">Alle Veranstaltungen</a>
                                </x-slot>
                            </x-nx-empty>
                        @endforelse
                    </div>
                </x-nx-card>

                <x-nx-card flush>
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                        @svg('heroicon-o-document-duplicate', 'w-4 h-4 text-[color:var(--nx-muted)]')
                        <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Neueste Angebote</h2>
                    </div>
                    <div>
                        @forelse($recentQuotes as $quote)
                            @php
                                [$qLabel, $qVariant] = [
                                    'draft'    => ['Entwurf', 'neutral'],
                                    'sent'     => ['Versendet', 'info'],
                                    'accepted' => ['Angenommen', 'success'],
                                    'rejected' => ['Abgelehnt', 'danger'],
                                ][$quote->status] ?? [ucfirst((string) $quote->status), 'neutral'];
                            @endphp
                            <a href="{{ $quote->event ? route('events.show', ['slug' => $quote->event->slug]) . '?tab=angebote' : '#' }}" wire:navigate wire:key="dash-quote-{{ $quote->id }}"
                                class="flex items-center justify-between gap-3 border-b border-[color:var(--nx-line)] px-4 py-2.5 no-underline transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate text-sm font-medium text-[color:var(--nx-text)]">{{ $quote->event?->name ?: $quote->event?->event_number ?: 'Angebot' }}</span>
                                        <x-nx-badge :variant="$qVariant">{{ $qLabel }}</x-nx-badge>
                                    </div>
                                    <p class="m-0 mt-0.5 text-xs text-[color:var(--nx-muted)]">
                                        @if ($quote->sent_at)
                                            versendet am {{ $quote->sent_at->format('d.m.Y') }}
                                        @else
                                            angelegt am {{ $quote->created_at?->format('d.m.Y') }}
                                        @endif
                                        @if ($quote->valid_until) · gültig bis {{ $quote->valid_until->format('d.m.Y') }}@endif
                                    </p>
                                </div>
                                @svg('heroicon-o-chevron-right', 'w-4 h-4 shrink-0 text-[color:var(--nx-faint)]')
                            </a>
                        @empty
                            <x-nx-empty icon="heroicon-o-document-duplicate">Noch kein Angebot</x-nx-empty>
                        @endforelse
                    </div>
                </x-nx-card>
            </div>
        </div>
    </x-ui-page-container>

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
