{{--
    Ablaufplan - Zeitschiene statt Tabelle.

    Vorher: acht Spalten mit festen Breiten. Die Beschreibung bekam 140 Pixel
    und war nach zwei Woertern abgeschnitten ("Einlass / Ei"), die Zeiten
    verloren ihre letzte Ziffer ("17:0"). Jede Verbreiterung ging zu Lasten
    einer anderen Spalte - eine Tabelle verteilt knappen Platz, sie schafft
    keinen.

    Jetzt steht die Zeit links in ihrer eigenen festen Spur, und der Text
    bekommt den ganzen Rest der Zeile. Was lang ist, waechst nach unten statt
    abgeschnitten zu werden. Gruppiert nach Tag, weil man einen Ablauf pro Tag
    liest.

    Gleiche Funktionen wie vorher: Zeiten, Beschreibung (mit Vorschlagsliste),
    Raum, Bemerkung bearbeiten, Tag wechseln, Reihenfolge ziehen, auswaehlen,
    loeschen, unten anlegen.

    Erwartet aus dem Detail-View: $event, $schedule, $days, $tagOptionen,
    $inlineSchedule, $selectedScheduleUuids, $eventRooms, $newScheduleInline,
    $settings
--}}
@php
    $gruppen = $schedule->groupBy(fn ($s) => substr((string) $s->datum, 0, 10));

    $tagText = function (?string $iso) use ($days) {
        if (! $iso) {
            return 'Ohne Tag';
        }
        $tag = $days->first(fn ($d) => $d->datum?->format('Y-m-d') === $iso);
        $text = \Carbon\Carbon::parse($iso)->locale('de')->isoFormat('dd, D. MMMM YYYY');

        return $tag?->label ? $text . ' · ' . $tag->label : $text;
    };

    $feld = 'w-full rounded-[6px] border border-transparent bg-transparent px-2 py-1 text-sm transition-colors '
          . 'hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] focus:bg-white focus:outline-none';
    $zeitFeld = 'w-full rounded-[6px] border border-transparent bg-transparent px-1.5 py-1 text-center text-sm font-mono transition-colors '
              . 'hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] focus:bg-white focus:outline-none';
    $lfd = 0;
@endphp

<div class="pt-1 space-y-4">
    <x-nx-panel>
        <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Ablaufplan</h3>
                <div class="mt-0.5 text-[0.65rem] text-[color:var(--nx-muted)]">
                    {{ $schedule->count() }} {{ $schedule->count() === 1 ? 'Programmpunkt' : 'Programmpunkte' }}
                </div>
            </div>
            <x-nx-button class="ml-auto" :href="route('events.ablaufplan.pdf', ['event' => $event->slug])"
                target="_blank" rel="noopener"
                title="Ablaufplan als PDF — Eckdaten der Veranstaltung und der Ablauf je Tag">
                @svg('heroicon-o-document-arrow-down', 'w-3.5 h-3.5')
                <span>Ablaufplan (PDF)</span>
            </x-nx-button>
        </div>

        <x-events::bulk-actionbar
            :count="count($selectedScheduleUuids)"
            deleteAction="deleteSelectedSchedule"
            clearAction="clearScheduleSelection"
            label="Programmpunkt"
            labelPlural="Programmpunkte" />

        {{-- Ein Sortier-Container fuer alle Zeilen: Die Tages-Ueberschriften
             tragen kein data-sortable-uuid und zaehlen deshalb nicht mit. --}}
        <div data-sortable-action="reorderSchedule" x-data="{ lastIdx: null }">
            @forelse ($gruppen as $iso => $eintraege)
                <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-1.5">
                    @svg('heroicon-o-calendar-days', 'w-3.5 h-3.5 text-[color:var(--nx-faint)]')
                    <span class="text-xs font-semibold text-[color:var(--nx-muted)]">{{ $tagText($iso ?: null) }}</span>
                    <span class="ml-auto text-[0.65rem] text-[color:var(--nx-faint)]">{{ $eintraege->count() }}</span>
                </div>

                @foreach ($eintraege as $item)
                    @php
                        $ist = in_array($item->uuid, $selectedScheduleUuids, true);
                        $idx = $lfd++;
                        $zeile = $inlineSchedule[$item->uuid] ?? [];
                    @endphp
                    <div data-sortable-uuid="{{ $item->uuid }}" wire:key="ablauf-{{ $item->uuid }}"
                        class="group relative flex items-start gap-3 border-b border-[color:var(--nx-line)] py-2.5 pl-4 pr-3 transition-colors last:border-0 hover:bg-[color:var(--nx-hover)] {{ $ist ? 'bg-[rgba(25,113,194,.12)]' : '' }}">

                        {{-- Griff: auswaehlen (Klick), Bereich (Shift), alle (Doppelklick), ziehen --}}
                        <div class="js-drag-handle absolute inset-y-0 left-0 w-[8px] cursor-grab select-none active:cursor-grabbing"
                            title="Klicken zum Auswählen · Shift für Bereich · Doppelklick für Alle · Ziehen zum Verschieben"
                            x-on:click.stop="
                                if ($event.detail === 2) { $wire.toggleAllSchedule(); return; }
                                if ($event.shiftKey && lastIdx !== null && lastIdx !== {{ $idx }}) {
                                    $wire.toggleScheduleRange(lastIdx, {{ $idx }}, {{ $ist ? 'false' : 'true' }});
                                } else {
                                    $wire.toggleScheduleSelection(@js($item->uuid));
                                }
                                lastIdx = {{ $idx }};
                            ">
                            <span class="absolute inset-y-0 left-0 w-[3px] transition-colors
                                {{ $ist ? 'bg-[color:var(--nx-accent)]' : 'bg-transparent group-hover:bg-[color:var(--nx-line-strong)]' }}"></span>
                        </div>

                        {{-- Zeitspur --}}
                        <div class="w-[140px] shrink-0">
                            <div class="flex items-center gap-1">
                                <div class="w-[60px]">
                                    @include('events::partials.time-input', [
                                        'model' => 'inlineSchedule.' . $item->uuid . '.start_time',
                                        'placeholder' => '—',
                                        'class' => $zeitFeld . ' font-semibold text-[color:var(--nx-text)]',
                                    ])
                                </div>
                                <span class="text-xs text-[color:var(--nx-faint)]">–</span>
                                <div class="w-[60px]">
                                    @include('events::partials.time-input', [
                                        'model' => 'inlineSchedule.' . $item->uuid . '.end_time',
                                        'placeholder' => '—',
                                        'class' => $zeitFeld . ' text-[color:var(--nx-muted)]',
                                    ])
                                </div>
                            </div>
                            <div class="mt-0.5">
                                @include('events::partials.auswahl', [
                                    'model'   => 'inlineSchedule.' . $item->uuid . '.datum',
                                    'label'   => $days->isEmpty() ? '— erst Termine anlegen —' : '— Tag wählen —',
                                    'options' => $tagOptionen,
                                    'aktiv'   => $zeile['datum'] ?? '',
                                    'kompakt' => true,
                                    'breite'  => 'w-48',
                                ])
                            </div>
                        </div>

                        {{-- Programmpunkt und Bemerkung: der ganze uebrige Platz --}}
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <input wire:model.blur="inlineSchedule.{{ $item->uuid }}.beschreibung" type="text"
                                placeholder="Programmpunkt …" list="schedule-desc-options"
                                class="{{ $feld }} font-semibold text-[color:var(--nx-text)]">
                            @include('events::partials.textfeld', [
                                'model'       => 'inlineSchedule.' . $item->uuid . '.bemerkung',
                                'wert'        => $zeile['bemerkung'] ?? '',
                                'platzhalter' => 'Bemerkung …',
                                'klasse'      => $feld . ' italic leading-snug text-[color:var(--nx-muted)]',
                            ])
                        </div>

                        {{-- Raum --}}
                        <div class="w-[140px] shrink-0">
                            @include('events::partials.room-picker', [
                                'model'       => 'inlineSchedule.' . $item->uuid . '.raum',
                                'rooms'       => $eventRooms,
                                'current'     => $zeile['raum'] ?? '',
                                'disabled'    => empty($eventRooms),
                                'placeholder' => empty($eventRooms) ? 'keine Räume' : 'Raum',
                                'compact'     => true,
                            ])
                        </div>

                        <button type="button" class="mt-0.5 shrink-0 rounded p-1 text-[color:var(--nx-danger)] opacity-0 transition hover:bg-[rgba(224,49,49,.08)] group-hover:opacity-100"
                            x-on:click="await $confirm(`Programmpunkt löschen?`) && $wire.deleteSchedule('{{ $item->uuid }}')"
                            title="Programmpunkt löschen">
                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                        </button>
                    </div>
                @endforeach
            @empty
                <div class="px-4 py-8 text-center text-xs text-[color:var(--nx-muted)]">
                    Noch kein Ablauf – unten hinzufügen.
                </div>
            @endforelse
        </div>

        {{-- Neuer Programmpunkt: dieselbe Spur-Aufteilung wie die Zeilen darueber --}}
        <div class="border-t border-[color:var(--nx-line)] bg-[color:var(--nx-hover)] px-4 py-3">
            <div class="flex items-start gap-3">
                <div class="w-[140px] shrink-0 space-y-1">
                    <div class="flex items-center gap-1">
                        <div class="w-[60px]">
                            @include('events::partials.time-input', [
                                'model' => 'newScheduleInline.start_time', 'modifier' => 'defer', 'placeholder' => 'Von',
                                'class' => 'h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-1.5 text-center text-sm font-mono focus:border-[color:var(--nx-accent)] focus:outline-none',
                            ])
                        </div>
                        <span class="text-xs text-[color:var(--nx-faint)]">–</span>
                        <div class="w-[60px]">
                            @include('events::partials.time-input', [
                                'model' => 'newScheduleInline.end_time', 'modifier' => 'defer', 'placeholder' => 'Bis',
                                'class' => 'h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-1.5 text-center text-sm font-mono focus:border-[color:var(--nx-accent)] focus:outline-none',
                            ])
                        </div>
                    </div>
                    @include('events::partials.auswahl', [
                        'model'   => 'newScheduleInline.datum',
                        'label'   => $days->isEmpty() ? '— erst Termine anlegen —' : '— Tag wählen —',
                        'options' => $tagOptionen,
                        'aktiv'   => $newScheduleInline['datum'] ?? '',
                        'breite'  => 'w-48',
                    ])
                </div>

                <div class="min-w-0 flex-1">
                    <input wire:model.defer="newScheduleInline.beschreibung" type="text" placeholder="Programmpunkt …"
                        list="schedule-desc-options" wire:keydown.enter="addInlineSchedule"
                        class="h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 text-sm focus:border-[color:var(--nx-accent)] focus:outline-none">
                    <input wire:model.defer="newScheduleInline.bemerkung" type="text" placeholder="Bemerkung …"
                        class="mt-1 h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 text-sm italic focus:border-[color:var(--nx-accent)] focus:outline-none">
                    @if (! empty($settings['schedule_descriptions']))
                        <datalist id="schedule-desc-options">
                            @foreach ($settings['schedule_descriptions'] as $sd)
                                <option value="{{ $sd }}">
                            @endforeach
                        </datalist>
                    @endif
                </div>

                <div class="w-[140px] shrink-0">
                    @include('events::partials.room-picker', [
                        'model'       => 'newScheduleInline.raum',
                        'rooms'       => $eventRooms,
                        'current'     => $newScheduleInline['raum'] ?? '',
                        'disabled'    => empty($eventRooms),
                        'placeholder' => empty($eventRooms) ? 'keine Räume' : 'Raum',
                        'compact'     => false,
                    ])
                </div>

                <x-nx-button variant="primary" wire:click="addInlineSchedule" class="shrink-0">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                    <span>Hinzufügen</span>
                </x-nx-button>
            </div>

            <p class="m-0 mt-2 text-[0.6rem] text-[color:var(--nx-muted)]">Enter im Programmpunkt-Feld oder Knopf zum Hinzufügen.</p>
            <p class="m-0 mt-1 flex items-center gap-1.5 text-[0.6rem] text-[color:var(--nx-muted)]">
                @svg('heroicon-o-information-circle', 'w-3.5 h-3.5 shrink-0 text-[color:var(--nx-info)]')
                <span>Zur Auswahl stehen nur Räume, die im Tab <strong class="font-semibold text-[color:var(--nx-text)]">Räume</strong> für diese Veranstaltung angelegt sind.</span>
            </p>
        </div>
    </x-nx-panel>
</div>
