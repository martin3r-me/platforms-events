<x-ui-page>
    @include('events::partials.sortable-init')
    <x-slot name="navbar">
        <x-ui-page-navbar title="{{ $event->name }}" icon="heroicon-o-calendar-days" />
    </x-slot>

    @php
        $currentStatus = $event->status ?: 'Option';
        $statusStil    = \Platform\Events\Support\StatusFarbe::pille($currentStatus);

        $tabs = [
            'basis'        => ['label' => 'Basis',             'icon' => 'heroicon-o-identification'],
            'details'      => ['label' => 'Details',           'icon' => 'heroicon-o-document-text'],
            'buchungen'    => ['label' => 'Räume',             'icon' => 'heroicon-o-building-office-2'],
            'ablauf'       => ['label' => 'Ablauf',            'icon' => 'heroicon-o-clock'],
            'aktivitaeten' => ['label' => 'Aktivitäten',       'icon' => 'heroicon-o-bolt'],
            'kalkulation'  => ['label' => 'Kalkulation',       'icon' => 'heroicon-o-calculator'],
            'projekt'      => ['label' => 'Projekt Function',  'icon' => 'heroicon-o-document-check'],
            'vertraege'    => ['label' => 'Verträge',          'icon' => 'heroicon-o-document'],
            'packliste'    => ['label' => 'Packliste',         'icon' => 'heroicon-o-cube'],
            'kommunikation'=> ['label' => 'Kommunikation',     'icon' => 'heroicon-o-envelope'],
            'angebote'     => ['label' => 'Angebote',          'icon' => 'heroicon-o-document-duplicate'],
            'bestellungen' => ['label' => 'Bestellungen',      'icon' => 'heroicon-o-shopping-cart'],
            'rechnungen'   => ['label' => 'Rechnungen',        'icon' => 'heroicon-o-receipt-percent'],
            'schluss'      => ['label' => 'Schlussbericht',    'icon' => 'heroicon-o-presentation-chart-line'],
            'feedback'     => ['label' => 'Feedback',          'icon' => 'heroicon-o-chat-bubble-left-right'],
        ];
    @endphp

    {{-- Event-Detail-Sidebar (Navigation) --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="{{ $event->name }}" width="w-80" :defaultOpen="true" side="left">

            {{-- ===== Gruppierte Navigation ===== --}}
            @php
                $badgeClass = fn ($n, $color = 'slate') => $n > 0
                    ? match ($color) {
                        'primary' => 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]',
                        'purple'  => 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]',
                        'blue'    => 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]',
                        'green'   => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
                        default   => 'bg-[color:var(--nx-line)] text-[color:var(--nx-text)]',
                    }
                    : 'hidden';

                $navGroups = [
                    'Planung' => [
                        ['key' => 'basis',        'label' => 'Basis',       'icon' => 'heroicon-o-identification'],
                        ['key' => 'details',      'label' => 'Details',     'icon' => 'heroicon-o-document-text'],
                        ['key' => 'buchungen',    'label' => 'Räume',       'icon' => 'heroicon-o-building-office-2', 'badge' => $counts['buchungen']],
                        ['key' => 'ablauf',       'label' => 'Ablauf',      'icon' => 'heroicon-o-clock',             'badge' => $counts['ablauf']],
                    ],
                    'Finanzen' => [
                        ['key' => 'kalkulation',  'label' => 'Kalkulation', 'icon' => 'heroicon-o-calculator'],
                        ['key' => '_angebote',    'label' => 'Angebote',    'icon' => 'heroicon-o-document-duplicate', 'drilldown' => 'angebote'],
                        ['key' => '_bestellungen','label' => 'Bestellungen','icon' => 'heroicon-o-shopping-cart',      'drilldown' => 'bestellungen'],
                        ['key' => 'rechnungen',   'label' => 'Rechnungen',  'icon' => 'heroicon-o-receipt-percent',   'badge' => $counts['rechnungen']],
                    ],
                    'Dokumente' => [
                        ['key' => 'vertraege',    'label' => 'Verträge',          'icon' => 'heroicon-o-document',              'badge' => $counts['vertraege'], 'badgeColor' => 'purple'],
                        ['key' => 'projekt',      'label' => 'Projekt Function',  'icon' => 'heroicon-o-document-check'],
                        ['key' => 'packliste',    'label' => 'Packliste',         'icon' => 'heroicon-o-cube',                  'badge' => $counts['packliste']],
                        ['key' => 'schluss',      'label' => 'Schlussbericht',    'icon' => 'heroicon-o-presentation-chart-line'],
                    ],
                    'Kommunikation' => [
                        ['key' => 'aktivitaeten', 'label' => 'Aktivitäten',    'icon' => 'heroicon-o-bolt',                   'badge' => $counts['aktivitaeten']],
                        ['key' => 'kommunikation','label' => 'Kommunikation',  'icon' => 'heroicon-o-envelope',               'badge' => $counts['kommunikation'], 'badgeColor' => 'blue'],
                        ['key' => 'feedback',     'label' => 'Feedback',       'icon' => 'heroicon-o-chat-bubble-left-right', 'badge' => $counts['feedback']],
                    ],
                ];
            @endphp

            <nav class="p-3 space-y-4 text-xs">
                @foreach($navGroups as $groupLabel => $groupTabs)
                    <div>
                        <div class="text-[0.6rem] font-medium text-[color:var(--nx-muted)] uppercase tracking-wider px-3 mb-1">{{ $groupLabel }}</div>
                        <div class="space-y-0.5">
                            @foreach($groupTabs as $t)
                                @if(($t['drilldown'] ?? null) === 'angebote')
                                    {{-- ===== Angebote mit Drilldown ===== --}}
                                    @php
                                        $quotesRoot = $activeTab === 'angebote' && !$pendingQuoteView && !$pendingQuoteDayId && !$pendingQuoteItemId;
                                        $quotesAnyInside = $activeTab === 'angebote';
                                    @endphp
                                    <div x-data="{ open: @js($quotesAnyInside) }">
                                        <button type="button" @click="open = !open" x-on:dblclick="$wire.resetQuoteView()"
                                                wire:click="resetQuoteView"
                                                class="w-full flex items-center gap-2 px-3 py-2 rounded-md transition text-left
                                                       {{ $quotesRoot ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : ($quotesAnyInside ? 'text-[color:var(--nx-accent)] font-medium' : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]') }}">
                                            @svg('heroicon-o-document-duplicate', 'w-4 h-4 flex-shrink-0')
                                            <span class="flex-1 whitespace-nowrap">Angebote</span>
                                            @if($counts['angebote_items'] > 0)
                                                <span class="text-[0.6rem] font-bold px-1.5 py-0.5 rounded-full bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]">{{ $counts['angebote_items'] }}</span>
                                            @endif
                                            <svg :class="open ? 'rotate-90' : ''" class="w-3 h-3 transition-transform text-[color:var(--nx-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                        </button>

                                        @php
                                            $isQuotesTab = $activeTab === 'angebote';
                                            $qArticlesActive = $isQuotesTab && $pendingQuoteView === 'articles';
                                            $qOverviewActive = $isQuotesTab && !$pendingQuoteView && !$pendingQuoteDayId && !$pendingQuoteItemId;
                                            $qActiveItemDayId = null;
                                            if ($pendingQuoteItemId) {
                                                foreach ($quoteTree as $dn) {
                                                    foreach ($dn['types'] as $tp) {
                                                        if ($tp['id'] === $pendingQuoteItemId) { $qActiveItemDayId = $dn['day_id']; break 2; }
                                                    }
                                                }
                                            }
                                        @endphp
                                        <div x-show="open" x-cloak class="ml-3 border-l border-[color:var(--nx-line)] pl-2 space-y-0.5 mt-0.5">
                                            <button type="button" wire:click="openQuoteArticles"
                                                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-md text-[0.72rem] transition
                                                           {{ $qArticlesActive ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                                                @svg('heroicon-o-list-bullet', 'w-3.5 h-3.5 flex-shrink-0')
                                                <span class="flex-1 text-left">Alle Positionen</span>
                                                @if($counts['angebote_positionen'] > 0)
                                                    <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full {{ $qArticlesActive ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]' : 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]' }}">{{ $counts['angebote_positionen'] }}</span>
                                                @endif
                                            </button>

                                            @foreach($quoteTree as $dayNode)
                                                @php
                                                    $dayActive = $isQuotesTab && ($pendingQuoteDayId === $dayNode['day_id'] || $qActiveItemDayId === $dayNode['day_id']);
                                                    $dayIsDirect = $isQuotesTab && $pendingQuoteDayId === $dayNode['day_id'];
                                                @endphp
                                                <div x-data="{ sub: @js($dayActive) }">
                                                    <button type="button" @click="sub = !sub"
                                                            wire:click="openQuoteDay({{ $dayNode['day_id'] }})"
                                                            class="w-full flex items-center gap-1.5 px-2 py-1 rounded-md text-[0.72rem] transition
                                                                   {{ $dayIsDirect ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : ($dayActive ? 'text-[color:var(--nx-text)]' : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]') }}">
                                                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background: {{ $dayNode['color'] }}"></span>
                                                        <span class="flex-1 text-left whitespace-nowrap font-mono text-[0.68rem]">{{ $dayNode['datum'] ?? $dayNode['label'] }}</span>
                                                        @if($dayNode['positions'] > 0)
                                                            <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full bg-[color:var(--nx-line)] text-[color:var(--nx-text)]">{{ $dayNode['positions'] }}</span>
                                                        @endif
                                                        @if(count($dayNode['types']) > 0)
                                                            <svg :class="sub ? 'rotate-90' : ''" class="w-2.5 h-2.5 transition-transform text-[color:var(--nx-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                                        @endif
                                                    </button>
                                                    @if(count($dayNode['types']) > 0)
                                                        <div x-show="sub" x-cloak class="ml-4 space-y-0.5 mt-0.5">
                                                            @foreach($dayNode['types'] as $type)
                                                                @php $typeActive = $isQuotesTab && $pendingQuoteItemId === $type['id']; @endphp
                                                                <button type="button" wire:click="openQuoteItem({{ $type['id'] }})"
                                                                        class="w-full flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[0.66rem] transition
                                                                               {{ $typeActive ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : 'text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)] hover:text-[color:var(--nx-text)]' }}">
                                                                    <span class="w-1 h-1 rounded-full flex-shrink-0 {{ $typeActive ? 'bg-[color:var(--nx-accent)]' : 'bg-[color:var(--nx-muted)]' }}"></span>
                                                                    <span class="flex-1 text-left whitespace-nowrap">{{ $type['typ'] }}</span>
                                                                    @if($type['positions'] > 0)
                                                                        <span class="text-[0.58rem] text-[color:var(--nx-muted)]">{{ $type['positions'] }}</span>
                                                                    @endif
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @elseif(($t['drilldown'] ?? null) === 'bestellungen')
                                    {{-- ===== Bestellungen mit Drilldown ===== --}}
                                    @php
                                        $ordersRoot = $activeTab === 'bestellungen' && !$pendingOrderView && !$pendingOrderDayId && !$pendingOrderItemId;
                                        $ordersAnyInside = $activeTab === 'bestellungen';
                                        $oArticlesActive = $ordersAnyInside && $pendingOrderView === 'articles';
                                        $oActiveItemDayId = null;
                                        if ($pendingOrderItemId) {
                                            foreach ($orderTree as $dn) {
                                                foreach ($dn['types'] as $tp) {
                                                    if ($tp['id'] === $pendingOrderItemId) { $oActiveItemDayId = $dn['day_id']; break 2; }
                                                }
                                            }
                                        }
                                    @endphp
                                    <div x-data="{ open: @js($ordersAnyInside) }">
                                        <button type="button" @click="open = !open"
                                                wire:click="resetOrderView"
                                                class="w-full flex items-center gap-2 px-3 py-2 rounded-md transition text-left
                                                       {{ $ordersRoot ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : ($ordersAnyInside ? 'text-[color:var(--nx-accent)] font-medium' : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]') }}">
                                            @svg('heroicon-o-shopping-cart', 'w-4 h-4 flex-shrink-0')
                                            <span class="flex-1 whitespace-nowrap">Bestellungen</span>
                                            @if($counts['bestellungen_items'] > 0)
                                                <span class="text-[0.6rem] font-bold px-1.5 py-0.5 rounded-full bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]">{{ $counts['bestellungen_items'] }}</span>
                                            @endif
                                            <svg :class="open ? 'rotate-90' : ''" class="w-3 h-3 transition-transform text-[color:var(--nx-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                        </button>

                                        <div x-show="open" x-cloak class="ml-3 border-l border-[color:var(--nx-line)] pl-2 space-y-0.5 mt-0.5">
                                            <button type="button" wire:click="openOrderArticles"
                                                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-md text-[0.72rem] transition
                                                           {{ $oArticlesActive ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                                                @svg('heroicon-o-list-bullet', 'w-3.5 h-3.5 flex-shrink-0')
                                                <span class="flex-1 text-left">Alle Positionen</span>
                                                @if($counts['bestellungen_positionen'] > 0)
                                                    <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full {{ $oArticlesActive ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]' : 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]' }}">{{ $counts['bestellungen_positionen'] }}</span>
                                                @endif
                                            </button>

                                            @foreach($orderTree as $dayNode)
                                                @php
                                                    $dayActive = $ordersAnyInside && ($pendingOrderDayId === $dayNode['day_id'] || $oActiveItemDayId === $dayNode['day_id']);
                                                    $dayIsDirect = $ordersAnyInside && $pendingOrderDayId === $dayNode['day_id'];
                                                @endphp
                                                <div x-data="{ sub: @js($dayActive) }">
                                                    <button type="button" @click="sub = !sub"
                                                            wire:click="openOrderDay({{ $dayNode['day_id'] }})"
                                                            class="w-full flex items-center gap-1.5 px-2 py-1 rounded-md text-[0.72rem] transition
                                                                   {{ $dayIsDirect ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : ($dayActive ? 'text-[color:var(--nx-text)]' : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]') }}">
                                                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background: {{ $dayNode['color'] }}"></span>
                                                        <span class="flex-1 text-left whitespace-nowrap font-mono text-[0.68rem]">{{ $dayNode['datum'] ?? $dayNode['label'] }}</span>
                                                        @if($dayNode['positions'] > 0)
                                                            <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full bg-[color:var(--nx-line)] text-[color:var(--nx-text)]">{{ $dayNode['positions'] }}</span>
                                                        @endif
                                                        @if(count($dayNode['types']) > 0)
                                                            <svg :class="sub ? 'rotate-90' : ''" class="w-2.5 h-2.5 transition-transform text-[color:var(--nx-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                                        @endif
                                                    </button>
                                                    @if(count($dayNode['types']) > 0)
                                                        <div x-show="sub" x-cloak class="ml-4 space-y-0.5 mt-0.5">
                                                            @foreach($dayNode['types'] as $type)
                                                                @php $typeActive = $ordersAnyInside && $pendingOrderItemId === $type['id']; @endphp
                                                                <button type="button" wire:click="openOrderItem({{ $type['id'] }})"
                                                                        class="w-full flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[0.66rem] transition
                                                                               {{ $typeActive ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold' : 'text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)] hover:text-[color:var(--nx-text)]' }}">
                                                                    <span class="w-1 h-1 rounded-full flex-shrink-0 {{ $typeActive ? 'bg-[color:var(--nx-accent)]' : 'bg-[color:var(--nx-muted)]' }}"></span>
                                                                    <span class="flex-1 text-left whitespace-nowrap">{{ $type['typ'] }}</span>
                                                                    @if($type['positions'] > 0)
                                                                        <span class="text-[0.58rem] text-[color:var(--nx-muted)]">{{ $type['positions'] }}</span>
                                                                    @endif
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    {{-- Standard-Tab --}}
                                    <button wire:click="$set('activeTab', '{{ $t['key'] }}')" type="button"
                                            class="w-full flex items-center gap-2 px-3 py-2 rounded-md transition text-left
                                                   {{ $activeTab === $t['key']
                                                      ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold'
                                                      : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                                        @svg($t['icon'], 'w-4 h-4 flex-shrink-0')
                                        <span class="flex-1 whitespace-nowrap">{{ $t['label'] }}</span>
                                        @if(!empty($t['badge']) && $t['badge'] > 0)
                                            <span class="text-[0.6rem] font-bold px-1.5 py-0.5 rounded-full {{ $badgeClass($t['badge'], $t['badgeColor'] ?? 'slate') }}">{{ $t['badge'] }}</span>
                                        @endif
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
        </x-ui-page-sidebar>
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Events', 'route' => 'events.dashboard', 'icon' => 'calendar-days'],
            ['label' => 'Veranstaltungen', 'route' => 'events.manage'],
            ['label' => $event->name ?: $event->event_number],
        ]">
            <span class="inline-flex items-center px-2.5 py-1 rounded-md border border-[color:var(--nx-line)] bg-[color:var(--nx-hover)] text-[0.72rem] font-bold font-mono text-[color:var(--nx-accent)]">
                {{ $event->event_number }}
            </span>
            <button type="button"
                    wire:click="toggleHighlight"
                    class="inline-flex items-center justify-center w-7 h-7 rounded-md border transition
                           {{ $event->is_highlight
                               ? 'bg-[rgba(232,89,12,.12)] border-[rgba(232,89,12,0.30)] text-[color:var(--nx-warning)] hover:bg-[color:var(--nx-hover)]'
                               : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-faint)] hover:text-[color:var(--nx-warning)] hover:border-[color:var(--nx-line-strong)]' }}"
                    title="{{ $event->is_highlight ? 'Highlight entfernen' : 'Als Highlight markieren (besonders sehenswert)' }}">
                @if($event->is_highlight)
                    @svg('heroicon-s-star', 'w-3.5 h-3.5')
                @else
                    @svg('heroicon-o-star', 'w-3.5 h-3.5')
                @endif
            </button>
            <div class="flex items-center gap-2">
                <select wire:change="setStatus($event.target.value); $event.target.blur()"
                        class="border border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-0.5 text-[0.72rem] font-semibold bg-[color:var(--nx-surface)] cursor-pointer focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]" style="{{ $statusStil }}">
                    @foreach($statusOptions as $s)
                        <option value="{{ $s }}" @if($currentStatus === $s) selected @endif>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            @php
                $persMin = 0; $persMax = 0; $persAny = false;
                foreach ($days as $d) {
                    $mn = (int) preg_replace('/[^0-9]/', '', (string) $d->pers_von);
                    $mx = (int) preg_replace('/[^0-9]/', '', (string) $d->pers_bis);
                    if ($mn === 0 && $mx === 0) continue;
                    if ($mn === 0) $mn = $mx;
                    if ($mx === 0) $mx = $mn;
                    $persMin += $mn; $persMax += $mx; $persAny = true;
                }
            @endphp

            @if($event->start_date)
                <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 text-[0.68rem] text-[color:var(--nx-muted)] border-l border-[color:var(--nx-line)] pl-3">
                    @svg('heroicon-o-calendar', 'w-3 h-3')
                    <span class="font-medium text-[color:var(--nx-text)] font-mono">{{ $event->start_date->format('d.m.Y') }}@if($event->end_date && $event->end_date != $event->start_date) – {{ $event->end_date->format('d.m.Y') }}@endif</span>
                </span>
            @endif
            @if($event->customer)
                <span class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 text-[0.68rem] text-[color:var(--nx-muted)]">
                    @svg('heroicon-o-user', 'w-3 h-3')
                    <span class="font-medium text-[color:var(--nx-text)] max-w-[10rem] truncate">{{ $event->customer }}</span>
                </span>
            @endif
            @if($event->responsible)
                <span class="hidden lg:inline-flex items-center gap-1 px-2 py-0.5 text-[0.68rem] text-[color:var(--nx-muted)]">
                    @svg('heroicon-o-user-circle', 'w-3 h-3')
                    <span class="font-medium text-[color:var(--nx-text)] max-w-[8rem] truncate">{{ $event->responsible }}</span>
                </span>
            @endif
            @if($persAny)
                <span class="hidden lg:inline-flex items-center gap-1 px-2 py-0.5 text-[0.68rem] text-[color:var(--nx-muted)]">
                    @svg('heroicon-o-user-group', 'w-3 h-3')
                    <span class="font-medium text-[color:var(--nx-text)] font-mono">{{ $persMin === $persMax ? $persMax : $persMin . '–' . $persMax }}</span>
                </span>
            @endif

        </x-ui-page-actionbar>
    </x-slot>

    <x-slot name="activity">
        <x-ui-page-sidebar title="Aktivitäten" width="w-80" :defaultOpen="false" storeKey="activityOpen" side="right">
            <div class="p-4 space-y-4">
                <div class="text-sm text-[color:var(--nx-muted)]">Letzte Aktivitäten</div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    {{-- Basis-Tab: sektionierte Notion-Detailseite (nx) --}}
    @if($activeTab === 'basis')
        <x-ui-page-container background="bg-[color:var(--nx-bg)]">
            @include('events::partials.basis-tab')
        </x-ui-page-container>
        {{-- Tag-Modal (+ Tag im Termine-Panel) --}}
        @include('events::partials.day-modal')
    @endif

    {{-- Globaler Bestätigungs-Dialog (ersetzt native confirm) --}}
    @include('events::partials.confirm-modal')

    @if($activeTab !== 'basis')
    <x-ui-page-container background="bg-[color:var(--nx-bg)]">
        <div class="events-detail-page">

        @if(session('eventCreatedStatus'))
            <div class="px-4 py-2.5 rounded-md bg-[rgba(47,158,68,.12)] border border-[rgba(47,158,68,.3)] text-[0.72rem] text-[color:var(--nx-success)] flex items-center gap-2 mb-3">
                @svg('heroicon-o-paper-airplane', 'w-4 h-4')
                {{ session('eventCreatedStatus') }}
            </div>
        @endif
        @if(session('eventCreatedError'))
            <div class="px-4 py-2.5 rounded-md bg-[rgba(232,89,12,.12)] border border-[rgba(232,89,12,0.30)] text-[0.72rem] text-[color:var(--nx-warning)] flex items-center gap-2 mb-3">
                @svg('heroicon-o-exclamation-triangle', 'w-4 h-4')
                {{ session('eventCreatedError') }}
            </div>
        @endif

        {{-- ================= Tab: Details ================= --}}
        @if($activeTab === 'details')
            <div class="pt-1 space-y-4">

                <x-nx-panel>
                    <div class="flex items-center gap-2 px-4 py-3 border-b border-[color:var(--nx-line)]">
                        <span class="w-1 h-4 rounded-full bg-[color:var(--nx-accent)] flex-shrink-0"></span>
                        <div class="min-w-0">
                            <h3 class="text-[0.82rem] font-bold text-[color:var(--nx-text)] m-0 leading-tight">Interne Infos</h3>
                            <div class="text-[0.65rem] text-[color:var(--nx-muted)] mt-0.5">Nur intern sichtbar, nicht auf Kunden-PDFs</div>
                        </div>
                    </div>
                    <div class="px-4 pb-4">
                        @include('events::partials.note-stream', ['type' => 'intern', 'notes' => $notesByType->get('intern', collect())])
                    </div>
                </x-nx-panel>

                    <x-nx-panel>
                        <div class="flex items-center gap-2 px-4 py-3 border-b border-[color:var(--nx-line)]">
                            <span class="w-1 h-4 rounded-full bg-[color:var(--nx-accent)] flex-shrink-0"></span>
                            <div class="min-w-0">
                                <h3 class="text-[0.82rem] font-bold text-[color:var(--nx-text)] m-0 leading-tight">Projektverantwortung</h3>
                                <div class="text-[0.65rem] text-[color:var(--nx-muted)] mt-0.5">Unterschriften-Namen + digitale Freigabe</div>
                            </div>
                        </div>
                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-[0.62rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Projektleitung</label>
                                    @include('events::partials.user-picker', [
                                        'field'       => 'event.sign_left',
                                        'users'       => $teamUsers,
                                        'current'     => $event->sign_left,
                                        'placeholder' => '— Teammitglied wählen —',
                                    ])
                                </div>
                                <div>
                                    <label class="text-[0.62rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] block mb-1">Mitzeichnung</label>
                                    @include('events::partials.user-picker', [
                                        'field'       => 'event.sign_right',
                                        'users'       => $teamUsers,
                                        'current'     => $event->sign_right,
                                        'placeholder' => '— Teammitglied wählen —',
                                    ])
                                </div>
                            </div>

                            @php $currentUserName = auth()->user()?->name; @endphp
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-[color:var(--nx-line)]">
                                @foreach(['left' => 'Projektleitung', 'right' => 'Mitzeichnung'] as $role => $roleLabel)
                                    @php
                                        $sig = $signatures->get($role);
                                        $assignedName = $role === 'left' ? $event->sign_left : $event->sign_right;
                                        $mayBeSigned = $assignedName && $assignedName === $currentUserName;
                                    @endphp
                                    <div class="border border-[color:var(--nx-line)] rounded-md p-3 bg-[color:var(--nx-hover)]">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-[0.62rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">{{ $roleLabel }}</span>
                                            @if($sig)
                                                <span class="text-[0.62rem] text-[color:var(--nx-success)] font-semibold flex items-center gap-1">
                                                    @svg('heroicon-o-check-badge', 'w-3.5 h-3.5') unterzeichnet
                                                </span>
                                            @else
                                                <span class="text-[0.62rem] text-[color:var(--nx-muted)]">offen</span>
                                            @endif
                                        </div>
                                        @if($sig)
                                            <img src="{{ $sig->signature_image }}" alt="Unterschrift" class="max-h-20 w-full object-contain border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)]">
                                            <p class="text-[0.58rem] text-[color:var(--nx-muted)] font-mono mt-2">
                                                {{ $sig->user?->name ?? '—' }} · {{ $sig->signed_at?->format('d.m.Y H:i') }}
                                            </p>
                                            <p class="text-[0.56rem] text-[color:var(--nx-muted)] font-mono truncate" title="Dokumenten-Hash (SHA-256): {{ $sig->document_hash }}">
                                                Hash: {{ substr($sig->document_hash, 0, 24) }}…
                                            </p>
                                            <button type="button" onclick="resetSignature('{{ $event->slug }}', '{{ $role }}')"
                                                    class="mt-2 text-[0.62rem] text-[color:var(--nx-danger)] hover:underline">
                                                Unterschrift zurücksetzen
                                            </button>
                                        @else
                                            <div class="flex flex-col items-center justify-center gap-2 py-4 border border-dashed border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)]">
                                                @if(!$assignedName)
                                                    <p class="text-[0.62rem] text-[color:var(--nx-muted)] text-center">Zuerst Verantwortliche/n oben auswählen</p>
                                                    <button type="button" disabled
                                                            class="px-3 py-1.5 text-xs font-semibold bg-[color:var(--nx-line)] text-[color:var(--nx-faint)] rounded-md flex items-center gap-1.5 cursor-not-allowed">
                                                        @svg('heroicon-o-pencil-square', 'w-3.5 h-3.5') Jetzt unterschreiben
                                                    </button>
                                                @elseif($mayBeSigned)
                                                    <p class="text-[0.62rem] text-[color:var(--nx-muted)]">Noch nicht unterzeichnet</p>
                                                    <button type="button"
                                                            onclick="openSignaturePad('{{ $event->slug }}', '{{ $role }}')"
                                                            class="px-3 py-1.5 text-xs font-semibold bg-[color:var(--nx-accent)] text-[color:var(--nx-on-accent)] rounded-md hover:opacity-90 flex items-center gap-1.5">
                                                        @svg('heroicon-o-pencil-square', 'w-3.5 h-3.5') Jetzt unterschreiben
                                                    </button>
                                                @else
                                                    <p class="text-[0.62rem] text-[color:var(--nx-muted)] text-center">
                                                        Wartet auf <strong>{{ $assignedName }}</strong>
                                                    </p>
                                                    <button type="button" disabled
                                                            title="Nur {{ $assignedName }} darf hier unterschreiben. Du bist als {{ $currentUserName ?: 'unbekannt' }} angemeldet."
                                                            class="px-3 py-1.5 text-xs font-semibold bg-[color:var(--nx-line)] text-[color:var(--nx-faint)] rounded-md flex items-center gap-1.5 cursor-not-allowed">
                                                        @svg('heroicon-o-lock-closed', 'w-3.5 h-3.5') Nicht berechtigt
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </x-nx-panel>

                    {{-- Management Report – Status-Cockpit --}}
                    @php
                        $mrTotal = 0; $mrDone = 0;
                        foreach ($mrFields as $group => $fields) {
                            foreach ($fields as $f) {
                                $mrTotal++;
                                $val = $event->mr_data[$f['key']] ?? null;
                                if ($val && !in_array(strtolower($val), ['', 'fehlende eingabe', 'noch nicht erstellt', 'unbekannt (pl)', 'keine rechnung', 'n/a', 'nicht benötigt'], true)) {
                                    $mrDone++;
                                }
                            }
                        }
                        $mrProgress = $mrTotal > 0 ? round(($mrDone / $mrTotal) * 100) : 0;

                        // Farblogik fuer Status-Badges: bevorzugt explizite Farbe pro Option aus MrFieldConfig,
                        // Fallback: erste Option = rot, letzte = gruen, Mitte = gelb.
                        $badgeFor = function ($options, $value, $colors = []) {
                            if (!$value) return 'bg-[color:var(--nx-line)] text-[color:var(--nx-text)]';
                            $c = $colors[$value] ?? null;
                            $map = [
                                'red'    => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]',
                                'yellow' => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]',
                                'green'  => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
                                'gray'   => 'bg-[color:var(--nx-line)] text-[color:var(--nx-text)]',
                            ];
                            if ($c && isset($map[$c])) return $map[$c];

                            $count = count($options);
                            $idx = array_search($value, $options, true);
                            if ($idx === false) return 'bg-[color:var(--nx-line)] text-[color:var(--nx-text)]';
                            if ($idx === 0) return 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]';
                            if ($idx === $count - 1) return 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]';
                            return 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]';
                        };
                    @endphp

                    <x-nx-panel>
                        <div class="p-4 flex items-center justify-between flex-wrap gap-3 border-b border-[color:var(--nx-line)]">
                            <div class="flex items-center gap-2">
                                <span class="w-1 h-4 rounded-full" style="background: var(--nx-warning)"></span>
                                <h3 class="text-sm font-bold text-[color:var(--nx-text)]">Management Report</h3>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="flex items-center gap-2 text-[0.6rem] text-[color:var(--nx-muted)]">
                                    <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-[color:var(--nx-danger)]"></span>offen</span>
                                    <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-[color:var(--nx-warning)]"></span>läuft</span>
                                    <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-[color:var(--nx-success)]"></span>erledigt</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="w-20 h-1.5 bg-[color:var(--nx-hover)] rounded-full overflow-hidden">
                                        <div class="h-full bg-[color:var(--nx-success)] rounded-full transition-all" style="width: {{ $mrProgress }}%"></div>
                                    </div>
                                    <span class="text-[0.62rem] font-bold text-[color:var(--nx-muted)] font-mono">{{ $mrDone }}/{{ $mrTotal }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 space-y-4">
                            @foreach($mrFields as $group => $fields)
                                <div>
                                    <p class="text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] mb-2">{{ $group }}</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach($fields as $f)
                                            @php $value = $event->mr_data[$f['key']] ?? $f['options'][0]; @endphp
                                            <div x-data="{ open: false }" class="relative">
                                                <button type="button" @click="open = !open"
                                                        class="w-full flex items-center justify-between gap-2 px-3 py-2 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md hover:border-[color:var(--nx-accent)] text-left">
                                                    <span class="text-[0.62rem] font-semibold text-[color:var(--nx-text)] leading-tight flex-1 truncate">{{ $f['label'] }}</span>
                                                    <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full {{ $badgeFor($f['options'], $value, $f['colors'] ?? []) }} flex-shrink-0 truncate max-w-[100px]" title="{{ $value }}">{{ $value }}</span>
                                                </button>
                                                <div x-show="open" x-cloak @click.outside="open = false"
                                                     class="absolute top-full left-0 right-0 mt-1 z-50 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md shadow-[var(--nx-shadow-pop)] p-1">
                                                    @foreach($f['options'] as $opt)
                                                        <button type="button"
                                                                wire:click="setMrField('{{ $f['key'] }}', @js($opt))"
                                                                @click="open = false"
                                                                class="w-full flex items-center gap-2 px-2 py-1.5 text-[0.68rem] text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)] rounded text-left">
                                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $badgeFor($f['options'], $opt) }}"></span>
                                                            <span class="flex-1 truncate">{{ $opt }}</span>
                                                            @if($opt === $value)
                                                                @svg('heroicon-o-check', 'w-3 h-3 text-[color:var(--nx-accent)] flex-shrink-0')
                                                            @endif
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-nx-panel>
            </div>
        @endif

        {{-- ================= Tab: Aktivitäten ================= --}}
        @if($activeTab === 'aktivitaeten')
            <div class="pt-1">
                <livewire:events.detail.activities :event-id="$event->id" :key="'activities-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Angebote ================= --}}
        @if($activeTab === 'angebote')
            <div class="pt-1">
                <livewire:events.detail.quotes
                    :event-id="$event->id"
                    :initial-item-id="$pendingQuoteItemId"
                    :initial-day-id="$pendingQuoteDayId"
                    :initial-view="$pendingQuoteView"
                    :key="'quotes-'.$event->id.'-'.($pendingQuoteItemId ?? '0').'-'.($pendingQuoteDayId ?? '0').'-'.($pendingQuoteView ?? '_')" />
            </div>
        @endif

        {{-- ================= Tab: Bestellungen ================= --}}
        @if($activeTab === 'bestellungen')
            <div class="pt-1">
                <livewire:events.detail.orders
                    :event-id="$event->id"
                    :initial-item-id="$pendingOrderItemId"
                    :initial-day-id="$pendingOrderDayId"
                    :initial-view="$pendingOrderView"
                    :key="'orders-'.$event->id.'-'.($pendingOrderItemId ?? '0').'-'.($pendingOrderDayId ?? '0').'-'.($pendingOrderView ?? '_')" />
            </div>
        @endif

        {{-- ================= Tab: Verträge ================= --}}
        @if($activeTab === 'vertraege')
            <div class="pt-1">
                <livewire:events.detail.contracts :event-id="$event->id" :key="'contracts-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Rechnungen ================= --}}
        @if($activeTab === 'rechnungen')
            <div class="pt-1">
                <livewire:events.detail.invoices :event-id="$event->id" :key="'invoices-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Packliste ================= --}}
        @if($activeTab === 'packliste')
            <div class="pt-1">
                <livewire:events.detail.pick-lists :event-id="$event->id" :key="'picklists-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Kommunikation ================= --}}
        @if($activeTab === 'kommunikation')
            <div class="pt-1">
                <livewire:events.detail.communication :event-id="$event->id" :key="'comm-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Kalkulation ================= --}}
        @if($activeTab === 'kalkulation')
            <div class="pt-1">
                <livewire:events.detail.calculation :event-id="$event->id" :key="'calc-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Projekt-Function ================= --}}
        @if($activeTab === 'projekt')
            <div class="pt-1">
                <livewire:events.detail.projekt-function :event-id="$event->id" :key="'pf-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Schlussbericht ================= --}}
        @if($activeTab === 'schluss')
            <div class="pt-1">
                <livewire:events.detail.final-report :event-id="$event->id" :key="'fr-'.$event->id" />
            </div>
        @endif

        {{-- ================= Tab: Feedback ================= --}}
        @if($activeTab === 'feedback')
            <div class="pt-1">
                <livewire:events.detail.feedback :event-id="$event->id" :key="'feedback-'.$event->id" />
            </div>
        @endif

        {{-- Tage-Tab entfernt: Termine werden im Basis-Tab inline verwaltet. --}}
        {{-- Die openDayCreate/openDayEdit/deleteDay-Actions bleiben unveraendert verfuegbar
             ueber die Basis-Spalte 1 und das weiter unten definierte Day-Modal. --}}

        {{-- ================= Tab: Räume (Buchungen) – Inline-Edit ================= --}}
        @if($activeTab === 'buchungen')
            <div class="pt-1 space-y-4">
                @if(!empty($bookingWarnings))
                    <div class="flex items-start gap-2.5 p-3 rounded-md bg-[rgba(232,89,12,.12)] border border-[rgba(232,89,12,0.30)]">
                        @svg('heroicon-o-exclamation-triangle', 'w-4 h-4 text-[color:var(--nx-warning)] flex-shrink-0 mt-0.5')
                        <div class="flex-1 min-w-0">
                            <p class="text-[0.7rem] font-bold text-[color:var(--nx-warning)] m-0 mb-1">Verfügbarkeits-Hinweis — Buchung wurde trotzdem gespeichert</p>
                            <ul class="m-0 pl-4 space-y-0.5">
                                @foreach($bookingWarnings as $warning)
                                    <li class="text-[0.68rem] text-[color:var(--nx-warning)]">{{ $warning }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" wire:click="dismissBookingWarnings"
                                class="text-[color:var(--nx-warning)] hover:bg-[color:var(--nx-hover)] rounded p-1 flex-shrink-0">
                            @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                        </button>
                    </div>
                @endif
                <x-nx-panel>
                    <div class="flex items-center gap-2 px-4 py-3 border-b border-[color:var(--nx-line)]">
                        <span class="w-1 h-4 rounded-full bg-[color:var(--nx-accent)] flex-shrink-0"></span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[0.82rem] font-bold text-[color:var(--nx-text)] m-0 leading-tight">Räume</h3>
                            <div class="text-[0.65rem] text-[color:var(--nx-muted)] mt-0.5">{{ $bookings->count() }} Buchung(en)</div>
                        </div>
                        <a href="{{ route('events.function-sheet.pdf', ['event' => $event->slug]) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[0.68rem] font-bold text-[color:var(--nx-text)] no-underline"
                           title="Function Sheet (Tagesregie) als PDF — Räume, Ablauf und Absprachen pro Tag">
                            @svg('heroicon-o-document-arrow-down', 'w-3.5 h-3.5')
                            Function Sheet
                        </a>
                        @if($days->isNotEmpty())
                            <x-nx-button variant="secondary" wire:click="openBulkBooking">
                                @svg('heroicon-o-calendar-days', 'w-3.5 h-3.5 inline') Alle Termine übernehmen
                            </x-nx-button>
                        @endif
                    </div>
                    <x-events::bulk-actionbar
                        :count="count($selectedBookingUuids)"
                        deleteAction="deleteSelectedBookings"
                        clearAction="clearBookingSelection"
                        label="Buchung"
                        labelPlural="Buchungen" />


                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-xs" x-data="{ lastIdx: null }">
                            <thead>
                                <tr class="border-b border-[color:var(--nx-line)] bg-[color:var(--nx-hover)]">
                                    <th class="px-0 py-2 w-[8px]"></th>
                                    <th class="px-3 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[140px]">Datum</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[70px]">Beginn</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[70px]">Ende</th>
                                    <th class="px-2 py-2 text-center text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[70px]">Pers.</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Raum</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[140px]">Bestuhlung</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[120px]">Optionsrang</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Absprache</th>
                                    <th class="w-8"></th>
                                </tr>
                            </thead>
                            <tbody data-sortable-action="reorderBookings">
                                @if($bookings->isEmpty())
                                    <tr>
                                        <td colspan="10" class="px-3 py-8 text-center text-[color:var(--nx-muted)] text-xs">
                                            Noch keine Räume – unten hinzufügen.
                                        </td>
                                    </tr>
                                @endif
                                @foreach($bookings as $b)
                                    @php $isSelected = in_array($b->uuid, $selectedBookingUuids, true); @endphp
                                    <tr data-sortable-uuid="{{ $b->uuid }}"
                                        class="border-b border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] group align-top {{ $isSelected ? 'bg-[rgba(25,113,194,.12)]/50' : '' }}">
                                        <x-events::select-handle
                                            :uuid="$b->uuid"
                                            :index="$loop->index"
                                            :isSelected="$isSelected"
                                            toggle="toggleBookingSelection"
                                            range="toggleBookingRange"
                                            toggleAll="toggleAllBookings" />
                                        <td class="px-3 py-1.5">
                                            @php
                                                $currentBookingDate = $inlineBookings[$b->uuid]['datum'] ?? null;
                                                $knownDates = $days->pluck('datum')->map(fn($d) => $d?->format('Y-m-d'))->filter()->all();
                                            @endphp
                                            <select wire:model.blur="inlineBookings.{{ $b->uuid }}.datum"
                                                    class="w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-[0.68rem] font-mono bg-transparent focus:bg-white {{ $days->isEmpty() ? 'opacity-60' : '' }}"
                                                    @disabled($days->isEmpty())>
                                                <option value="">— Tag wählen —</option>
                                                @foreach($days as $d)
                                                    @php $val = $d->datum?->format('Y-m-d'); @endphp
                                                    @if($val)
                                                        <option value="{{ $val }}">{{ $d->datum->format('d.m.') }}@if($d->day_of_week) {{ $d->day_of_week }}@endif</option>
                                                    @endif
                                                @endforeach
                                                @if($currentBookingDate && !in_array($currentBookingDate, $knownDates, true))
                                                    <option value="{{ $currentBookingDate }}">{{ \Carbon\Carbon::parse($currentBookingDate)->format('d.m.Y') }} (kein Event-Tag)</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @include('events::partials.time-input', ['model' => 'inlineBookings.'.$b->uuid.'.start_time', 'placeholder' => '—', 'class' => 'w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs font-mono bg-transparent focus:bg-white'])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @include('events::partials.time-input', ['model' => 'inlineBookings.'.$b->uuid.'.end_time', 'placeholder' => '—', 'class' => 'w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs font-mono bg-transparent focus:bg-white'])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <input wire:model.blur="inlineBookings.{{ $b->uuid }}.pers" type="text" placeholder="—"
                                                   class="w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs font-mono bg-transparent focus:bg-white text-center">
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @include('events::partials.location-picker', [
                                                'model'       => 'inlineBookings.' . $b->uuid . '.location_id',
                                                'locations'   => $locations,
                                                'current'     => $inlineBookings[$b->uuid]['location_id'] ?? '',
                                                'placeholder' => '— frei —',
                                                'compact'     => true,
                                            ])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @include('events::partials.bestuhlung-select', [
                                                'model'             => 'inlineBookings.' . $b->uuid . '.bestuhlung',
                                                'modifier'          => 'blur',
                                                'locationId'        => $inlineBookings[$b->uuid]['location_id'] ?? null,
                                                'current'           => $inlineBookings[$b->uuid]['bestuhlung'] ?? '',
                                                'seatingByLocation' => $seatingByLocation,
                                                'fallback'          => $settings['bestuhlung'] ?? [],
                                                'placeholder'       => '—',
                                                'class'             => 'w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs bg-transparent focus:bg-white',
                                            ])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <select wire:model.blur="inlineBookings.{{ $b->uuid }}.optionsrang"
                                                    class="w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs bg-transparent focus:bg-white font-semibold">
                                                @foreach($bookingRangs as $r)
                                                    <option value="{{ $r }}">{{ $r }}</option>
                                                @endforeach
                                            </select>
                                            @if(!empty($inlineBookings[$b->uuid]['option_until']))
                                                @php
                                                    $ouDate = $inlineBookings[$b->uuid]['option_until'];
                                                    $ouExpired = $ouDate < now()->toDateString();
                                                @endphp
                                                <span class="block px-2 text-[0.55rem] font-mono {{ $ouExpired ? 'text-[color:var(--nx-danger)] font-bold' : 'text-[color:var(--nx-muted)]' }}"
                                                      title="Optionsfrist{{ $ouExpired ? ' — abgelaufen' : '' }}">
                                                    bis {{ \Carbon\Carbon::parse($ouDate)->format('d.m.Y') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-2 py-1.5">
                                            {{-- Textfeld statt einzeiliger Eingabe: Absprachen sind
                                                 oft zwei, drei Zeilen lang. In einem <input> sah man
                                                 davon immer nur den Anfang. Das Feld waechst mit
                                                 seinem Inhalt, die Zeile wird hoeher - die Spalten
                                                 bleiben stehen. --}}
                                            <textarea wire:model.blur="inlineBookings.{{ $b->uuid }}.absprache" rows="1" placeholder="Absprache…"
                                                   x-data x-init="$el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'"
                                                   x-on:input="$el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'"
                                                   class="w-full resize-none overflow-hidden border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs leading-snug bg-transparent focus:bg-white italic"></textarea>
                                        </td>
                                        <td class="px-2 py-1.5 text-right">
                                            <button x-on:click="await $confirm(`Buchung löschen?`) && $wire.deleteBooking('{{ $b->uuid }}')"
                                                    class="opacity-0 group-hover:opacity-100 text-[color:var(--nx-danger)] hover:bg-[rgba(224,49,49,.08)] p-1 rounded">
                                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Inline Quick-Add --}}
                    <div class="p-3 bg-[color:var(--nx-hover)] border-t border-[color:var(--nx-line)]">
                        {{-- Die Eingabezeile traegt dieselben Spaltenbreiten wie die Tabelle
                             darueber - vorher war es ein eigenes 12er-Raster, und kein
                             Feld stand unter seiner Spalte. --}}
                        <div class="flex flex-wrap items-start gap-2">
                            <div class="w-[8px] shrink-0"></div>
                            <div class="w-[140px] shrink-0">
                                <select wire:model.live="newBookingInline.datum"
                                        :disabled="@js($newBookingInline['taeglich'] ?? false) || {{ $days->isEmpty() ? 'true' : 'false' }}"
                                        class="w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)] disabled:opacity-50">
                                    <option value="">{{ $days->isEmpty() ? '— erst Termine anlegen —' : '— Tag wählen —' }}</option>
                                    @foreach($days as $d)
                                        @php $val = $d->datum?->format('Y-m-d'); @endphp
                                        @if($val)
                                            <option value="{{ $val }}">{{ $d->datum->format('d.m.') }}@if($d->day_of_week) {{ $d->day_of_week }}@endif</option>
                                        @endif
                                    @endforeach
                                </select>
                                <label class="flex items-center gap-1.5 mt-1 cursor-pointer select-none">
                                    <input wire:model.live="newBookingInline.taeglich" type="checkbox" class="w-3 h-3 accent-[var(--nx-accent)]">
                                    <span class="text-[0.6rem] text-[color:var(--nx-muted)]">täglich</span>
                                </label>
                            </div>
                            <div class="w-[70px] shrink-0" wire:key="bk-beginn-{{ $newBookingInline['datum'] ?: 'none' }}">
                                @include('events::partials.time-input', ['model' => 'newBookingInline.start_time', 'modifier' => 'defer', 'placeholder' => 'Beginn', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                            </div>
                            <div class="w-[70px] shrink-0" wire:key="bk-ende-{{ $newBookingInline['datum'] ?: 'none' }}">
                                @include('events::partials.time-input', ['model' => 'newBookingInline.end_time', 'modifier' => 'defer', 'placeholder' => 'Ende', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                            </div>
                            <div class="w-[70px] shrink-0" wire:key="bk-pers-{{ $newBookingInline['datum'] ?: 'none' }}">
                                <input wire:model.defer="newBookingInline.pers" type="text" placeholder="Pers."
                                       class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)] text-center">
                            </div>
                            <div class="min-w-[150px] flex-1">
                                @include('events::partials.location-picker', [
                                    'model'       => 'newBookingInline.location_id',
                                    'locations'   => $locations,
                                    'current'     => $newBookingInline['location_id'] ?? '',
                                    'placeholder' => 'Raum',
                                ])
                            </div>
                            <div class="w-[140px] shrink-0" wire:key="bk-bestuhlung-{{ $newBookingInline['location_id'] ?: 'none' }}">
                                @include('events::partials.bestuhlung-select', [
                                    'model'             => 'newBookingInline.bestuhlung',
                                    'modifier'          => 'defer',
                                    'locationId'        => $newBookingInline['location_id'] ?? null,
                                    'current'           => $newBookingInline['bestuhlung'] ?? '',
                                    'seatingByLocation' => $seatingByLocation,
                                    'fallback'          => $settings['bestuhlung'] ?? [],
                                    'placeholder'       => 'Bestuhlung',
                                    'class'             => 'w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]',
                                ])
                            </div>
                            <div class="w-[120px] shrink-0">
                                <select wire:model.defer="newBookingInline.optionsrang"
                                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                    @foreach($bookingRangs as $r)
                                        <option value="{{ $r }}">{{ $r }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-[110px] flex-1">
                                <input wire:model.defer="newBookingInline.absprache" type="text" placeholder="Absprache"
                                       wire:keydown.enter="addInlineBooking"
                                       class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                            </div>
                            <div class="shrink-0">
                                <x-nx-button variant="primary" wire:click="addInlineBooking">
                                    @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Add
                                </x-nx-button>
                            </div>
                        </div>
                        <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-2">Enter im Absprache-Feld oder Button zum Hinzufügen. „täglich" belegt automatisch alle Event-Tage.</p>
                    </div>
                </x-nx-panel>
            </div>
        @endif

        {{-- ================= Tab: Ablauf – Inline-Edit ================= --}}
        @if($activeTab === 'ablauf')
            <div class="pt-1 space-y-4">
                <x-nx-panel>
                    <div class="flex items-center gap-2 px-4 py-3 border-b border-[color:var(--nx-line)]">
                        <span class="w-1 h-4 rounded-full bg-[color:var(--nx-accent)] flex-shrink-0"></span>
                        <div class="min-w-0">
                            <h3 class="text-[0.82rem] font-bold text-[color:var(--nx-text)] m-0 leading-tight">Ablaufplan</h3>
                            <div class="text-[0.65rem] text-[color:var(--nx-muted)] mt-0.5">{{ $schedule->count() }} Eintrag/Einträge</div>
                        </div>
                    </div>

                    <x-events::bulk-actionbar
                        :count="count($selectedScheduleUuids)"
                        deleteAction="deleteSelectedSchedule"
                        clearAction="clearScheduleSelection"
                        label="Ablauf-Eintrag"
                        labelPlural="Ablauf-Eintraege" />

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-xs" x-data="{ lastIdx: null }">
                            <thead>
                                <tr class="border-b border-[color:var(--nx-line)] bg-[color:var(--nx-hover)]">
                                    <th class="px-0 py-2 w-[8px]"></th>
                                    <th class="px-3 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[140px]">Datum</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[70px]">Von</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[70px]">Bis</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Beschreibung</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-[120px]">Raum</th>
                                    <th class="px-2 py-2 text-left text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Bemerkung</th>
                                    <th class="w-8"></th>
                                </tr>
                            </thead>
                            <tbody data-sortable-action="reorderSchedule">
                                @if($schedule->isEmpty())
                                    <tr>
                                        <td colspan="8" class="px-3 py-8 text-center text-[color:var(--nx-muted)] text-xs">
                                            Noch kein Ablaufplan – unten hinzufügen.
                                        </td>
                                    </tr>
                                @endif
                                @foreach($schedule as $item)
                                    @php $isSelected = in_array($item->uuid, $selectedScheduleUuids, true); @endphp
                                    <tr data-sortable-uuid="{{ $item->uuid }}"
                                        class="border-b border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] group align-top {{ $isSelected ? 'bg-[rgba(25,113,194,.12)]/50' : '' }}">
                                        <x-events::select-handle
                                            :uuid="$item->uuid"
                                            :index="$loop->index"
                                            :isSelected="$isSelected"
                                            toggle="toggleScheduleSelection"
                                            range="toggleScheduleRange"
                                            toggleAll="toggleAllSchedule" />
                                        <td class="px-3 py-1.5">
                                            @php
                                                $currentScheduleDate = $inlineSchedule[$item->uuid]['datum'] ?? null;
                                                $knownScheduleDates = $days->pluck('datum')->map(fn($d) => $d?->format('Y-m-d'))->filter()->all();
                                            @endphp
                                            <select wire:model.blur="inlineSchedule.{{ $item->uuid }}.datum"
                                                    class="w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-[0.68rem] font-mono bg-transparent focus:bg-white {{ $days->isEmpty() ? 'opacity-60' : '' }}"
                                                    @disabled($days->isEmpty())>
                                                <option value="">— Tag wählen —</option>
                                                @foreach($days as $d)
                                                    @php $val = $d->datum?->format('Y-m-d'); @endphp
                                                    @if($val)
                                                        <option value="{{ $val }}">{{ $d->datum->format('d.m.') }}@if($d->day_of_week) {{ $d->day_of_week }}@endif</option>
                                                    @endif
                                                @endforeach
                                                @if($currentScheduleDate && !in_array($currentScheduleDate, $knownScheduleDates, true))
                                                    <option value="{{ $currentScheduleDate }}">{{ \Carbon\Carbon::parse($currentScheduleDate)->format('d.m.Y') }} (kein Event-Tag)</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @include('events::partials.time-input', ['model' => 'inlineSchedule.'.$item->uuid.'.start_time', 'placeholder' => '—', 'class' => 'w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs font-mono bg-transparent focus:bg-white'])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @include('events::partials.time-input', ['model' => 'inlineSchedule.'.$item->uuid.'.end_time', 'placeholder' => '—', 'class' => 'w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs font-mono bg-transparent focus:bg-white'])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            <input wire:model.blur="inlineSchedule.{{ $item->uuid }}.beschreibung" type="text" placeholder="Beschreibung…" list="schedule-desc-options"
                                                   class="w-full border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs font-semibold text-[color:var(--nx-text)] bg-transparent focus:bg-white">
                                        </td>
                                        <td class="px-2 py-1.5">
                                            @php
                                                $currentRaum = $inlineSchedule[$item->uuid]['raum'] ?? '';
                                                $knownValues = array_column($eventRooms, 'value');
                                                $roomsForPicker = $eventRooms;
                                                if ($currentRaum && !in_array($currentRaum, $knownValues, true)) {
                                                    $roomsForPicker[] = ['value' => $currentRaum, 'short' => $currentRaum, 'label' => $currentRaum . ' (nicht mehr gebucht)'];
                                                }
                                            @endphp
                                            @include('events::partials.room-picker', [
                                                'model'       => 'inlineSchedule.'.$item->uuid.'.raum',
                                                'rooms'       => $roomsForPicker,
                                                'current'     => $currentRaum,
                                                'disabled'    => empty($eventRooms),
                                                'placeholder' => '—',
                                                'compact'     => true,
                                            ])
                                        </td>
                                        <td class="px-2 py-1.5">
                                            {{-- wie im Raeume-Tab: waechst mit dem Text --}}
                                            <textarea wire:model.blur="inlineSchedule.{{ $item->uuid }}.bemerkung" rows="1" placeholder="Bemerkung…"
                                                   x-data x-init="$el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'"
                                                   x-on:input="$el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'"
                                                   class="w-full resize-none overflow-hidden border border-transparent hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] rounded px-2 py-1 text-xs leading-snug italic text-[color:var(--nx-muted)] bg-transparent focus:bg-white"></textarea>
                                        </td>
                                        <td class="px-2 py-1.5 text-right">
                                            <button x-on:click="await $confirm(`Eintrag löschen?`) && $wire.deleteSchedule('{{ $item->uuid }}')"
                                                    class="opacity-0 group-hover:opacity-100 text-[color:var(--nx-danger)] hover:bg-[rgba(224,49,49,.08)] p-1 rounded">
                                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Inline Quick-Add --}}
                    <div class="p-3 bg-[color:var(--nx-hover)] border-t border-[color:var(--nx-line)]">
                        {{-- Wie im Raeume-Tab: dieselben Spaltenbreiten wie die
                             Tabelle darueber, damit jedes Feld unter seiner Spalte steht. --}}
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="w-[8px] shrink-0"></div>
                            <div class="w-[140px] shrink-0">
                                <select wire:model.defer="newScheduleInline.datum"
                                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)] {{ $days->isEmpty() ? 'opacity-60' : '' }}"
                                        @disabled($days->isEmpty())>
                                    <option value="">{{ $days->isEmpty() ? '— erst Termine anlegen —' : '— Tag wählen —' }}</option>
                                    @foreach($days as $d)
                                        @php $val = $d->datum?->format('Y-m-d'); @endphp
                                        @if($val)
                                            <option value="{{ $val }}">{{ $d->datum->format('d.m.') }}@if($d->day_of_week) {{ $d->day_of_week }}@endif</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="w-[70px] shrink-0">
                                @include('events::partials.time-input', ['model' => 'newScheduleInline.start_time', 'modifier' => 'defer', 'placeholder' => 'Von', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                            </div>
                            <div class="w-[70px] shrink-0">
                                @include('events::partials.time-input', ['model' => 'newScheduleInline.end_time', 'modifier' => 'defer', 'placeholder' => 'Bis', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                            </div>
                            <div class="min-w-[150px] flex-1">
                                <input wire:model.defer="newScheduleInline.beschreibung" type="text" placeholder="Beschreibung…"
                                       list="schedule-desc-options"
                                       wire:keydown.enter="addInlineSchedule"
                                       class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                @if(!empty($settings['schedule_descriptions']))
                                    <datalist id="schedule-desc-options">
                                        @foreach($settings['schedule_descriptions'] as $sd)
                                            <option value="{{ $sd }}">
                                        @endforeach
                                    </datalist>
                                @endif
                            </div>
                            <div class="w-[120px] shrink-0">
                                @include('events::partials.room-picker', [
                                    'model'       => 'newScheduleInline.raum',
                                    'rooms'       => $eventRooms,
                                    'current'     => $newScheduleInline['raum'] ?? '',
                                    'disabled'    => empty($eventRooms),
                                    'placeholder' => empty($eventRooms) ? 'keine Räume' : 'Raum',
                                    'compact'     => false,
                                ])
                            </div>
                            <div class="min-w-[110px] flex-1">
                                <input wire:model.defer="newScheduleInline.bemerkung" type="text" placeholder="Bemerk."
                                       class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                            </div>
                            <div class="shrink-0">
                                <x-nx-button variant="primary" wire:click="addInlineSchedule">
                                    @svg('heroicon-o-plus', 'w-3.5 h-3.5 inline') Add
                                </x-nx-button>
                            </div>
                        </div>
                        <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-2">Enter im Beschreibungsfeld oder Button zum Hinzufügen.</p>
                        {{-- Die Raum-Auswahl kennt nur die Raeume dieser Veranstaltung
                             (aus $eventRooms, also aus dem Tab "Raeume"). Das stand
                             nirgends - wer den Raum vermisste, suchte ihn in den
                             Stammdaten statt eine Zeile weiter oben anzulegen. --}}
                        <p class="mt-1 flex items-center gap-1.5 text-[0.6rem] text-[color:var(--nx-muted)]">
                            @svg('heroicon-o-information-circle', 'w-3.5 h-3.5 shrink-0 text-[color:var(--nx-info)]')
                            <span>Zur Auswahl stehen nur Räume, die im Tab <strong class="font-semibold text-[color:var(--nx-text)]">Räume</strong> für diese Veranstaltung angelegt sind.</span>
                        </p>
                    </div>
                </x-nx-panel>
            </div>
        @endif

        {{-- Notizen-Tab entfernt: Notizen werden inline in Basis (liefertext/absprache)
             und in Details (intern) als Streams verwaltet. --}}
        {{-- MR-Tab entfernt: Management-Report liegt jetzt im Details-Tab (Status-Cockpit). --}}

        {{-- ================= Modal: Day ================= --}}
        @include('events::partials.day-modal')

        {{-- ================= Modal: Booking ================= --}}
        <x-nx-modal wire:model="showBookingModal" size="md" :hideFooter="true">
            <x-slot name="header">{{ $editingBookingUuid ? 'Buchung bearbeiten' : 'Neue Buchung' }}</x-slot>

            <form wire:submit.prevent="saveBooking" class="space-y-4">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Location</label>
                    <select wire:model.live="bookingForm.location_id"
                            class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        <option value="">— Keine Location (freitext Raum) —</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->kuerzel }} — {{ $loc->name }}</option>
                        @endforeach
                    </select>
                    @error('bookingForm.location_id') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>

                @if($bookingModalWarning)
                    <div class="flex items-start gap-2 p-2.5 rounded-md bg-[rgba(232,89,12,.12)] border border-[rgba(232,89,12,0.30)]">
                        @svg('heroicon-o-exclamation-triangle', 'w-4 h-4 text-[color:var(--nx-warning)] flex-shrink-0 mt-0.5')
                        <p class="text-[0.68rem] text-[color:var(--nx-warning)] m-0">{{ $bookingModalWarning }} Buchung ist trotzdem möglich.</p>
                    </div>
                @endif
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Raum (freitext, Fallback)</label>
                    <input wire:model="bookingForm.raum" type="text" placeholder="z.B. BLUE — nur nutzen wenn keine Location passt"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Datum</label>
                        <input wire:model.live="bookingForm.datum" type="date"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Von</label>
                        @include('events::partials.time-input', ['model' => 'bookingForm.start_time', 'modifier' => 'defer', 'placeholder' => '10:00', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Bis</label>
                        @include('events::partials.time-input', ['model' => 'bookingForm.end_time', 'modifier' => 'defer', 'placeholder' => '18:00', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Personen</label>
                        <input wire:model="bookingForm.pers" type="text" placeholder="80"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                    <div wire:key="modal-bestuhlung-{{ $bookingForm['location_id'] ?? 'none' }}">
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Bestuhlung</label>
                        @include('events::partials.bestuhlung-select', [
                            'model'             => 'bookingForm.bestuhlung',
                            'modifier'          => null,
                            'locationId'        => $bookingForm['location_id'] ?? null,
                            'current'           => $bookingForm['bestuhlung'] ?? '',
                            'seatingByLocation' => $seatingByLocation,
                            'fallback'          => $settings['bestuhlung'] ?? [],
                            'placeholder'       => '—',
                            'class'             => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]',
                        ])
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Optionsrang</label>
                        <select wire:model="bookingForm.optionsrang"
                                class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                            @foreach($bookingRangs as $r)
                                <option value="{{ $r }}">{{ $r }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Option gültig bis</label>
                        <input wire:model="bookingForm.option_until" type="date"
                               title="Frist der Option — erscheint im Dashboard unter 'Wiedervorlage', wenn sie ablaeuft."
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Absprache</label>
                        <input wire:model="bookingForm.absprache" type="text"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                    <x-nx-button type="button" variant="secondary" wire:click="closeBookingModal">Abbrechen</x-nx-button>
                    <x-nx-button type="submit" variant="primary">Speichern</x-nx-button>
                </div>
            </form>
        </x-nx-modal>

        {{-- ================= Modal: Bulk-Booking (alle Termine uebernehmen) ================= --}}
        <x-nx-modal wire:model="showBulkBookingModal" size="md" :hideFooter="true">
            <x-slot name="header">Alle Termine übernehmen</x-slot>

            <form wire:submit.prevent="submitBulkBooking" class="space-y-4">
                <p class="text-[0.7rem] text-[color:var(--nx-muted)] -mt-1">
                    Es wird pro Termin eine Buchung angelegt. Beginn, Ende und Personenzahl stammen aus den jeweiligen Tagen.
                </p>

                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Raum</label>
                    @include('events::partials.location-picker', [
                        'model'       => 'bulkBookingForm.location_id',
                        'locations'   => $locations,
                        'current'     => $bulkBookingForm['location_id'] ?? '',
                        'placeholder' => 'Raum wählen …',
                    ])
                    <input wire:model="bulkBookingForm.raum" type="text" placeholder="…oder Raum-Kürzel als Freitext"
                           class="mt-2 w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    @error('bulkBookingForm.raum') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div wire:key="bulk-bestuhlung-{{ $bulkBookingForm['location_id'] ?? 'none' }}">
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Bestuhlung</label>
                        @include('events::partials.bestuhlung-select', [
                            'model'             => 'bulkBookingForm.bestuhlung',
                            'modifier'          => null,
                            'locationId'        => $bulkBookingForm['location_id'] ?? null,
                            'current'           => $bulkBookingForm['bestuhlung'] ?? '',
                            'seatingByLocation' => $seatingByLocation,
                            'fallback'          => $settings['bestuhlung'] ?? [],
                            'placeholder'       => '—',
                            'class'             => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]',
                        ])
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Optionsrang</label>
                        <select wire:model="bulkBookingForm.optionsrang"
                                class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                            @foreach($bookingRangs as $r)
                                <option value="{{ $r }}">{{ $r }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Absprache</label>
                    <input wire:model="bulkBookingForm.absprache" type="text"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                    <x-nx-button type="button" variant="secondary" wire:click="closeBulkBooking">Abbrechen</x-nx-button>
                    <x-nx-button type="submit" variant="primary">Übernehmen</x-nx-button>
                </div>
            </form>
        </x-nx-modal>

        {{-- ================= Modal: Schedule ================= --}}
        <x-nx-modal wire:model="showScheduleModal" size="md" :hideFooter="true">
            <x-slot name="header">{{ $editingScheduleUuid ? 'Ablauf-Eintrag bearbeiten' : 'Neuer Ablauf-Eintrag' }}</x-slot>

            <form wire:submit.prevent="saveSchedule" class="space-y-4">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Beschreibung *</label>
                    <input wire:model="scheduleForm.beschreibung" type="text" placeholder="Begrüßung / Empfang / ..." list="schedule-desc-options"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    @error('scheduleForm.beschreibung') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Datum</label>
                        <input wire:model="scheduleForm.datum" type="date"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Von</label>
                        @include('events::partials.time-input', ['model' => 'scheduleForm.start_time', 'modifier' => 'defer', 'placeholder' => '10:00', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Bis</label>
                        @include('events::partials.time-input', ['model' => 'scheduleForm.end_time', 'modifier' => 'defer', 'placeholder' => '11:00', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Raum</label>
                        <input wire:model="scheduleForm.raum" type="text"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                    <div>
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Bemerkung</label>
                        <input wire:model="scheduleForm.bemerkung" type="text"
                               class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    </div>
                </div>
                <div>
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input wire:model="scheduleForm.linked" type="checkbox"
                               class="w-4 h-4 accent-[var(--nx-accent)] cursor-pointer">
                        <span class="text-xs text-[color:var(--nx-text)]">Mit Auftrag verknüpft</span>
                    </label>
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                    <x-nx-button type="button" variant="secondary" wire:click="closeScheduleModal">Abbrechen</x-nx-button>
                    <x-nx-button type="submit" variant="primary">Speichern</x-nx-button>
                </div>
            </form>
        </x-nx-modal>

        {{-- ================= Modal: Note ================= --}}
        <x-nx-modal wire:model="showNoteModal" size="md" :hideFooter="true">
            <x-slot name="header">{{ $editingNoteUuid ? 'Notiz bearbeiten' : 'Neue Notiz' }}</x-slot>

            <form wire:submit.prevent="saveNote" class="space-y-4">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Typ *</label>
                    <select wire:model="noteForm.type"
                            class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        @foreach($noteTypes as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('noteForm.type') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Text *</label>
                    <textarea wire:model="noteForm.text" rows="6"
                              class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]"></textarea>
                    @error('noteForm.text') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Autor</label>
                    <input wire:model="noteForm.user_name" type="text"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                </div>
                <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                    <x-nx-button type="button" variant="secondary" wire:click="closeNoteModal">Abbrechen</x-nx-button>
                    <x-nx-button type="submit" variant="primary">Speichern</x-nx-button>
                </div>
            </form>
        </x-nx-modal>

        {{-- ================= Signatur-Pad (nativ, ohne Livewire) ================= --}}
        <div id="signature-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.6); z-index:9999; align-items:center; justify-content:center;">
            <div style="background:white; border-radius:10px; padding:20px; width:95%; max-width:560px; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <h3 style="font-size:1rem; font-weight:700; color:var(--nx-text); margin:0;" id="signature-title">Unterschrift</h3>
                    <button type="button" onclick="closeSignaturePad()" style="font-size:1.3rem; line-height:1; color:var(--nx-muted); background:none; border:none; cursor:pointer;">×</button>
                </div>
                <p style="font-size:0.75rem; color:var(--nx-muted); margin:0 0 10px 0;">Zeichnen Sie mit Maus oder Touch in das Feld. Der SHA-256 Hash des Events wird automatisch erfasst.</p>
                <canvas id="signature-canvas" width="520" height="180" style="border:1px solid var(--nx-line-strong); border-radius:6px; background:var(--nx-bg); touch-action:none; width:100%; height:180px; cursor:crosshair;"></canvas>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px; gap:8px;">
                    <button type="button" onclick="clearSignature()" style="padding:8px 14px; border:1px solid var(--nx-line-strong); background:white; color:var(--nx-text); border-radius:6px; font-size:0.75rem; cursor:pointer;">
                        Löschen
                    </button>
                    <div style="display:flex; gap:8px;">
                        <button type="button" onclick="closeSignaturePad()" style="padding:8px 14px; border:1px solid var(--nx-line-strong); background:white; color:var(--nx-text); border-radius:6px; font-size:0.75rem; cursor:pointer;">
                            Abbrechen
                        </button>
                        <button type="button" onclick="submitSignature()" style="padding:8px 18px; background:var(--nx-success); color:white; border:none; border-radius:6px; font-size:0.75rem; font-weight:600; cursor:pointer;">
                            Unterschrift speichern
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- @assets statt @once: Livewire 3 injiziert das Script einmalig in <head>
             und haelt es ueber wire:navigate/Tab-Wechsel persistent. Mit @once wurde
             der per Morph eingefuegte <script> nicht ausgefuehrt -> openSignaturePad
             war undefiniert -> "Jetzt unterschreiben" oeffnete das Modal nicht. --}}
        @assets
        <script>
            (function () {
                const state = { eventSlug: null, role: null, drawing: false, lastX: 0, lastY: 0, canvas: null, ctx: null };

                function getCsrfToken() {
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    return meta ? meta.getAttribute('content') : '';
                }

                function initCanvas() {
                    const canvas = document.getElementById('signature-canvas');
                    if (!canvas) return null;
                    const ctx = canvas.getContext('2d');
                    ctx.lineWidth = 2.2;
                    ctx.lineCap = 'round';
                    ctx.strokeStyle = 'var(--nx-text)';
                    return { canvas, ctx };
                }

                function pointerPos(e) {
                    const rect = state.canvas.getBoundingClientRect();
                    const scaleX = state.canvas.width / rect.width;
                    const scaleY = state.canvas.height / rect.height;
                    const x = (e.clientX ?? (e.touches && e.touches[0].clientX) ?? 0) - rect.left;
                    const y = (e.clientY ?? (e.touches && e.touches[0].clientY) ?? 0) - rect.top;
                    return { x: x * scaleX, y: y * scaleY };
                }

                function startDraw(e) {
                    e.preventDefault();
                    state.drawing = true;
                    const p = pointerPos(e);
                    state.lastX = p.x; state.lastY = p.y;
                }

                function draw(e) {
                    if (!state.drawing) return;
                    e.preventDefault();
                    const p = pointerPos(e);
                    state.ctx.beginPath();
                    state.ctx.moveTo(state.lastX, state.lastY);
                    state.ctx.lineTo(p.x, p.y);
                    state.ctx.stroke();
                    state.lastX = p.x; state.lastY = p.y;
                }

                function stopDraw() { state.drawing = false; }

                window.openSignaturePad = function (eventSlug, role) {
                    state.eventSlug = eventSlug;
                    state.role = role;
                    const modal = document.getElementById('signature-modal');
                    modal.style.display = 'flex';
                    document.getElementById('signature-title').textContent = role === 'left'
                        ? 'Unterschrift Projektleitung'
                        : 'Unterschrift Mitzeichnung';

                    setTimeout(() => {
                        const init = initCanvas();
                        if (!init) return;
                        state.canvas = init.canvas;
                        state.ctx = init.ctx;
                        clearSignature();

                        state.canvas.addEventListener('mousedown', startDraw);
                        state.canvas.addEventListener('mousemove', draw);
                        state.canvas.addEventListener('mouseup', stopDraw);
                        state.canvas.addEventListener('mouseleave', stopDraw);
                        state.canvas.addEventListener('touchstart', startDraw, { passive: false });
                        state.canvas.addEventListener('touchmove', draw, { passive: false });
                        state.canvas.addEventListener('touchend', stopDraw);
                    }, 30);
                };

                window.closeSignaturePad = function () {
                    document.getElementById('signature-modal').style.display = 'none';
                };

                window.clearSignature = function () {
                    if (!state.ctx) return;
                    state.ctx.clearRect(0, 0, state.canvas.width, state.canvas.height);
                };

                window.submitSignature = function () {
                    if (!state.canvas || !state.eventSlug || !state.role) return;
                    const dataUrl = state.canvas.toDataURL('image/png');

                    fetch(`/events/va/${state.eventSlug}/sign`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                        body: JSON.stringify({ role: state.role, signature: dataUrl }),
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.ok) {
                            closeSignaturePad();
                            window.location.reload();
                        } else {
                            alert('Fehler beim Speichern der Unterschrift.');
                        }
                    })
                    .catch(() => alert('Netzwerkfehler beim Speichern.'));
                };

                window.resetSignature = async function (eventSlug, role) {
                    const ok = await new Promise((resolve) => {
                        window.dispatchEvent(new CustomEvent('events-confirm-open', {
                            detail: { message: 'Unterschrift wirklich zurücksetzen?', title: 'Bestätigung', resolve },
                        }));
                    });
                    if (!ok) return;

                    fetch(`/events/va/${eventSlug}/sign/${role}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res.ok) window.location.reload();
                    });
                };
            })();
        </script>
        @endassets
        </div>
    </x-ui-page-container>
    @endif
</x-ui-page>
