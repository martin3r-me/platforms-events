<div class="space-y-4 max-w-[960px]">
    @php
        $statusMeta = [
            'draft'     => ['bg' => 'var(--nx-bg)', 'color' => 'var(--nx-muted)'],
            'published' => ['bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)'],
            'closed'    => ['bg' => 'var(--nx-bg)', 'color' => 'var(--nx-muted)'],
        ];
        $fmtAvg = fn($v) => number_format((float)$v, 1, ',', '');
        $in = 'border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs';
    @endphp

    {{-- Eine Kachel wie Rechnungen, Raeume und Kalkulation: Kopfzeile mit
         Akzentbalken, darunter je Erhebung eine Zeile mit Hairline. --}}
    <x-nx-panel>
        <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Feedback</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    @if($available)
                        {{ $intakes->count() }} {{ $intakes->count() === 1 ? 'Erhebung' : 'Erhebungen' }} · Formular, Link und Antworten liegen im Modul „Formulare"
                    @else
                        läuft über das Modul „Formulare"
                    @endif
                </div>
            </div>

            @if($available)
                <x-nx-button class="ml-auto" variant="primary" type="button" wire:click="toggleNew">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                    <span>Feedback starten</span>
                </x-nx-button>
            @endif
        </div>

        @if(!$available)
            <div class="px-4 py-10 text-center">
                @svg('heroicon-o-chat-bubble-left-right', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                <p class="m-0 text-xs text-[color:var(--nx-muted)]">Das Modul „Formulare" ist hier nicht installiert.</p>
            </div>
        @else
            @if($showNew)
                <div class="border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-3">
                    @if(empty($templates))
                        <p class="m-0 text-xs text-[color:var(--nx-muted)]">
                            Es gibt noch kein aktives Formular.
                            @if(Route::has('hatch.templates.index'))
                                <a href="{{ route('hatch.templates.index') }}" class="font-semibold text-[color:var(--nx-accent)]">Formular anlegen</a>
                            @endif
                        </p>
                    @else
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" wire:model="newName" wire:keydown.enter="start"
                                   placeholder="Bezeichnung, z.B. »Feedback Teilnehmer«"
                                   class="{{ $in }} h-9 !px-3 min-w-[200px] flex-1">
                            {{-- Dieselbe Auswahl wie ueberall im Modul statt eines nativen
                                 <select>. Ab acht Formularen mit Suchfeld. --}}
                            <div class="w-[240px]">
                                @include('events::partials.auswahl', [
                                    'model'   => 'newTemplateId',
                                    'label'   => 'Formular wählen …',
                                    'options' => collect($templates)->map(fn ($name, $id) => ['value' => (string) $id, 'label' => (string) $name])->values()->all(),
                                    'aktiv'   => (string) ($newTemplateId ?? ''),
                                    'suchbar' => count($templates) >= 8,
                                    'voll'    => true,
                                    'breite'  => 'w-72',
                                ])
                            </div>
                            <x-nx-button variant="primary" type="button" wire:click="start">Starten</x-nx-button>
                            <x-nx-button variant="secondary" type="button" wire:click="toggleNew">Abbrechen</x-nx-button>
                        </div>
                        @error('newTemplateId') <p class="mt-1.5 mb-0 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                    @endif
                </div>
            @endif

            @forelse($intakes as $intake)
                @php $s = $statusMeta[$intake['status']] ?? $statusMeta['draft']; @endphp
                {{-- Der Link steht im x-data der Zeile: in den Attributen einer
                     Blade-Komponente (x-nx-button) werden @-Anweisungen nicht uebersetzt. --}}
                <div class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0" x-data="{
                         link: @js((string) $intake['public_url']),
                         offen: false, kopiert: false, fehler: false,
                         // Klick auf Link: Adresse einblenden und gleich kopieren. Zweiter Klick blendet sie wieder aus.
                         linkZeigen() {
                             if (this.offen) { this.offen = false; return; }
                             this.offen = true; this.kopiert = false; this.fehler = false;
                             (navigator.clipboard ? navigator.clipboard.writeText(this.link) : Promise.reject())
                                 .then(() => { this.kopiert = true; })
                                 .catch(() => { this.fehler = true; });
                         },
                     }">
                    <div class="flex items-start gap-2.5">
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap"
                                      style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $intake['status_label'] }}</span>
                                <span class="text-xs font-bold text-[color:var(--nx-text)]">{{ $intake['name'] }}</span>
                            </div>
                            @if($intake['template'])
                                <div class="text-xs text-[color:var(--nx-muted)]">Formular: {{ $intake['template'] }}</div>
                            @endif
                        </div>

                        <div class="shrink-0 text-right">
                            <div class="text-[1.05rem] font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">{{ $intake['total'] }}</div>
                            <div class="mt-0.5 text-[10px] tabular-nums text-[color:var(--nx-muted)]">
                                {{ $intake['total'] === 1 ? 'Teilnahme' : 'Teilnahmen' }} · {{ $intake['completed'] }} abgeschlossen
                            </div>
                        </div>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        @if($intake['url'])
                            <x-nx-button :href="$intake['url']">
                                @svg('heroicon-o-chart-bar', 'w-3.5 h-3.5')
                                <span>Auswertung</span>
                            </x-nx-button>
                        @endif
                        @if($intake['public_url'])
                            <x-nx-button type="button" x-on:click="linkZeigen()">
                                @svg('heroicon-o-link', 'w-3.5 h-3.5')
                                <span>Link</span>
                            </x-nx-button>
                        @endif
                        <x-nx-button type="button" wire:click="toggleStatus({{ $intake['id'] }})">
                            {{ $intake['status'] === 'published' ? 'Schließen' : 'Öffnen' }}
                        </x-nx-button>
                    </div>

                    @if($intake['public_url'])
                        {{-- Erst nach dem Klick auf „Link" sichtbar: die Adresse und der Hinweis,
                             dass sie schon in der Zwischenablage liegt. --}}
                        <div x-show="offen" x-cloak x-transition.opacity.duration.150ms
                             class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-2">
                            <span class="min-w-0 flex-1 select-all break-all text-xs tabular-nums text-[color:var(--nx-text)]">{{ $intake['public_url'] }}</span>
                            <span x-show="kopiert" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-[color:var(--nx-success)]">
                                @svg('heroicon-o-check', 'w-3.5 h-3.5')
                                In die Zwischenablage kopiert
                            </span>
                            <span x-show="fehler" class="shrink-0 text-xs text-[color:var(--nx-warning)]">Kopieren nicht möglich – bitte den Link markieren und kopieren</span>
                        </div>
                    @endif

                    @if(!empty($intake['ratings']))
                        <div class="mt-3 flex flex-wrap gap-x-8 gap-y-2 border-t border-[color:var(--nx-line)] pt-3 text-xs">
                            @foreach($intake['ratings'] as $rating)
                                <div class="min-w-0">
                                    <div class="max-w-[220px] truncate text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]" title="{{ $rating['label'] }}">
                                        {{ $rating['nps'] !== null ? 'NPS · ' : 'Ø ' }}{{ $rating['label'] }}
                                    </div>
                                    <div class="mt-0.5 font-semibold tabular-nums text-[color:var(--nx-text)]">
                                        @if($rating['nps'] !== null)
                                            {{ $rating['nps'] }}
                                        @else
                                            {{ $fmtAvg($rating['avg']) }}@if($rating['max'])<span class="font-normal text-[color:var(--nx-muted)]"> / {{ $rating['max'] }}</span>@endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    @svg('heroicon-o-chat-bubble-left-right', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                    <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch kein Feedback gestartet.</p>
                </div>
            @endforelse
        @endif
    </x-nx-panel>
</div>
