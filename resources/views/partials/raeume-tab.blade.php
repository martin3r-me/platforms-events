{{--
    Räume - dieselbe Zeitschiene wie der Ablaufplan.

    Die Tabelle hatte dasselbe Leiden: zehn Spalten mit festen Breiten, und
    die Absprache - das einzige Feld mit echtem Text - bekam den Rest. Jetzt
    liegen die kurzen, immer gleich langen Angaben in festen Spuren links und
    rechts, und der Text bekommt dazwischen den ganzen Platz.

    Gleiche Funktionen wie vorher: Tag, Zeiten, Personen, Raum, Bestuhlung,
    Optionsrang und Absprache bearbeiten, Reihenfolge ziehen, auswaehlen,
    loeschen, unten anlegen (auch "taeglich" mit "Zeiten je Tag"),
    Function Sheet.

    Erwartet: $event, $bookings, $days, $tagOptionen, $inlineBookings,
    $selectedBookingUuids, $locations, $seatingByLocation, $settings,
    $bookingRangs, $newBookingInline
--}}
@php
    $gruppen = $bookings->groupBy(fn ($b) => substr((string) $b->datum, 0, 10));

    $tagText = function (?string $iso) use ($days) {
        if (! $iso) {
            return 'Ohne Tag';
        }
        $tag = $days->first(fn ($d) => $d->datum?->format('Y-m-d') === $iso);
        $text = \Carbon\Carbon::parse($iso)->locale('de')->isoFormat('dd, D. MMMM YYYY');

        return $tag?->label ? $text . ' · ' . $tag->label : $text;
    };

    $feld = 'w-full rounded-[6px] border border-transparent bg-transparent px-2 py-1 text-xs transition-colors '
          . 'hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] focus:bg-white focus:outline-none';
    $zeitFeld = 'w-full rounded-[6px] border border-transparent bg-transparent px-1.5 py-1 text-center text-xs tabular-nums transition-colors '
              . 'hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] focus:bg-white focus:outline-none';
    $neuFeld = 'h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 text-xs focus:border-[color:var(--nx-accent)] focus:outline-none';
    $lfd = 0;
@endphp

<div class="pt-1 space-y-4">
    <x-nx-panel>
        <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0 flex-1">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Räume</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $bookings->count() }} {{ $bookings->count() === 1 ? 'Buchung' : 'Buchungen' }}
                </div>
            </div>
            <x-nx-button :href="route('events.function-sheet.pdf', ['event' => $event->slug])"
                target="_blank" rel="noopener"
                title="Function Sheet (Tagesregie) als PDF — Räume, Ablauf und Absprachen pro Tag">
                @svg('heroicon-o-document-arrow-down', 'w-3.5 h-3.5')
                <span>Function Sheet</span>
            </x-nx-button>
        </div>

        <x-events::bulk-actionbar
            :count="count($selectedBookingUuids)"
            deleteAction="deleteSelectedBookings"
            clearAction="clearBookingSelection"
            label="Buchung"
            labelPlural="Buchungen" />

        <div data-sortable-action="reorderBookings" x-data="{ lastIdx: null }">
            @forelse ($gruppen as $iso => $eintraege)
                <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-1.5">
                    @svg('heroicon-o-calendar-days', 'w-3.5 h-3.5 text-[color:var(--nx-faint)]')
                    <span class="text-xs font-semibold text-[color:var(--nx-muted)]">{{ $tagText($iso ?: null) }}</span>
                    <span class="ml-auto text-xs text-[color:var(--nx-faint)]">{{ $eintraege->count() }}</span>
                </div>

                @foreach ($eintraege as $b)
                    @php
                        $ist = in_array($b->uuid, $selectedBookingUuids, true);
                        $idx = $lfd++;
                        $zeile = $inlineBookings[$b->uuid] ?? [];
                    @endphp
                    <div data-sortable-uuid="{{ $b->uuid }}" wire:key="raum-{{ $b->uuid }}"
                        class="group relative flex items-start gap-3 border-b border-[color:var(--nx-line)] py-2.5 pl-4 pr-3 transition-colors last:border-0 hover:bg-[color:var(--nx-hover)] {{ $ist ? 'bg-[rgba(25,113,194,.12)]' : '' }}">

                        <div class="js-drag-handle absolute inset-y-0 left-0 w-[8px] cursor-grab select-none active:cursor-grabbing"
                            title="Klicken zum Auswählen · Shift für Bereich · Doppelklick für Alle · Ziehen zum Verschieben"
                            x-on:click.stop="
                                if ($event.detail === 2) { $wire.toggleAllBookings(); return; }
                                if ($event.shiftKey && lastIdx !== null && lastIdx !== {{ $idx }}) {
                                    $wire.toggleBookingRange(lastIdx, {{ $idx }}, {{ $ist ? 'false' : 'true' }});
                                } else {
                                    $wire.toggleBookingSelection(@js($b->uuid));
                                }
                                lastIdx = {{ $idx }};
                            ">
                            <span class="absolute inset-y-0 left-0 w-[3px] transition-colors
                                {{ $ist ? 'bg-[color:var(--nx-accent)]' : 'bg-transparent group-hover:bg-[color:var(--nx-line-strong)]' }}"></span>
                        </div>

                        {{-- Spur 1: Zeit und Tag --}}
                        <div class="w-[140px] shrink-0">
                            <div class="flex items-center gap-1">
                                <div class="w-[60px]">
                                    @include('events::partials.time-input', [
                                        'model' => 'inlineBookings.' . $b->uuid . '.start_time',
                                        'placeholder' => '—',
                                        'class' => $zeitFeld . ' font-semibold text-[color:var(--nx-text)]',
                                    ])
                                </div>
                                <span class="text-xs text-[color:var(--nx-faint)]">–</span>
                                <div class="w-[60px]">
                                    @include('events::partials.time-input', [
                                        'model' => 'inlineBookings.' . $b->uuid . '.end_time',
                                        'placeholder' => '—',
                                        'class' => $zeitFeld . ' text-[color:var(--nx-muted)]',
                                    ])
                                </div>
                            </div>
                            <div class="mt-0.5">
                                @include('events::partials.auswahl', [
                                    'model'   => 'inlineBookings.' . $b->uuid . '.datum',
                                    'label'   => $days->isEmpty() ? '— erst Tage anlegen —' : '— Tag wählen —',
                                    'options' => $tagOptionen,
                                    'aktiv'   => $zeile['datum'] ?? '',
                                    'kompakt' => true,
                                    'breite'  => 'w-48',
                                ])
                            </div>
                        </div>

                        {{-- Spur 2: Raum und Bestuhlung --}}
                        <div class="w-[220px] shrink-0 space-y-0.5">
                            @include('events::partials.location-picker', [
                                'model'       => 'inlineBookings.' . $b->uuid . '.location_id',
                                'locations'   => $locations,
                                'current'     => $zeile['location_id'] ?? '',
                                'placeholder' => '— frei —',
                                'compact'     => true,
                            ])
                            @include('events::partials.bestuhlung-select', [
                                'model'             => 'inlineBookings.' . $b->uuid . '.bestuhlung',
                                'modifier'          => 'blur',
                                'locationId'        => $zeile['location_id'] ?? null,
                                'current'           => $zeile['bestuhlung'] ?? '',
                                'seatingByLocation' => $seatingByLocation,
                                'fallback'          => $settings['bestuhlung'] ?? [],
                                'placeholder'       => 'Bestuhlung',
                                'class'             => $feld,
                                'kompakt'           => true,
                            ])
                        </div>

                        {{-- Mitte: die Absprache bekommt den ganzen Platz --}}
                        <div class="min-w-0 flex-1">
                            @include('events::partials.textfeld', [
                                'model'       => 'inlineBookings.' . $b->uuid . '.absprache',
                                'wert'        => $zeile['absprache'] ?? '',
                                'platzhalter' => 'Absprache …',
                                'klasse'      => $feld . ' italic leading-snug',
                            ])
                        </div>

                        {{-- Spur 3: Personen und Optionsrang --}}
                        <div class="w-[120px] shrink-0 space-y-0.5">
                            <div class="flex items-center gap-1">
                                @svg('heroicon-o-users', 'w-3.5 h-3.5 shrink-0 text-[color:var(--nx-faint)]')
                                <input wire:model.blur="inlineBookings.{{ $b->uuid }}.pers" type="text" placeholder="Pers."
                                    class="{{ $feld }} text-center tabular-nums">
                            </div>
                            @include('events::partials.auswahl', [
                                'model'   => 'inlineBookings.' . $b->uuid . '.optionsrang',
                                'label'   => 'Rang',
                                'options' => $bookingRangs,
                                'aktiv'   => $zeile['optionsrang'] ?? '',
                                'kompakt' => true,
                                'leerbar' => false,
                                'breite'  => 'w-44',
                            ])
                            @if (! empty($zeile['option_until']))
                                @php
                                    $ouDate = $zeile['option_until'];
                                    $ouAbgelaufen = $ouDate < now()->toDateString();
                                @endphp
                                <span class="block px-2 text-xs tabular-nums {{ $ouAbgelaufen ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-faint)]' }}"
                                      title="Optionsfrist{{ $ouAbgelaufen ? ' — abgelaufen' : '' }}">
                                    bis {{ \Carbon\Carbon::parse($ouDate)->format('d.m.Y') }}
                                </span>
                            @endif
                        </div>

                        <button type="button" class="mt-0.5 shrink-0 rounded p-1 text-[color:var(--nx-danger)] opacity-0 transition hover:bg-[rgba(224,49,49,.08)] group-hover:opacity-100"
                            x-on:click="await $confirm(`Buchung löschen?`) && $wire.deleteBooking('{{ $b->uuid }}')"
                            title="Buchung löschen">
                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                        </button>
                    </div>
                @endforeach
            @empty
                <div class="px-4 py-8 text-center text-xs text-[color:var(--nx-muted)]">
                    Noch keine Räume – unten hinzufügen.
                </div>
            @endforelse
        </div>

        {{-- Neue Buchung: dieselben Spuren --}}
        <div class="border-t border-[color:var(--nx-line)] bg-[color:var(--nx-hover)] px-4 py-3">
            <div class="flex items-start gap-3">
                <div class="w-[140px] shrink-0 space-y-1">
                    @php $vomTag = ($newBookingInline['taeglich'] ?? false) && ($newBookingInline['zeiten_je_tag'] ?? false); @endphp
                    {{-- Kommen die Zeiten vom Tag, waeren die Felder hier ohne
                         Wirkung - dann lieber sagen, woher sie kommen. --}}
                    <div class="flex items-center gap-1 {{ $vomTag ? 'pointer-events-none opacity-40' : '' }}">
                        <div class="w-[60px]" wire:key="bk-beginn-{{ $newBookingInline['datum'] ?: 'none' }}">
                            @include('events::partials.time-input', [
                                'model' => 'newBookingInline.start_time', 'modifier' => 'defer', 'placeholder' => 'Von',
                                'class' => 'h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-1.5 text-center text-xs tabular-nums focus:border-[color:var(--nx-accent)] focus:outline-none',
                            ])
                        </div>
                        <span class="text-xs text-[color:var(--nx-faint)]">–</span>
                        <div class="w-[60px]" wire:key="bk-ende-{{ $newBookingInline['datum'] ?: 'none' }}">
                            @include('events::partials.time-input', [
                                'model' => 'newBookingInline.end_time', 'modifier' => 'defer', 'placeholder' => 'Bis',
                                'class' => 'h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-1.5 text-center text-xs tabular-nums focus:border-[color:var(--nx-accent)] focus:outline-none',
                            ])
                        </div>
                    </div>
                    {{-- Bei "taeglich" zaehlt jeder Tag - die Einzelauswahl
                         waere dann ohne Wirkung. --}}
                    <div class="{{ ($newBookingInline['taeglich'] ?? false) ? 'pointer-events-none opacity-40' : '' }}">
                        @include('events::partials.auswahl', [
                            'model'   => 'newBookingInline.datum',
                            'label'   => $days->isEmpty() ? '— erst Tage anlegen —' : '— Tag wählen —',
                            'options' => $tagOptionen,
                            'aktiv'   => $newBookingInline['datum'] ?? '',
                            'breite'  => 'w-48',
                        ])
                    </div>
                </div>

                <div class="w-[220px] shrink-0 space-y-1">
                    @include('events::partials.location-picker', [
                        'model'       => 'newBookingInline.location_id',
                        'locations'   => $locations,
                        'current'     => $newBookingInline['location_id'] ?? '',
                        'placeholder' => 'Raum',
                    ])
                    <div wire:key="bk-bestuhlung-{{ $newBookingInline['location_id'] ?: 'none' }}">
                        @include('events::partials.bestuhlung-select', [
                            'model'             => 'newBookingInline.bestuhlung',
                            'modifier'          => 'defer',
                            'locationId'        => $newBookingInline['location_id'] ?? null,
                            'current'           => $newBookingInline['bestuhlung'] ?? '',
                            'seatingByLocation' => $seatingByLocation,
                            'fallback'          => $settings['bestuhlung'] ?? [],
                            'placeholder'       => 'Bestuhlung',
                            'voll'              => true,
                            'class'             => $neuFeld,
                        ])
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <input wire:model.defer="newBookingInline.absprache" type="text" placeholder="Absprache …"
                        wire:keydown.enter="addInlineBooking" class="{{ $neuFeld }}">
                </div>

                <div class="w-[120px] shrink-0 space-y-1">
                    <input wire:model.defer="newBookingInline.pers" type="text" placeholder="Pers."
                        @disabled($vomTag ?? false)
                        class="{{ $neuFeld }} text-center tabular-nums {{ ($vomTag ?? false) ? 'opacity-40' : '' }}">
                    @include('events::partials.auswahl', [
                        'model'   => 'newBookingInline.optionsrang',
                        'label'   => 'Optionsrang',
                        'options' => $bookingRangs,
                        'aktiv'   => $newBookingInline['optionsrang'] ?? '',
                        'leerbar' => false,
                        'voll'    => true,
                        'breite'  => 'w-44',
                    ])
                </div>

                <x-nx-button variant="primary" wire:click="addInlineBooking" class="shrink-0">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                    <span>Hinzufügen</span>
                </x-nx-button>
            </div>

            {{-- Die Schalter gelten fuer die ganze Zeile, nicht fuer die
                 Zeitspur - deshalb stehen sie darunter und nicht darin.
                 In der 140px-Spur brach "Zeiten je Tag" ausserdem um. --}}
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <button type="button" wire:click="$toggle('newBookingInline.taeglich')"
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors
                        {{ ($newBookingInline['taeglich'] ?? false)
                            ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-text)]'
                            : 'border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}"
                    title="Legt diese Zeile auf jedem Tag der Veranstaltung an – mit diesen Zeiten für alle Tage">
                    {{-- Kalender statt Sync-Pfeilen: Hier wird nichts
                         abgeglichen, es geht um die Tage. Gefuellt, wenn
                         der Schalter an ist - gleiches Symbol, klarer
                         Zustand. --}}
                    @if ($newBookingInline['taeglich'] ?? false)
                        @svg('heroicon-s-calendar-days', 'w-3.5 h-3.5')
                    @else
                        @svg('heroicon-o-calendar-days', 'w-3.5 h-3.5')
                    @endif
                    <span>täglich</span>
                </button>

                {{-- Der zweite Schalter loest den frueheren Dialog "Alle
                     Tage uebernehmen" ab. Er ergibt nur zusammen mit
                     "taeglich" Sinn und erscheint deshalb erst dann. --}}
                @if (($newBookingInline['taeglich'] ?? false) && $days->isNotEmpty())
                    <button type="button" wire:click="$toggle('newBookingInline.zeiten_je_tag')"
                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors
                            {{ ($newBookingInline['zeiten_je_tag'] ?? false)
                                ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-text)]'
                                : 'border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] text-[color:var(--nx-muted)] hover:border-[color:var(--nx-accent)]' }}"
                        title="Beginn, Ende und Personenzahl kommen aus dem jeweiligen Tag im Tab Basis statt aus dieser Zeile">
                        @if ($newBookingInline['zeiten_je_tag'] ?? false)
                            @svg('heroicon-s-clock', 'w-3.5 h-3.5')
                        @else
                            @svg('heroicon-o-clock', 'w-3.5 h-3.5')
                        @endif
                        <span>Zeiten je Tag</span>
                    </button>
                @endif
            </div>

            <p class="m-0 mt-2 text-xs text-[color:var(--nx-muted)]">
                Enter im Absprache-Feld oder Knopf zum Hinzufügen.
            </p>
            {{-- Zwei Schalter statt zweier Knoepfe: Was sie zusammen tun,
                 stand nirgends - man musste es ausprobieren. --}}
            <p class="m-0 mt-1 flex items-start gap-1.5 text-xs text-[color:var(--nx-muted)]">
                @svg('heroicon-o-information-circle', 'w-3.5 h-3.5 shrink-0 mt-0.5 text-[color:var(--nx-info)]')
                <span><strong class="font-semibold text-[color:var(--nx-text)]">täglich</strong> legt die Buchung auf jedem Tag der Veranstaltung an – mit den Zeiten aus dieser Zeile für alle. Mit <strong class="font-semibold text-[color:var(--nx-text)]">Zeiten je Tag</strong> kommen Beginn, Ende und Personenzahl stattdessen aus dem jeweiligen Tag im Tab <strong class="font-semibold text-[color:var(--nx-text)]">Basis</strong>.</span>
            </p>
        </div>
    </x-nx-panel>
</div>
