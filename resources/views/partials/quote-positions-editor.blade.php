@php
    use Platform\Events\Services\PositionAggregator;

    $fmt = $fmt ?? fn($v) => number_format((float)$v, 2, ',', '.');
    $bausteine = $bausteine ?? [];

    // Index Baustein-Name (case-insensitive) → Baustein-Config (bg/text)
    $bausteinMap = [];
    foreach ($bausteine as $b) {
        $bausteinMap[mb_strtolower(trim((string) ($b['name'] ?? '')))] = $b;
    }
    $isBaustein = fn(string $g) => isset($bausteinMap[mb_strtolower(trim($g))]);

    // Inline-Style fuer die Zeile (Text-Zeile ohne Preis, Farbe aus Settings)
    $rowInlineStyle = function (string $gruppe) use ($bausteinMap) {
        $b = $bausteinMap[mb_strtolower(trim($gruppe))] ?? null;
        if (!$b) return ['style' => '', 'nameStyle' => ''];
        $bg   = $b['bg']   ?? 'var(--nx-bg)';
        $text = $b['text'] ?? 'var(--nx-muted)';
        return [
            'style'     => 'background: ' . $bg . ';',
            'nameStyle' => 'color: ' . $text . '; font-weight: 700; font-style: italic;',
        ];
    };

    $priceMode = (string) ($event->quote_price_mode ?? 'netto');
    $agg = PositionAggregator::aggregate($positions, $bausteine, $priceMode);
    $totalArticles = $agg['total_articles'];
    $mwstBreakdown = $agg['mwst_breakdown'];
    $totalNet      = $agg['total_net'];
    $totalGross    = $agg['total_gross'];
    $isBrutto      = $agg['is_brutto'];
    $totalGesamt   = $isBrutto ? $totalGross : $totalNet;
@endphp
<div id="positions-editor-{{ $activeItem->id }}"
     x-data
     x-on:scroll-to-positions.window="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'center' }))"
     class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden shadow-sm">

    {{-- Sub-Header mit Status + MwSt --}}
    <div class="flex items-center justify-between px-4 py-2.5 bg-[color:var(--nx-bg)] border-b border-[color:var(--nx-line)] flex-wrap gap-2">
        <div class="flex items-center gap-2">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-accent)] rounded-sm"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Positionen</span>
            @php $posCount = (int) ($eventWidePositionCount ?? 0); @endphp
            <select x-data
                    @change="
                        const next = $event.target.value;
                        if (next === @js($priceMode)) return;
                        if (@js($posCount) > 0) {
                            const ok = await $confirm(
                                'Preis-Modus des gesamten Angebots wechseln auf „' + (next === 'brutto' ? 'Brutto' : 'Netto') + '“?\n\n' +
                                @js($posCount) + ' Position(en) in allen Vorgängen werden umgerechnet.'
                            );
                            if (!ok) {
                                $event.target.value = @js($priceMode);
                                return;
                            }
                        }
                        $wire.updateQuotePriceMode(next);
                    "
                    class="border border-[color:var(--nx-line)] rounded px-1.5 py-0.5 text-[0.55rem] font-bold uppercase tracking-wide cursor-pointer bg-[color:var(--nx-surface)]
                           {{ $isBrutto ? 'text-[color:var(--nx-warning)]' : 'text-[color:var(--nx-muted)]' }}"
                    title="Preis-Modus des gesamten Angebots umschalten">
                <option value="netto"  @selected(!$isBrutto)>Netto</option>
                <option value="brutto" @selected($isBrutto)>Brutto</option>
            </select>
            <span class="text-[0.6rem] text-[color:var(--nx-muted)]">· {{ $totalArticles }} Artikel · {{ $fmt($totalGesamt) }} €</span>
        </div>
        <div class="flex items-center gap-2">
            @if(($eligibleFlatRates ?? collect())->isNotEmpty())
                <button wire:click="openFlatRatePicker({{ $activeItem->id }})" type="button"
                        class="flex items-center gap-1 px-2 py-1 rounded border border-[rgba(47,158,68,.3)] bg-[rgba(47,158,68,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-success)] text-[0.6rem] font-bold cursor-pointer"
                        title="Pauschal-Kalkulation anwenden">
                    @svg('heroicon-o-calculator', 'w-3 h-3')
                    Pauschale
                    @if(($activeFlatRateApplications ?? collect())->isNotEmpty())
                        <span class="ml-1 px-1 rounded bg-[color:var(--nx-success)] text-[color:var(--nx-on-accent)] text-[0.55rem]">{{ ($activeFlatRateApplications)->count() }}</span>
                    @endif
                </button>
            @endif
            @php
                $itemLocations = $this->locationsForItem($activeItem);
            @endphp
            @if($itemLocations->isNotEmpty())
                <button wire:click="openLocationPricingPicker({{ $activeItem->id }})" type="button"
                        class="flex items-center gap-1 px-2 py-1 rounded border border-[rgba(25,113,194,.25)] bg-[rgba(25,113,194,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-info)] text-[0.6rem] font-bold cursor-pointer"
                        title="Location-Preise einbuchen">
                    @svg('heroicon-o-map-pin', 'w-3 h-3')
                    Location-Preise
                </button>
            @endif
            <button x-on:click="await $confirm(`Vorgang „{{ $activeItem->typ }}“ mit allen Positionen in Bestellung überführen?`) && $wire.convertQuoteItemToOrder({{ $activeItem->id }})"
                    class="flex items-center gap-1 px-2 py-1 rounded border border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] text-[0.6rem] font-bold cursor-pointer"
                    title="Angebots-Vorgang als Bestell-Vorgang kopieren">
                @svg('heroicon-o-arrows-right-left', 'w-3 h-3')
                In Bestellung
            </button>
            <button x-on:click="await $confirm(`Bestellung mit aktuellen Angebots-Positionen aktualisieren?`) && $wire.syncQuoteItemToOrder({{ $activeItem->id }})"
                    class="flex items-center gap-1 px-2 py-1 rounded border border-[rgba(25,113,194,.25)] bg-[rgba(25,113,194,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-info)] text-[0.6rem] font-bold cursor-pointer"
                    title="Bestehende Bestellung synchronisieren">
                @svg('heroicon-o-arrow-path', 'w-3 h-3')
                Sync
            </button>
            <label class="text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Status</label>
            <select wire:change="updateItemStatus($event.target.value)"
                    class="border border-[color:var(--nx-line-strong)] rounded-md px-2 py-1 text-[0.65rem] bg-[color:var(--nx-surface)] cursor-pointer font-semibold">
                @foreach(['Entwurf','Angebot','Vertrag','Definitiv','Storno'] as $s)
                    <option value="{{ $s }}" @selected($activeItem->status === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @if(session('quoteSyncError'))
        <div class="px-4 py-2 bg-[rgba(232,89,12,.12)] border-b border-[rgba(232,89,12,0.30)] text-[0.68rem] text-[color:var(--nx-warning)]">
            {{ session('quoteSyncError') }}
        </div>
    @endif
    @if(session('positionError'))
        <div class="px-4 py-2 bg-[rgba(224,49,49,.12)] border-b border-[rgba(224,49,49,.3)] text-[0.68rem] text-[color:var(--nx-danger)] flex items-center gap-1.5">
            @svg('heroicon-o-exclamation-triangle', 'w-3.5 h-3.5')
            {{ session('positionError') }}
        </div>
    @endif

    <x-events::bulk-actionbar
        :count="count($selectedPositionUuids ?? [])"
        deleteAction="deleteSelectedPositions"
        clearAction="clearPositionSelection"
        label="Position"
        labelPlural="Positionen" />

    {{-- Positions-Tabelle. table-fixed + colgroup: Name nimmt den Rest, andere Spalten haben feste schmale Breiten. --}}
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-[0.65rem] table-fixed" x-data="{ lastIdx: null }">
            @include('events::partials._position-table-columns', ['mode' => 'quote'])
            <tbody data-sortable-action="reorderQuotePositions">
                @forelse($positions as $p)
                    @php
                        $rs = $rowInlineStyle((string) $p->gruppe);
                        $text = $isBaustein((string) $p->gruppe);
                        $inp = 'w-full border border-transparent hover:border-[color:var(--nx-line)] focus:border-[color:var(--nx-accent)] rounded px-1 py-0.5 text-[0.65rem] bg-transparent focus:bg-white';
                        $isSelected = in_array($p->uuid, $selectedPositionUuids ?? [], true);
                    @endphp
                    <tr wire:key="pos-{{ $p->id }}" data-sortable-uuid="{{ $p->uuid }}" class="border-b border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] group {{ $isSelected ? 'bg-[rgba(25,113,194,.12)]/50' : '' }}" style="{{ $rs['style'] }}">
                        <x-events::select-handle
                            :uuid="$p->uuid"
                            :index="$loop->index"
                            :isSelected="$isSelected"
                            toggle="togglePositionSelection"
                            range="togglePositionRange"
                            toggleAll="toggleAllPositions" />
                        <td class="py-1 px-2">
                            <input type="text" value="{{ $p->gruppe }}"
                                   x-data @blur="if ($el.value !== @js($p->gruppe)) $wire.updatePositionField({{ $p->id }}, 'gruppe', $el.value)"
                                   class="{{ $inp }} text-[color:var(--nx-muted)]">
                        </td>
                        <td class="py-1 px-1.5">
                            <input type="text" value="{{ $p->name }}"
                                   x-data @blur="if ($el.value !== @js($p->name)) $wire.updatePositionField({{ $p->id }}, 'name', $el.value)"
                                   style="{{ $rs['nameStyle'] ?: '' }}"
                                   class="{{ $inp }}">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="text" value="{{ $p->anz }}"
                                   x-data @blur="if ($el.value !== @js((string)$p->anz)) $wire.updatePositionField({{ $p->id }}, 'anz', $el.value)"
                                   class="{{ $inp }} font-mono text-right">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="text" value="{{ $p->anz2 }}"
                                   x-data @blur="if ($el.value !== @js((string)$p->anz2)) $wire.updatePositionField({{ $p->id }}, 'anz2', $el.value)"
                                   class="{{ $inp }} font-mono text-right text-[color:var(--nx-muted)]">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="text" value="{{ $p->start_time }}" maxlength="5" inputmode="numeric"
                                   x-data="{ invalid: false }"
                                   x-on:input="let v = $el.value.replace(/[^0-9]/g,'').substring(0,4); if (v.length >= 3) v = v.substring(0,2)+':'+v.substring(2); $el.value = v; invalid = false;"
                                   x-on:blur="const v = $el.value.trim(); const ok = v === '' || /^([01]?\d|2[0-3]):[0-5]\d$/.test(v); invalid = !ok; if (ok && v !== @js((string)$p->start_time)) $wire.updatePositionField({{ $p->id }}, 'start_time', v)"
                                   :class="invalid ? 'border-[rgba(224,49,49,.3)] bg-[rgba(224,49,49,.12)]' : ''"
                                   class="{{ $inp }} font-mono text-[color:var(--nx-muted)]">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="text" value="{{ $p->end_time }}" maxlength="5" inputmode="numeric"
                                   x-data="{ invalid: false }"
                                   x-on:input="let v = $el.value.replace(/[^0-9]/g,'').substring(0,4); if (v.length >= 3) v = v.substring(0,2)+':'+v.substring(2); $el.value = v; invalid = false;"
                                   x-on:blur="const v = $el.value.trim(); const ok = v === '' || /^([01]?\d|2[0-3]):[0-5]\d$/.test(v); invalid = !ok; if (ok && v !== @js((string)$p->end_time)) $wire.updatePositionField({{ $p->id }}, 'end_time', v)"
                                   :class="invalid ? 'border-[rgba(224,49,49,.3)] bg-[rgba(224,49,49,.12)]' : ''"
                                   class="{{ $inp }} font-mono text-[color:var(--nx-muted)]">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="text" value="{{ $p->gebinde }}"
                                   x-data @blur="if ($el.value !== @js((string)$p->gebinde)) $wire.updatePositionField({{ $p->id }}, 'gebinde', $el.value)"
                                   class="{{ $inp }} text-[color:var(--nx-muted)]">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="number" step="0.01" value="{{ $p->ek }}"
                                   x-data @blur="if (parseFloat($el.value) !== parseFloat(@js((string)$p->ek))) $wire.updatePositionField({{ $p->id }}, 'ek', $el.value)"
                                   class="{{ $inp }} font-mono text-right text-[color:var(--nx-faint)]">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="number" step="0.01" value="{{ $p->preis }}"
                                   x-data @blur="if (parseFloat($el.value) !== parseFloat(@js((string)$p->preis))) $wire.updatePositionField({{ $p->id }}, 'preis', $el.value)"
                                   class="{{ $inp }} font-mono text-right font-semibold">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <select x-data @change="$wire.updatePositionField({{ $p->id }}, 'mwst', $el.value)"
                                    class="{{ $inp }} text-center text-[color:var(--nx-muted)]">
                                @foreach(['0%','7%','19%'] as $m)
                                    <option value="{{ $m }}" @selected($p->mwst === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            <input type="number" step="0.01" value="{{ $p->gesamt }}"
                                   x-data @blur="if (parseFloat($el.value) !== parseFloat(@js((string)$p->gesamt))) $wire.updatePositionField({{ $p->id }}, 'gesamt', $el.value)"
                                   class="{{ $inp }} font-mono text-right font-bold text-[color:var(--nx-success)]">
                        </td>
                        <td class="py-1 px-1 {{ $text ? 'opacity-40' : '' }}">
                            @php $hasOverride = !empty($p->beverage_mode); @endphp
                            <select wire:change="setPositionBeverageMode({{ $p->id }}, $event.target.value)"
                                    title="{{ $hasOverride ? 'Position-Override: ' . $p->beverage_mode : 'Erbt vom Vorgang' . ($activeItem->beverage_mode ? ' (' . $activeItem->beverage_mode . ')' : '') }}"
                                    class="{{ $inp }} text-[0.6rem] {{ $hasOverride ? 'text-[color:var(--nx-warning)] font-semibold' : 'text-[color:var(--nx-faint)]' }}">
                                <option value="__inherit__" @selected(!$hasOverride)>⤴ Vorgang</option>
                                @foreach(($beverageModes ?? []) as $mode)
                                    <option value="{{ $mode }}" @selected($p->beverage_mode === $mode)>{{ $mode }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="py-1 px-1">
                            <input type="text" value="{{ $p->bemerkung }}"
                                   x-data @blur="if ($el.value !== @js((string)$p->bemerkung)) $wire.updatePositionField({{ $p->id }}, 'bemerkung', $el.value)"
                                   class="{{ $inp }} text-[color:var(--nx-muted)] italic">
                        </td>
                        <td class="py-1 px-1 whitespace-nowrap">
                            <button x-on:click="await $confirm(`Position löschen?`) && $wire.deletePosition({{ $p->id }})"
                                    class="text-[color:var(--nx-danger)] hover:text-[color:var(--nx-danger)] p-0.5 opacity-0 group-hover:opacity-100">
                                @svg('heroicon-o-trash', 'w-3 h-3')
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="py-6 text-center text-[0.7rem] text-[color:var(--nx-muted)]">
                            Noch keine Positionen. Fülle die Eingabefelder unten aus oder nutze „Headline" / „Speisentexte" / „Trenntext" als Gruppe für Text-Zeilen.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($positions->isNotEmpty())
                <tfoot>
                    <tr class="bg-[color:var(--nx-bg)] border-t-2 border-[color:var(--nx-line)]">
                        <td colspan="11" class="py-2 px-2.5 text-right text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">
                            Positionen <span class="text-[color:var(--nx-text)] font-mono ml-1">{{ $totalArticles }}</span> · Netto
                        </td>
                        <td class="py-2 px-1.5 text-right font-mono font-semibold text-[color:var(--nx-muted)] text-[0.7rem]">{{ $fmt($totalNet) }} €</td>
                        <td colspan="3"></td>
                    </tr>
                    @foreach($mwstBreakdown as $row)
                        <tr class="bg-[color:var(--nx-bg)]">
                            <td colspan="11" class="py-1 px-2.5 text-right text-[0.56rem] text-[color:var(--nx-muted)]">
                                MwSt {{ $row['rate'] }} <span class="text-[color:var(--nx-muted)]">(von Netto {{ $fmt($row['net']) }} €)</span>
                            </td>
                            <td class="py-1 px-1.5 text-right font-mono text-[color:var(--nx-muted)] text-[0.65rem]">{{ $fmt($row['tax']) }} €</td>
                            <td colspan="3"></td>
                        </tr>
                    @endforeach
                    <tr class="bg-[color:var(--nx-bg)] border-t border-[color:var(--nx-line)]">
                        <td colspan="11" class="py-2 px-2.5 text-right text-[0.6rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">
                            Gesamt (brutto)
                        </td>
                        <td class="py-2 px-1.5 text-right font-mono font-bold text-[color:var(--nx-success)] text-[0.75rem]">{{ $fmt($totalGross) }} €</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            @endif
            {{-- Add-Row: Spalten richten sich automatisch nach der Tabelle aus --}}
            <tbody class="bg-[color:var(--nx-bg)] border-t-2 border-[color:var(--nx-line-strong)]">
                <tr>
                    <td colspan="15" class="px-2.5 pt-2 pb-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="w-[3px] h-3 bg-[color:var(--nx-accent)] rounded-sm"></div>
                            <span class="text-[0.62rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Neue Position</span>

                            @if(!empty($bausteine))
                                <div x-data="{
                                        open: false,
                                        pos: { top: 0, left: 0 },
                                        recalc() {
                                            const r = this.$refs.trigger.getBoundingClientRect();
                                            this.pos = { top: r.bottom + window.scrollY + 4, left: r.left + window.scrollX };
                                        },
                                        toggle() {
                                            if (!this.open) this.recalc();
                                            this.open = !this.open;
                                        }
                                     }"
                                     @keydown.escape.window="open = false"
                                     @resize.window="open = false"
                                     @scroll.window.passive="open = false"
                                     class="relative">
                                    <button type="button" x-ref="trigger" @click="toggle()"
                                            class="flex items-center gap-1 px-2 py-0.5 rounded border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-accent-soft)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-accent)] text-[0.6rem] font-bold cursor-pointer">
                                        @svg('heroicon-o-rectangle-stack', 'w-3 h-3')
                                        Baustein
                                        <svg class="w-2 h-2 transition-transform" :class="open ? 'rotate-180' : ''"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <template x-teleport="body">
                                        <div x-show="open" x-cloak
                                             @click.outside="open = false"
                                             :style="'position:absolute; top:' + pos.top + 'px; left:' + pos.left + 'px; z-index:9999; min-width:180px;'"
                                             class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md p-1 shadow-[var(--nx-shadow-pop)]">
                                            @foreach($bausteine as $b)
                                                <button type="button"
                                                        wire:click="$set('newPosition.gruppe', @js($b['name'] ?? ''))"
                                                        @click="open = false"
                                                        class="flex items-center gap-2 w-full px-2.5 py-1.5 rounded hover:bg-[color:var(--nx-hover)] text-left text-[0.65rem] font-medium text-[color:var(--nx-text)]">
                                                    <span class="w-2.5 h-2.5 rounded-sm flex-shrink-0"
                                                          style="background: {{ $b['bg'] ?? 'var(--nx-bg)' }}; border: 1px solid {{ $b['text'] ?? 'var(--nx-muted)' }};"></span>
                                                    <span>{{ $b['name'] ?? '' }}</span>
                                                </button>
                                            @endforeach
                                            <div class="border-t border-[color:var(--nx-line)] mt-1 pt-1">
                                                <a href="{{ route('events.settings') }}"
                                                   class="flex items-center gap-1.5 px-2.5 py-1.5 text-[0.6rem] text-[color:var(--nx-faint)] hover:text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)] rounded no-underline">
                                                    @svg('heroicon-o-cog-6-tooth', 'w-3 h-3')
                                                    Bausteine verwalten
                                                </a>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            @endif

                            <span class="text-[0.55rem] text-[color:var(--nx-faint)] ml-auto">Baustein wählen oder Gruppe/Typ frei eingeben — Text-Zeilen ohne Preis.</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="w-[8px]"></td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model="newPosition.gruppe" type="text" placeholder="Gruppe / Typ *"
                               list="quote-gruppen-{{ $activeItem->id }}"
                               title="Pflicht – ohne Gruppe fehlt das Erlöskonto für die Buchhaltung"
                               class="w-full border border-[color:var(--nx-line)] rounded px-1.5 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                        <datalist id="quote-gruppen-{{ $activeItem->id }}">
                            @foreach(($allowedGruppen ?? []) as $g)
                                <option value="{{ $g }}"></option>
                            @endforeach
                        </datalist>
                    </td>
                    <td class="px-1.5 py-1.5 align-top relative" x-data="{ showArticles: false }">
                        <div class="flex gap-1">
                            @if(!empty($catalogs ?? []))
                                <select wire:model.live="catalogFilter"
                                        class="border border-[color:var(--nx-line-strong)] rounded px-1 py-1 text-[0.6rem] bg-[color:var(--nx-surface)] flex-shrink-0 max-w-[100px]"
                                        title="Katalog-Filter">
                                    <option value="">Alle</option>
                                    @foreach($catalogs as $cat)
                                        <option value="{{ $cat['id'] }}">{{ $cat['name'] }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <input wire:model.live.debounce.300ms="newPosition.name" type="text" placeholder="Bezeichnung / Artikel suchen"
                                   @keydown.enter.prevent="$wire.set('newPosition.name', $event.target.value, false); $wire.addPosition()"
                                   @focus="showArticles = true"
                                   @click.outside="showArticles = false"
                                   class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                        </div>
                        @if($articleMatches->isNotEmpty())
                            <div x-show="showArticles" x-cloak
                                 class="absolute left-0 right-0 top-full mt-1 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded shadow-[var(--nx-shadow-pop)] z-50 max-h-64 overflow-y-auto min-w-[320px]">
                                @foreach($articleMatches as $art)
                                    <button type="button"
                                            wire:click="pickArticle({{ $art['id'] }})"
                                            @click="showArticles = false"
                                            class="w-full flex items-center gap-2 px-2 py-1.5 text-left hover:bg-[color:var(--nx-hover)] transition border-0 bg-transparent cursor-pointer">
                                        <span class="text-[0.58rem] font-mono font-bold text-[color:var(--nx-muted)] min-w-[70px] flex-shrink-0">{{ $art['article_number'] }}</span>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-[0.65rem] text-[color:var(--nx-text)] truncate">{{ $art['name'] }}</div>
                                            @if($art['gebinde'] ?? null)
                                                <div class="text-[0.55rem] text-[color:var(--nx-faint)]">{{ $art['gebinde'] }}</div>
                                            @endif
                                        </div>
                                        @if(($art['vk'] ?? 0) > 0)
                                            <span class="text-[0.6rem] font-mono text-[color:var(--nx-muted)] flex-shrink-0">{{ number_format($art['vk'], 2, ',', '.') }} €</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model.blur="newPosition.anz" type="text" placeholder="0"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] font-mono text-right bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model.blur="newPosition.anz2" type="text" placeholder="0"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] font-mono text-right bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model.blur="newPosition.start_time" type="text" placeholder="HH:MM" maxlength="5"
                               inputmode="numeric"
                               x-data
                               x-on:input="let v = $el.value.replace(/[^0-9]/g, '').substring(0, 4); if (v.length >= 3) v = v.substring(0, 2) + ':' + v.substring(2); $el.value = v;"
                               class="w-full border border-[color:var(--nx-line)] rounded px-1.5 py-1 text-[0.65rem] font-mono bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model.blur="newPosition.end_time" type="text" placeholder="HH:MM" maxlength="5"
                               inputmode="numeric"
                               x-data
                               x-on:input="let v = $el.value.replace(/[^0-9]/g, '').substring(0, 4); if (v.length >= 3) v = v.substring(0, 2) + ':' + v.substring(2); $el.value = v;"
                               class="w-full border border-[color:var(--nx-line)] rounded px-1.5 py-1 text-[0.65rem] font-mono bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model="newPosition.gebinde" type="text" placeholder="1 Stk."
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model="newPosition.ek" type="number" step="0.01" placeholder="0,00"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] font-mono text-right bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model.blur="newPosition.preis" type="number" step="0.01" placeholder="0,00"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] font-mono text-right bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <select wire:model="newPosition.mwst"
                                class="w-full border border-[color:var(--nx-line-strong)] rounded px-1 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                            <option value="0%">0%</option>
                            <option value="7%">7%</option>
                            <option value="19%">19%</option>
                        </select>
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model.blur="newPosition.gesamt" type="number" step="0.01" placeholder="auto"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] font-mono text-right bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        {{-- Modus-Spalte: neue Positionen erben standardmaessig vom Vorgang.
                             Override kann nach dem Anlegen pro Position gesetzt werden. --}}
                        <span class="block text-[0.55rem] text-[color:var(--nx-faint)] italic text-center py-1">⤴</span>
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model="newPosition.bemerkung" type="text" placeholder="Bemerkung"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <button wire:click="addPosition"
                                class="w-full flex items-center justify-center gap-1 rounded bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 cursor-pointer text-[0.65rem] font-semibold py-1 whitespace-nowrap"
                                title="Position hinzufügen">
                            @svg('heroicon-o-plus', 'w-3 h-3')
                        </button>
                    </td>
                </tr>
                <tr>
                    <td colspan="15" class="px-2.5 pt-0.5 pb-2">
                        <p class="text-[0.52rem] text-[color:var(--nx-faint)] m-0">
                            Enter im Bezeichnungs-Feld oder „+" zum Hinzufügen · Gesamt leer → Anz × Preis wird berechnet.
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
