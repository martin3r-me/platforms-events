@php
    use Platform\Events\Services\PositionAggregator;

    $fmt = $fmt ?? fn($v) => number_format((float)$v, 2, ',', '.');
    $bausteine = $bausteine ?? [];

    $bausteinMap = [];
    foreach ($bausteine as $b) {
        $bausteinMap[mb_strtolower(trim((string) ($b['name'] ?? '')))] = $b;
    }
    $isBaustein = fn(string $g) => isset($bausteinMap[mb_strtolower(trim($g))]);
    $rowInlineStyle = function (string $gruppe) use ($bausteinMap) {
        $b = $bausteinMap[mb_strtolower(trim($gruppe))] ?? null;
        if (!$b) return ['style' => '', 'nameStyle' => ''];
        return [
            'style'     => 'background: ' . ($b['bg'] ?? 'var(--nx-bg)') . ';',
            'nameStyle' => 'color: ' . ($b['text'] ?? 'var(--nx-muted)') . '; font-weight: 700; font-style: italic;',
        ];
    };

    $priceMode = (string) ($activeItem->price_mode ?? 'netto');
    $agg = PositionAggregator::aggregate($positions, $bausteine, $priceMode);
    $totalArticles = $agg['total_articles'];
    $isBrutto      = $agg['is_brutto'];
    $totalGesamt   = $isBrutto ? $agg['total_gross'] : $agg['total_net'];
@endphp
<div id="order-positions-editor-{{ $activeItem->id }}"
     x-data
     x-on:scroll-to-positions.window="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'center' }))"
     class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden shadow-sm">

    <div class="flex items-center justify-between px-4 py-2.5 bg-[color:var(--nx-bg)] border-b border-[color:var(--nx-line)] flex-wrap gap-2">
        <div class="flex items-center gap-2">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-warning)] rounded-sm"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Bestellpositionen</span>
            @php $posCount = $positions->count(); @endphp
            <select x-data
                    @change="
                        const next = $event.target.value;
                        if (next === @js($priceMode)) return;
                        if (@js($posCount) > 0) {
                            const ok = await $confirm(
                                'Preis-Modus wechseln auf „' + (next === 'brutto' ? 'Brutto' : 'Netto') + '“?\n\n' +
                                @js($posCount) + ' Position(en) werden entsprechend umgerechnet.'
                            );
                            if (!ok) {
                                $event.target.value = @js($priceMode);
                                return;
                            }
                        }
                        $wire.updateItemPriceMode(next);
                    "
                    class="border border-[color:var(--nx-line)] rounded px-1.5 py-0.5 text-[0.55rem] font-bold uppercase tracking-wide cursor-pointer bg-[color:var(--nx-surface)]
                           {{ $isBrutto ? 'text-[color:var(--nx-warning)]' : 'text-[color:var(--nx-muted)]' }}"
                    title="Preis-Modus des Vorgangs umschalten">
                <option value="netto"  @selected(!$isBrutto)>Netto</option>
                <option value="brutto" @selected($isBrutto)>Brutto</option>
            </select>
            <span class="text-[0.6rem] text-[color:var(--nx-muted)]">· {{ $totalArticles }} Artikel · Einkauf {{ $fmt($totalGesamt) }} €</span>
        </div>
        <div class="flex items-center gap-2">
            <label class="text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Status</label>
            <select wire:change="updateItemStatus($event.target.value)"
                    class="border border-[color:var(--nx-line-strong)] rounded-md px-2 py-1 text-[0.65rem] bg-[color:var(--nx-surface)] cursor-pointer font-semibold">
                @foreach(['Offen','Bestellt','Geliefert','Storno'] as $s)
                    <option value="{{ $s }}" @selected($activeItem->status === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <label class="text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Lieferant</label>
            <input type="text" value="{{ $activeItem->lieferant }}"
                   wire:change="updateItemLieferant($event.target.value)"
                   placeholder="—"
                   class="w-[140px] border border-[color:var(--nx-line)] rounded-md px-2 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
            <label class="text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]" title="Ob dieser Vorgang extern bestellt wird und einen Bestellschein bekommt.">Bestellschein</label>
            @php $ofMode = $activeItem->order_form_mode ?: 'auto'; @endphp
            <select wire:change="updateItemOrderFormMode($event.target.value)"
                    class="border border-[color:var(--nx-line-strong)] rounded-md px-2 py-1 text-[0.65rem] bg-[color:var(--nx-surface)] cursor-pointer font-semibold"
                    title="Auto: sichtbar, wenn der Vorgang externe (supplier) Positionen hat.">
                <option value="auto" @selected($ofMode === 'auto')>Auto{{ ($activeItemIsExternal ?? false) ? ' (an)' : ' (aus)' }}</option>
                <option value="on"   @selected($ofMode === 'on')>Ja</option>
                <option value="off"  @selected($ofMode === 'off')>Nein</option>
            </select>
        </div>
    </div>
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

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-[0.65rem] table-fixed" x-data="{ lastIdx: null }">
            @include('events::partials._position-table-columns', ['mode' => 'order'])
            <tbody data-sortable-action="reorderOrderPositions">
                @forelse($positions as $p)
                    @php
                        $rs = $rowInlineStyle((string) $p->gruppe);
                        $text = $isBaustein((string) $p->gruppe);
                        $isSelected = in_array($p->uuid, $selectedPositionUuids ?? [], true);
                    @endphp
                    <tr data-sortable-uuid="{{ $p->uuid }}" class="border-b border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] group {{ $isSelected ? 'bg-[rgba(25,113,194,.12)]/50' : '' }}" style="{{ $rs['style'] }}">
                        <x-events::select-handle
                            :uuid="$p->uuid"
                            :index="$loop->index"
                            :isSelected="$isSelected"
                            toggle="togglePositionSelection"
                            range="togglePositionRange"
                            toggleAll="toggleAllPositions" />
                        <td class="py-1.5 px-2.5 text-[color:var(--nx-muted)] truncate" title="{{ $p->gruppe }}">{{ $p->gruppe }}</td>
                        <td class="py-1.5 px-2 truncate" style="{{ $rs['nameStyle'] ?: '' }}" title="{{ $p->name }}">{{ $p->name }}</td>
                        <td class="py-1.5 px-1 text-right font-mono">{{ $text ? '' : $p->anz }}</td>
                        <td class="py-1.5 px-1 text-right font-mono text-[color:var(--nx-muted)]">{{ $text ? '' : $p->anz2 }}</td>
                        <td class="py-1.5 px-1 font-mono text-[color:var(--nx-muted)]">{{ $text ? '' : $p->start_time }}</td>
                        <td class="py-1.5 px-1 font-mono text-[color:var(--nx-muted)]">{{ $text ? '' : $p->end_time }}</td>
                        <td class="py-1.5 px-1 text-[color:var(--nx-muted)] truncate" title="{{ $p->gebinde }}">{{ $text ? '' : $p->gebinde }}</td>
                        <td class="py-1.5 px-1 text-right font-mono font-semibold">{{ $text ? '' : $fmt($p->ek) }}</td>
                        <td class="py-1.5 px-1 text-center text-[color:var(--nx-muted)]">{{ $text ? '' : $p->mwst }}</td>
                        <td class="py-1.5 px-1 text-right font-mono font-bold text-[color:var(--nx-danger)]">{{ $text ? '' : $fmt($p->gesamt) }}</td>
                        <td class="py-1.5 px-1 text-[color:var(--nx-muted)] italic truncate" title="{{ $p->bemerkung }}">{{ $p->bemerkung }}</td>
                        <td class="py-1.5 px-1 whitespace-nowrap">
                            <button x-on:click="await $confirm(`Position löschen?`) && $wire.deletePosition({{ $p->id }})"
                                    class="text-[color:var(--nx-danger)] hover:text-[color:var(--nx-danger)] p-0.5">
                                @svg('heroicon-o-trash', 'w-3 h-3')
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="py-6 text-center text-[0.7rem] text-[color:var(--nx-muted)]">
                            Noch keine Positionen. Fülle die Eingabefelder unten aus.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($positions->isNotEmpty())
                <tfoot>
                    <tr class="bg-[color:var(--nx-bg)] border-t-2 border-[color:var(--nx-line)]">
                        <td colspan="10" class="py-2 px-2.5 text-right text-[0.58rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">
                            Positionen <span class="text-[color:var(--nx-text)] font-mono ml-1">{{ $totalArticles }}</span> · Einkauf
                        </td>
                        <td class="py-2 px-1.5 text-right font-mono font-bold text-[color:var(--nx-danger)] text-[0.72rem]">{{ $fmt($totalGesamt) }} €</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
            <tbody class="bg-[color:var(--nx-bg)] border-t-2 border-[color:var(--nx-line-strong)]">
                <tr>
                    <td colspan="13" class="px-2.5 pt-2 pb-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="w-[3px] h-3 bg-[color:var(--nx-warning)] rounded-sm"></div>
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

                            <span class="text-[0.55rem] text-[color:var(--nx-faint)] ml-auto">Baustein wählen oder Gruppe/Typ frei eingeben.</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="w-[8px]"></td>
                    <td class="px-1.5 py-1.5 align-top">
                        <input wire:model="newPosition.gruppe" type="text" placeholder="Gruppe / Typ *"
                               list="order-gruppen-{{ $activeItem->id }}"
                               title="Pflicht – ohne Gruppe fehlt das Erlöskonto für die Buchhaltung"
                               class="w-full border border-[color:var(--nx-line)] rounded px-1.5 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                        <datalist id="order-gruppen-{{ $activeItem->id }}">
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
                                        @if(($art['ek'] ?? 0) > 0)
                                            <span class="text-[0.6rem] font-mono text-[color:var(--nx-muted)] flex-shrink-0">{{ number_format($art['ek'], 2, ',', '.') }} €</span>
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
                        <input wire:model.blur="newPosition.ek" type="number" step="0.01" placeholder="0,00"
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
                        <input wire:model="newPosition.bemerkung" type="text" placeholder="Bemerkung"
                               class="w-full border border-[color:var(--nx-line-strong)] rounded px-1.5 py-1 text-[0.65rem] bg-[color:var(--nx-surface)]">
                    </td>
                    <td class="px-1.5 py-1.5 align-top">
                        <button wire:click="addPosition"
                                class="w-full flex items-center justify-center gap-1 rounded bg-[color:var(--nx-warning)] hover:bg-[var(--nx-warning)] text-[color:var(--nx-on-accent)] border-0 cursor-pointer text-[0.65rem] font-semibold py-1 whitespace-nowrap"
                                title="Position hinzufügen">
                            @svg('heroicon-o-plus', 'w-3 h-3')
                        </button>
                    </td>
                </tr>
                <tr>
                    <td colspan="13" class="px-2.5 pt-0.5 pb-2">
                        <p class="text-[0.52rem] text-[color:var(--nx-faint)] m-0">
                            Enter im Bezeichnungs-Feld oder „+" zum Hinzufügen · Gesamt leer → Anz × EK wird berechnet.
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
