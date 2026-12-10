<div class="space-y-4 max-w-[1100px]">
    @php
        $fmt = fn($v) => number_format((float)$v, 2, ',', '.');
        $fmtPct = fn($v) => number_format((float)$v, 1, ',', '');
        $dbColorHex = fn($pct) => $pct >= 30 ? 'var(--nx-success)' : ($pct >= 15 ? 'var(--nx-warning)' : 'var(--nx-danger)');
        $dbColorCls = fn($pct) => $pct >= 30 ? 'text-[color:var(--nx-success)]' : ($pct >= 15 ? 'text-[color:var(--nx-warning)]' : 'text-[color:var(--nx-danger)]');
    @endphp

    {{-- Header --}}
    <div class="flex items-start justify-between mb-4 flex-wrap gap-2.5">
        <div>
            <p class="text-[1rem] font-bold text-[color:var(--nx-text)]">Kalkulation · Deckungsbeitrag</p>
            <p class="text-xs text-[color:var(--nx-muted)]">Umsatz, Einkauf und DB-Analyse je Kostenbereich</p>
        </div>
    </div>

    {{-- Kennzahlen: dieselben Kacheln wie im Dashboard (x-nx-stat), damit die
         Zahlen ueberall gleich aussehen. Die Farbe sitzt im Icon, der Wert
         bleibt in der Textfarbe - so haelt es die Kachel im ganzen System. --}}
    <x-nx-stat-grid>
        <x-nx-stat label="Umsatz gesamt" :value="$fmt($gesamtUmsatz) . ' €'" hint="aus den Angebotspositionen"
            icon="heroicon-o-banknotes" accent="var(--nx-accent)" />
        <x-nx-stat label="EK gesamt" :value="$fmt($gesamtEk) . ' €'" hint="aus den Bestellpositionen"
            icon="heroicon-o-shopping-cart" accent="var(--nx-muted)" />
        <x-nx-stat label="DB gesamt" :value="$fmt($gesamtDb) . ' €'" hint="Umsatz minus Einkauf"
            icon="heroicon-o-arrow-trending-up"
            :accent="$gesamtDb >= 0 ? 'var(--nx-success)' : 'var(--nx-danger)'" />
        <x-nx-stat label="DB-Quote" :value="$fmtPct($gesamtDbPct) . ' %'" hint="Anteil am Umsatz"
            icon="heroicon-o-chart-pie" :accent="$dbColorHex($gesamtDbPct)" />
    </x-nx-stat-grid>

    @if(empty($kategorien))
        <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-8 text-center">
            <p class="text-sm text-[color:var(--nx-muted)] mb-0">
                Noch keine Kalkulationsdaten vorhanden. Lege Angebots- und Bestell-Positionen an, damit hier Umsatz und Einkauf je Kostenbereich erscheinen.
            </p>
        </div>
    @else
        {{-- Category Summary Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-2.5 mb-5">
            @foreach($kategorien as $kat)
                <button type="button" wire:click="toggleKat('{{ $kat['key'] }}')"
                        class="rounded-lg p-3.5 cursor-pointer transition text-left"
                        style="{{ $kat['open'] ? 'background: '.$kat['bg'].'; border: 1.5px solid '.$kat['color'].'55;' : 'background: var(--nx-surface); border: 1.5px solid var(--nx-line);' }}">
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-sm font-bold" style="color: {{ $kat['color'] }};">{{ $kat['label'] }}</span>
                        <div class="w-[7px] h-[7px] rounded-full" style="background: {{ $kat['color'] }};"></div>
                    </div>
                    <p class="text-xs text-[color:var(--nx-muted)] uppercase tracking-wider m-0 mb-0.5">Umsatz</p>
                    <p class="text-sm font-semibold text-[color:var(--nx-text)] m-0 mb-2 tabular-nums">{{ $fmt($kat['umsatz']) }} €</p>
                    <p class="text-xs text-[color:var(--nx-muted)] uppercase tracking-wider m-0 mb-0.5">DB</p>
                    <p class="text-sm font-bold m-0 mb-2 tabular-nums" style="color: {{ $dbColorHex($kat['dbPct']) }};">{{ $fmt($kat['db']) }} €</p>
                    <div class="bg-[color:var(--nx-line)] rounded-full h-[3px] overflow-hidden">
                        <div class="h-full rounded-full transition-all"
                             style="width: {{ min(max($kat['dbPct'], 0), 100) }}%; background: {{ $kat['color'] }};"></div>
                    </div>
                    <p class="text-xs font-bold mt-1 text-right tabular-nums" style="color: {{ $dbColorHex($kat['dbPct']) }};">{{ $fmtPct($kat['dbPct']) }} %</p>
                </button>
            @endforeach
        </div>

        {{-- Category Accordion Sections --}}
        <div class="flex flex-col gap-2">
            @foreach($kategorien as $kat)
                <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
                    <div wire:click="toggleKat('{{ $kat['key'] }}')"
                         class="flex items-center justify-between px-4 py-2.5 cursor-pointer transition"
                         style="{{ $kat['open'] ? 'background: '.$kat['bg'].'; border-left: 3px solid '.$kat['color'].';' : 'border-left: 3px solid var(--nx-line);' }}">
                        <div class="flex items-center gap-3.5 flex-wrap">
                            <span class="text-[0.78rem] font-bold text-[color:var(--nx-text)]">{{ $kat['label'] }}</span>
                            <span class="text-xs text-[color:var(--nx-muted)] tabular-nums">Umsatz: {{ $fmt($kat['umsatz']) }} €</span>
                            <span class="text-xs text-[color:var(--nx-muted)] tabular-nums">EK: {{ $fmt($kat['ek']) }} €</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold tabular-nums" style="color: {{ $dbColorHex($kat['dbPct']) }};">
                                DB: {{ $fmt($kat['db']) }} € · {{ $fmtPct($kat['dbPct']) }} %
                            </span>
                            <svg class="w-3.5 h-3.5 text-[color:var(--nx-muted)] transition-transform {{ $kat['open'] ? 'rotate-180' : '' }}"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </div>

                    @if($kat['open'])
                        <table class="w-full border-collapse text-xs">
                            <thead>
                                <tr class="bg-[color:var(--nx-bg)] border-t border-[color:var(--nx-line)] border-b border-[color:var(--nx-line)]">
                                    <th class="text-left py-1.5 px-3.5 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Tag</th>
                                    <th class="text-left py-1.5 px-2 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Datum</th>
                                    <th class="text-right py-1.5 px-2 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider whitespace-nowrap">Artikel · Pos</th>
                                    <th class="text-right py-1.5 px-2 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider whitespace-nowrap">Umsatz €</th>
                                    <th class="text-right py-1.5 px-2 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider whitespace-nowrap">EK €</th>
                                    <th class="text-right py-1.5 px-2 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider whitespace-nowrap">DB €</th>
                                    <th class="text-right py-1.5 px-2 text-[0.57rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider whitespace-nowrap">DB %</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($kat['rows'] as $row)
                                    <tr class="border-b border-[color:var(--nx-line)]">
                                        <td class="py-2 px-3.5 font-medium text-[color:var(--nx-text)] whitespace-nowrap">{{ $row['day_label'] }}</td>
                                        <td class="py-2 px-2 tabular-nums text-[color:var(--nx-muted)]">{{ $row['datum'] }}</td>
                                        <td class="py-2 px-2 text-right tabular-nums text-[color:var(--nx-text)]">{{ $row['articles'] }} · {{ $row['positionen'] }}</td>
                                        <td class="py-2 px-2 text-right tabular-nums text-[color:var(--nx-text)]">{{ $fmt($row['revenue']) }}</td>
                                        <td class="py-2 px-2 text-right tabular-nums text-[color:var(--nx-muted)]">{{ $fmt($row['cost']) }}</td>
                                        <td class="py-2 px-2 text-right tabular-nums font-semibold {{ $row['margin'] >= 0 ? 'text-[color:var(--nx-success)]' : 'text-[color:var(--nx-danger)]' }}">{{ $fmt($row['margin']) }}</td>
                                        <td class="py-2 px-2 text-right tabular-nums font-bold {{ $dbColorCls($row['marginPct']) }}">{{ $fmtPct($row['marginPct']) }} %</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-3 px-4 text-center text-[color:var(--nx-muted)] italic">Keine Tage mit Umsatz oder Einkauf für diesen Bereich.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-[color:var(--nx-bg)] border-t-2 border-[color:var(--nx-line)]">
                                    <td colspan="3" class="py-2 px-3.5 text-xs font-bold text-[color:var(--nx-text)]">{{ $kat['label'] }} gesamt</td>
                                    <td class="py-2 px-2 text-right tabular-nums font-bold text-[color:var(--nx-text)]">{{ $fmt($kat['umsatz']) }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums font-bold text-[color:var(--nx-danger)]">{{ $fmt($kat['ek']) }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums font-bold {{ $kat['db'] >= 0 ? 'text-[color:var(--nx-success)]' : 'text-[color:var(--nx-danger)]' }}">{{ $fmt($kat['db']) }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums font-bold {{ $dbColorCls($kat['dbPct']) }}">{{ $fmtPct($kat['dbPct']) }} %</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="text-xs text-[color:var(--nx-muted)] mt-4 text-center leading-relaxed">
            Umsatz wird aus Angebotspositionen je Event-Tag gezogen, EK aus den zugehörigen Bestellpositionen.<br>
            Artikelweise EK-Overrides (Lagerware, Eigenpersonal, Sponsor) folgen in einer späteren Etappe.
        </p>
    @endif
</div>
