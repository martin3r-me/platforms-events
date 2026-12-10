{{--
    Kalkulation - derselbe Aufbau wie Ablauf und Raeume: eine Kachel, darin
    die Kopfzeile mit Akzentbalken, graue Streifen als Gruppen und flache
    Zeilen mit Hairline dazwischen.

    Vorher waren es zwei getrennte Raster aus eigenen Karten mit farbigen
    Rahmen und Fortschrittsbalken - dieselben Zahlen, aber ein Bausatz, den
    es sonst nirgends im Modul gibt.
--}}
<div class="pt-1 space-y-4">
    @php
        $fmt = fn($v) => number_format((float)$v, 2, ',', '.');
        $fmtPct = fn($v) => number_format((float)$v, 1, ',', '');
        $dbColorHex = fn($pct) => $pct >= 30 ? 'var(--nx-success)' : ($pct >= 15 ? 'var(--nx-warning)' : 'var(--nx-danger)');
        $dbColorCls = fn($pct) => $pct >= 30 ? 'text-[color:var(--nx-success)]' : ($pct >= 15 ? 'text-[color:var(--nx-warning)]' : 'text-[color:var(--nx-danger)]');
    @endphp

    {{-- Kennzahlen: dieselben Kacheln wie im Dashboard (x-nx-stat). Die Farbe
         sitzt im Icon, der Wert bleibt in der Textfarbe. --}}
    <x-nx-stat-grid :cols="5">
        <x-nx-stat label="Umsatz gesamt" :value="$fmt($gesamtUmsatz) . ' €'" hint="aus den Angebotspositionen"
            icon="heroicon-o-banknotes" accent="var(--nx-accent)" />
        <x-nx-stat label="EK gesamt" :value="$fmt($gesamtEk) . ' €'" hint="aus den Bestellpositionen"
            icon="heroicon-o-shopping-cart" accent="var(--nx-muted)" />
        <x-nx-stat label="DB gesamt" :value="$fmt($gesamtDb) . ' €'" hint="Umsatz minus Einkauf"
            icon="heroicon-o-arrow-trending-up"
            :accent="$gesamtDb >= 0 ? 'var(--nx-success)' : 'var(--nx-danger)'" />
        <x-nx-stat label="DB-Quote" :value="$fmtPct($gesamtDbPct) . ' %'" hint="Anteil am Umsatz"
            icon="heroicon-o-chart-pie" :accent="$dbColorHex($gesamtDbPct)" />
        <x-nx-stat label="Umsatz je Gast"
            :value="$gesamtPax > 0 ? $fmt($gesamtUmsatz / $gesamtPax) . ' €' : '—'"
            :hint="$gesamtPax > 0 ? $gesamtPax . ' Gäste über alle Tage' : 'keine Personenzahl im Tab Basis'"
            icon="heroicon-o-user-group" accent="var(--nx-info)" />
    </x-nx-stat-grid>

    <x-nx-panel>
        <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Deckungsbeitrag</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ count($kategorien) }} {{ count($kategorien) === 1 ? 'Kostenbereich' : 'Kostenbereiche' }}
                </div>
            </div>
            @if (count($kategorien) > 0)
                @php
                    $katKeys   = array_column($kategorien, 'key');
                    $alleOffen = ! in_array(false, array_column($kategorien, 'open'), true);
                @endphp
                <x-nx-button class="ml-auto" wire:click="setAlleKat({{ \Illuminate\Support\Js::from($katKeys) }}, {{ $alleOffen ? 'false' : 'true' }})"
                    title="{{ $alleOffen ? 'Alle Kostenbereiche zuklappen' : 'Alle Kostenbereiche aufklappen' }}">
                    @svg($alleOffen ? 'heroicon-o-chevron-double-up' : 'heroicon-o-chevron-double-down', 'w-3.5 h-3.5')
                    <span>{{ $alleOffen ? 'Alles einklappen' : 'Alles ausklappen' }}</span>
                </x-nx-button>
            @endif
        </div>

        @forelse ($kategorien as $kat)
            {{-- Gruppenstreifen wie die Tageszeile im Ablauf: anklickbar, klappt
                 die Tage des Bereichs darunter auf. --}}
            {{-- Ab dem zweiten Bereich eine kraeftige Linie darueber: die
                 Hairline der Zeilen reicht nicht, um einen Bereich vom
                 naechsten zu trennen. Die Farbe steht im style-Attribut, weil
                 eine zweite border-Klasse auch die untere Hairline faerben
                 wuerde. --}}
            <button type="button" wire:click="toggleKat('{{ $kat['key'] }}')"
                @style(['border-top-color: var(--nx-line-strong)' => ! $loop->first])
                class="flex w-full items-center gap-2 {{ $loop->first ? '' : 'border-t-2' }} border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-2 text-left transition-colors hover:bg-[color:var(--nx-hover)]">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background: {{ $kat['color'] }}"></span>
                <span class="text-xs font-bold text-[color:var(--nx-text)]">{{ $kat['label'] }}</span>
                <span class="ml-auto flex items-center gap-3 text-xs tabular-nums text-[color:var(--nx-muted)]">
                    <span class="hidden sm:inline">Umsatz {{ $fmt($kat['umsatz']) }} €</span>
                    <span class="hidden md:inline">EK {{ $fmt($kat['ek']) }} €</span>
                    <span class="font-semibold {{ $kat['ohneEk'] ? 'text-[color:var(--nx-warning)]' : $dbColorCls($kat['dbPct']) }}">
                        DB {{ $fmt($kat['db']) }} €{{ $kat['ohneEk'] ? ' · kein EK' : ' · ' . $fmtPct($kat['dbPct']) . ' %' }}
                    </span>
                </span>
                @svg('heroicon-o-chevron-down', 'w-3.5 h-3.5 shrink-0 text-[color:var(--nx-faint)] transition-transform ' . ($kat['open'] ? 'rotate-180' : ''))
            </button>

            @if($kat['open'])
                <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-1 text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">
                    <span class="w-[140px] shrink-0">Tag</span>
                    <span class="w-[110px] shrink-0">Datum</span>
                    <span class="w-[70px] shrink-0 text-right">Art. · Pos</span>
                    <span class="w-[70px] shrink-0 text-right">Gäste</span>
                    <span class="flex-1 text-right">€ / Gast</span>
                    <span class="flex-1 text-right">Umsatz €</span>
                    <span class="flex-1 text-right">EK €</span>
                    <span class="flex-1 text-right">DB €</span>
                    <span class="w-[70px] shrink-0 text-right">DB %</span>
                    <span class="w-[18px] shrink-0"></span>
                </div>

                @forelse ($kat['rows'] as $row)
                    {{-- Die Zeile fuehrt in den Angebots-Vorgang dieses Tages,
                         das Symbol am Ende in die Bestellung. Beides laeuft
                         ueber die Elternkomponente, die den Reiter umschaltet. --}}
                    <div wire:click="$parent.openQuoteDay({{ $row['day_id'] }})"
                        title="Angebot dieses Tages öffnen"
                        class="group flex cursor-pointer items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-2 text-xs transition-colors hover:bg-[color:var(--nx-hover)]">
                        <span class="w-[140px] shrink-0 truncate font-medium text-[color:var(--nx-text)]">{{ $row['day_label'] }}</span>
                        <span class="w-[110px] shrink-0 tabular-nums text-[color:var(--nx-muted)]">{{ $row['datum'] }}</span>
                        <span class="w-[70px] shrink-0 text-right tabular-nums text-[color:var(--nx-muted)]">{{ $row['articles'] }} · {{ $row['positionen'] }}</span>
                        <span class="w-[70px] shrink-0 text-right tabular-nums text-[color:var(--nx-muted)]">{{ $row['pax'] > 0 ? $row['pax'] : '—' }}</span>
                        <span class="flex-1 text-right tabular-nums text-[color:var(--nx-muted)]">{{ $row['proKopf'] !== null ? $fmt($row['proKopf']) : '—' }}</span>
                        <span class="flex-1 text-right tabular-nums text-[color:var(--nx-text)]">{{ $fmt($row['revenue']) }}</span>
                        <span class="flex-1 text-right tabular-nums text-[color:var(--nx-muted)]">{{ $fmt($row['cost']) }}</span>
                        <span class="flex-1 text-right tabular-nums font-semibold {{ $row['margin'] >= 0 ? 'text-[color:var(--nx-success)]' : 'text-[color:var(--nx-danger)]' }}">{{ $fmt($row['margin']) }}</span>
                        @if ($row['ohneEk'])
                            <span class="w-[70px] shrink-0 text-right text-[10px] font-semibold text-[color:var(--nx-warning)]"
                                  title="Zu diesem Tag gibt es keine Bestellposition - der Deckungsbeitrag ist deshalb noch nicht aussagekräftig">kein EK</span>
                        @else
                            <span class="w-[70px] shrink-0 text-right tabular-nums font-semibold {{ $dbColorCls($row['marginPct']) }}">{{ $fmtPct($row['marginPct']) }} %</span>
                        @endif
                        <span wire:click.stop="$parent.openOrderDay({{ $row['day_id'] }})"
                              title="Bestellung dieses Tages öffnen"
                              class="shrink-0 rounded p-0.5 text-[color:var(--nx-faint)] opacity-0 transition hover:bg-[color:var(--nx-hover)] hover:text-[color:var(--nx-text)] group-hover:opacity-100">
                            @svg('heroicon-o-shopping-cart', 'w-3.5 h-3.5')
                        </span>
                    </div>
                @empty
                    <div class="border-b border-[color:var(--nx-line)] px-4 py-3 text-center text-xs italic text-[color:var(--nx-muted)]">
                        Keine Tage mit Umsatz oder Einkauf für diesen Bereich.
                    </div>
                @endforelse

                <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-2 text-xs">
                    <span class="w-[140px] shrink-0 font-semibold text-[color:var(--nx-text)]">{{ $kat['label'] }} gesamt</span>
                    <span class="w-[110px] shrink-0"></span>
                    <span class="w-[70px] shrink-0"></span>
                    <span class="w-[70px] shrink-0"></span>
                    <span class="flex-1"></span>
                    <span class="flex-1 text-right tabular-nums font-semibold text-[color:var(--nx-text)]">{{ $fmt($kat['umsatz']) }}</span>
                    <span class="flex-1 text-right tabular-nums font-semibold text-[color:var(--nx-muted)]">{{ $fmt($kat['ek']) }}</span>
                    <span class="flex-1 text-right tabular-nums font-semibold {{ $kat['db'] >= 0 ? 'text-[color:var(--nx-success)]' : 'text-[color:var(--nx-danger)]' }}">{{ $fmt($kat['db']) }}</span>
                    @if ($kat['ohneEk'])
                        <span class="w-[70px] shrink-0 text-right text-[10px] font-semibold text-[color:var(--nx-warning)]">kein EK</span>
                    @else
                        <span class="w-[70px] shrink-0 text-right tabular-nums font-semibold {{ $dbColorCls($kat['dbPct']) }}">{{ $fmtPct($kat['dbPct']) }} %</span>
                    @endif
                    <span class="w-[18px] shrink-0"></span>
                </div>
            @endif
        @empty
            <div class="px-4 py-8 text-center text-xs text-[color:var(--nx-muted)]">
                Noch keine Kalkulationsdaten vorhanden. Lege Angebots- und Bestell-Positionen an,
                damit hier Umsatz und Einkauf je Kostenbereich erscheinen.
            </div>
        @endforelse

        <p class="m-0 flex items-start gap-1.5 px-4 py-3 text-xs text-[color:var(--nx-muted)]">
            @svg('heroicon-o-information-circle', 'w-3.5 h-3.5 shrink-0 text-[color:var(--nx-info)]')
            <span>
                Alle Beträge sind Netto.
                @if ($warBrutto)
                    Angebot oder Bestellung stehen auf <strong class="font-semibold text-[color:var(--nx-text)]">brutto</strong> –
                    die Mehrwertsteuer ist hier je Position herausgerechnet.
                @endif
                Umsatz kommt aus den Angebotspositionen je Tag, EK aus den zugehörigen Bestellpositionen.
                „€ / Gast“ rechnet mit der Personenzahl des Tages aus dem Tab <strong class="font-semibold text-[color:var(--nx-text)]">Basis</strong>.
            </span>
        </p>
    </x-nx-panel>
</div>
