{{-- Notiz-Stream: Avatar, Kopfzeile, Speichern-Knopf in Akzentfarbe. --}}
@php
    $currentUserId = auth()->id();
    $currentUserName = auth()->user()?->name ?? '?';

    // Speichern ist Speichern: ein Knopf in Akzentfarbe, unabhaengig vom
    // Notiztyp. Vorher trug derselbe Knopf je nach Reiter Orange, Blau oder
    // Violett - fuenf Farben fuer dieselbe Handlung.
    $btnColor = 'bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)]';

    // Avatar-Helper
    $initials = function (?string $name) {
        if (!$name) return '?';
        $parts = preg_split('/\s+/', trim($name));
        return strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
    };
    $avatarColor = function (?string $name) {
        // Nur Toene, keine Status-Farben: Ein roter Kreis neben einem Namen
            // liest sich wie eine Warnung, nicht wie ein Avatar.
            $colors = ['var(--nx-tone-indigo)', 'var(--nx-tone-violet)', 'var(--nx-tone-pink)',
                       'var(--nx-tone-amber)', 'var(--nx-tone-emerald)', 'var(--nx-tone-sky)',
                       'var(--nx-tone-teal)', 'var(--nx-tone-rose)', 'var(--nx-tone-slate)'];
        $sum = 0;
        foreach (str_split((string) $name) as $ch) $sum = ($sum * 31 + ord($ch)) & 0xffff;
        return $colors[$sum % count($colors)];
    };

    $emptyLabel = match ($type) {
        'liefertext'    => 'Noch kein Liefertext',
        'absprache'     => 'Noch keine Absprachen',
        'vereinbarung'  => 'Noch keine Vereinbarungen',
        'schlussbericht'=> 'Noch kein Kommentar',
        'intern'        => 'Noch keine interne Notiz',
        default         => 'Noch keine Einträge',
    };

    $placeholderLabel = match ($type) {
        'liefertext'    => 'Liefertext hinzufügen …',
        'absprache'     => 'Absprache hinzufügen …',
        'vereinbarung'  => 'Vereinbarung hinzufügen …',
        'schlussbericht'=> 'Kommentar / Empfehlung …',
        'intern'        => 'Interne Notiz …',
        default         => 'Notiz hinzufügen …',
    };
@endphp

<div class="p-3 space-y-2.5" x-data="{ newText: '' }">
    {{-- Eintragsliste oder Empty-State --}}
    @if($notes->isEmpty())
        <div class="flex flex-col items-center justify-center py-5 border border-dashed border-[color:var(--nx-line)] rounded-lg bg-[color:var(--nx-surface)]">
            @svg('heroicon-o-document-text', 'w-5 h-5 text-[color:var(--nx-faint)] mb-1')
            <p class="text-[0.62rem] text-[color:var(--nx-faint)] m-0">{{ $emptyLabel }}</p>
        </div>
    @else
        <div class="space-y-1 max-h-60 overflow-y-auto">
            @foreach($notes as $note)
                @php
                    $canEdit  = $note->user_id === $currentUserId;
                    $noteUser = $note->user_name ?? $note->user?->name ?? '?';
                @endphp
                <div class="group flex gap-2 p-2 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:border-[color:var(--nx-line-strong)] transition"
                     x-data="{ editing: false, text: @js($note->text) }">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 shadow-sm"
                         style="background: {{ $avatarColor($noteUser) }}">
                        <span class="text-[0.58rem] font-bold text-[color:var(--nx-on-accent)]">{{ $initials($noteUser) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 mb-0.5">
                            <span class="text-[0.68rem] font-semibold text-[color:var(--nx-text)]">{{ $noteUser }}</span>
                            <span class="text-[0.55rem] text-[color:var(--nx-muted)] bg-[color:var(--nx-bg)] rounded-full px-1.5 py-0.5 font-mono">
                                {{ $note->created_at->format('d.m.Y · H:i') }}h
                            </span>
                            @if($canEdit)
                                <div class="ml-auto flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition">
                                    <button type="button" x-show="!editing" @click="editing = true; text = @js($note->text)"
                                            class="p-0.5 text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)] rounded" title="Bearbeiten">
                                        @svg('heroicon-o-pencil', 'w-3 h-3')
                                    </button>
                                    <button type="button" x-show="editing"
                                            @click="$wire.updateInlineNote(@js($note->uuid), text); editing = false"
                                            class="p-0.5 text-[color:var(--nx-success)] hover:bg-[color:var(--nx-hover)] rounded" title="Speichern">
                                        @svg('heroicon-o-check', 'w-3 h-3')
                                    </button>
                                    <button type="button" x-show="editing" @click="editing = false; text = @js($note->text)"
                                            class="p-0.5 text-[color:var(--nx-faint)] hover:bg-[color:var(--nx-hover)] rounded" title="Abbrechen">
                                        @svg('heroicon-o-x-mark', 'w-3 h-3')
                                    </button>
                                    <button type="button" x-show="!editing"
                                            x-on:click="await $confirm(`Notiz löschen?`) && $wire.deleteNote('{{ $note->uuid }}')"
                                            class="p-0.5 text-[color:var(--nx-danger)] hover:bg-[rgba(224,49,49,.08)] rounded" title="Löschen">
                                        @svg('heroicon-o-trash', 'w-3 h-3')
                                    </button>
                                </div>
                            @endif
                        </div>
                        <p x-show="!editing" class="text-[0.7rem] text-[color:var(--nx-text)] whitespace-pre-wrap leading-snug m-0">{{ $note->text }}</p>
                        @if($canEdit)
                            <textarea x-show="editing" x-cloak x-model="text" rows="3"
                                      @keydown.ctrl.enter.prevent="$wire.updateInlineNote(@js($note->uuid), text); editing = false"
                                      class="w-full border border-[color:var(--nx-accent)] rounded-md px-2 py-1.5 text-[0.7rem] focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]"></textarea>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Add-Form: Avatar links, Textarea, farbiger Speichern-Button --}}
    <div class="flex items-start gap-2 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-2">
        <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 shadow-sm mt-0.5"
             style="background: {{ $avatarColor($currentUserName) }}">
            <span class="text-[0.58rem] font-bold text-[color:var(--nx-on-accent)]">{{ $initials($currentUserName) }}</span>
        </div>
        <div class="flex-1 min-w-0">
            <textarea x-model="newText" rows="2" placeholder="{{ $placeholderLabel }}"
                      @keydown.ctrl.enter.prevent="if (newText.trim()) { $wire.addInlineNote('{{ $type }}', newText); newText = ''; }"
                      class="w-full border-0 bg-transparent resize-none text-[0.7rem] focus:outline-none placeholder:text-[color:var(--nx-faint)] leading-snug"></textarea>
            <p class="text-[0.52rem] text-[color:var(--nx-faint)] m-0 mt-1">Strg+Enter zum Speichern</p>
        </div>
        <button type="button"
                @click="if (newText.trim()) { $wire.addInlineNote('{{ $type }}', newText); newText = ''; }"
                :disabled="!newText.trim()"
                :class="newText.trim() ? '{{ $btnColor }} text-[color:var(--nx-on-accent)]' : 'bg-[color:var(--nx-line)] text-[color:var(--nx-faint)] cursor-not-allowed'"
                class="px-3 py-1.5 rounded-md text-[0.65rem] font-semibold transition flex-shrink-0">
            Speichern
        </button>
    </div>
</div>
