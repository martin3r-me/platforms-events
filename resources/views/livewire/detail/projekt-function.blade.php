@php $pfUrl = route('events.projekt-function.pdf', ['event' => $event->slug]); @endphp
<div class="space-y-4 max-w-[960px]"
     x-data="{
        pfMode: 'kitchen',
        basis: @js($pfUrl),
        kopiert: false,
        url(vorschau = false) { return this.basis + '?' + (vorschau ? 'preview=1&' : '') + 'mode=' + this.pfMode; },
        linkKopieren() {
            navigator.clipboard.writeText(this.url()).then(() => { this.kopiert = true; setTimeout(() => this.kopiert = false, 2000); });
        },
     }">

    {{-- Eine Kachel wie Rechnungen, Raeume und Kalkulation: Kopfzeile mit
         Akzentbalken, rechts die Umschaltung und die Knoepfe, darunter die
         Vorschau. Vorher standen Titel, Text, grosse Knoepfe und eine eigene
         Vorschau-Karte lose untereinander. --}}
    <x-nx-panel>
        {{-- Die Knoepfe bleiben in beiden Modi in der Kopfzeile: der Titelblock
             gibt nach (kuerzt mit …), statt die Knoepfe in eine zweite Zeile zu
             druecken. Nur auf schmalen Bildschirmen darf umgebrochen werden. --}}
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2.5 border-b border-[color:var(--nx-line)] px-4 py-3 md:flex-nowrap">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0 flex-1">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Projekt Function</h3>
                <div class="mt-0.5 truncate text-xs text-[color:var(--nx-muted)]">
                    <span x-show="pfMode === 'kitchen'">Küchenversion · ohne Preise</span>
                    <span x-show="pfMode === 'manager'" x-cloak>Projektleiter-Version · mit EK, VK und Gesamtpreisen</span>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-1.5 md:flex-nowrap">
                {{-- Umschaltung Kueche / Projektleiter --}}
                <div class="flex h-8 items-center gap-0.5 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] p-0.5">
                    @foreach(['kitchen' => ['Küche', 'heroicon-o-home'], 'manager' => ['Projektleiter', 'heroicon-o-user']] as $modus => [$titel, $icon])
                        <button type="button" x-on:click="pfMode = '{{ $modus }}'"
                                :class="pfMode === '{{ $modus }}'
                                    ? 'bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] font-semibold shadow-sm'
                                    : 'bg-transparent text-[color:var(--nx-muted)] font-medium hover:text-[color:var(--nx-text)]'"
                                class="flex h-full items-center gap-1.5 rounded-[4px] border-0 px-2.5 text-xs transition-colors">
                            @svg($icon, 'w-3.5 h-3.5')
                            {{ $titel }}
                        </button>
                    @endforeach
                </div>

                <x-nx-button type="button" x-on:click="linkKopieren()">
                    @svg('heroicon-o-link', 'w-3.5 h-3.5')
                    <span x-text="kopiert ? 'Kopiert' : 'Link'">Link</span>
                </x-nx-button>
                <x-nx-button :href="$pfUrl . '?preview=1&mode=kitchen'" x-bind:href="url(true)" target="_blank" rel="noopener">
                    @svg('heroicon-o-arrow-top-right-on-square', 'w-3.5 h-3.5')
                    <span>Vorschau</span>
                </x-nx-button>
                <x-nx-button variant="primary" :href="$pfUrl . '?mode=kitchen'" x-bind:href="url()" target="_blank" rel="noopener">
                    @svg('heroicon-o-arrow-down-tray', 'w-3.5 h-3.5')
                    <span>PDF</span>
                </x-nx-button>
            </div>
        </div>

        {{-- Hoehe im A4-Verhaeltnis (210 x 297) plus Platz fuer die Leiste des
             PDF-Betrachters; FitH zieht die Seite auf die Breite. So ist eine
             ganze Seite zu sehen, ohne im Rahmen zu scrollen. --}}
        <iframe x-bind:src="url(true) + '#view=FitH'"
                class="block w-full border-0 bg-[color:var(--nx-bg)]"
                style="aspect-ratio: 210 / 312; min-height: 640px;"
                loading="lazy"></iframe>
    </x-nx-panel>
</div>
