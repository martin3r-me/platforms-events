@props([
    'slot'          => 'organizer',
    'available'     => false,
    'contacts'      => [],
    'currentId'     => null,
    'currentLabel'  => null,
    'currentUrl'    => null,
    'hasCompany'    => false,
    'companyUrl'    => null,   // Firma im CRM: dort wird eine fehlende Person angelegt
    'fallbackField' => null,
    'placeholder'   => '— Kontakt wählen —',
])

{{--
    CRM-Kontakt-Picker. Dropdown wird per x-teleport an <body> geheftet, damit
    Stacking-Context umschliessender Panels (backdrop-blur) es nicht ueberdeckt.
--}}
@if(!$available || !$hasCompany)
    <div class="flex items-center gap-1.5">
        @if($fallbackField)
            <input wire:model.blur="event.{{ $fallbackField }}" type="text"
                   placeholder="{{ $placeholder }}"
                   class="flex-1 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
        @endif
        @if(!$hasCompany)
            <span class="text-xs text-[color:var(--nx-muted)] italic" title="Erst Firma auswählen, dann stehen CRM-Kontakte zur Verfügung.">
                @svg('heroicon-o-information-circle', 'w-3 h-3 inline')
            </span>
        @endif
    </div>
@else
    <div x-data="{
            open: false,
            search: '',
            pos: { top: 0, left: 0, width: 0 },
            contacts: @js(array_values($contacts)),
            get filtered() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.contacts;
                return this.contacts.filter(c =>
                    (c.name || '').toLowerCase().includes(q) ||
                    (c.email || '').toLowerCase().includes(q) ||
                    (c.position || '').toLowerCase().includes(q)
                );
            },
            recalc() {
                const btn = this.$refs.trigger;
                if (!btn) return;
                const r = btn.getBoundingClientRect();
                // Mindestbreite, damit Kontaktname/E-Mail nicht abgeschnitten werden;
                // auf Viewport begrenzen und bei Bedarf nach links schieben.
                const width = Math.min(Math.max(r.width, 280), window.innerWidth - 16);
                let left = r.left + window.scrollX;
                const maxLeft = window.scrollX + window.innerWidth - width - 8;
                if (left > maxLeft) left = Math.max(window.scrollX + 8, maxLeft);
                this.pos = {
                    top: r.bottom + window.scrollY + 4,
                    left,
                    width,
                };
            },
            toggle() {
                if (!this.open) this.recalc();
                this.open = !this.open;
                if (this.open) {
                    this.search = '';
                    this.$nextTick(() => document.getElementById('crm-contact-search-{{ $slot }}')?.focus());
                }
            }
         }"
         @keydown.escape.window="open = false"
         @resize.window="open = false"
         @scroll.window.passive="open = false"
         class="w-full">
        <div class="w-full flex h-8 items-center gap-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] px-2 text-xs hover:border-[color:var(--nx-accent)] transition"
             x-ref="trigger">
            <button type="button" @click="toggle()"
                    class="flex-1 flex items-center gap-1.5 min-w-0 text-left bg-transparent border-0 cursor-pointer">
                @svg('heroicon-o-user', 'w-3 h-3 text-[color:var(--nx-faint)] flex-shrink-0')
                @if($currentLabel)
                    <span class="truncate text-xs font-medium text-[color:var(--nx-text)]">{{ $currentLabel }}</span>
                @else
                    <span class="text-xs text-[color:var(--nx-faint)]">{{ $placeholder }}</span>
                @endif
            </button>
            @if($currentUrl && $currentLabel)
                <a href="{{ $currentUrl }}" target="_blank" title="Kontakt im CRM öffnen"
                   class="p-0.5 text-[color:var(--nx-info)] hover:text-[color:var(--nx-info)] flex-shrink-0">
                    @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                </a>
            @endif
            @if($currentId)
                <button type="button" wire:click="clearCrmContact('{{ $slot }}')"
                        class="p-0.5 text-[color:var(--nx-faint)] hover:text-[color:var(--nx-danger)] flex-shrink-0" title="Auswahl löschen">
                    @svg('heroicon-o-x-mark', 'w-3 h-3')
                </button>
            @endif
            <button type="button" @click="toggle()"
                    class="p-0.5 text-[color:var(--nx-faint)] flex-shrink-0 bg-transparent border-0 cursor-pointer">
                <svg class="w-2.5 h-2.5 transition-transform" :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        <template x-teleport="body">
            <div x-show="open" x-cloak
                 @click.outside="open = false"
                 :style="'position:absolute; top:' + pos.top + 'px; left:' + pos.left + 'px; width:' + pos.width + 'px; z-index:9999;'"
                 x-transition:enter="transition ease-out duration-100"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-md shadow-[var(--nx-shadow-pop)] overflow-hidden">
                <div class="p-2 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]">
                    <div class="flex items-center gap-1.5 bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded px-2 py-1">
                        @svg('heroicon-o-magnifying-glass', 'w-3 h-3 text-[color:var(--nx-faint)] flex-shrink-0')
                        <input type="text" x-model="search" id="crm-contact-search-{{ $slot }}"
                               placeholder="Kontakt suchen …"
                               class="flex-1 bg-transparent border-0 outline-none text-xs placeholder:text-[color:var(--nx-faint)]">
                        <span class="text-xs text-[color:var(--nx-faint)] font-mono" x-text="filtered.length + '/' + contacts.length"></span>
                    </div>
                </div>

                <div class="max-h-64 overflow-y-auto py-1">
                    <template x-for="c in filtered" :key="c.id">
                        <button type="button"
                                @click="$wire.pickCrmContact('{{ $slot }}', c.id, c.name); open = false"
                                :class="c.id === {{ $currentId ? (int) $currentId : 0 }} ? 'bg-[rgba(25,113,194,.12)]' : ''"
                                class="w-full flex items-center gap-2 px-2.5 py-1.5 text-left hover:bg-[color:var(--nx-hover)] transition">
                            <div class="w-5 h-5 rounded-full bg-[color:var(--nx-line)] text-[color:var(--nx-muted)] flex items-center justify-center flex-shrink-0 text-xs font-bold"
                                 x-text="(c.name || '?').split(' ').map(p => p[0]).join('').slice(0,2).toUpperCase()"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1">
                                    <span class="text-xs font-medium text-[color:var(--nx-text)] truncate" x-text="c.name"></span>
                                    <template x-if="c.is_primary">
                                        <span class="text-xs font-bold px-1 py-0 rounded-full bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]">primär</span>
                                    </template>
                                </div>
                                <p class="text-xs text-[color:var(--nx-faint)] truncate">
                                    <span x-show="c.position" x-text="c.position"></span>
                                    <template x-if="c.position && c.email">
                                        <span class="mx-1">·</span>
                                    </template>
                                    <span x-show="c.email" x-text="c.email" class="font-mono"></span>
                                </p>
                            </div>
                            <template x-if="c.id === {{ $currentId ? (int) $currentId : 0 }}">
                                <span class="text-[color:var(--nx-info)]">@svg('heroicon-o-check', 'w-3 h-3')</span>
                            </template>
                        </button>
                    </template>
                    <div x-show="filtered.length === 0" class="px-3 py-3 text-center">
                        <p class="text-xs text-[color:var(--nx-faint)] m-0" x-text="search ? 'Keine Treffer' : 'Keine Kontakte bei dieser Firma'"></p>
                    </div>
                </div>

                {{-- Wie im Firmen-Picker, aber fuer eine Person: Der Kontakt muss zur
                     Firma gehoeren, damit er hier erscheint - deshalb fuehrt der Link
                     auf die Firma im CRM (dort „Kontakt hinzufuegen"). Ohne Firmen-
                     Adresse geht es zur Kontaktliste. --}}
                @php
                    $personAnlegenUrl = $companyUrl
                        ?: (\Illuminate\Support\Facades\Route::has('crm.contacts.index') ? route('crm.contacts.index') : null);
                @endphp
                @if($personAnlegenUrl)
                    <a href="{{ $personAnlegenUrl }}" target="_blank" rel="noopener"
                       class="flex items-center justify-center gap-1.5 px-3 py-2 border-t border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] hover:bg-[color:var(--nx-hover)] text-xs text-[color:var(--nx-info)] no-underline transition">
                        @svg('heroicon-o-plus-circle', 'w-3.5 h-3.5')
                        <span>Nicht dabei? Person im CRM anlegen</span>
                        @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3 opacity-60')
                    </a>
                @endif
            </div>
        </template>
    </div>
@endif
