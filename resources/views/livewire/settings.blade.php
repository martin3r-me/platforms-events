<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Einstellungen" icon="heroicon-o-cog-6-tooth" />
    </x-slot>

    @php
        $tabs = [
            'cost_centers'  => ['label' => 'Kostenstellen',  'icon' => 'heroicon-o-currency-euro'],
            'cost_carriers' => ['label' => 'Kostenträger',   'icon' => 'heroicon-o-inbox-stack'],
            'quote_status'  => ['label' => 'Angebots-Status','icon' => 'heroicon-o-document-duplicate'],
            'quote_options' => ['label' => 'Angebots-Optionen','icon' => 'heroicon-o-adjustments-horizontal'],
            'order_status'  => ['label' => 'Bestell-Status', 'icon' => 'heroicon-o-shopping-cart'],
            'event_types'   => ['label' => 'Anlass-Typen',   'icon' => 'heroicon-o-calendar-days'],
            'bestuhlung'    => ['label' => 'Bestuhlung',     'icon' => 'heroicon-o-table-cells'],
            'schedule_desc' => ['label' => 'Ablaufplan-Beschreibungen', 'icon' => 'heroicon-o-list-bullet'],
            'day_types'     => ['label' => 'Tages-Typen',    'icon' => 'heroicon-o-calendar'],
            'beverage_modes'=> ['label' => 'Positions-Modi', 'icon' => 'heroicon-o-beaker'],
            'order_number'  => ['label' => 'Ordernummer',    'icon' => 'heroicon-o-hashtag'],
            'invoicing'     => ['label' => 'Rechnungsstellung', 'icon' => 'heroicon-o-banknotes'],
            'bausteine'     => ['label' => 'Text-Bausteine',    'icon' => 'heroicon-o-puzzle-piece'],
            'mr_fields'     => ['label' => 'Projektstatus', 'icon' => 'heroicon-o-chart-bar-square'],
            'templates'     => ['label' => 'Dokumentvorlagen',  'icon' => 'heroicon-o-document-text'],
        ];
    @endphp

    {{-- Zweite Sidebar mit den Kategorien - dieselbe Form wie die
         Einstellungs-Navigation in PausePlus: gleiche Gruppenueberschrift,
         gleiche Zeilenhoehe, gleicher aktiver Zustand (Flaeche statt Akzent-
         Schrift). Der Wechsel setzt nur $activeTab, die Komponente bleibt
         stehen - sonst waeren nicht gespeicherte Eingaben weg. --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Einstellungen" width="w-fit min-w-[200px] max-w-[280px]" :defaultOpen="true" side="left">
            <div class="flex flex-col gap-4 p-3">
                <div class="flex flex-col gap-1">
                    <span class="px-1 pb-1 text-xs font-medium tracking-wide text-[color:var(--nx-faint)]">Einstellungen</span>
                    @foreach($tabs as $key => $meta)
                        <button wire:click="$set('activeTab', '{{ $key }}')" type="button"
                                class="flex w-full items-center gap-3 rounded-md p-2 text-left text-sm font-medium transition-colors
                                       {{ $activeTab === $key
                                          ? 'bg-[color:var(--nx-active)] font-semibold text-[color:var(--nx-text)]'
                                          : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                            @svg($meta['icon'], 'w-4 h-4 shrink-0 text-[color:var(--nx-muted)]')
                            <span>{{ $meta['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Events', 'route' => 'events.dashboard', 'icon' => 'calendar-days'],
            ['label' => 'Einstellungen'],
            ['label' => $tabs[$activeTab]['label'] ?? 'Einstellungen'],
        ]" />
    </x-slot>

    <x-ui-page-container>

        {{-- Konfiguration der einfachen Listen-Sektionen --}}
        @php
            $simpleLists = [
                'cost_centers'  => ['title' => 'Kostenstellen',   'subtitle' => 'Werden im Event-Basis-Tab und in Rechnungen als Auswahl angezeigt.', 'list' => $costCenters,       'prop' => 'costCenters',          'new' => 'newCostCenter',    'add' => 'addCostCenter',    'remove' => 'removeCostCenter',    'placeholder' => 'z.B. 4200-Hochzeiten'],
                'cost_carriers' => ['title' => 'Kostenträger',    'subtitle' => 'Optional: zusätzliche Auswahl im Event-Basis-Tab.',                  'list' => $costCarriers,      'prop' => 'costCarriers',         'new' => 'newCostCarrier',   'add' => 'addCostCarrier',   'remove' => 'removeCostCarrier',   'placeholder' => 'z.B. Ref-2026'],
                'quote_status'  => ['title' => 'Angebots-Status', 'subtitle' => 'Wird im Quote-Detail als Dropdown angezeigt.',                      'list' => $quoteStatuses,     'prop' => 'quoteStatuses',        'new' => 'newQuoteStatus',   'add' => 'addQuoteStatus',   'remove' => 'removeQuoteStatus',   'placeholder' => 'z.B. Versandt'],
                'order_status'  => ['title' => 'Bestell-Status',  'subtitle' => 'Wird im Bestell-Detail als Dropdown angezeigt.',                   'list' => $orderStatuses,     'prop' => 'orderStatuses',        'new' => 'newOrderStatus',   'add' => 'addOrderStatus',   'remove' => 'removeOrderStatus',   'placeholder' => 'z.B. In Arbeit'],
                'event_types'   => ['title' => 'Anlass-Typen',    'subtitle' => 'Wird im Event-Basis-Tab im Anlass-Feld als Auswahl angezeigt.',     'list' => $eventTypes,        'prop' => 'eventTypes',           'new' => 'newEventType',     'add' => 'addEventType',     'remove' => 'removeEventType',     'placeholder' => 'z.B. Teamevent'],
                'bestuhlung'    => ['title' => 'Bestuhlungs-Arten','subtitle' => 'Wird im Raumbuchungs-Modal als Dropdown angezeigt.',                'list' => $bestuhlungOptions, 'prop' => 'bestuhlungOptions',    'new' => 'newBestuhlung',    'add' => 'addBestuhlung',    'remove' => 'removeBestuhlung',    'placeholder' => 'z.B. Bankett'],
                'schedule_desc' => ['title' => 'Ablaufplan-Beschreibungen','subtitle' => 'Vorschlaege im Beschreibung-Feld des Ablaufplans. Freitext bleibt weiterhin moeglich.', 'list' => $scheduleDescriptions, 'prop' => 'scheduleDescriptions', 'new' => 'newScheduleDescription', 'add' => 'addScheduleDescription', 'remove' => 'removeScheduleDescription', 'placeholder' => 'z.B. Empfang'],
                'day_types'     => ['title' => 'Tages-Typen',     'subtitle' => 'Auswahl im Tag-Modal (Veranstaltungstag, Aufbautag, Abbautag, Rüsttag, …).', 'list' => $dayTypes, 'prop' => 'dayTypes', 'new' => 'newDayType', 'add' => 'addDayType', 'remove' => 'removeDayType', 'placeholder' => 'z.B. Probentag'],
            ];
        @endphp

        @foreach($simpleLists as $key => $cfg)
            @if($activeTab === $key)
                <div class="pt-6 space-y-4">
                    <x-nx-panel title="{{ $cfg['title'] }}" subtitle="{{ $cfg['subtitle'] }}">
                        <div class="p-4 border-b border-[color:var(--nx-line)] flex items-center gap-2">
                            <input wire:model="{{ $cfg['new'] }}" wire:keydown.enter.prevent="{{ $cfg['add'] }}" type="text"
                                   placeholder="{{ $cfg['placeholder'] }}"
                                   class="flex-1 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                            <x-nx-button variant="primary" wire:click="{{ $cfg['add'] }}">
                                @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Hinzufügen
                            </x-nx-button>
                        </div>
                        @if(empty($cfg['list']))
                            <div class="p-8 text-xs text-[color:var(--nx-muted)] text-center">
                                Noch keine Einträge.
                            </div>
                        @else
                            <ul class="divide-y divide-[color:var(--nx-line)]">
                                @php $lastIdx = count($cfg['list']) - 1; @endphp
                                @foreach($cfg['list'] as $i => $item)
                                    <li class="p-3 flex items-center justify-between gap-2">
                                        <span class="text-xs text-[color:var(--nx-text)] flex-1">{{ $item }}</span>
                                        <div class="flex items-center gap-0.5">
                                            <button wire:click="moveSimpleItem('{{ $cfg['prop'] }}', {{ $i }}, -1)"
                                                    @disabled($i === 0)
                                                    title="Nach oben"
                                                    class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] p-1 disabled:opacity-30 disabled:cursor-not-allowed">
                                                @svg('heroicon-o-chevron-up', 'w-3.5 h-3.5')
                                            </button>
                                            <button wire:click="moveSimpleItem('{{ $cfg['prop'] }}', {{ $i }}, 1)"
                                                    @disabled($i === $lastIdx)
                                                    title="Nach unten"
                                                    class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] p-1 disabled:opacity-30 disabled:cursor-not-allowed">
                                                @svg('heroicon-o-chevron-down', 'w-3.5 h-3.5')
                                            </button>
                                            <button x-on:click="await $confirm(`Eintrag entfernen?`) && $wire.{{ $cfg['remove'] }}({{ $i }})"
                                                    title="Entfernen"
                                                    class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] p-1 ml-1">
                                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                            </button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-nx-panel>
                </div>
            @endif
        @endforeach

        {{-- ===== Positions-Modi (mit Preis-Anzeige-Flags) ===== --}}
        @if($activeTab === 'beverage_modes')
            <div class="pt-6 space-y-4">
                <x-nx-panel title="Positions-Modi"
                            subtitle="Auswahl am Vorgang/an Positionen. Pro Modus festlegen, ob Einzel- und/oder Gesamtpreis im Angebot ausgeblendet werden und ob die Position in die Summe zählt. „Nicht in Summe“ passt z. B. für Getränke nach Verbrauch: der Einzelpreis steht da, abgerechnet wird später. Sind Einzel- und Gesamtpreis beide ausgeblendet, zählt die Position nie in die Summe.">
                    <div class="p-4 border-b border-[color:var(--nx-line)] flex items-center gap-2">
                        <input wire:model="newBeverageMode" wire:keydown.enter.prevent="addBeverageMode" type="text"
                               placeholder="z.B. Open Bar"
                               class="flex-1 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        <x-nx-button variant="primary" wire:click="addBeverageMode">
                            @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Hinzufügen
                        </x-nx-button>
                    </div>
                    @if(empty($beverageModes))
                        <div class="p-8 text-xs text-[color:var(--nx-muted)] text-center">
                            Noch keine Einträge.
                        </div>
                    @else
                        <ul class="divide-y divide-[color:var(--nx-line)]">
                            @php $lastIdx = count($beverageModes) - 1; @endphp
                            @foreach($beverageModes as $i => $mode)
                                @php
                                    $hideUnit  = (bool) ($mode['hide_unit_price']  ?? false);
                                    $hideTotal = (bool) ($mode['hide_total_price'] ?? false);
                                    $beideAus  = $hideUnit && $hideTotal;
                                    $excludes  = $beideAus || (bool) ($mode['exclude_from_totals'] ?? false);
                                @endphp
                                <li class="p-3 flex items-center gap-3 flex-wrap" wire:key="bev-mode-{{ $i }}">
                                    <span class="text-xs font-semibold text-[color:var(--nx-text)] flex-1 min-w-[140px]">{{ $mode['name'] }}</span>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button"
                                                wire:click="toggleBeverageModeFlag({{ $i }}, 'hide_unit_price')"
                                                title="Einzelpreis im Angebot ausblenden"
                                                class="flex items-center gap-1.5 px-2 py-1 rounded-md border text-xs font-semibold cursor-pointer
                                                       {{ $hideUnit ? 'bg-[rgba(232,89,12,.12)] border-[rgba(232,89,12,0.30)] text-[color:var(--nx-warning)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}">
                                            <span class="w-3 h-3 rounded-full flex items-center justify-center text-[color:var(--nx-on-accent)] text-xs
                                                         {{ $hideUnit ? 'bg-[color:var(--nx-warning)]' : 'bg-[color:var(--nx-line)]' }}">
                                                @if($hideUnit) ✓ @endif
                                            </span>
                                            Einzelpreis aus
                                        </button>
                                        <button type="button"
                                                wire:click="toggleBeverageModeFlag({{ $i }}, 'hide_total_price')"
                                                title="Gesamtpreis im Angebot ausblenden"
                                                class="flex items-center gap-1.5 px-2 py-1 rounded-md border text-xs font-semibold cursor-pointer
                                                       {{ $hideTotal ? 'bg-[rgba(232,89,12,.12)] border-[rgba(232,89,12,0.30)] text-[color:var(--nx-warning)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}">
                                            <span class="w-3 h-3 rounded-full flex items-center justify-center text-[color:var(--nx-on-accent)] text-xs
                                                         {{ $hideTotal ? 'bg-[color:var(--nx-warning)]' : 'bg-[color:var(--nx-line)]' }}">
                                                @if($hideTotal) ✓ @endif
                                            </span>
                                            Gesamtpreis aus
                                        </button>
                                        <button type="button"
                                                @if(!$beideAus) wire:click="toggleBeverageModeFlag({{ $i }}, 'exclude_from_totals')" @else disabled @endif
                                                title="{{ $beideAus ? 'Ohne Einzel- und Gesamtpreis zählt die Position nie in die Summe.' : 'Position zählt nicht in die Angebots-Summe' }}"
                                                class="flex items-center gap-1.5 px-2 py-1 rounded-md border text-xs font-semibold {{ $beideAus ? 'cursor-not-allowed opacity-70' : 'cursor-pointer' }}
                                                       {{ $excludes ? 'bg-[rgba(224,49,49,.12)] border-[rgba(224,49,49,.3)] text-[color:var(--nx-danger)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}">
                                            <span class="w-3 h-3 rounded-full flex items-center justify-center text-[color:var(--nx-on-accent)] text-xs
                                                         {{ $excludes ? 'bg-[color:var(--nx-danger)]' : 'bg-[color:var(--nx-line)]' }}">
                                                @if($excludes) ✓ @endif
                                            </span>
                                            Nicht in Summe
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-0.5">
                                        <button wire:click="moveSimpleItem('beverageModes', {{ $i }}, -1)"
                                                @disabled($i === 0)
                                                title="Nach oben"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] p-1 disabled:opacity-30 disabled:cursor-not-allowed">
                                            @svg('heroicon-o-chevron-up', 'w-3.5 h-3.5')
                                        </button>
                                        <button wire:click="moveSimpleItem('beverageModes', {{ $i }}, 1)"
                                                @disabled($i === $lastIdx)
                                                title="Nach unten"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] p-1 disabled:opacity-30 disabled:cursor-not-allowed">
                                            @svg('heroicon-o-chevron-down', 'w-3.5 h-3.5')
                                        </button>
                                        <button x-on:click="await $confirm(`Eintrag entfernen?`) && $wire.removeBeverageMode({{ $i }})"
                                                title="Entfernen"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] p-1 ml-1">
                                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-nx-panel>
            </div>
        @endif

        @if($activeTab === 'quote_options')
            <div class="pt-6 space-y-4">
                <x-nx-panel title="Angebots-Optionen" subtitle="Team-weite Standardwerte fuer neue und bestehende Angebote. Projektleiter koennen am einzelnen Angebot davon abweichen.">
                    <div class="p-4 space-y-4">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" wire:model.live="attachFloorPlansDefault"
                                   class="mt-0.5 h-4 w-4 rounded border-[color:var(--nx-line)] text-[color:var(--nx-accent)] focus:ring-[color:var(--nx-accent)]">
                            <span class="flex-1">
                                <span class="block text-xs font-semibold text-[color:var(--nx-text)]">Raumgrundrisse standardmaessig ans Angebot anhaengen</span>
                                <span class="block mt-0.5 text-sm text-[color:var(--nx-muted)]">
                                    Wenn aktiviert, werden bei neuen Angeboten die Grundrisse der gebuchten Raeume automatisch in das Angebots-PDF und in den oeffentlichen Einsichtslink aufgenommen. Der Projektleiter kann das pro Angebot ein- oder ausschalten.
                                </span>
                            </span>
                        </label>

                        <div class="flex items-start gap-3 border-t border-[color:var(--nx-line)] pt-4">
                            <div class="flex-1">
                                <label for="quote-validity-days" class="block text-xs font-semibold text-[color:var(--nx-text)]">Standard-Gültigkeitsdauer für Angebote (Tage)</label>
                                <p class="mt-0.5 text-sm text-[color:var(--nx-muted)]">
                                    Wird bei jedem neu erstellten Angebot automatisch in „gültig bis …" eingetragen (Erstellungsdatum + N Tage). Der Projektleiter kann den Wert am einzelnen Angebot weiterhin überschreiben.
                                </p>
                            </div>
                            <input id="quote-validity-days"
                                   type="number" min="1" max="3650"
                                   wire:model.live.debounce.500ms="quoteDefaultValidityDays"
                                   class="w-24 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono text-right focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        </div>
                    </div>
                </x-nx-panel>

                {{-- ===== Angebots-Design ===== --}}
                @php
                    $designs = \Platform\Events\Services\AngebotsDesign::DESIGNS;
                    $designIn = 'w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]';
                    $bildPlaetze = [
                        'titel'        => ['label' => 'Titelbild', 'hinweis' => 'Querformat, füllt die ganze Titelseite', 'prop' => 'designTitel', 'format' => 'aspect-[297/210] w-40'],
                        'spalte'       => ['label' => 'Bild der linken Spalte', 'hinweis' => 'Hochformat, gilt für alle Bereiche ohne eigenes Bild', 'prop' => 'designSpalte', 'format' => 'aspect-[86/210] w-16'],
                        'logo'         => ['label' => 'Logo', 'hinweis' => 'PNG mit transparentem Hintergrund, steht oben rechts auf dem Titel', 'prop' => 'designLogo', 'format' => 'h-16 w-32'],
                        'unterschrift' => ['label' => 'Unterschrift', 'hinweis' => 'PNG mit transparentem Hintergrund', 'prop' => 'designUnterschrift', 'format' => 'h-16 w-32'],
                    ];
                @endphp
                <x-nx-panel title="Angebots-Design"
                            subtitle="Bestimmt das Aussehen des Angebots-PDF. Inhalt, Preise und Summen sind in jedem Design dieselben.">
                    <div class="p-4 space-y-4">
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($designs as $key => $d)
                                <label class="flex cursor-pointer items-start gap-3 rounded-[6px] border px-3 py-2.5
                                              {{ $quoteDesign === $key ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-bg)]' : 'border-[color:var(--nx-line)]' }}">
                                    <input type="radio" wire:model.live="quoteDesign" value="{{ $key }}"
                                           class="mt-0.5 h-4 w-4 border-[color:var(--nx-line)] text-[color:var(--nx-accent)] focus:ring-[color:var(--nx-accent)]">
                                    <span class="flex-1">
                                        <span class="block text-xs font-semibold text-[color:var(--nx-text)]">{{ $d['label'] }}</span>
                                        <span class="mt-0.5 block text-xs text-[color:var(--nx-muted)]">{{ $d['beschreibung'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('design')
                            <p class="m-0 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p>
                        @enderror

                        @if(($designs[$quoteDesign]['dateien'] ?? false) && $designDateien)
                            <div class="grid gap-x-6 gap-y-4 border-t border-[color:var(--nx-line)] pt-4 sm:grid-cols-2">
                                @foreach($bildPlaetze as $feld => $platz)
                                    @php $datei = $designDateien[$feld]; @endphp
                                    <div class="flex items-start gap-3">
                                        <div class="{{ $platz['format'] }} shrink-0 overflow-hidden rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] flex items-center justify-center">
                                            @if($datei && $datei['vorschau'])
                                                <img src="{{ $datei['vorschau'] }}" alt="" class="max-h-full max-w-full object-contain">
                                            @else
                                                @svg('heroicon-o-photo', 'w-5 h-5 text-[color:var(--nx-faint)]')
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $platz['label'] }}</div>
                                            <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">{{ $platz['hinweis'] }}</div>
                                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-xs font-semibold text-[color:var(--nx-text)]">
                                                    @svg('heroicon-o-arrow-up-tray', 'w-3.5 h-3.5')
                                                    <span wire:loading.remove wire:target="{{ $platz['prop'] }}">{{ $datei ? 'Ersetzen' : 'Hochladen' }}</span>
                                                    <span wire:loading wire:target="{{ $platz['prop'] }}">Lädt …</span>
                                                    <input type="file" class="hidden" accept="image/jpeg,image/png" wire:model="{{ $platz['prop'] }}">
                                                </label>
                                                @if($datei)
                                                    <x-nx-button type="button" variant="danger" wire:click="removeDesignDatei('{{ $feld }}')">Entfernen</x-nx-button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Eigenes Spaltenbild je Bereich --}}
                            <div class="border-t border-[color:var(--nx-line)] pt-4">
                                <div class="text-xs font-semibold text-[color:var(--nx-text)]">Eigenes Bild je Bereich</div>
                                <p class="mt-0.5 mb-0 text-xs text-[color:var(--nx-muted)]">
                                    Der Name muss dem Bereich im Angebot entsprechen, z. B. „Speisen“, „Getränke“ oder „Personal“. Bereiche ohne eigenes Bild zeigen das Bild der linken Spalte.
                                </p>
                                @if(!empty($designDateien['bereiche']))
                                    <div class="mt-3 flex flex-wrap gap-3">
                                        @foreach($designDateien['bereiche'] as $i => $b)
                                            <div class="flex items-center gap-2 rounded-[6px] border border-[color:var(--nx-line)] py-1.5 pl-1.5 pr-2.5">
                                                <div class="aspect-[86/210] w-8 overflow-hidden rounded-[4px] bg-[color:var(--nx-bg)]">
                                                    @if($b['vorschau'])<img src="{{ $b['vorschau'] }}" alt="" class="h-full w-full object-cover">@endif
                                                </div>
                                                <span class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $b['name'] }}</span>
                                                <button type="button" wire:click="removeDesignBereich({{ $i }})" title="Entfernen"
                                                        class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)]">
                                                    @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <input type="text" wire:model="designBereichName" placeholder="Bereich, z. B. Getränke" class="{{ $designIn }} !w-56">
                                    <input type="file" accept="image/jpeg,image/png" wire:model="designBereichBild" class="text-xs text-[color:var(--nx-muted)]">
                                    <x-nx-button type="button" variant="primary" wire:click="addDesignBereich" wire:loading.attr="disabled" wire:target="designBereichBild">Hinzufügen</x-nx-button>
                                </div>
                            </div>

                            {{-- Unterzeichner und Schrift --}}
                            <div class="grid gap-x-6 gap-y-4 border-t border-[color:var(--nx-line)] pt-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[color:var(--nx-text)]">Unterzeichner</label>
                                    <input type="text" wire:model.blur="designUnterzeichner" placeholder="Name unter der Unterschrift" class="{{ $designIn }}">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-[color:var(--nx-text)]">Funktion</label>
                                    <input type="text" wire:model.blur="designFunktion" placeholder="z. B. Geschäftsführer" class="{{ $designIn }}">
                                </div>
                                @foreach(['schrift' => ['Schrift', 'designSchrift'], 'schrift_fett' => ['Schrift fett', 'designSchriftFett']] as $feld => [$label, $prop])
                                    <div>
                                        <div class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $label }}</div>
                                        <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                                            {{ $designDateien[$feld] ? 'Eigene Schrift hinterlegt.' : ($feld === 'schrift' ? 'Ohne eigene Schrift wird Helvetica verwendet.' : 'Für Überschriften und Summen. Ohne Angabe gilt die normale Schrift.') }}
                                        </div>
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-xs font-semibold text-[color:var(--nx-text)]">
                                                @svg('heroicon-o-arrow-up-tray', 'w-3.5 h-3.5')
                                                <span wire:loading.remove wire:target="{{ $prop }}">{{ $designDateien[$feld] ? 'Ersetzen' : 'TTF hochladen' }}</span>
                                                <span wire:loading wire:target="{{ $prop }}">Lädt …</span>
                                                <input type="file" class="hidden" accept=".ttf" wire:model="{{ $prop }}">
                                            </label>
                                            @if($designDateien[$feld])
                                                <x-nx-button type="button" variant="danger" wire:click="removeDesignDatei('{{ $feld }}')">Entfernen</x-nx-button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-nx-panel>

                {{-- ===== Erstinfo-Mail (Lastenheft 2.3.2) ===== --}}
                <x-nx-panel title="Erstinfo-Versand"
                            subtitle="Automatische Info-Mail nach jeder neu angelegten Veranstaltung — basierend auf einer Dokumentvorlage. Voraussetzung: ein Email-Channel (z.B. Postmark) ist im CRM-Modul eingerichtet.">
                    <div class="p-4 space-y-4">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" wire:model.live="initialInfoEnabled"
                                   class="mt-0.5 h-4 w-4 rounded border-[color:var(--nx-line)] text-[color:var(--nx-accent)] focus:ring-[color:var(--nx-accent)]">
                            <span class="flex-1">
                                <span class="block text-xs font-semibold text-[color:var(--nx-text)]">Automatischer Erstinfo-Versand aktivieren</span>
                                <span class="block mt-0.5 text-sm text-[color:var(--nx-muted)]">
                                    Wenn aktiv, schlägt das Erstkontakt-Formular vor, die Erstinfo direkt nach Anlage zu versenden. Pro Veranstaltung kann das übersteuert werden.
                                </span>
                            </span>
                        </label>

                        <div class="grid grid-cols-2 gap-3 border-t border-[color:var(--nx-line)] pt-4">
                            <div>
                                <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Dokumentvorlage</label>
                                <select wire:model.live="initialInfoTemplateId"
                                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                    <option value="">— keine Vorlage gewählt —</option>
                                    @foreach($templates as $tpl)
                                        <option value="{{ $tpl->id }}">{{ $tpl->label }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-[color:var(--nx-muted)]">
                                    Vorlagen werden im Tab „Dokumentvorlagen" gepflegt. Platzhalter wie <code class="bg-[color:var(--nx-bg)] px-1 rounded">{EVENT_NAME}</code> werden beim Versand ersetzt.
                                </p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Versand-Channel (E-Mail)</label>
                                <select wire:model.live="initialInfoCommsChannelId"
                                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                    <option value="">— ersten verfügbaren nehmen —</option>
                                    @foreach($commsChannels as $ch)
                                        <option value="{{ $ch->id }}">{{ $ch->name }} ({{ $ch->provider }})</option>
                                    @endforeach
                                </select>
                                @if($commsChannels->isEmpty())
                                    <p class="mt-1 text-xs text-[color:var(--nx-warning)]">Kein Email-Channel im CRM gefunden. Bitte zuerst im CRM-Modul einen Postmark-Channel anlegen.</p>
                                @else
                                    <p class="mt-1 text-xs text-[color:var(--nx-muted)]">Über diesen Channel wird der echte Mail-Versand abgewickelt.</p>
                                @endif
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Betreff-Vorlage</label>
                            <input wire:model.live.debounce.500ms="initialInfoSubject" type="text"
                                   placeholder="{{ \Platform\Events\Services\SettingsService::INITIAL_INFO_DEFAULT_SUBJECT }}"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                            <p class="mt-1 text-xs text-[color:var(--nx-muted)]">
                                Platzhalter wie <code class="bg-[color:var(--nx-bg)] px-1 rounded">{EVENT_NAME}</code>, <code class="bg-[color:var(--nx-bg)] px-1 rounded">{EVENT_NUMBER}</code>, <code class="bg-[color:var(--nx-bg)] px-1 rounded">{CUSTOMER_COMPANY}</code> werden ersetzt.
                            </p>
                        </div>
                    </div>
                </x-nx-panel>
            </div>
        @endif

        @if($activeTab === 'invoicing')
            <div class="pt-6 space-y-4">
                <x-nx-panel title="Rechnungsstellung über easybill"
                            subtitle="Rechnungen werden über easybill gestellt: Belegnummer, PDF, Versand und Zahlungen kommen von dort. Voraussetzung: eine easybill-Verbindung im Integrations-Modul, eigene oder für das Team freigegebene.">
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Verhalten beim Übergeben</label>
                            <select wire:model.live="easybillMode"
                                    class="w-full max-w-xs border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                <option value="draft">Entwurf anlegen (ohne Rechnungsnummer)</option>
                                <option value="complete">Direkt abschließen (Nummer + finales PDF)</option>
                            </select>
                            <p class="mt-1 text-xs text-[color:var(--nx-muted)]">
                                „Entwurf" legt den Beleg in easybill an, ohne ihn festzuschreiben (keine Rechnungsnummer). „Abschließen" vergibt die rechtssichere Nummer und erzeugt das finale PDF.
                            </p>
                        </div>

                        <div class="border-t border-[color:var(--nx-line)] pt-4">
                            <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Schlussrechnung und Teilrechnungen</label>
                            <select wire:model.live="schlussrechnungAbzug" class="w-full max-w-md border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                <option value="positions">Teilrechnungen als Abzugspositionen auf der Schlussrechnung</option>
                                <option value="none">Kein automatischer Abzug</option>
                            </select>
                            <p class="mt-1 text-xs text-[color:var(--nx-muted)]">
                                Mit Abzug bekommt eine neue Schlussrechnung je abgeschlossener Teilrechnung eine negative Position (netto je Steuersatz), sodass nur der Rest berechnet wird. Ohne Abzug steht die Schlussrechnung über den vollen Betrag und der Abzug wird von Hand eingetragen.
                            </p>
                        </div>

                        <div class="border-t border-[color:var(--nx-line)] pt-4">
                            <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Gutschriften</label>
                            <select wire:model.live="gutschriftModus" class="w-full max-w-md border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                <option value="related">Nur mit Bezug auf eine abgeschlossene Rechnung</option>
                                <option value="free">Auch frei anlegbar (ohne Bezug)</option>
                            </select>
                            <p class="mt-1 text-xs text-[color:var(--nx-muted)]">
                                Mit Bezug entsteht die Gutschrift über den Knopf „Gutschrift" an einer abgeschlossenen Rechnung und übernimmt deren Positionen (kürzbar für eine Teilgutschrift). „Frei" bietet sie zusätzlich unter „Neue Rechnung" an.
                            </p>
                        </div>

                    </div>
                </x-nx-panel>
            </div>
        @endif

        @if($activeTab === 'order_number')
            <div class="pt-6 space-y-4">
                <x-nx-panel title="Ordernummer-Schema" subtitle="Wird im Event-Basis-Tab in der Kachel „Zuständigkeit“ angezeigt und kann per Klick in die Zwischenablage kopiert werden.">
                    <div class="p-4 space-y-3">
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Schema</label>
                            <input wire:model="orderNumberSchema" wire:keydown.enter.prevent="saveOrderNumberSchema" type="text"
                                   placeholder="{{ \Platform\Events\Services\OrderNumberBuilder::DEFAULT_SCHEMA }}"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        </div>
                        <div class="flex items-center gap-2">
                            <x-nx-button variant="primary" wire:click="saveOrderNumberSchema">
                                @svg('heroicon-o-check', 'w-3.5 h-3.5 inline') Speichern
                            </x-nx-button>
                            <x-nx-button variant="secondary" wire:click="resetOrderNumberSchema">
                                Zurück auf Default
                            </x-nx-button>
                        </div>
                        <div class="pt-2 border-t border-[color:var(--nx-line)]">
                            <div class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] mb-2">Verfügbare Platzhalter</div>
                            <ul class="space-y-1">
                                @foreach(\Platform\Events\Services\OrderNumberBuilder::PLACEHOLDERS as $ph => $desc)
                                    <li class="flex items-start gap-2 text-sm">
                                        <code class="font-mono font-semibold text-[color:var(--nx-accent)] bg-[color:var(--nx-hover)] px-1.5 py-0.5 rounded whitespace-nowrap">{{ $ph }}</code>
                                        <span class="text-[color:var(--nx-muted)]">{{ $desc }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="mt-3 text-xs text-[color:var(--nx-muted)]">
                                Beispiel: <code class="font-mono">{{ \Platform\Events\Services\OrderNumberBuilder::DEFAULT_SCHEMA }}</code>
                                → <code class="font-mono font-semibold text-[color:var(--nx-text)]">CW-1500-VA#2026-044</code>
                            </div>
                        </div>
                    </div>
                </x-nx-panel>
            </div>
        @endif

        @if($activeTab === 'bausteine')
            <div class="pt-6 space-y-4">
                <x-nx-panel title="Text-Bausteine" subtitle="Wiederverwendbare Positions-Bausteine mit Farbkennung (z.B. Headline, Trenntext). Einsatz im Quote/Order-Editor spaeter.">
                    <div class="p-4 border-b border-[color:var(--nx-line)] grid grid-cols-[1fr_120px_120px_auto] gap-2 items-end">
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Name</label>
                            <input wire:model="newBaustein.name" type="text" placeholder="z.B. Headline"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Hintergrund</label>
                            <input wire:model="newBaustein.bg" type="color" class="w-full h-[34px] border border-[color:var(--nx-line-strong)] rounded-[6px] cursor-pointer">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Text</label>
                            <input wire:model="newBaustein.text" type="color" class="w-full h-[34px] border border-[color:var(--nx-line-strong)] rounded-[6px] cursor-pointer">
                        </div>
                        <x-nx-button variant="primary" wire:click="addBaustein">
                            @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Hinzufügen
                        </x-nx-button>
                    </div>
                    @if(empty($bausteine))
                        <div class="p-8 text-xs text-[color:var(--nx-muted)] text-center">Noch keine Bausteine.</div>
                    @else
                        <ul class="divide-y divide-[color:var(--nx-line)]">
                            @foreach($bausteine as $i => $b)
                                @php $showInQuote = (bool) ($b['show_in_quote'] ?? true); @endphp
                                <li class="p-3 flex items-center justify-between gap-3 flex-wrap">
                                    <span class="text-sm font-bold px-3 py-1 rounded-md" style="background: {{ $b['bg'] }}; color: {{ $b['text'] }}">{{ $b['name'] }}</span>
                                    <div class="flex items-center gap-2 text-xs font-mono text-[color:var(--nx-muted)]">
                                        <button type="button"
                                                wire:click="toggleBausteinShowInQuote({{ $i }})"
                                                title="{{ $showInQuote ? 'Wird im Angebots-PDF und in der Public-Ansicht ausgegeben — klicken zum Ausblenden' : 'Wird im Angebots-PDF und in der Public-Ansicht NICHT ausgegeben — klicken zum Einblenden' }}"
                                                class="flex items-center gap-1.5 px-2 py-1 rounded-md border text-xs font-sans font-semibold cursor-pointer transition
                                                       {{ $showInQuote
                                                           ? 'bg-[rgba(47,158,68,.12)] border-[rgba(47,158,68,.3)] text-[color:var(--nx-success)] hover:bg-[color:var(--nx-hover)]'
                                                           : 'bg-[color:var(--nx-bg)] border-[color:var(--nx-line-strong)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-line)]' }}">
                                            @if($showInQuote)
                                                @svg('heroicon-o-eye', 'w-3 h-3')
                                                Im Angebot
                                            @else
                                                @svg('heroicon-o-eye-slash', 'w-3 h-3')
                                                Intern
                                            @endif
                                        </button>
                                        <span>{{ $b['bg'] }}</span>
                                        <span>{{ $b['text'] }}</span>
                                        <button x-on:click="await $confirm(`Baustein entfernen?`) && $wire.removeBaustein({{ $i }})"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] p-1">
                                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-nx-panel>
            </div>
        @endif

        {{-- ===== Projektstatus-Felder (frueher Management Report) ===== --}}
        @if($activeTab === 'mr_fields')
            <div class="pt-4 space-y-4 max-w-[960px]">
                <x-nx-panel>
                    <div class="p-4 flex items-center justify-between border-b border-[color:var(--nx-line)] flex-wrap gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[color:var(--nx-text)]">Projektstatus — Felder</h3>
                            <p class="text-xs text-[color:var(--nx-muted)]">Felder, die im Event-Details-Tab als Status-Cockpit erscheinen. Mit einer Quelle ergibt sich der Status automatisch aus dem Event.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-nx-button variant="secondary" title="Gibt Feldern ohne Quelle eine, wenn ihr Name darauf hinweist (z. B. Abschlussrechnung)"
                                x-on:click="await $confirm(`Feldern ohne Quelle eine passende Quelle vorschlagen? Bereits gesetzte Quellen bleiben unverändert; der Status dieser Felder kommt danach automatisch aus dem Event.`) && $wire.suggestMrSources()">
                                @svg('heroicon-o-bolt', 'w-3.5 h-3.5 inline') Quellen vorschlagen
                            </x-nx-button>
                            <x-nx-button variant="secondary" x-on:click="await $confirm(`Alle Felder löschen und Standardwerte neu laden?`) && $wire.resetMrDefaults()">
                                Defaults wiederherstellen
                            </x-nx-button>
                            <x-nx-button variant="primary" wire:click="openMrModal">
                                @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Neues Feld
                            </x-nx-button>
                        </div>
                    </div>

                    @if(session('mrSourcesSuggested'))
                        <div class="border-b border-[color:var(--nx-line)] bg-[rgba(47,158,68,.08)] px-4 py-2.5 text-xs text-[color:var(--nx-success)]">{{ session('mrSourcesSuggested') }}</div>
                    @endif

                    <div class="p-4 space-y-4">
                        @if($mrFields->isEmpty())
                            <p class="text-xs text-[color:var(--nx-muted)] text-center py-6">
                                Noch keine Felder konfiguriert. Lege eines mit „Neues Feld" an oder nutze „Defaults wiederherstellen".
                            </p>
                        @else
                            @php $groups = $mrFields->groupBy('group_label'); @endphp
                            @foreach($groups as $groupLabel => $fields)
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] mb-2">{{ $groupLabel }}</p>
                                    <div class="space-y-1">
                                        @foreach($fields as $f)
                                            @php $colorMap = ['red' => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)] border-[rgba(224,49,49,.3)]', 'yellow' => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)] border-[rgba(232,89,12,0.30)]', 'green' => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)] border-[rgba(47,158,68,.3)]', 'gray' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)] border-[color:var(--nx-line)]']; @endphp
                                            <div class="flex items-center gap-2 px-3 py-2 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md {{ $f->is_active ? '' : 'opacity-60' }}">
                                                <div class="flex flex-col gap-0.5 flex-shrink-0">
                                                    <button wire:click="moveMrUp({{ $f->id }})" class="w-4 h-4 text-xs text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] border border-[color:var(--nx-line)] rounded" title="Hoch">▲</button>
                                                    <button wire:click="moveMrDown({{ $f->id }})" class="w-4 h-4 text-xs text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] border border-[color:var(--nx-line)] rounded" title="Runter">▼</button>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-semibold text-[color:var(--nx-text)] m-0">{{ $f->label }}</p>
                                                    @if($f->source)
                                                        {{-- Automatisch: die Optionen von Hand gelten fuer dieses Feld nicht --}}
                                                        <div class="mt-1 flex items-center gap-1.5 text-xs text-[color:var(--nx-muted)]">
                                                            @svg('heroicon-o-bolt', 'w-3 h-3 text-[color:var(--nx-accent)]')
                                                            <span>automatisch aus <span class="font-semibold text-[color:var(--nx-text)]">{{ \Platform\Events\Services\ProjektStatus::bezeichnung($f->source) ?? $f->source }}</span></span>
                                                        </div>
                                                    @endif
                                                    <div class="flex flex-wrap gap-1 mt-1 {{ $f->source ? 'hidden' : '' }}">
                                                        @foreach($f->options ?? [] as $opt)
                                                            @php $lbl = is_array($opt) ? ($opt['label'] ?? '') : $opt; $clr = is_array($opt) ? ($opt['color'] ?? 'gray') : 'gray'; @endphp
                                                            <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full border {{ $colorMap[$clr] ?? $colorMap['gray'] }}">{{ $lbl }}</span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <button wire:click="toggleMrActive({{ $f->id }})"
                                                        class="flex-shrink-0 w-8 h-4 rounded-full relative transition {{ $f->is_active ? 'bg-[color:var(--nx-success)]' : 'bg-[color:var(--nx-line)]' }}">
                                                    <span class="absolute top-0.5 w-3 h-3 rounded-full bg-[color:var(--nx-surface)] transition-all {{ $f->is_active ? 'left-4' : 'left-0.5' }}"></span>
                                                </button>
                                                <button wire:click="openMrModal({{ $f->id }})"
                                                        class="w-7 h-7 flex items-center justify-center border border-[color:var(--nx-line)] rounded hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)]" title="Bearbeiten">
                                                    @svg('heroicon-o-pencil', 'w-3 h-3')
                                                </button>
                                                <button x-on:click="await $confirm(`Feld löschen?`) && $wire.deleteMrField({{ $f->id }})"
                                                        class="w-7 h-7 flex items-center justify-center border border-[rgba(224,49,49,.3)] bg-[rgba(224,49,49,.12)] rounded hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)]" title="Löschen">
                                                    @svg('heroicon-o-trash', 'w-3 h-3')
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </x-nx-panel>
            </div>

            <x-nx-modal wire:model="mrModal" size="md" :hideFooter="true">
                <x-slot name="header">{{ $mrEditingId ? 'Feld bearbeiten' : 'Neues Feld' }}</x-slot>
                <form wire:submit.prevent="saveMrField" class="space-y-3">
                    <div>
                        <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Gruppe</label>
                        <input wire:model="mrForm.group_label" type="text" placeholder="z.B. Logistik & Personal"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Feldname</label>
                        <input wire:model="mrForm.label" type="text" placeholder="z.B. Küchenpersonal"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                    </div>
                    {{-- Quelle: mit Quelle kommt der Status automatisch aus dem Event --}}
                    <div>
                        <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Status</label>
                        <select wire:model.live="mrForm.source"
                                class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                            <option value="">Von Hand wählen (Optionen unten)</option>
                            @foreach(\Platform\Events\Services\ProjektStatus::quellen() as $key => $name)
                                <option value="{{ $key }}">Automatisch · {{ $name }}</option>
                            @endforeach
                        </select>
                        @if(($mrForm['source'] ?? '') === 'bestellung')
                            <input wire:model="mrForm.source_typ" type="text" placeholder="Vorgangs-Typ, z. B. Personal, Speisen, Getränke – leer = alle Bestellungen"
                                   class="mt-2 w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                        @endif
                        @if(($mrForm['source'] ?? '') !== '')
                            <p class="mt-1.5 text-xs text-[color:var(--nx-muted)]">
                                Der Status ergibt sich aus dem Event und ist dort nicht wählbar:
                                {{ match(true) {
                                    ($mrForm['source'] ?? '') === 'bestellung' => 'kein Vorgang · offen · bestellt · geliefert · storniert',
                                    str_starts_with((string) ($mrForm['source'] ?? ''), 'rechnung:') => 'noch nicht erstellt · Entwurf · gestellt · überfällig · bezahlt',
                                    ($mrForm['source'] ?? '') === 'angebot' => 'kein Angebot · Entwurf · versendet · angenommen · abgelehnt',
                                    ($mrForm['source'] ?? '') === 'ablauf' => 'fehlt · vorhanden',
                                    default => 'keine Packliste · offen · in Arbeit · verladen',
                                } }}.
                            </p>
                        @endif
                    </div>
                    <div class="{{ ($mrForm['source'] ?? '') !== '' ? 'hidden' : '' }}">
                        <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Optionen</label>
                        @php
                            // Farbwerte statt Klassen: Die Punkte sind Inhalt, keine
                            // Chrome-Farbe - und "Grau" muss grau bleiben, nicht
                            // schwarz wie der Akzent.
                            $colorPalette = [
                                'red'    => ['farbe' => 'var(--nx-danger)',     'label' => 'Rot'],
                                'yellow' => ['farbe' => 'var(--nx-warning)',    'label' => 'Gelb'],
                                'green'  => ['farbe' => 'var(--nx-success)',    'label' => 'Grün'],
                                'gray'   => ['farbe' => 'var(--nx-tone-slate)', 'label' => 'Grau'],
                            ];
                            $optsCount = count($mrForm['options'] ?? []);
                        @endphp
                        <div class="space-y-1.5 border border-[color:var(--nx-line)] rounded-md p-2 bg-[color:var(--nx-hover)]">
                            @forelse($mrForm['options'] ?? [] as $i => $opt)
                                <div class="flex items-center gap-2" wire:key="mr-opt-{{ $i }}">
                                    <div class="flex items-center gap-1 flex-shrink-0">
                                        @foreach($colorPalette as $colorKey => $meta)
                                            <button type="button" wire:click="setMrOptionColor({{ $i }}, '{{ $colorKey }}')"
                                                    title="{{ $meta['label'] }}"
                                                    style="background: {{ $meta['farbe'] }}"
                                                    class="w-4 h-4 rounded-full border-2 {{ ($opt['color'] ?? 'gray') === $colorKey ? 'border-[color:var(--nx-line-strong)]' : 'border-transparent hover:border-[color:var(--nx-line-strong)]' }} transition-colors">
                                            </button>
                                        @endforeach
                                    </div>
                                    <input wire:model="mrForm.options.{{ $i }}.label" type="text"
                                           class="flex-1 min-w-0 border border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1 text-xs bg-[color:var(--nx-surface)]">
                                    <div class="flex items-center gap-0.5 flex-shrink-0">
                                        <button type="button" wire:click="moveMrOption({{ $i }}, -1)" @disabled($i === 0)
                                                title="Nach oben"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] p-1 disabled:opacity-30 disabled:cursor-not-allowed">
                                            @svg('heroicon-o-chevron-up', 'w-3 h-3')
                                        </button>
                                        <button type="button" wire:click="moveMrOption({{ $i }}, 1)" @disabled($i === $optsCount - 1)
                                                title="Nach unten"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)] p-1 disabled:opacity-30 disabled:cursor-not-allowed">
                                            @svg('heroicon-o-chevron-down', 'w-3 h-3')
                                        </button>
                                        <button type="button" wire:click="removeMrOption({{ $i }})"
                                                title="Entfernen"
                                                class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] p-1 ml-0.5">
                                            @svg('heroicon-o-trash', 'w-3 h-3')
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="text-xs text-[color:var(--nx-muted)] py-2 text-center italic">Noch keine Optionen.</div>
                            @endforelse
                            <div class="flex items-center gap-2 pt-1.5 border-t border-[color:var(--nx-line)]">
                                <input wire:model="mrNewOptionLabel" wire:keydown.enter.prevent="addMrOption" type="text"
                                       placeholder="Neue Option hinzufügen …"
                                       class="flex-1 border border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1 text-xs bg-[color:var(--nx-surface)]">
                                <x-nx-button type="button" variant="primary" wire:click="addMrOption">
                                    @svg('heroicon-o-plus', 'w-3 h-3 inline') Hinzufügen
                                </x-nx-button>
                            </div>
                        </div>
                        <p class="text-xs text-[color:var(--nx-muted)] mt-1">Farb-Kugeln klicken, um die Farbe der Option im Status-Cockpit festzulegen (rot · gelb · grün · grau). Reihenfolge per ↑/↓ aendern.</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="mrForm.is_active">
                        <span>Aktiv (erscheint im Event-Cockpit)</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-3 border-t border-[color:var(--nx-line)]">
                        <x-nx-button type="button" variant="secondary" wire:click="$set('mrModal', false)">Abbrechen</x-nx-button>
                        <x-nx-button type="submit" variant="primary">Speichern</x-nx-button>
                    </div>
                </form>
            </x-nx-modal>
        @endif

        {{-- ===== Dokumentvorlagen ===== --}}
        @if($activeTab === 'templates')
            <div class="pt-4 space-y-4 max-w-[960px]">
                <x-nx-panel>
                    <div class="p-4 flex items-center justify-between border-b border-[color:var(--nx-line)] flex-wrap gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[color:var(--nx-text)]">Dokumentvorlagen</h3>
                            <p class="text-xs text-[color:var(--nx-muted)]">Vorlagen für Verträge, Optionsbestätigungen etc. Werden beim Erstellen eines neuen Dokuments als Startpunkt geladen.</p>
                        </div>
                        <x-nx-button variant="primary" wire:click="openTplModal">
                            @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Neue Vorlage
                        </x-nx-button>
                    </div>

                    <div class="p-4 space-y-2">
                        @if($templates->isEmpty())
                            <p class="text-xs text-[color:var(--nx-muted)] text-center py-6">Noch keine Vorlagen angelegt.</p>
                        @else
                            @foreach($templates as $tpl)
                                <div class="flex items-center gap-2 px-3 py-2 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md {{ $tpl->is_active ? '' : 'opacity-60' }}">
                                    <span class="w-2 h-6 rounded-sm flex-shrink-0" style="background: {{ $tpl->color ?: 'var(--nx-tone-violet)' }};"></span>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-[color:var(--nx-text)] m-0">{{ $tpl->label }}</p>
                                        <p class="text-xs text-[color:var(--nx-muted)] font-mono">{{ $tpl->slug }}</p>
                                        @if($tpl->description)
                                            <p class="text-xs text-[color:var(--nx-muted)] mt-1">{{ \Illuminate\Support\Str::limit($tpl->description, 120) }}</p>
                                        @endif
                                    </div>
                                    <button wire:click="toggleTemplateActive({{ $tpl->id }})"
                                            class="flex-shrink-0 w-8 h-4 rounded-full relative transition {{ $tpl->is_active ? 'bg-[color:var(--nx-success)]' : 'bg-[color:var(--nx-line)]' }}">
                                        <span class="absolute top-0.5 w-3 h-3 rounded-full bg-[color:var(--nx-surface)] transition-all {{ $tpl->is_active ? 'left-4' : 'left-0.5' }}"></span>
                                    </button>
                                    <button wire:click="openTplModal({{ $tpl->id }})"
                                            class="w-7 h-7 flex items-center justify-center border border-[color:var(--nx-line)] rounded hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)]" title="Bearbeiten">
                                        @svg('heroicon-o-pencil', 'w-3 h-3')
                                    </button>
                                    <button x-on:click="await $confirm(`Vorlage löschen?`) && $wire.deleteTemplate({{ $tpl->id }})"
                                            class="w-7 h-7 flex items-center justify-center border border-[rgba(224,49,49,.3)] bg-[rgba(224,49,49,.12)] rounded hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)]" title="Löschen">
                                        @svg('heroicon-o-trash', 'w-3 h-3')
                                    </button>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </x-nx-panel>

                {{-- ===== Vertragsmail: Vorlage fuer Betreff und Text ===== --}}
                <x-nx-panel>
                    <div class="p-4 flex items-center justify-between border-b border-[color:var(--nx-line)] flex-wrap gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[color:var(--nx-text)]">Vertragsmail</h3>
                            <p class="text-xs text-[color:var(--nx-muted)]">Betreff und Text, mit denen ein Vertrag aus dem Event per Mail rausgeht. Beides ist vor jedem Versand noch änderbar.</p>
                        </div>
                        <x-nx-button type="button" x-on:click="await $confirm(`Betreff und Text auf die mitgelieferte Vorlage zurücksetzen?`) && $wire.resetContractMail()">Zurücksetzen</x-nx-button>
                    </div>
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Betreff</label>
                            <input wire:model.blur="contractMailSubject" type="text"
                                   placeholder="{{ \Platform\Events\Services\SettingsService::CONTRACT_MAIL_DEFAULT_SUBJECT }}"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[color:var(--nx-text)] mb-1">Text</label>
                            <textarea wire:model.blur="contractMailText" rows="8"
                                      class="block w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm leading-relaxed focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]"></textarea>
                            <p class="mt-1 text-xs text-[color:var(--nx-muted)]">
                                Gespeichert wird beim Verlassen des Feldes. Platzhalter:
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{DOKUMENT}</code> (z. B. Nutzungsvertrag),
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{EVENT_NAME}</code>,
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{EVENT_NUMBER}</code>,
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{EVENT_DATE}</code>,
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{CUSTOMER_COMPANY}</code>,
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{CUSTOMER_CONTACT}</code>,
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{RESPONSIBLE}</code>
                                – und alle weiteren aus den Dokumentvorlagen.<br>
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{ABSENDER}</code> ist der Name dessen, der die Mail abschickt.
                                <code class="bg-[color:var(--nx-bg)] px-1 rounded">{LINK}</code> wird zum Link auf die Kundenansicht; fehlt er im Text, hängt die Mail den Link darunter.
                            </p>
                        </div>
                    </div>
                </x-nx-panel>
            </div>

            <x-nx-modal wire:model="tplModal" size="xl" :hideFooter="true">
                <x-slot name="header">{{ $tplEditingId ? 'Vorlage bearbeiten' : 'Neue Dokumentvorlage' }}</x-slot>
                <form wire:submit.prevent="saveTemplate" class="space-y-3">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Titel</label>
                            <input wire:model="tplForm.label" type="text" placeholder="z.B. Nutzungsvertrag Standard"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Slug (optional)</label>
                            <input wire:model="tplForm.slug" type="text" placeholder="nutzungsvertrag"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Beschreibung</label>
                            <input wire:model="tplForm.description" type="text" placeholder="Kurzbeschreibung"
                                   class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Farbe</label>
                            <input wire:model="tplForm.color" type="color"
                                   class="w-full border border-[color:var(--nx-line)] rounded-md px-1 py-0.5 h-[34px] cursor-pointer">
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Inhalt</label>
                            <label class="flex items-center gap-1 px-2 py-0.5 border border-[color:var(--nx-line)] rounded bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-xs font-semibold text-[color:var(--nx-muted)] cursor-pointer">
                                @svg('heroicon-o-document-arrow-up', 'w-2.5 h-2.5')
                                HTML-Datei laden
                                <input type="file" wire:model="tplHtmlFile" accept=".html,.htm,text/html" class="hidden">
                            </label>
                        </div>
                        <div wire:loading wire:target="tplHtmlFile" class="text-xs text-[color:var(--nx-muted)] mb-1">HTML-Datei wird geladen …</div>
                        @if(session('tplHtmlFileError'))
                            <div class="text-xs text-[color:var(--nx-danger)] mb-1">{{ session('tplHtmlFileError') }}</div>
                        @endif
                        @include('events::partials.tinymce-editor', [
                            'wireProperty' => 'tplForm.html_content',
                            'initial'      => $tplForm['html_content'] ?? '',
                            'height'       => 500,
                            'uniqueId'     => 'tiny-template',
                        ])
                        <p class="text-xs text-[color:var(--nx-muted)] mt-2">
                            Formatierung ueber die Toolbar. Platzhalter in geschweiften Klammern werden beim Rendern mit Event-Daten gefuellt.
                        </p>

                        {{-- Platzhalter-Liste --}}
                        <div class="mt-2" x-data="{ open: false }">
                            <button type="button" @click="open = !open"
                                    class="flex items-center gap-1 text-xs font-semibold text-[color:var(--nx-accent)] hover:text-[var(--nx-accent)] border-0 bg-transparent p-0 cursor-pointer">
                                <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-90' : ''"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                                Verfügbare Platzhalter
                            </button>
                            <div x-show="open" x-cloak class="grid grid-cols-2 gap-1 mt-2 p-2 bg-[color:var(--nx-bg)] rounded border border-[color:var(--nx-line)]">
                                @foreach(\Platform\Events\Services\ContractRenderer::availablePlaceholders() as $key => $desc)
                                    <div class="flex items-center gap-1.5 text-xs">
                                        <code class="px-1 py-0.5 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded text-[color:var(--nx-accent)] font-mono">{{ $key }}</code>
                                        <span class="text-[color:var(--nx-muted)] truncate">{{ $desc }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="tplForm.is_active">
                        <span>Aktiv (erscheint in der Vorlagenauswahl)</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-3 border-t border-[color:var(--nx-line)]">
                        <x-nx-button type="button" variant="secondary" wire:click="$set('tplModal', false)">Abbrechen</x-nx-button>
                        <x-nx-button type="submit" variant="primary">Speichern</x-nx-button>
                    </div>
                </form>
            </x-nx-modal>
        @endif
    </x-ui-page-container>

    {{-- Globaler Bestätigungs-Dialog (ersetzt native confirm) --}}
    @include('events::partials.confirm-modal')
</x-ui-page>
