@php
    $fmt = $fmt ?? fn($v) => number_format((float)$v, 2, ',', '.');
    $dayItems = $dayItems ?? collect();

    // Live Artikel-Summe pro Tag (Positionen ohne Bausteine)
    $teamBausteinNames = collect(\Platform\Events\Services\SettingsService::bausteine($day->team_id ?? 0))
        ->map(fn ($b) => mb_strtolower(trim((string) ($b['name'] ?? ''))))
        ->filter()
        ->all();
    $isBausteinGruppe = fn ($g) => in_array(mb_strtolower(trim((string) $g)), $teamBausteinNames, true);
    $dayArtikelCount = $dayItems->reduce(function ($acc, $it) use ($isBausteinGruppe) {
        return $acc + ($it->posList ?? collect())->filter(fn ($p) => !$isBausteinGruppe($p->gruppe))->count();
    }, 0);
@endphp
<div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
    <div class="flex items-center justify-between px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]">
        <div class="flex items-center gap-2.5">
            <div class="w-1 h-5 rounded-sm flex-shrink-0" style="background: {{ $day->color ?? 'var(--nx-info)' }};"></div>
            <span class="text-[0.8rem] font-bold text-[color:var(--nx-text)]">{{ $day->label ?? $day->day_of_week }}</span>
            <span class="text-[0.62rem] text-[color:var(--nx-muted)]">
                {{ $day->datum?->format('d.m.Y') }}
                · {{ $dayItems->count() }} {{ $dayItems->count() === 1 ? 'Vorgang' : 'Vorgänge' }}
                · {{ $dayArtikelCount }} Artikel
            </span>
        </div>
        <div class="flex items-center gap-1.5">
            @if($dayItems->isNotEmpty())
                <button x-on:click="await $confirm(`Alle {{ $dayItems->count() }} Vorgänge dieses Tages in Bestellungen überführen?`) && $wire.convertAllQuoteItemsOfDayToOrder({{ $day->id }})"
                        class="flex items-center gap-1 px-2 py-1 rounded border border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] text-[0.6rem] font-bold cursor-pointer"
                        title="Alle Vorgänge dieses Tages in Bestellungen überführen">
                    @svg('heroicon-o-arrows-right-left', 'w-3 h-3')
                    Alle in Bestellung
                </button>
            @endif
            <button wire:click="openItemCreate({{ $day->id }})"
                    class="flex items-center gap-1.5 px-2.5 py-1 rounded bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 cursor-pointer text-[0.62rem] font-semibold">
                @svg('heroicon-o-plus', 'w-2.5 h-2.5')
                Neuer Vorgang
            </button>
        </div>
    </div>

    @if($dayItems->isEmpty())
        <div class="px-3.5 py-4 text-center text-[0.65rem] text-[color:var(--nx-muted)]">
            Noch keine Vorgänge — über „+ Neuer Vorgang" anlegen.
        </div>
    @else
        <div class="flex flex-wrap">
            @foreach($dayItems as $i => $v)
                @php
                    // Live-Zaehlung aus posList: Positionen gesamt + Artikel (ohne Bausteine)
                    $vPositions = $v->posList ?? collect();
                    $vBausteinNames = collect(\Platform\Events\Services\SettingsService::bausteine($v->team_id))
                        ->map(fn ($b) => mb_strtolower(trim((string) ($b['name'] ?? ''))))
                        ->filter()
                        ->all();
                    $vIsBaustein = fn ($g) => in_array(mb_strtolower(trim((string) $g)), $vBausteinNames, true);
                    $vPositionenCount = $vPositions->count();
                    $vArtikelCount = $vPositions->filter(fn ($p) => !$vIsBaustein($p->gruppe))->count();
                @endphp
                <div class="p-3.5 flex-1 min-w-[220px] flex flex-col gap-2.5 {{ $i > 0 ? 'border-l border-[color:var(--nx-line)]' : '' }}">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5">
                            <div class="w-[26px] h-[26px] rounded-md flex items-center justify-center flex-shrink-0"
                                 style="background: {{ ($day->color ?? 'var(--nx-info)').'20' }};">
                                @svg(strtolower($v->typ) === 'speisen' ? 'heroicon-o-shopping-cart' : 'heroicon-o-squares-2x2', 'w-3.5 h-3.5', ['style' => 'color: '.($day->color ?? 'var(--nx-info)').';'])
                            </div>
                            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">{{ $v->typ }}</span>
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <span class="text-[0.58rem] font-semibold px-1.5 py-0.5 rounded-full bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)] border border-[color:var(--nx-line)] whitespace-nowrap">{{ $v->status }}</span>
                            <button x-on:click="await $confirm(`Vorgang «{{ $v->typ }}» mit allen Positionen wirklich löschen?`) && $wire.deleteItem({{ $v->id }})"
                                    class="w-6 h-6 border border-[rgba(224,49,49,.3)] rounded bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] flex items-center justify-center flex-shrink-0">
                                @svg('heroicon-o-trash', 'w-2.5 h-2.5')
                            </button>
                        </div>
                    </div>

                    @if($vPositionenCount > 0)
                        <div class="grid grid-cols-3 gap-1.5">
                            <div class="bg-[color:var(--nx-bg)] rounded px-2 py-1.5 text-center">
                                <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $vArtikelCount }}</p>
                                <p class="text-[0.55rem] text-[color:var(--nx-muted)] mt-1 font-medium">Artikel</p>
                            </div>
                            <div class="bg-[color:var(--nx-bg)] rounded px-2 py-1.5 text-center">
                                <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $vPositionenCount }}</p>
                                <p class="text-[0.55rem] text-[color:var(--nx-muted)] mt-1 font-medium">Positionen</p>
                            </div>
                            <div class="bg-[rgba(47,158,68,.12)] rounded px-2 py-1.5 text-center">
                                <p class="text-[0.85rem] font-bold text-[color:var(--nx-success)] m-0 leading-none font-mono">{{ $fmt($v->umsatz) }}</p>
                                <p class="text-[0.55rem] text-[color:var(--nx-muted)] mt-1 font-medium">Umsatz €</p>
                            </div>
                        </div>
                    @else
                        <div class="px-2.5 py-1.5 bg-[color:var(--nx-bg)] rounded-md border border-dashed border-[color:var(--nx-line)] text-center">
                            <span class="text-[0.62rem] text-[color:var(--nx-faint)]">Noch keine Artikel</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        @if($vPositionenCount > 0)
                            @php
                                $positions = $vPositions;
                                $mwstSums = $positions
                                    ->groupBy(fn($p) => (string) ($p->mwst ?: '0%'))
                                    ->map(function ($group, $rate) {
                                        $net = (float) $group->sum('gesamt');
                                        $pct = (float) filter_var($rate, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                                        return ['rate' => $rate, 'pct' => $pct, 'tax' => round($net * ($pct / 100), 2)];
                                    })
                                    ->sortBy('pct')
                                    ->values();
                            @endphp
                            <div class="flex items-center gap-1.5 flex-wrap text-[0.58rem] text-[color:var(--nx-muted)]">
                                @foreach($mwstSums as $ms)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)]">
                                        MwSt {{ $ms['rate'] }}
                                        <span class="font-mono font-semibold text-[color:var(--nx-muted)]">{{ $fmt($ms['tax']) }} €</span>
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <span></span>
                        @endif
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button x-on:click="await $confirm(`Vorgang „{{ $v->typ }}“ mit allen Positionen in Bestellung überführen?`) && $wire.convertQuoteItemToOrder({{ $v->id }})"
                                    class="text-[0.6rem] font-semibold text-[color:var(--nx-warning)] hover:text-[color:var(--nx-warning)] flex items-center gap-1 bg-transparent border-0 cursor-pointer"
                                    title="Alle Positionen als Bestell-Vorgang kopieren">
                                @svg('heroicon-o-arrows-right-left', 'w-2.5 h-2.5')
                                In Bestellung
                            </button>
                            <button x-on:click="await $confirm(`Bestellung für „{{ $v->typ }}“ mit aktuellen Angebots-Positionen aktualisieren?`) && $wire.syncQuoteItemToOrder({{ $v->id }})"
                                    class="text-[0.6rem] font-semibold text-[color:var(--nx-info)] hover:text-[color:var(--nx-info)] flex items-center gap-1 bg-transparent border-0 cursor-pointer"
                                    title="Existierende Bestellung mit aktuellem Angebot synchronisieren">
                                @svg('heroicon-o-arrow-path', 'w-2.5 h-2.5')
                                Sync
                            </button>
                            <button wire:click="openPositions({{ $v->id }})"
                                    class="text-[0.62rem] font-semibold text-[color:var(--nx-info)] hover:text-[color:var(--nx-info)] flex items-center gap-1 bg-transparent border-0 cursor-pointer">
                                Öffnen
                                @svg('heroicon-o-chevron-right', 'w-2.5 h-2.5')
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
