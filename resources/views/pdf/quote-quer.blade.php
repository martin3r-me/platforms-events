{{-- Angebots-Design „Querformat mit Bildspalte" (A4 quer).
     Aufbau: Titelseite · Eckdaten und Ablauf · je Bereich Seiten mit Bild
     links · Kostenuebersicht mit Unterschrift · ggf. Raumgrundrisse.
     Die Daten kommen aus AngebotsDaten ($angebot), Bilder und Schrift aus
     AngebotsDesign ($design). Die Seiten stellt AngebotsUmbruch zusammen,
     weil DomPDF die Bildspalte nicht selbst auf Folgeseiten wiederholt. --}}
@php
    use Platform\Events\Services\AngebotsUmbruch;

    $kopf = $angebot['kopf'];
    $seiten = AngebotsUmbruch::seiten($angebot['bereiche'], $design);
    $eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
    $anz = function ($v) {
        $v = trim((string) $v);
        if ($v === '' || !is_numeric(str_replace(',', '.', $v))) return $v;
        $n = (float) str_replace(',', '.', $v);
        return $n == 0 ? '' : rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',') . 'x';
    };
    $tagName = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale('de')->isoFormat('dddd, DD. MMMM YYYY') : '';
    $datumLang = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale('de')->isoFormat('D. MMMM YYYY') : '';

    // Ablauf in Seiten zu je 24 Zeilen (Datumszeile zaehlt doppelt).
    $ablaufSeiten = [[]];
    $frei = 24;
    foreach ($angebot['ablauf'] as $tag) {
        if ($frei < 4) { $ablaufSeiten[] = []; $frei = 24; }
        $ablaufSeiten[count($ablaufSeiten) - 1][] = ['datum' => $tag['datum']];
        $frei -= 3;
        foreach ($tag['punkte'] as $p) {
            if ($frei < 1) { $ablaufSeiten[] = []; $frei = 24; }
            $ablaufSeiten[count($ablaufSeiten) - 1][] = $p;
            $frei -= 1;
        }
    }

    $zeitraum = $datumLang($kopf['start']);
    if ($kopf['ende'] && $kopf['start'] && $kopf['ende']->format('Y-m-d') !== $kopf['start']->format('Y-m-d')) {
        $zeitraum = $kopf['start']->locale('de')->isoFormat('D. MMMM') . ' – ' . $datumLang($kopf['ende']);
    }
    $kostenBereiche = array_values(array_filter($angebot['bereiche'], fn ($b) => $b['summe'] > 0));
    $grundrisse = $quote->shouldAttachFloorPlans() ? ($floorPlanLocations ?? $quote->floorPlanLocations()) : collect();
@endphp
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Angebot {{ $kopf['nummer'] }} v{{ $kopf['version'] }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: '{{ $design['familie'] }}', sans-serif; font-size: 9.5pt; color: #6f6f6f; line-height: 1.25; }
        .seite { position: relative; width: 297mm; height: 209.5mm; overflow: hidden; page-break-after: always; }
        .seite.letzte { page-break-after: auto; }
        .bild { position: absolute; left: 0; top: 0; }
        .inhalt { position: absolute; left: 105mm; top: 25mm; width: 166mm; }
        .breit { position: absolute; left: 26mm; top: 25mm; width: 245mm; }
        .schwarz { color: #111; }
        h1 { font-size: 21pt; font-weight: normal; color: #111; margin: 0 0 9mm 0; letter-spacing: .3pt; text-transform: uppercase; }
        h1.klein { text-transform: none; }
        .ueberschrift { color: #111; font-weight: bold; padding-top: 6mm; }
        .tag { color: #111; font-weight: bold; text-transform: uppercase; padding: 9mm 0 2.3mm 0; }
        table.z { width: 100%; border-collapse: collapse; }
        table.z td { padding: 0; vertical-align: top; height: 5.7mm; }
        td.r { text-align: right; white-space: nowrap; }
        .summe { padding-top: 6mm; color: #111; font-weight: bold; }
        .abstand { height: 9mm; }
        .linie { border-top: .6pt solid #333; }
    </style>
</head>
<body>

    {{-- ===== Titelseite ===== --}}
    <div class="seite" style="background: #2a2a2a;">
        @if($design['titel'])
            <img class="bild" src="{{ $design['titel'] }}" style="width: 297mm; height: 209.5mm;">
        @endif
        @if($design['logo'])
            <img src="{{ $design['logo'] }}" style="position: absolute; right: 22mm; top: 22mm; width: 62mm;">
        @endif
        <div style="position: absolute; right: 24mm; bottom: 20mm; width: 200mm; text-align: right; color: #fff;">
            <div style="font-size: 23pt; text-transform: uppercase; letter-spacing: .4pt;">{{ $kopf['name'] }}</div>
            <div style="font-size: 14pt; margin-top: 9mm;">{{ $zeitraum }}</div>
        </div>
    </div>

    {{-- ===== Eckdaten und Ablauf ===== --}}
    @foreach($ablaufSeiten as $nr => $ablauf)
        <div class="seite">
            @if($nr === 0)
                <div style="position: absolute; left: 26mm; top: 22mm; width: 112mm;">
                    <h1 class="klein">Eckdaten zur Veranstaltung.</h1>
                    <table class="z">
                        @php
                            $eck = [
                                'Anschrift:'         => $kopf['kunde'],
                                'Rechnungsadresse:'  => $kopf['rechnung'] ?? ['Entspricht der Kundenadresse'],
                                'Angebot:'           => array_filter([$kopf['nummer'] . ' · Version ' . $kopf['version'], 'vom ' . $kopf['datum']->format('d.m.Y')]),
                                'Gästezahl:'         => $kopf['gaeste'] > 0 ? [$kopf['gaeste'] . ' Personen'] : [],
                                'Veranstaltungsort:' => $kopf['ort'],
                            ];
                        @endphp
                        @foreach($eck as $label => $zeilen)
                            @if(!empty($zeilen))
                                <tr>
                                    <td class="schwarz" style="width: 40mm; padding-bottom: 9mm;">{{ $label }}</td>
                                    <td style="padding-bottom: 9mm;">{!! implode('<br>', array_map('e', $zeilen)) !!}</td>
                                </tr>
                            @endif
                        @endforeach
                    </table>
                </div>
            @endif
            @if(!empty($ablauf))
                <div style="position: absolute; left: 148mm; top: 22mm; width: 124mm;">
                    <h1 class="klein">Ablauf der Veranstaltung.</h1>
                    @foreach($ablauf as $i => $p)
                        @if(array_key_exists('datum', $p))
                            <div class="schwarz" style="padding: {{ $i === 0 ? '0' : '8mm' }} 0 5mm 0;">{{ $tagName($p['datum']) }}</div>
                        @else
                            <table class="z"><tr>
                                <td style="width: 28mm;">{{ $p['zeit'] }}</td>
                                <td>{{ $p['text'] }}</td>
                            </tr></table>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach

    {{-- ===== Bereiche ===== --}}
    @foreach($seiten as $seite)
        <div class="seite">
            @if($seite['bild'])
                <img class="bild" src="{{ $seite['bild'] }}" style="width: 86mm; height: 209.5mm;">
            @else
                <div class="bild" style="width: 86mm; height: 209.5mm; background: #ecebe8;"></div>
            @endif
            <div class="inhalt">
                @foreach($seite['bloecke'] as $nr => $b)
                    @switch($b['art'])
                        @case('titel')
                            <h1>{{ $b['text'] }}.</h1>
                            @break
                        @case('tag')
                            <div class="tag" @if($nr === 0 || $seite['bloecke'][$nr - 1]['art'] === 'titel') style="padding-top: 0;" @endif>{{ $b['text'] }}</div>
                            @break
                        @case('ueberschrift')
                            <div class="ueberschrift" @if($nr === 0 || in_array($seite['bloecke'][$nr - 1]['art'], ['titel', 'tag'], true)) style="padding-top: 0;" @endif>{{ $b['text'] }}</div>
                            <div style="height: 1.9mm;"></div>
                            @break
                        @case('text')
                            <div style="min-height: 5.7mm;">{{ $b['text'] }}</div>
                            @break
                        @case('position')
                            <table class="z"><tr>
                                {{-- Ohne Gesamtpreis (z. B. Abrechnung nach Verbrauch) steht nur der Einzelpreis da. --}}
                                <td style="width: 14mm;">{{ $b['gesamt'] !== null ? $anz($b['anz']) : '' }}</td>
                                <td>{{ $b['name'] }}@if($b['gebinde'] !== '') <span>· {{ $b['gebinde'] }}</span>@endif</td>
                                @if($b['zeit'] !== '')
                                    <td class="r" style="width: 27mm;">{{ $b['zeit'] }}</td>
                                @endif
                                @if($b['auf_anfrage'])
                                    <td class="r" style="width: 46mm;">auf Anfrage</td>
                                @else
                                    <td class="r" style="width: 22mm;">{{ $b['preis'] !== null ? $eur($b['preis']) : '' }}</td>
                                    <td class="r" style="width: 24mm;">{{ $b['gesamt'] !== null ? $eur($b['gesamt']) : '' }}</td>
                                @endif
                            </tr></table>
                            @break
                        @case('summe')
                            <table class="z summe"><tr>
                                <td style="width: 56mm;"></td>
                                <td>Summe Netto</td>
                                <td class="r" style="width: 40mm;">{{ $eur($b['wert']) }}</td>
                            </tr></table>
                            @break
                        @case('abstand')
                            <div class="abstand"></div>
                            @break
                    @endswitch
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- ===== Kostenuebersicht ===== --}}
    <div class="seite {{ $grundrisse->isEmpty() ? 'letzte' : '' }}">
        <div class="breit">
            <div class="schwarz" style="padding-bottom: 7mm;">Kostenübersicht:</div>
            <table class="z">
                @foreach($kostenBereiche as $b)
                    <tr>
                        <td style="text-transform: uppercase;">{{ $b['typ'] }}</td>
                        <td class="r">{{ $eur($b['summe']) }}</td>
                    </tr>
                @endforeach
            </table>
            <div class="linie" style="margin-top: 7mm; padding-top: 2.5mm;">
                <table class="z">
                    <tr class="schwarz">
                        <td style="font-weight: bold; color: #111;">Gesamtsumme netto</td>
                        <td class="r" style="font-weight: bold; color: #111;">{{ $eur($angebot['netto']) }}</td>
                    </tr>
                    @if($angebot['basis7'] > 0)
                        <tr><td>MwSt 7 %</td><td class="r">{{ $eur($angebot['mwst7']) }}</td></tr>
                    @endif
                    @if($angebot['basis19'] > 0)
                        <tr><td>MwSt 19 %</td><td class="r">{{ $eur($angebot['mwst19']) }}</td></tr>
                    @endif
                    <tr>
                        <td style="font-weight: bold; color: #111; padding-top: 5mm;">Gesamtsumme brutto</td>
                        <td class="r" style="font-weight: bold; color: #111; padding-top: 5mm;">{{ $eur($angebot['brutto']) }}</td>
                    </tr>
                </table>
            </div>
            @if($kopf['gueltig_bis'])
                <div style="padding-top: 6mm;">Dieses Angebot ist gültig bis {{ $kopf['gueltig_bis']->format('d.m.Y') }}.</div>
            @endif

            {{-- Unterschriften: links der Anbieter (Bild aus den Einstellungen), rechts der Kunde --}}
            <table class="z" style="margin-top: 12mm; width: 150mm;">
                <tr>
                    <td style="width: 60mm; height: 30mm; vertical-align: bottom;">
                        @if($design['unterschrift'])
                            <img src="{{ $design['unterschrift'] }}" style="height: 26mm;">
                        @endif
                    </td>
                    <td style="width: 30mm;"></td>
                    <td style="width: 60mm;"></td>
                </tr>
                <tr>
                    <td class="linie schwarz" style="padding-top: 1.5mm;">
                        {{ $design['unterzeichner'] !== '' ? $design['unterzeichner'] : ($event->sign_left ?: ' ') }}
                        @if($design['funktion'] !== '')<br>{{ $design['funktion'] }}@endif
                    </td>
                    <td></td>
                    <td class="linie schwarz" style="padding-top: 1.5mm;">{{ $event->sign_right ?: 'Kunde' }}</td>
                </tr>
            </table>
        </div>
    </div>

    {{-- ===== Raumgrundrisse (Bilder; PDF-Grundrisse haengt der Controller als Seiten an) ===== --}}
    @foreach($grundrisse as $loc)
        <div class="seite {{ $loop->last ? 'letzte' : '' }}">
            <div class="breit">
                <h1>Raumgrundriss.</h1>
                <div class="schwarz" style="padding-bottom: 5mm;">
                    {{ $loc->name }}@if($loc->kuerzel) ({{ $loc->kuerzel }})@endif
                </div>
                @if($loc->floorPlanIsImage())
                    @php
                        $raw = $loc->floorPlanContents();
                        $mime = $loc->floorPlanMimeType();
                    @endphp
                    @if($raw && $mime)
                        <img src="data:{{ $mime }};base64,{{ base64_encode($raw) }}" style="max-width: 245mm; max-height: 135mm;">
                    @else
                        <div>Grundriss konnte nicht geladen werden.</div>
                    @endif
                @elseif($loc->floorPlanIsPdf())
                    <div>Grundriss als PDF beigefügt – siehe folgende Seiten.</div>
                @endif
            </div>
        </div>
    @endforeach
</body>
</html>
