<div class="space-y-3 max-w-[960px]">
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
            'sent'     => ['label' => 'versendet',  'cls' => 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]'],
            'draft'    => ['label' => 'Entwurf',    'cls' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]'],
            'overdue'  => ['label' => 'überfällig', 'cls' => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]'],
            'cancelled'=> ['label' => 'storniert',  'cls' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-faint)]'],
        ];
    @endphp

    {{-- Header + PDF --}}
    <div class="flex items-center justify-between mb-4">
        <div>
            <p class="text-[1rem] font-bold text-[color:var(--nx-text)]">Schlussbericht</p>
            <p class="text-[0.65rem] text-[color:var(--nx-muted)]">Veranstaltung {{ $event->event_number }} · Stand {{ now()->format('d.m.Y') }}</p>
        </div>
        <a href="{{ route('events.final-report.pdf', ['event' => $event->slug]) }}" target="_blank"
           class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 text-[0.65rem] font-semibold">
            @svg('heroicon-o-printer', 'w-3.5 h-3.5')
            Drucken / PDF
        </a>
    </div>

    {{-- 1. Eckdaten --}}
    <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="flex items-center gap-2 px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-accent)] rounded-sm flex-shrink-0"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Eckdaten der Veranstaltung</span>
        </div>
        <div class="p-3.5 grid grid-cols-1 md:grid-cols-3 gap-3">
            @foreach([
                ['label' => 'Veranstaltungsname',       'value' => $event->name ?: '—'],
                ['label' => 'Zeitraum',                 'value' => ($event->start_date?->format('d.m.Y') ?? '—') . ($event->end_date ? ' – '.$event->end_date->format('d.m.Y') : '')],
                ['label' => 'Projektnummer',            'value' => $event->event_number, 'mono' => true],
                ['label' => 'Auftraggeber',             'value' => $event->customer ?: '—'],
                ['label' => 'Projektverantwortliche/r', 'value' => $event->responsible ?: '—'],
                ['label' => 'Location',                 'value' => $event->location ?: '—'],
                ['label' => 'Anlass',                   'value' => $event->event_type ?: '—'],
                ['label' => 'Kostenstelle / Kostenträger', 'value' => ($event->cost_center ?: '—') . ' / ' . ($event->cost_carrier ?: '—'), 'mono' => true],
            ] as $row)
                <div>
                    <p class="text-[0.58rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-1">{{ $row['label'] }}</p>
                    <p class="text-[0.72rem] text-[color:var(--nx-text)] m-0 {{ ($row['mono'] ?? false) ? 'font-mono' : '' }}">{{ $row['value'] }}</p>
                </div>
            @endforeach
            <div>
                <p class="text-[0.58rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-1">Status</p>
                <span class="text-[0.65rem] font-bold px-2 py-0.5 rounded-full bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)] border border-[rgba(47,158,68,.3)]">{{ $event->status ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- 2. Teilnehmer & Räume --}}
    <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="flex items-center gap-2 px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-accent)] rounded-sm flex-shrink-0"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Teilnehmer & Räume</span>
        </div>
        <div class="p-3.5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3.5">
                <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md px-3 py-2.5 text-center">
                    <p class="text-[1.4rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $roomsUnique }}</p>
                    <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Räume belegt</p>
                </div>
                <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md px-3 py-2.5 text-center">
                    <p class="text-[1.4rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $event->days->count() }}</p>
                    <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Veranstaltungstage</p>
                </div>
                <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md px-3 py-2.5 text-center">
                    <p class="text-[1.4rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $event->bookings->count() }}</p>
                    <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Raumbuchungen</p>
                </div>
            </div>

            @if($event->bookings->isNotEmpty())
                <table class="w-full border-collapse text-[0.68rem]">
                    <thead>
                        <tr class="border-b border-[color:var(--nx-line)] text-[0.58rem] uppercase text-[color:var(--nx-muted)]">
                            <th class="text-left py-1.5 px-2">Datum</th>
                            <th class="text-left py-1.5 px-2">Raum</th>
                            <th class="text-left py-1.5 px-2">Bestuhlung</th>
                            <th class="text-left py-1.5 px-2">Beginn</th>
                            <th class="text-left py-1.5 px-2">Ende</th>
                            <th class="text-right py-1.5 px-2">Pers.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $byDate = $event->bookings->groupBy(fn($b) => $b->datum);
                        @endphp
                        @foreach($byDate as $datum => $rows)
                            @foreach($rows as $i => $b)
                                <tr class="border-b border-[color:var(--nx-line)]">
                                    <td class="py-1.5 px-2 font-semibold text-[color:var(--nx-text)]">{{ $i === 0 ? $datum : '' }}</td>
                                    <td class="py-1.5 px-2"><span class="text-[0.6rem] font-mono font-bold px-1.5 py-0.5 rounded bg-[color:var(--nx-bg)] text-[color:var(--nx-text)]">{{ $b->location?->kuerzel ?: $b->raum }}</span></td>
                                    <td class="py-1.5 px-2">{{ $b->bestuhlung ?: '—' }}</td>
                                    <td class="py-1.5 px-2">{{ $b->start_time ?: '—' }}</td>
                                    <td class="py-1.5 px-2">{{ $b->end_time ?: '—' }}</td>
                                    <td class="py-1.5 px-2 text-right font-mono">{{ $b->pers ?: '—' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- 3. Umsatz & Finanzen --}}
    <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="flex items-center gap-2 px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-success)] rounded-sm flex-shrink-0"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Umsatz & Finanzen</span>
        </div>
        <div class="p-3.5 grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="md:pr-5 md:border-r border-[color:var(--nx-line)]">
                <p class="text-[0.6rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-2">Umsatzübersicht nach Angebot</p>
                <table class="w-full border-collapse">
                    @foreach($quotes as $q)
                        <tr class="border-b border-[color:var(--nx-line)]">
                            <td class="py-1.5 text-[0.68rem] text-[color:var(--nx-muted)]">{{ $q->title ?? ('Angebot #'.$q->id) }}</td>
                            <td class="py-1.5 text-[0.68rem] font-semibold text-[color:var(--nx-text)] text-right font-mono">{{ $fmtEur($quoteSums[$q->id] ?? 0) }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-[rgba(47,158,68,.12)]">
                        <td class="py-2 px-1.5 text-[0.72rem] font-bold text-[color:var(--nx-success)]">Gesamtumsatz</td>
                        <td class="py-2 px-1.5 text-[0.72rem] font-bold text-[color:var(--nx-success)] text-right font-mono">{{ $fmtEur($totalRevenue) }}</td>
                    </tr>
                </table>
            </div>
            <div class="md:pl-0">
                <p class="text-[0.6rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-2">Rechnungsstatus</p>
                <div class="flex flex-col gap-1.5">
                    @forelse($invoices as $inv)
                        @php $s = $invStatusBadge[$inv->status] ?? ['label' => $inv->status, 'cls' => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]']; @endphp
                        <div class="flex items-center justify-between px-2.5 py-2 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md">
                            <div>
                                <p class="text-[0.68rem] font-semibold text-[color:var(--nx-text)] m-0">{{ $invTypeLabel[$inv->type] ?? $inv->type }}</p>
                                <p class="text-[0.6rem] text-[color:var(--nx-muted)] m-0 font-mono">{{ $inv->invoice_number }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[0.68rem] font-semibold text-[color:var(--nx-text)] m-0 font-mono">{{ $fmtEur($inv->brutto) }}</p>
                                <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full {{ $s['cls'] }}">{{ $s['label'] }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-[0.62rem] text-[color:var(--nx-faint)] text-center py-3">Keine Rechnungen vorhanden</p>
                    @endforelse
                    <div class="flex items-center justify-between px-2.5 py-2 bg-[rgba(25,113,194,.12)] border border-[rgba(25,113,194,.25)] rounded-md mt-1">
                        <p class="text-[0.68rem] font-bold text-[color:var(--nx-info)] m-0">Bereits bezahlt</p>
                        <p class="text-[0.68rem] font-bold text-[color:var(--nx-info)] m-0 font-mono">{{ $fmtEur($paid) }}</p>
                    </div>
                    <div class="flex items-center justify-between px-2.5 py-2 bg-[rgba(224,49,49,.12)] border border-[rgba(224,49,49,.3)] rounded-md">
                        <p class="text-[0.68rem] font-bold text-[color:var(--nx-danger)] m-0">Offener Restbetrag</p>
                        <p class="text-[0.68rem] font-bold text-[color:var(--nx-danger)] m-0 font-mono">{{ $fmtEur($open) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Management Report Status --}}
    <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="flex items-center gap-2 px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-warning)] rounded-sm flex-shrink-0"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Management Report Status</span>
        </div>
        <div class="p-3.5">
            @if($mrConfigs->isEmpty())
                <p class="text-[0.65rem] text-[color:var(--nx-muted)] italic">Noch keine Report-Felder konfiguriert.</p>
            @else
                <div class="grid gap-1.5" style="grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));">
                    @foreach($mrConfigs as $cfg)
                        @php
                            $options = is_array($cfg->options) ? $cfg->options : [];
                            $val = $mrData[(string)$cfg->id] ?? ($options[0]['label'] ?? '—');
                            $matching = collect($options)->firstWhere('label', $val);
                            $color = $matching['color'] ?? 'gray';
                            $cls = match ($color) {
                                'red'    => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)]',
                                'yellow' => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]',
                                'green'  => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
                                default  => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]',
                            };
                        @endphp
                        <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md px-2.5 py-1.5">
                            <p class="text-[0.55rem] font-semibold text-[color:var(--nx-muted)] m-0 mb-0.5">{{ $cfg->label }}</p>
                            <span class="text-[0.52rem] font-bold px-1.5 py-0.5 rounded-full {{ $cls }}">{{ $val }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- 5. Nachbewertung --}}
    <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="flex items-center gap-2 px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
            <div class="w-[3px] h-3.5 bg-[color:var(--nx-accent)] rounded-sm flex-shrink-0"></div>
            <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Nachbewertung</span>
        </div>
        <div class="p-3.5 grid grid-cols-1 md:grid-cols-3 gap-3.5">
            <div>
                <p class="text-[0.58rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-1">Interne Bewertung</p>
                <select wire:model.live="internalRating"
                        class="w-full bg-[color:var(--nx-surface)] border border-[color:var(--nx-line-strong)] rounded-md px-2 py-1 text-[0.65rem] text-[color:var(--nx-text)] cursor-pointer">
                    <option value="">— bitte wählen —</option>
                    @foreach(['Sehr gut','Gut','Befriedigend','Verbesserungsbedarf','Nicht zufriedenstellend'] as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <p class="text-[0.58rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-1">Kundenzufriedenheit</p>
                <select wire:model.live="customerSatisfaction"
                        class="w-full bg-[color:var(--nx-surface)] border border-[color:var(--nx-line-strong)] rounded-md px-2 py-1 text-[0.65rem] text-[color:var(--nx-text)] cursor-pointer">
                    <option value="">— bitte wählen —</option>
                    @foreach(['Sehr zufrieden','Zufrieden','Neutral','Unzufrieden','Sehr unzufrieden'] as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <p class="text-[0.58rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider mb-1">Folgebuchung empfohlen</p>
                <select wire:model.live="rebookingRecommendation"
                        class="w-full bg-[color:var(--nx-surface)] border border-[color:var(--nx-line-strong)] rounded-md px-2 py-1 text-[0.65rem] text-[color:var(--nx-text)] cursor-pointer">
                    <option value="">— bitte wählen —</option>
                    @foreach(['Ja, unbedingt','Ja, mit Anmerkungen','Neutral','Eher nicht','Nein'] as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Kommentar / Empfehlung --}}
            <div class="md:col-span-3">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-1.5">
                        <div class="w-[3px] h-3.5 bg-[color:var(--nx-accent)] rounded-sm"></div>
                        <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Kommentar / Empfehlung</span>
                    </div>
                    <span class="text-[0.6rem] font-medium text-[color:var(--nx-muted)] bg-[color:var(--nx-bg)] px-1.5 py-0.5 rounded-full">{{ $schlussNotes->count() }} Einträge</span>
                </div>

                <div class="flex flex-col gap-0.5 mb-2.5 max-h-[200px] overflow-y-auto">
                    @forelse($schlussNotes as $note)
                        @php
                            $name = $note->user?->name ?? 'Unbekannt';
                            $canEdit = $note->user_id === $currentUserId;
                        @endphp
                        <div class="group flex gap-2 px-2 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] relative">
                            <div class="w-[22px] h-[22px] rounded-full flex items-center justify-center flex-shrink-0" style="background: {{ $avatarColor($name) }}">
                                <span class="text-[0.52rem] font-bold text-[color:var(--nx-on-accent)]">{{ $initials($name) }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="text-[0.65rem] font-semibold text-[color:var(--nx-text)]">{{ $name }}</span>
                                    <span class="text-[0.58rem] text-[color:var(--nx-muted)] bg-[color:var(--nx-bg)] px-1.5 rounded-full">
                                        {{ $note->created_at->format('d.m.Y · H:i') }}h
                                    </span>
                                </div>
                                <p class="text-[0.65rem] text-[color:var(--nx-muted)] leading-snug whitespace-pre-wrap m-0">{{ $note->text }}</p>
                            </div>
                            @if($canEdit)
                                <button x-on:click="await $confirm(`Eintrag löschen?`) && $wire.deleteNote('{{ $note->uuid }}')"
                                        class="absolute top-1 right-1 w-[18px] h-[18px] rounded bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)] hover:bg-[rgba(224,49,49,.08)] flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                    @svg('heroicon-o-trash', 'w-2.5 h-2.5')
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="flex items-center justify-center py-5 border border-dashed border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)]">
                            <span class="text-[0.62rem] text-[color:var(--nx-faint)]">Noch kein Kommentar</span>
                        </div>
                    @endforelse
                </div>

                <div class="flex gap-1.5 items-start bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md px-2 py-1.5">
                    <div class="w-[22px] h-[22px] rounded-full flex items-center justify-center flex-shrink-0" style="background: {{ $avatarColor($currentUser) }}">
                        <span class="text-[0.52rem] font-bold text-[color:var(--nx-on-accent)]">{{ $initials($currentUser) }}</span>
                    </div>
                    <textarea wire:model="newNote" wire:keydown.ctrl.enter="addNote" rows="2"
                              placeholder="Kommentar oder Empfehlung... (Ctrl+Enter)"
                              class="flex-1 border-0 bg-transparent resize-none text-[0.65rem] text-[color:var(--nx-text)] outline-none leading-snug py-0.5"></textarea>
                    <button type="button" wire:click="addNote"
                            class="bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 rounded px-2 py-0.5 text-[0.6rem] font-semibold whitespace-nowrap">
                        Speichern
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
