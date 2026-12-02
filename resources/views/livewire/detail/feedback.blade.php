<div class="space-y-4 max-w-[960px]">
    @php
        $statusBadge = [
            'draft'     => 'bg-slate-100 text-slate-600',
            'published' => 'bg-green-100 text-green-700',
            'closed'    => 'bg-slate-100 text-slate-500',
        ];
        $fmtAvg = fn($v) => number_format((float)$v, 1, ',', '');
    @endphp

    @if(!$available)
        <div class="text-center py-12 text-[var(--ui-muted)]">
            @svg('heroicon-o-chat-bubble-left-right', 'w-8 h-8 mx-auto mb-2.5 opacity-40')
            <p class="text-[0.72rem] m-0">Feedback läuft über das Modul „Formulare". Das Modul ist hier nicht installiert.</p>
        </div>
    @else
        <div class="bg-slate-50 border border-[var(--ui-border)] rounded-lg overflow-hidden">
            <div class="flex items-center justify-between px-3.5 py-2.5 border-b border-[var(--ui-border)] bg-white">
                <div class="flex items-center gap-2">
                    <div class="w-[3px] h-3.5 bg-blue-600 rounded-sm flex-shrink-0"></div>
                    <span class="text-[0.72rem] font-bold text-[var(--ui-secondary)]">Feedback-Erhebungen</span>
                    <span class="text-[0.6rem] text-[var(--ui-muted)]">· Formular, Link und Antworten liegen im Modul „Formulare"</span>
                </div>
                <button type="button" wire:click="toggleNew"
                        class="flex items-center gap-1 px-3 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white border-0 cursor-pointer text-[0.65rem] font-semibold transition">
                    @svg('heroicon-o-plus', 'w-3 h-3')
                    Feedback starten
                </button>
            </div>

            @if($showNew)
                <div class="px-3.5 py-2.5 border-b border-slate-100 bg-amber-50">
                    @if(empty($templates))
                        <p class="text-[0.68rem] text-slate-600 m-0">
                            Es gibt noch kein aktives Formular.
                            @if(Route::has('hatch.templates.index'))
                                <a href="{{ route('hatch.templates.index') }}" class="text-blue-600 font-semibold">Formular anlegen</a>
                            @endif
                        </p>
                    @else
                        <div class="flex items-center gap-2">
                            <input type="text" wire:model="newName" wire:keydown.enter="start"
                                   placeholder="Bezeichnung, z.B. »Feedback Teilnehmer«"
                                   class="flex-1 border border-slate-200 rounded px-2 py-1 text-[0.68rem]">
                            <select wire:model="newTemplateId"
                                    class="w-[220px] border border-slate-200 rounded px-2 py-1 text-[0.68rem] cursor-pointer">
                                <option value="">Formular wählen …</option>
                                @foreach($templates as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="start"
                                    class="px-3 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white border-0 cursor-pointer text-[0.65rem] font-semibold whitespace-nowrap">
                                Starten
                            </button>
                            <button type="button" wire:click="toggleNew"
                                    class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-500 border border-slate-200 cursor-pointer text-[0.65rem]">
                                ✕
                            </button>
                        </div>
                        @error('newName') <p class="text-[0.62rem] text-red-600 mt-1 mb-0">{{ $message }}</p> @enderror
                        @error('newTemplateId') <p class="text-[0.62rem] text-red-600 mt-1 mb-0">{{ $message }}</p> @enderror
                    @endif
                </div>
            @endif

            <div class="px-3.5 py-2.5 flex flex-col gap-2">
                @forelse($intakes as $intake)
                    <div class="bg-white border border-[var(--ui-border)] rounded-md overflow-hidden" x-data="{ copied: false }">
                        <div class="px-3 py-2.5 flex items-center gap-3">
                            <div class="w-[30px] h-[30px] rounded-md bg-blue-50 border border-blue-200 flex items-center justify-center flex-shrink-0">
                                @svg('heroicon-o-chat-bubble-left-right', 'w-3.5 h-3.5 text-blue-600')
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[0.68rem] font-semibold text-[var(--ui-secondary)]">{{ $intake['name'] }}</span>
                                    <span class="text-[0.55rem] font-semibold px-1.5 py-0.5 rounded-full {{ $statusBadge[$intake['status']] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $intake['status_label'] }}
                                    </span>
                                    @if($intake['template'])
                                        <span class="text-[0.6rem] text-[var(--ui-muted)]">Formular: {{ $intake['template'] }}</span>
                                    @endif
                                </div>
                                <p class="text-[0.58rem] text-[var(--ui-muted)] mt-0.5 mb-0 font-mono truncate">{{ $intake['public_url'] ?: 'Noch kein öffentlicher Link' }}</p>
                            </div>
                            <div class="flex gap-3.5 flex-shrink-0 text-center">
                                <div>
                                    <p class="text-[0.72rem] font-bold text-[var(--ui-secondary)] m-0">{{ $intake['total'] }}</p>
                                    <p class="text-[0.55rem] text-[var(--ui-muted)] m-0">Teilnahmen</p>
                                </div>
                                <div>
                                    <p class="text-[0.72rem] font-bold text-[var(--ui-secondary)] m-0">{{ $intake['completed'] }}</p>
                                    <p class="text-[0.55rem] text-[var(--ui-muted)] m-0">Abgeschlossen</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                @if($intake['public_url'])
                                    <button type="button"
                                            x-on:click="navigator.clipboard.writeText(@js($intake['public_url'])); copied = true; setTimeout(() => copied = false, 1500)"
                                            class="flex items-center gap-1 px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-600 text-[0.62rem] font-semibold cursor-pointer">
                                        @svg('heroicon-o-clipboard', 'w-3 h-3')
                                        <span x-text="copied ? 'Kopiert' : 'Link kopieren'"></span>
                                    </button>
                                @endif
                                <button type="button" wire:click="toggleStatus({{ $intake['id'] }})"
                                        class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-600 text-[0.62rem] font-semibold cursor-pointer">
                                    {{ $intake['status'] === 'published' ? 'Schließen' : 'Öffnen' }}
                                </button>
                                @if($intake['url'])
                                    <a href="{{ $intake['url'] }}"
                                       class="flex items-center gap-1 px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 text-[0.62rem] font-semibold no-underline">
                                        @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                        Auswertung
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if(!empty($intake['ratings']))
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 px-3 py-2.5 border-t border-slate-100 bg-slate-50">
                                @foreach($intake['ratings'] as $rating)
                                    <div class="bg-white border border-[var(--ui-border)] rounded-lg px-3 py-2.5 text-center">
                                        <p class="text-xl font-bold text-[var(--ui-secondary)] m-0 leading-none">
                                            @if($rating['nps'] !== null)
                                                {{ $rating['nps'] }}
                                            @else
                                                {{ $fmtAvg($rating['avg']) }}@if($rating['max'])<span class="text-[0.65rem] font-medium text-[var(--ui-muted)]"> / {{ $rating['max'] }}</span>@endif
                                            @endif
                                        </p>
                                        <p class="text-[0.6rem] text-[var(--ui-muted)] mt-1 mb-0 font-medium truncate" title="{{ $rating['label'] }}">
                                            {{ $rating['nps'] !== null ? 'NPS · ' : 'Ø ' }}{{ $rating['label'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="px-4 py-4 text-center text-[var(--ui-muted)] text-[0.68rem]">
                        Noch kein Feedback gestartet. Über „Feedback starten" ein Formular wählen – der Link zum Verteilen entsteht automatisch.
                    </div>
                @endforelse
            </div>
        </div>
    @endif
</div>
