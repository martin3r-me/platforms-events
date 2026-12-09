<div class="space-y-4 max-w-[960px]" x-data="{ pfMode: 'kitchen' }">
    {{-- Header + Mode Toggle --}}
    <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
        <div class="flex items-center gap-2.5">
            <div class="w-[3px] h-4 bg-[color:var(--nx-accent)] rounded-sm"></div>
            <h2 class="text-[0.9rem] font-bold text-[color:var(--nx-text)]">Projekt Function</h2>
        </div>

        <div class="flex bg-[color:var(--nx-bg)] rounded-md p-0.5 gap-0.5">
            <button type="button" @click="pfMode = 'kitchen'"
                    :class="pfMode === 'kitchen'
                        ? 'bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] font-semibold shadow-sm'
                        : 'bg-transparent text-[color:var(--nx-muted)] font-medium'"
                    class="flex items-center gap-1.5 px-3 py-1 rounded text-[0.65rem] transition">
                @svg('heroicon-o-home', 'w-3 h-3')
                Küche
            </button>
            <button type="button" @click="pfMode = 'manager'"
                    :class="pfMode === 'manager'
                        ? 'bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] font-semibold shadow-sm'
                        : 'bg-transparent text-[color:var(--nx-muted)] font-medium'"
                    class="flex items-center gap-1.5 px-3 py-1 rounded text-[0.65rem] transition">
                @svg('heroicon-o-user', 'w-3 h-3')
                Projektleiter
            </button>
        </div>
    </div>

    {{-- Mode description --}}
    <p class="text-[0.72rem] text-[color:var(--nx-muted)] leading-relaxed mb-5">
        <span x-show="pfMode === 'kitchen'">Küchenversion — Alle Veranstaltungsdetails, Ablaufplan, Speisen und Getränke pro Tag. <strong>Ohne Preise.</strong></span>
        <span x-show="pfMode === 'manager'" x-cloak>Projektleiter-Version — Vollständige Übersicht <strong>mit EK, VK und Gesamtpreisen</strong> pro Position.</span>
    </p>

    {{-- Action buttons --}}
    <div class="flex gap-2.5 mb-6 flex-wrap">
        <a :href="'{{ route('events.projekt-function.pdf', ['event' => $event->slug]) }}?mode=' + pfMode"
           target="_blank"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] text-[0.72rem] font-bold transition">
            @svg('heroicon-o-arrow-down-tray', 'w-4 h-4')
            PDF herunterladen
        </a>
        <button type="button" x-data="{ copied: false }"
                @click="navigator.clipboard.writeText('{{ route('events.projekt-function.pdf', ['event' => $event->slug]) }}?mode=' + pfMode).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[color:var(--nx-bg)] hover:bg-[color:var(--nx-line)] text-[color:var(--nx-muted)] text-[0.72rem] font-bold border border-[color:var(--nx-line)] transition">
            @svg('heroicon-o-link', 'w-4 h-4')
            <span x-text="copied ? 'Kopiert!' : 'Link kopieren'"></span>
        </button>
        <a :href="'{{ route('events.projekt-function.pdf', ['event' => $event->slug]) }}?preview=1&mode=' + pfMode"
           target="_blank"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.72rem] font-bold border border-[color:var(--nx-line)] transition">
            @svg('heroicon-o-arrow-top-right-on-square', 'w-4 h-4')
            Vorschau öffnen
        </a>
    </div>

    {{-- Preview --}}
    <div class="bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
        <div class="px-4 py-2.5 bg-[color:var(--nx-surface)] border-b border-[color:var(--nx-line)] flex items-center justify-between">
            <div class="flex items-center gap-2">
                @svg('heroicon-o-eye', 'w-3.5 h-3.5 text-[color:var(--nx-faint)]')
                <span class="text-[0.68rem] font-semibold text-[color:var(--nx-muted)]">Vorschau</span>
                <span x-show="pfMode === 'kitchen'" class="text-[0.55rem] px-1.5 py-0.5 rounded-full bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)] font-semibold">Küche</span>
                <span x-show="pfMode === 'manager'" x-cloak class="text-[0.55rem] px-1.5 py-0.5 rounded-full bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)] font-semibold">Projektleiter</span>
            </div>
        </div>
        <iframe :src="'{{ route('events.projekt-function.pdf', ['event' => $event->slug]) }}?preview=1&mode=' + pfMode"
                class="w-full h-[600px] border-0 bg-[color:var(--nx-surface)]"
                loading="lazy"></iframe>
    </div>
</div>
