{{--
    Ablaufplan als PDF: die Eckdaten der Veranstaltung und danach der Ablauf,
    Tag fuer Tag.

    Bewusst schmaler als das Function Sheet: Das ist das Blatt, das man dem
    Kunden, der Technik oder einer Agentur in die Hand gibt - Raumbuchungen,
    Bestuhlung und interne Notizen gehoeren nicht darauf.

    Gestaltung wie die uebrigen Dokumente des Moduls (Angebot, Function Sheet):
    dompdf kennt keine CSS-Variablen, deshalb feste Farbwerte.
--}}
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Ablaufplan {{ $event->event_number }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1a; margin: 0; padding: 20px 28px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f5f9; text-align: left; padding: 4px 8px; font-size: 8pt; border-bottom: 2px solid #cbd5e1; }
        td { padding: 4px 8px; border-bottom: 1px solid #e2e8f0; font-size: 8.5pt; vertical-align: top; }
        .header { text-align: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid #2563eb; }
        .header h1 { font-size: 16pt; font-weight: bold; margin: 0 0 4px; letter-spacing: 2px; color: #1e293b; }
        .header p { font-size: 9pt; color: #64748b; margin: 0; }
        .info-grid { width: 100%; margin-bottom: 16px; }
        .info-grid td { border: none; padding: 2px 8px 2px 0; vertical-align: top; }
        .info-label { font-size: 7pt; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 9pt; font-weight: bold; }
        .day-block { page-break-inside: avoid; margin-bottom: 14px; }
        .day-header { font-size: 12pt; font-weight: bold; margin: 14px 0 6px; color: #1e293b; padding: 4px 8px; background: #eff6ff; border-left: 4px solid #2563eb; }
        .zeit { font-weight: bold; white-space: nowrap; }
        .bemerkung { color: #475569; }
        .muted { color: #94a3b8; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7pt; color: #94a3b8; border-top: 1px solid #e2e8f0; padding: 4px 0; }
    </style>
</head>
<body>

    <div class="footer">
        Ablaufplan &middot; {{ $event->event_number }} &middot; Erstellt: {{ $generated_at }}{{ $generated_by ? ' von ' . $generated_by : '' }}
    </div>

    <div class="header">
        <h1>ABLAUFPLAN</h1>
        <p>{{ $event->name ?: 'Veranstaltung' }} &middot; {{ $event->event_number }}</p>
    </div>

    {{-- ===== Eckdaten ===== --}}
    <table class="info-grid">
        <tr>
            <td style="width:33%;">
                <div class="info-label">Zeitraum</div>
                <div class="info-value">
                    {{ $event->start_date?->format('d.m.Y') ?: '—' }}@if($event->end_date && $event->end_date != $event->start_date) – {{ $event->end_date->format('d.m.Y') }}@endif
                </div>
            </td>
            <td style="width:33%;">
                <div class="info-label">Anlass</div>
                <div class="info-value">{{ $event->event_type ?: '—' }}</div>
            </td>
            <td style="width:34%;">
                <div class="info-label">Status</div>
                <div class="info-value">{{ $event->status ?: '—' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="info-label">Kunde</div>
                <div class="info-value">{{ $customerLabel ?: ($event->customer ?: '—') }}</div>
            </td>
            <td>
                <div class="info-label">Ort</div>
                <div class="info-value">{{ $event->location ?: '—' }}</div>
            </td>
            <td>
                <div class="info-label">Personen</div>
                <div class="info-value">{{ $paxLabel ?: '—' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="info-label">Verantwortlich</div>
                <div class="info-value">{{ $event->responsible ?: '—' }}</div>
            </td>
            <td>
                <div class="info-label">Ansprechpartner vor Ort</div>
                <div class="info-value">{{ $event->organizer_contact_onsite ?: '—' }}</div>
            </td>
            <td>
                <div class="info-label">Räume</div>
                <div class="info-value">{{ $raeume ?: '—' }}</div>
            </td>
        </tr>
    </table>

    {{-- ===== Ablauf, Tag fuer Tag ===== --}}
    @forelse ($scheduleByDate as $datum => $eintraege)
        @php
            $tag = $tagLabels[$datum] ?? null;
        @endphp
        <div class="day-block">
            <div class="day-header">
                {{ $tag ?: ($datum ? \Carbon\Carbon::parse($datum)->format('d.m.Y') : 'Ohne Datum') }}
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width:60px;">Von</th>
                        <th style="width:60px;">Bis</th>
                        <th>Programmpunkt</th>
                        <th style="width:110px;">Raum</th>
                        <th style="width:33%;">Bemerkung</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($eintraege as $s)
                        <tr>
                            <td class="zeit">{{ $s->start_time ? substr($s->start_time, 0, 5) : '—' }}</td>
                            <td class="zeit">{{ $s->end_time ? substr($s->end_time, 0, 5) : '' }}</td>
                            <td>{{ $s->beschreibung ?: '—' }}</td>
                            <td>{{ $s->raum ?: '' }}</td>
                            <td class="bemerkung">{{ $s->bemerkung }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">Für diese Veranstaltung ist noch kein Ablauf hinterlegt.</p>
    @endforelse

</body>
</html>
