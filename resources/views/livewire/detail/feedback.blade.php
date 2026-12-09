<div class="space-y-4 max-w-[960px]">
    @php
        $statusBadge = [
            'draft'     => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]',
            'published' => 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]',
            'closed'    => 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]',
        ];
        $fmtAvg = fn($v) => number_format((float)$v, 1, ',', '');
    @endphp

    @if(!$available)
        <div class="text-center py-12 text-[color:var(--nx-muted)]">
            @svg('heroicon-o-chat-bubble-left-right', 'w-8 h-8 mx-auto mb-2.5 opacity-40')
            <p class="text-[0.72rem] m-0">Feedback läuft über das Modul „Formulare". Das Modul ist hier nicht installiert.</p>
        </div>
    @else
        <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
            <div class="flex items-center justify-between px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                <div class="flex items-center gap-2">
                    <div class="w-[3px] h-3.5 bg-[color:var(--nx-accent)] rounded-sm flex-shrink-0"></div>
                    <span class="text-[0.72rem] font-bold text-[color:var(--nx-text)]">Feedback-Erhebungen</span>
                    <span class="text-[0.6rem] text-[color:var(--nx-muted)]">· Formular, Link und Antworten liegen im Modul „Formulare"</span>
                </div>
                <button type="button" wire:click="toggleNew"
                        class="flex items-center gap-1 px-3 py-1 rounded bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 cursor-pointer text-[0.65rem] font-semibold transition">
                    @svg('heroicon-o-plus', 'w-3 h-3')
                    Feedback starten
                </button>
            </div>

            @if($showNew)
                <div class="px-3.5 py-2.5 border-b border-[color:var(--nx-line)] bg-[rgba(232,89,12,.12)]">
                    @if(empty($templates))
                        <p class="text-[0.68rem] text-[color:var(--nx-muted)] m-0">
                            Es gibt noch kein aktives Formular.
                            @if(Route::has('hatch.templates.index'))
                                <a href="{{ route('hatch.templates.index') }}" class="text-[color:var(--nx-info)] font-semibold">Formular anlegen</a>
                            @endif
                        </p>
                    @else
                        <div class="flex items-center gap-2">
                            <input type="text" wire:model="newName" wire:keydown.enter="start"
                                   placeholder="Bezeichnung, z.B. »Feedback Teilnehmer«"
                                   class="flex-1 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded px-2 py-1 text-[0.68rem]">
                            <select wire:model="newTemplateId"
                                    class="w-[220px] border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded px-2 py-1 text-[0.68rem] cursor-pointer">
                                <option value="">Formular wählen …</option>
                                @foreach($templates as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="start"
                                    class="px-3 py-1 rounded bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 cursor-pointer text-[0.65rem] font-semibold whitespace-nowrap">
                                Starten
                            </button>
                            <button type="button" wire:click="toggleNew"
                                    class="px-2 py-1 rounded bg-[color:var(--nx-bg)] hover:bg-[color:var(--nx-line)] text-[color:var(--nx-muted)] border border-[color:var(--nx-line)] cursor-pointer text-[0.65rem]">
                                ✕
                            </button>
                        </div>
                        @error('newName') <p class="text-[0.62rem] text-[color:var(--nx-danger)] mt-1 mb-0">{{ $message }}</p> @enderror
                        @error('newTemplateId') <p class="text-[0.62rem] text-[color:var(--nx-danger)] mt-1 mb-0">{{ $message }}</p> @enderror
                    @endif
                </div>
            @endif

            <div class="px-3.5 py-2.5 flex flex-col gap-2">
                @forelse($intakes as $intake)
                    <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md overflow-hidden" x-data="{ copied: false }">
                        <div class="px-3 py-2.5 flex items-center gap-3">
                            <div class="w-[30px] h-[30px] rounded-md bg-[rgba(25,113,194,.12)] border border-[rgba(25,113,194,.25)] flex items-center justify-center flex-shrink-0">
                                @svg('heroicon-o-chat-bubble-left-right', 'w-3.5 h-3.5 text-[color:var(--nx-info)]')
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[0.68rem] font-semibold text-[color:var(--nx-text)]">{{ $intake['name'] }}</span>
                                    <span class="text-[0.55rem] font-semibold px-1.5 py-0.5 rounded-full {{ $statusBadge[$intake['status']] ?? 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]' }}">
                                        {{ $intake['status_label'] }}
                                    </span>
                                    @if($intake['template'])
                                        <span class="text-[0.6rem] text-[color:var(--nx-muted)]">Formular: {{ $intake['template'] }}</span>
                                    @endif
                                </div>
                                <p class="text-[0.58rem] text-[color:var(--nx-muted)] mt-0.5 mb-0 font-mono truncate">{{ $intake['public_url'] ?: 'Noch kein öffentlicher Link' }}</p>
                            </div>
                            <div class="flex gap-3.5 flex-shrink-0 text-center">
                                <div>
                                    <p class="text-[0.72rem] font-bold text-[color:var(--nx-text)] m-0">{{ $intake['total'] }}</p>
                                    <p class="text-[0.55rem] text-[color:var(--nx-muted)] m-0">Teilnahmen</p>
                                </div>
                                <div>
                                    <p class="text-[0.72rem] font-bold text-[color:var(--nx-text)] m-0">{{ $intake['completed'] }}</p>
                                    <p class="text-[0.55rem] text-[color:var(--nx-muted)] m-0">Abgeschlossen</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                @if($intake['public_url'])
                                    <button type="button"
                                            x-on:click="navigator.clipboard.writeText(@js($intake['public_url'])); copied = true; setTimeout(() => copied = false, 1500)"
                                            class="flex items-center gap-1 px-2.5 py-1 rounded bg-[color:var(--nx-bg)] hover:bg-[color:var(--nx-line)] border border-[color:var(--nx-line)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold cursor-pointer">
                                        @svg('heroicon-o-clipboard', 'w-3 h-3')
                                        <span x-text="copied ? 'Kopiert' : 'Link kopieren'"></span>
                                    </button>
                                @endif
                                <button type="button" wire:click="toggleStatus({{ $intake['id'] }})"
                                        class="px-2.5 py-1 rounded bg-[color:var(--nx-bg)] hover:bg-[color:var(--nx-line)] border border-[color:var(--nx-line)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold cursor-pointer">
                                    {{ $intake['status'] === 'published' ? 'Schließen' : 'Öffnen' }}
                                </button>
                                @if($intake['url'])
                                    <a href="{{ $intake['url'] }}"
                                       class="flex items-center gap-1 px-2.5 py-1 rounded bg-[rgba(25,113,194,.12)] hover:bg-[color:var(--nx-hover)] border border-[rgba(25,113,194,.25)] text-[color:var(--nx-info)] text-[0.62rem] font-semibold no-underline">
                                        @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                        Auswertung
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if(!empty($intake['ratings']))
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 px-3 py-2.5 border-t border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]">
                                @foreach($intake['ratings'] as $rating)
                                    <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3 py-2.5 text-center">
                                        <p class="text-xl font-bold text-[color:var(--nx-text)] m-0 leading-none">
                                            @if($rating['nps'] !== null)
                                                {{ $rating['nps'] }}
                                            @else
                                                {{ $fmtAvg($rating['avg']) }}@if($rating['max'])<span class="text-[0.65rem] font-medium text-[color:var(--nx-muted)]"> / {{ $rating['max'] }}</span>@endif
                                            @endif
                                        </p>
                                        <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 mb-0 font-medium truncate" title="{{ $rating['label'] }}">
                                            {{ $rating['nps'] !== null ? 'NPS · ' : 'Ø ' }}{{ $rating['label'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="px-4 py-4 text-center text-[color:var(--nx-muted)] text-[0.68rem]">
                        Noch kein Feedback gestartet. Über „Feedback starten" ein Formular wählen – der Link zum Verteilen entsteht automatisch.
                    </div>
                @endforelse
            </div>
        </div>
    @endif
</div>
