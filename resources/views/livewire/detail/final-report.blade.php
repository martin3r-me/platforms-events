<div class="space-y-4 max-w-[960px]">
    @php
        $fmtEur = fn($v) => number_format((float)$v, 2, ',', '.') . ' €';
        $initials = function ($name) {
            if (!$name) return '?';
            $parts = preg_split('/\s+/', trim($name));
            return strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
        };
        $avatarColor = function ($name) {
            // Nur Toene, keine Status-Farben: Ein roter Kreis neben einem Namen
            // liest sich wie eine Warnung, nicht wie ein Avatar.
            $colors = ['var(--nx-tone-indigo)', 'var(--nx-tone-violet)', 'var(--nx-tone-pink)',
                       'var(--nx-tone-amber)', 'var(--nx-tone-emerald)', 'var(--nx-tone-sky)',
                       'var(--nx-tone-teal)', 'var(--nx-tone-rose)', 'var(--nx-tone-slate)'];
            $sum = 0;
            foreach (str_split((string)$name) as $ch) $sum = ($sum * 31 + ord($ch)) & 0xffff;
            return $colors[$sum % count($colors)];
        };
        $invTypeLabel = [
            'rechnung'         => 'Rechnung',
            'teilrechnung'     => 'Teilrechnung',
            'schlussrechnung'  => 'Schlussrechnung',
            'gutschrift'       => 'Gutschrift',
            'storno'           => 'Storno',
        ];
        $invStatusBadge = [
            'paid'     => ['label' => 'bezahlt',    'cls' => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]'],
            // 'sent' heisst seit easybill: abgeschlossen und offen
            'sent'     => ['label' => 'offen',      'cls' => 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]'],
            'draft'    => ['label' => 'Entwurf',    'cls' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]'],
            'overdue'  => ['label' => 'überfällig', 'cls' => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]'],
            'cancelled'=> ['label' => 'storniert',  'cls' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-faint)]'],
        ];
        // Bausteine, die in jeder Kachel gleich sind
        $lb   = 'text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]';
        $th   = 'py-1.5 text-xs font-bold text-[color:var(--nx-muted)]';
        $pill = 'rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap';
    @endphp

    {{-- Jeder Abschnitt ist eine Kachel wie Rechnungen, Raeume und Kalkulation:
         Kopfzeile mit Akzentbalken und Unterzeile, darunter der Inhalt mit
         Hairlines statt Karten in der Karte. --}}

    {{-- 1. Schlussbericht / Eckdaten --}}
    <x-nx-panel>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2.5 border-b border-[color:var(--nx-line)] px-4 py-3 md:flex-nowrap">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0 flex-1">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Schlussbericht</h3>
                <div class="mt-0.5 truncate text-xs text-[color:var(--nx-muted)]">
                    Veranstaltung <span class="tabular-nums">{{ $event->event_number }}</span> · Stand <span class="tabular-nums">{{ now()->format('d.m.Y') }}</span>
                </div>
            </div>
            <x-nx-button class="shrink-0" variant="primary" :href="route('events.final-report.pdf', ['event' => $event->slug])" target="_blank" rel="noopener">
                @svg('heroicon-o-printer', 'w-3.5 h-3.5')
                <span>Drucken / PDF</span>
            </x-nx-button>
        </div>
        <div class="grid grid-cols-1 gap-x-8 gap-y-3 px-4 py-3 md:grid-cols-3">
            @foreach([
                ['label' => 'Veranstaltungsname',       'value' => $event->name ?: '—'],
                ['label' => 'Zeitraum',                 'value' => ($event->start_date?->format('d.m.Y') ?? '—') . ($event->end_date ? ' – '.$event->end_date->format('d.m.Y') : ''), 'num' => true],
                ['label' => 'Projektnummer',            'value' => $event->event_number, 'num' => true],
                ['label' => 'Auftraggeber',             'value' => $event->customer ?: '—'],
                ['label' => 'Projektverantwortliche/r', 'value' => $event->responsible ?: '—'],
                ['label' => 'Location',                 'value' => $event->location ?: '—'],
                ['label' => 'Anlass',                   'value' => $event->event_type ?: '—'],
                ['label' => 'Kostenstelle / Kostenträger', 'value' => ($event->cost_center ?: '—') . ' / ' . ($event->cost_carrier ?: '—'), 'num' => true],
            ] as $row)
                <div class="min-w-0">
                    <div class="{{ $lb }}">{{ $row['label'] }}</div>
                    <div class="mt-0.5 text-xs text-[color:var(--nx-text)] {{ ($row['num'] ?? false) ? 'tabular-nums' : '' }}">{{ $row['value'] }}</div>
                </div>
            @endforeach
            <div>
                <div class="{{ $lb }}">Status</div>
                <div class="mt-1"><span class="{{ $pill }} bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]">{{ $event->status ?: '—' }}</span></div>
            </div>
        </div>
    </x-nx-panel>

    {{-- 2. Teilnehmer & Räume --}}
    <x-nx-panel>
        <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Teilnehmer & Räume</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $event->bookings->count() }} {{ $event->bookings->count() === 1 ? 'Raumbuchung' : 'Raumbuchungen' }}
                </div>
            </div>
        </div>
        <div class="flex flex-wrap gap-x-10 gap-y-2 px-4 py-3 {{ $event->bookings->isNotEmpty() ? 'border-b border-[color:var(--nx-line)]' : '' }}">
            @foreach([['Räume belegt', $roomsUnique], ['Veranstaltungstage', $event->days->count()], ['Raumbuchungen', $event->bookings->count()]] as [$titel, $wert])
                <div>
                    <div class="{{ $lb }}">{{ $titel }}</div>
                    <div class="mt-0.5 text-[1.05rem] font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">{{ $wert }}</div>
                </div>
            @endforeach
        </div>

        @if($event->bookings->isNotEmpty())
            <table class="w-full border-collapse">
                <thead>
                    <tr class="border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]">
                        <th class="{{ $th }} px-4 text-left">Datum</th>
                        <th class="{{ $th }} px-2 text-left">Raum</th>
                        <th class="{{ $th }} px-2 text-left">Bestuhlung</th>
                        <th class="{{ $th }} px-2 text-left">Beginn</th>
                        <th class="{{ $th }} px-2 text-left">Ende</th>
                        <th class="{{ $th }} px-4 text-right">Pers.</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $byDate = $event->bookings->groupBy(fn($b) => $b->datum);
                    @endphp
                    @foreach($byDate as $datum => $rows)
                        @foreach($rows as $i => $b)
                            <tr class="border-b border-[color:var(--nx-line)] last:border-0">
                                <td class="px-4 py-1.5 text-xs font-semibold tabular-nums text-[color:var(--nx-text)]">{{ $i === 0 ? $datum : '' }}</td>
                                <td class="px-2 py-1.5 text-xs font-semibold text-[color:var(--nx-text)]">{{ $b->location?->kuerzel ?: $b->raum }}</td>
                                <td class="px-2 py-1.5 text-xs text-[color:var(--nx-muted)]">{{ $b->bestuhlung ?: '—' }}</td>
                                <td class="px-2 py-1.5 text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $b->start_time ?: '—' }}</td>
                                <td class="px-2 py-1.5 text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $b->end_time ?: '—' }}</td>
                                <td class="px-4 py-1.5 text-right text-xs tabular-nums text-[color:var(--nx-text)]">{{ $b->pers ?: '—' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-nx-panel>

    {{-- 3. Umsatz & Finanzen --}}
    <x-nx-panel>
        <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0 flex-1">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Umsatz & Finanzen</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $invoices->count() }} {{ $invoices->count() === 1 ? 'Beleg' : 'Belege' }}
                </div>
            </div>
            <div class="shrink-0 text-right">
                <div class="text-[1.05rem] font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">{{ $fmtEur($totalRevenue) }}</div>
                <div class="mt-0.5 text-[10px] text-[color:var(--nx-muted)]">Gesamtumsatz</div>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2">
            <div class="border-b border-[color:var(--nx-line)] px-4 py-3 md:border-b-0 md:border-r">
                <div class="{{ $lb }} mb-1.5">Umsatzübersicht nach Angebot</div>
                @forelse($quotes as $q)
                    <div class="flex items-center justify-between gap-3 border-b border-[color:var(--nx-line)] py-1.5 text-xs last:border-0">
                        <span class="truncate text-[color:var(--nx-muted)]">{{ $q->title ?? ('Angebot #'.$q->id) }}</span>
                        <span class="shrink-0 font-semibold tabular-nums text-[color:var(--nx-text)]">{{ $fmtEur($quoteSums[$q->id] ?? 0) }}</span>
                    </div>
                @empty
                    <p class="m-0 py-1.5 text-xs text-[color:var(--nx-faint)]">Keine Angebote vorhanden</p>
                @endforelse
            </div>
            <div class="px-4 py-3">
                <div class="{{ $lb }} mb-1.5">Rechnungsstatus</div>
                @forelse($invoices as $inv)
                    @php $s = $invStatusBadge[$inv->status] ?? ['label' => $inv->status, 'cls' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]']; @endphp
                    <div class="flex items-center justify-between gap-3 border-b border-[color:var(--nx-line)] py-1.5 text-xs">
                        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                            <span class="{{ $pill }} {{ $s['cls'] }}">{{ $s['label'] }}</span>
                            <span class="font-semibold text-[color:var(--nx-text)]">{{ $invTypeLabel[$inv->type] ?? $inv->type }}</span>
                            <span class="tabular-nums text-[color:var(--nx-muted)]">{{ $inv->invoice_number ?: 'Entwurf' }}</span>
                        </div>
                        <span class="shrink-0 font-semibold tabular-nums text-[color:var(--nx-text)]">{{ $fmtEur($inv->brutto) }}</span>
                    </div>
                @empty
                    <p class="m-0 border-b border-[color:var(--nx-line)] py-1.5 text-xs text-[color:var(--nx-faint)]">Keine Rechnungen vorhanden</p>
                @endforelse
                <div class="flex items-center justify-between gap-3 py-1.5 text-xs">
                    <span class="text-[color:var(--nx-muted)]">Bereits bezahlt</span>
                    <span class="font-semibold tabular-nums text-[color:var(--nx-success)]">{{ $fmtEur($paid) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 text-xs">
                    <span class="font-semibold text-[color:var(--nx-text)]">Offener Restbetrag</span>
                    <span class="font-bold tabular-nums {{ (float) $open > 0 ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-text)]' }}">{{ $fmtEur($open) }}</span>
                </div>
            </div>
        </div>
    </x-nx-panel>

    {{-- 4. Projektstatus (frueher Management Report) --}}
    <x-nx-panel>
        <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Projektstatus</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $mrConfigs->count() }} {{ $mrConfigs->count() === 1 ? 'Feld' : 'Felder' }}
                </div>
            </div>
        </div>
        @if($mrConfigs->isEmpty())
            <div class="px-4 py-10 text-center">
                @svg('heroicon-o-clipboard-document-check', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Report-Felder konfiguriert.</p>
            </div>
        @else
            <div class="grid gap-x-8 gap-y-3 px-4 py-3" style="grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));">
                @foreach($mrConfigs as $cfg)
                    @php
                        $options = is_array($cfg->options) ? $cfg->options : [];
                        // Die Werte liegen unter mrf_<id>. (Vorher wurde hier unter der blossen
                        // Id gesucht - der Bericht zeigte deshalb immer die erste Option.)
                        $val = $mrData['mrf_' . $cfg->id] ?? ($options[0]['label'] ?? '—');
                        $matching = collect($options)->firstWhere('label', $val);
                        // Felder mit Quelle tragen einen abgeleiteten Status mit fester Farbe
                        $color = $cfg->source
                            ? \Platform\Events\Services\ProjektStatus::farbe($val)
                            : ($matching['color'] ?? 'gray');
                        $cls = match ($color) {
                            'red'    => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]',
                            'yellow' => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]',
                            'green'  => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
                            default  => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]',
                        };
                    @endphp
                    <div class="min-w-0">
                        <div class="{{ $lb }} truncate" title="{{ $cfg->label }}">{{ $cfg->label }}</div>
                        <div class="mt-1"><span class="{{ $pill }} {{ $cls }}">{{ $val }}</span></div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-nx-panel>

    {{-- 5. Nachbewertung --}}
    <x-nx-panel>
        <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Nachbewertung</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">Unsere Einschätzung und die Zufriedenheit des Kunden</div>
            </div>
        </div>
        @php
            $auswahlFeld = fn (string $feld, string $wert, array $optionen) => [
                'model' => $feld, 'label' => '— bitte wählen —', 'options' => $optionen,
                'aktiv' => $wert, 'voll' => true, 'klein' => true,
            ];
            $fmtWert = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
            $fbWerte = $feedback['werte'] ?? [];
        @endphp
        <div class="grid grid-cols-1 gap-x-8 gap-y-4 px-4 py-3 md:grid-cols-3">
            {{-- Unsere Sicht: von Hand --}}
            <div class="min-w-0">
                <div class="{{ $lb }} mb-1">Interne Bewertung</div>
                @include('events::partials.auswahl', $auswahlFeld('internalRating', (string) ($internalRating ?? ''),
                    ['Sehr gut','Gut','Befriedigend','Verbesserungsbedarf','Nicht zufriedenstellend']))
                <div class="mt-1 text-xs text-[color:var(--nx-faint)]">Wie lief die Veranstaltung aus unserer Sicht?</div>
            </div>

            {{-- Sicht des Kunden: kommt aus dem Feedback, wird hier nicht mehr von Hand gesetzt --}}
            <div class="min-w-0">
                <div class="{{ $lb }} mb-1">Kundenzufriedenheit</div>
                @forelse($fbWerte as $w)
                    <div class="{{ $loop->first ? '' : 'mt-2' }}">
                        <div class="text-[1.05rem] font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">
                            @if($w['nps'] !== null)
                                NPS {{ $w['nps'] }}
                            @else
                                {{ $fmtWert($w['avg']) }}@if($w['max'])<span class="text-xs font-medium text-[color:var(--nx-muted)]"> / {{ $w['max'] }}</span>@endif
                            @endif
                        </div>
                        <div class="mt-0.5 truncate text-xs text-[color:var(--nx-muted)]" title="{{ $w['erhebung'] }} · {{ $w['label'] }}">
                            {{ $w['label'] }} · {{ $w['teilnahmen'] }} {{ $w['teilnahmen'] === 1 ? 'Teilnahme' : 'Teilnahmen' }}
                        </div>
                    </div>
                @empty
                    <div class="flex h-7 items-center text-xs text-[color:var(--nx-muted)]">
                        {{ ($feedback['teilnahmen'] ?? 0) > 0 ? 'Feedback ohne Bewertungsfrage' : 'Noch kein Feedback eingegangen' }}
                    </div>
                    @if(($customerSatisfaction ?? '') !== '')
                        <div class="text-xs text-[color:var(--nx-muted)]">Früher von Hand eingetragen: {{ $customerSatisfaction }}</div>
                    @endif
                @endforelse
                <div class="mt-1 text-xs text-[color:var(--nx-faint)]">Kommt aus dem Feedback der Veranstaltung.</div>
            </div>

            {{-- Unsere Empfehlung: von Hand --}}
            <div class="min-w-0">
                <div class="{{ $lb }} mb-1">Folgebuchung empfohlen</div>
                @include('events::partials.auswahl', $auswahlFeld('rebookingRecommendation', (string) ($rebookingRecommendation ?? ''),
                    ['Ja, unbedingt','Ja, mit Anmerkungen','Neutral','Eher nicht','Nein']))
                <div class="mt-1 text-xs text-[color:var(--nx-faint)]">Unsere Empfehlung: Sollten wir diesen Kunden wieder annehmen?</div>
            </div>
        </div>
    </x-nx-panel>

    {{-- 6. Kommentar / Empfehlung --}}
    <x-nx-panel>
        <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Kommentar / Empfehlung</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $schlussNotes->count() }} {{ $schlussNotes->count() === 1 ? 'Eintrag' : 'Einträge' }}
                </div>
            </div>
        </div>

        <div class="max-h-[260px] overflow-y-auto">
            @forelse($schlussNotes as $note)
                @php
                    $name = $note->user?->name ?? 'Unbekannt';
                    $canEdit = $note->user_id === $currentUserId;
                @endphp
                <div class="group flex gap-2.5 border-b border-[color:var(--nx-line)] px-4 py-2.5">
                    <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full" style="background: {{ $avatarColor($name) }}">
                        <span class="text-[10px] font-bold text-[color:var(--nx-on-accent)]">{{ $initials($name) }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $name }}</span>
                            <span class="text-xs tabular-nums text-[color:var(--nx-faint)]">{{ $note->created_at->format('d.m.Y · H:i') }} Uhr</span>
                        </div>
                        <p class="m-0 mt-0.5 whitespace-pre-wrap text-xs leading-snug text-[color:var(--nx-muted)]">{{ $note->text }}</p>
                    </div>
                    @if($canEdit)
                        <button type="button" title="Eintrag löschen"
                                x-on:click="await $confirm(`Eintrag löschen?`) && $wire.deleteNote('{{ $note->uuid }}')"
                                class="h-5 shrink-0 border-0 bg-transparent p-0 text-[color:var(--nx-danger)] opacity-0 transition group-hover:opacity-100">
                            @svg('heroicon-o-trash', 'w-3 h-3')
                        </button>
                    @endif
                </div>
            @empty
                <div class="border-b border-[color:var(--nx-line)] px-4 py-8 text-center">
                    <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch kein Kommentar.</p>
                </div>
            @endforelse
        </div>

        <div class="flex items-start gap-2.5 px-4 py-3">
            <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full" style="background: {{ $avatarColor($currentUser) }}">
                <span class="text-[10px] font-bold text-[color:var(--nx-on-accent)]">{{ $initials($currentUser) }}</span>
            </div>
            <textarea wire:model="newNote" wire:keydown.ctrl.enter="addNote" rows="2"
                      placeholder="Kommentar oder Empfehlung … (Strg+Enter speichert)"
                      class="min-w-0 flex-1 resize-none rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-xs leading-snug text-[color:var(--nx-text)] focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]"></textarea>
            <x-nx-button class="shrink-0" variant="primary" type="button" wire:click="addNote">Speichern</x-nx-button>
        </div>
    </x-nx-panel>
</div>
