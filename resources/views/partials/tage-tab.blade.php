{{--
    Tage-Tab: die Tage der Veranstaltung (Aufbau, Veranstaltung, Abbau …) als
    eigene Seite in der Navigation. Vorher stand die Liste als Abschnitt
    "Termine" im Basis-Tab.

    Anlegen, Bearbeiten und Loeschen laufen ueber das Day-Modal
    (partials/day-modal), das die Detail-Seite fuer alle Tabs ausser Basis
    einbindet.

    View-Daten: $days
--}}
@php
    $wochentage = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
    $typVariante = fn ($dt) => match($dt) {
        'Veranstaltungstag' => 'info',
        'Aufbautag'         => 'warning',
        'Rüsttag'           => 'accent',
        default             => 'neutral',
    };
    $statusVariante = fn ($st) => match($st) {
        'Vertrag', 'Definitiv' => 'success',
        'Option'               => 'warning',
        'Storno'               => 'danger',
        default                => 'neutral',
    };
    // Dauer aus Von/Bis; endet der Tag nach Mitternacht (17:00–01:00), zaehlt der naechste Tag mit.
    $dauer = function (?string $von, ?string $bis): ?string {
        if (!preg_match('/^(\d{1,2}):(\d{2})/', (string) $von, $a) || !preg_match('/^(\d{1,2}):(\d{2})/', (string) $bis, $b)) {
            return null;
        }
        $min = ((int) $b[1] * 60 + (int) $b[2]) - ((int) $a[1] * 60 + (int) $a[2]);
        if ($min <= 0) $min += 24 * 60;

        return rtrim(rtrim(number_format($min / 60, 1, ',', ''), '0'), ',') . ' Std.';
    };
    $personen = function ($day): ?string {
        $von = trim((string) $day->pers_von); $bis = trim((string) $day->pers_bis);
        if ($von === '' && $bis === '') return null;

        return $von !== '' && $bis !== '' && $von !== $bis ? $von . '–' . $bis : ($von !== '' ? $von : $bis);
    };

    $erster = $days->pluck('datum')->filter()->min();
    $letzter = $days->pluck('datum')->filter()->max();
    $zeitraum = $erster
        ? ($letzter && !$letzter->isSameDay($erster)
            ? $erster->format('d.m.') . ' – ' . $letzter->format('d.m.Y')
            : $erster->format('d.m.Y'))
        : null;
    $lb = 'text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]';
@endphp

<div class="pt-1 space-y-4 max-w-[960px]">
    <x-events::kachel title="Tage"
        :subtitle="$days->count() . ($days->count() === 1 ? ' Tag' : ' Tage') . ($zeitraum ? ' · ' . $zeitraum : '')">
        <x-slot name="action">
            <x-nx-button variant="primary" type="button" wire:click="openDayCreate">
                @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                <span>Tag</span>
            </x-nx-button>
        </x-slot>

        @forelse($days as $day)
            @php
                $typ = $day->day_type ?: 'Veranstaltungstag';
                $std = $dauer($day->start_time, $day->end_time);
                $pers = $personen($day);
                $titel = trim((string) $day->label) !== '' ? $day->label : $typ;
            @endphp
            {{-- Eine Zeile je Tag: Datum links, Bezeichnung mit Typ und Status, rechts
                 Zeit und Personen. Die ganze Zeile oeffnet den Tag zum Bearbeiten. --}}
            <div wire:click="openDayEdit('{{ $day->uuid }}')" wire:key="tag-{{ $day->uuid }}"
                 class="group flex cursor-pointer flex-wrap items-center gap-x-4 gap-y-2 border-b border-[color:var(--nx-line)] px-4 py-3 transition-colors last:border-0 hover:bg-[color:var(--nx-hover)] md:flex-nowrap">

                {{-- Datum --}}
                <div class="flex w-14 shrink-0 flex-col items-center rounded-[6px] border-l-[3px] bg-[color:var(--nx-bg)] py-1.5" style="border-color: {{ $day->color ?: 'var(--nx-line-strong)' }}">
                    <span class="text-[10px] font-bold uppercase leading-none tracking-wider text-[color:var(--nx-faint)]">{{ $day->day_of_week ?: '—' }}</span>
                    <span class="mt-0.5 text-sm font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">{{ $day->datum?->format('d.m.') ?: '—' }}</span>
                </div>

                {{-- Bezeichnung, Typ, Status --}}
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-bold text-[color:var(--nx-text)]">{{ $titel }}</span>
                        @if($titel !== $typ)
                            <x-nx-badge variant="{{ $typVariante($typ) }}">{{ $typ }}</x-nx-badge>
                        @endif
                        @if($day->day_status)
                            <x-nx-badge variant="{{ $statusVariante($day->day_status) }}">{{ $day->day_status }}</x-nx-badge>
                        @endif
                    </div>
                    <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                        @if($day->datum)
                            {{ $wochentage[$day->datum->dayOfWeekIso] }}, <span class="tabular-nums">{{ $day->datum->format('d.m.Y') }}</span>
                        @else
                            Kein Datum
                        @endif
                    </div>
                </div>

                {{-- Zeit --}}
                <div class="w-32 shrink-0">
                    <div class="{{ $lb }}">Zeit</div>
                    <div class="mt-0.5 text-xs font-semibold tabular-nums text-[color:var(--nx-text)]">
                        @if($day->start_time || $day->end_time)
                            {{ $day->start_time ?: '—' }} – {{ $day->end_time ?: '—' }}
                        @else
                            <span class="font-normal text-[color:var(--nx-faint)]">offen</span>
                        @endif
                    </div>
                    @if($std)
                        <div class="text-[10px] tabular-nums text-[color:var(--nx-muted)]">{{ $std }}</div>
                    @endif
                </div>

                {{-- Personen --}}
                <div class="w-28 shrink-0">
                    <div class="{{ $lb }}">Personen</div>
                    <div class="mt-0.5 text-xs font-semibold tabular-nums text-[color:var(--nx-text)]">
                        @if($pers)
                            {{ $pers }}
                        @else
                            <span class="font-normal text-[color:var(--nx-faint)]">offen</span>
                        @endif
                    </div>
                    @if((int) $day->children_count > 0)
                        <div class="text-[10px] tabular-nums text-[color:var(--nx-muted)]">davon {{ (int) $day->children_count }} {{ (int) $day->children_count === 1 ? 'Kind' : 'Kinder' }}</div>
                    @endif
                </div>

                {{-- Aktionen --}}
                <div class="flex shrink-0 items-center gap-2 text-[color:var(--nx-faint)]">
                    <span class="transition-colors group-hover:text-[color:var(--nx-accent)]" title="Bearbeiten">@svg('heroicon-o-pencil-square', 'w-3.5 h-3.5')</span>
                    <button type="button" title="Tag löschen"
                            x-on:click.stop="await $confirm(`Tag „{{ $titel }}“ löschen?`) && $wire.deleteDay('{{ $day->uuid }}')"
                            class="border-0 bg-transparent p-0 text-[color:var(--nx-faint)] transition-colors hover:text-[color:var(--nx-danger)]">
                        @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                    </button>
                </div>
            </div>
        @empty
            <div class="px-4 py-10 text-center">
                @svg('heroicon-o-calendar-days', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Tage angelegt.</p>
            </div>
        @endforelse
    </x-events::kachel>
</div>
