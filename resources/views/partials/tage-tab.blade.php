{{--
    Tage-Tab: die Tage der Veranstaltung (Aufbau, Veranstaltung, Abbau …) als
    eigene Seite in der Navigation. Vorher stand die Liste als Abschnitt
    "Termine" im Basis-Tab.

    Anlegen, Bearbeiten und Loeschen laufen ueber das Day-Modal
    (partials/day-modal), das die Detail-Seite fuer alle Tabs ausser Basis
    einbindet.

    View-Daten: $days
--}}
<div class="pt-1 space-y-4 max-w-[960px]">
    <x-events::kachel title="Tage" :subtitle="$days->count() . ($days->count() === 1 ? ' Tag' : ' Tage')">
        <x-slot name="action">
            <x-nx-button variant="secondary" size="sm" type="button" wire:click="openDayCreate">+ Tag</x-nx-button>
        </x-slot>
        @if($days->isEmpty())
            <x-nx-empty icon="heroicon-o-calendar">Noch keine Tage angelegt.</x-nx-empty>
        @else
            @php
                $typeBadge = fn ($dt) => match($dt) {
                    'Veranstaltungstag' => ['info', 'VA'],
                    'Aufbautag'         => ['warning', 'AUF'],
                    'Abbautag'          => ['neutral', 'AB'],
                    'Rüsttag'           => ['accent', 'RÜST'],
                    default             => ['neutral', $dt],
                };
                $statusVariant = fn ($st) => match($st) {
                    'Vertrag', 'Definitiv' => 'success',
                    'Option'               => 'warning',
                    'Storno'               => 'danger',
                    default                => 'neutral',
                };
            @endphp
            <div class="divide-y divide-[color:var(--nx-line)]">
                @foreach($days as $day)
                    @php [$typeVar, $typeTxt] = $typeBadge($day->day_type ?: 'Veranstaltungstag'); @endphp
                    <div wire:click="openDayEdit('{{ $day->uuid }}')"
                         class="group flex items-start gap-2.5 px-2.5 py-2 cursor-pointer transition-colors hover:bg-[color:var(--nx-hover)]">
                        <div class="flex flex-col items-center rounded-[6px] bg-[color:var(--nx-bg)] px-1.5 py-0.5 min-w-[36px] border-l-2" style="border-color: {{ $day->color }}">
                            <span class="text-xs font-bold uppercase text-[color:var(--nx-faint)] leading-none">{{ $day->day_of_week ?: '—' }}</span>
                            <span class="text-xs font-bold text-[color:var(--nx-text)] leading-tight">{{ $day->datum?->format('d.m') ?: '—' }}</span>
                        </div>
                        <div class="flex-1 min-w-0 space-y-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <x-nx-badge variant="{{ $typeVar }}">{{ $typeTxt }}</x-nx-badge>
                                @if($day->day_status)<x-nx-badge variant="{{ $statusVariant($day->day_status) }}">{{ $day->day_status }}</x-nx-badge>@endif
                                <button x-on:click.stop="await $confirm(`Tag löschen?`) && $wire.deleteDay('{{ $day->uuid }}')"
                                        class="ml-auto opacity-0 group-hover:opacity-100 text-[color:var(--nx-faint)] hover:text-[color:var(--nx-danger)] p-0.5 transition">
                                    @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                </button>
                            </div>
                            @if($day->start_time || $day->end_time)
                                <div class="flex items-center gap-1 text-xs font-mono text-[color:var(--nx-muted)]">
                                    @svg('heroicon-o-clock', 'w-3 h-3')
                                    {{ $day->start_time ?: '00:00' }}–{{ $day->end_time ?: '00:00' }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-events::kachel>
</div>
