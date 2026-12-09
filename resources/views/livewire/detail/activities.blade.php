<div class="space-y-3 max-w-[860px]">
    {{-- Header --}}
    <div class="mb-2">
        <p class="text-[0.95rem] font-bold text-[color:var(--nx-text)]">Aktivitäten · Übersicht</p>
        <p class="text-[0.62rem] text-[color:var(--nx-muted)]">Zusammenfassung der letzten Änderungen je Bereich</p>
    </div>

    {{-- Status-Leiste --}}
    @php
        $statusDot = \Platform\Events\Support\StatusFarbe::kraeftig($event->status);
    @endphp
    <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-4 py-3 flex items-center justify-between flex-wrap gap-2">
        <div class="flex items-center gap-2">
            <div class="w-2 h-2 rounded-full flex-shrink-0" style="background: {{ $statusDot }}"></div>
            <span class="text-[0.72rem] font-semibold text-[color:var(--nx-text)]">{{ $event->name ?: $event->event_number }}</span>
            <span class="text-[0.62rem] text-[color:var(--nx-muted)]">
                @if($event->start_date && $event->end_date)
                    {{ $event->start_date->format('d.m.') }} – {{ $event->end_date->format('d.m.Y') }}
                @endif
                @if($event->location)
                    · {{ $event->location }}
                @endif
            </span>
        </div>
        <span class="text-[0.62rem] text-[color:var(--nx-muted)] font-mono">
            @if($lastChange)
                Letzte Änderung: {{ $lastChange->diffForHumans() }}
            @endif
        </span>
    </div>

    {{-- Bereichs-Karten Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
        @foreach($sections as $key => $section)
            @php
                $status = $sectionStatus[$key] ?? 'empty';
                $badgeClasses = match ($status) {
                    'ok'      => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)] border-[rgba(47,158,68,.3)]',
                    'pending' => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)] border-[rgba(232,89,12,0.30)]',
                    'error'   => 'bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)] border-[rgba(224,49,49,.3)]',
                    default   => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)] border-[color:var(--nx-line-strong)]',
                };
                $badgeLabel = match ($status) {
                    'ok'      => 'Aktuell',
                    'pending' => 'In Bearbeitung',
                    'error'   => 'Problem',
                    default   => 'Offen',
                };
                $items = $sectionActivities[$key] ?? collect();
                $count = $counts[$key] ?? 0;
            @endphp
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-4 py-3.5">
                <div class="flex items-center justify-between mb-2.5">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-md {{ $section['bg'] }} flex items-center justify-center">
                            @svg($section['icon'], 'w-3.5 h-3.5 '.$section['text'])
                        </div>
                        <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">{{ $section['label'] }}</span>
                    </div>
                    <span class="text-[0.58rem] font-semibold px-1.5 py-0.5 rounded-full border {{ $badgeClasses }}">{{ $badgeLabel }}</span>
                </div>
                @php $latest = $items->first(); @endphp
                <div class="flex flex-col gap-1">
                    <span class="text-[0.65rem] text-[color:var(--nx-text)]">{{ $count }} Einträge</span>
                    @if($latest)
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-[0.62rem] text-[color:var(--nx-muted)] truncate">{{ $latest->description }}</span>
                            <span class="text-[0.6rem] text-[color:var(--nx-muted)] font-mono flex-shrink-0">{{ $latest->created_at->diffForHumans(null, true) }}</span>
                        </div>
                    @else
                        <span class="text-[0.62rem] text-[color:var(--nx-muted)] italic">Noch keine Aktivitäten</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Chronologische Zeitleiste --}}
    <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="px-4 py-2.5 border-b border-[color:var(--nx-line)] flex items-center gap-1.5">
            <div class="w-[3px] h-3 bg-[color:var(--nx-accent)] rounded-sm"></div>
            <span class="text-[0.68rem] font-semibold text-[color:var(--nx-text)]">Kommunikation & Änderungen</span>
            <span class="text-[0.6rem] text-[color:var(--nx-muted)] ml-1">— {{ $activities->count() }} Einträge</span>
        </div>

        @if($activities->isEmpty())
            <div class="py-8 text-center text-[0.68rem] text-[color:var(--nx-muted)]">
                Noch keine Einträge vorhanden.
            </div>
        @else
            <div class="py-1.5">
                @foreach($activities as $a)
                    @php
                        $section = $typeToSection[$a->type] ?? 'basis';
                        $typeBadge = match ($section) {
                            'angebot'    => 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]',
                            'basis'      => 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]',
                            'raeume'     => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
                            'bestellung' => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]',
                            'ablauf'     => 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]',
                            'feedback'   => 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]',
                            'vertrag'    => 'bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)]',
                            'rechnung'   => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
                            'packliste'  => 'bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]',
                            default      => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]',
                        };
                        $typeLabel = $sections[$section]['label'] ?? ucfirst($section);
                    @endphp
                    <div class="group flex items-start px-4 py-1.5 hover:bg-[color:var(--nx-hover)] transition">
                        <div class="w-20 flex-shrink-0 text-[0.6rem] text-[color:var(--nx-muted)] font-mono pt-0.5 leading-tight">
                            <div>{{ $a->created_at->format('d.m.Y') }}</div>
                            <div>{{ $a->created_at->format('H:i') }}</div>
                        </div>
                        <div class="w-px bg-[color:var(--nx-line)] self-stretch mx-3.5 flex-shrink-0"></div>
                        <div class="flex items-start gap-2 flex-1 flex-wrap min-w-0">
                            <span class="text-[0.58rem] font-bold px-1.5 py-0.5 rounded-full whitespace-nowrap flex-shrink-0 mt-0.5 {{ $typeBadge }}">{{ $typeLabel }}</span>
                            <div class="flex-1 min-w-0">
                                <span class="text-[0.65rem] text-[color:var(--nx-text)]">{{ $a->description }}</span>
                                @if($a->user)
                                    <span class="text-[0.6rem] text-[color:var(--nx-muted)] ml-1.5">— {{ $a->user }}</span>
                                @endif
                            </div>
                        </div>
                        <button x-on:click="await $confirm(`Eintrag löschen?`) && $wire.delete('{{ $a->uuid }}')"
                                class="flex-shrink-0 text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] p-1 opacity-0 group-hover:opacity-100 transition">
                            @svg('heroicon-o-x-mark', 'w-3 h-3')
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="px-4 py-2 border-t border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]">
                <span class="text-[0.6rem] text-[color:var(--nx-muted)]">Zeigt die letzten {{ $activities->count() }} Einträge.</span>
            </div>
        @endif
    </div>
</div>
