{{--
    Filter-Auswahl: aufklappen, tippen, waehlen.

    Die vier Filter der Veranstaltungsliste waren native <select>. Die bringen
    ihre eigene Hoehe und ihren eigenen Pfeil mit - in einer Zeile neben einem
    Suchfeld stehen sie nie auf derselben Linie. Und bei zwei Dutzend
    Verantwortlichen oder Locations scrollt man eine Liste ab, statt drei
    Buchstaben zu tippen.

    Dieselbe Form wie die Picker im Modul (Benutzer, Location, CRM): Knopf,
    Panel, Suchfeld, Liste.

    @param string $model   Livewire-Property, die gesetzt wird
    @param string $label   Beschriftung, solange nichts gewaehlt ist ("Alle Typen")
    @param array  $options Werte (Strings); der Wert ist zugleich die Beschriftung
    @param string $aktiv   aktuell gewaehlter Wert
    @param bool   $suchbar Suchfeld ueber der Liste (ab ~8 Eintraegen sinnvoll)
--}}
@props(['model' => '', 'label' => '', 'options' => [], 'aktiv' => '', 'suchbar' => false])

@php
    $werte = collect($options)->filter(fn ($o) => $o !== null && $o !== '')->values();
@endphp

<div x-data="{
        offen: false,
        suche: '',
        passt(wert) {
            if (! this.suche) return true;
            return wert.toLowerCase().includes(this.suche.toLowerCase());
        },
        schliessen() { this.offen = false; this.suche = ''; },
     }"
     x-on:keydown.escape.window="schliessen()"
     x-on:click.outside="schliessen()"
     class="relative">

    <button type="button" x-on:click="offen = ! offen"
        class="inline-flex h-9 items-center gap-1.5 rounded-md border bg-[color:var(--nx-surface)] px-3 text-xs transition-colors
               {{ $aktiv !== '' ? 'border-[color:var(--nx-accent)] font-semibold text-[color:var(--nx-text)]' : 'border-[color:var(--nx-line-strong)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}">
        <span class="max-w-[12rem] truncate">{{ $aktiv !== '' ? $aktiv : $label }}</span>
        @if ($aktiv !== '')
            {{-- Das X setzt nur diesen Filter zurueck, ohne das Panel zu oeffnen --}}
            <span role="button" tabindex="0" title="Filter aufheben"
                  x-on:click.stop="$wire.set('{{ $model }}', '')"
                  class="-mr-1 ml-0.5 rounded p-0.5 text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)] hover:text-[color:var(--nx-text)]">
                @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
            </span>
        @else
            @svg('heroicon-o-chevron-down', 'w-3.5 h-3.5 text-[color:var(--nx-faint)]')
        @endif
    </button>

    <div x-show="offen" x-cloak x-transition.opacity.duration.100ms
         class="absolute left-0 z-30 mt-1 w-64 overflow-hidden rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] shadow-[var(--nx-shadow-pop)]">

        @if ($suchbar)
            <div class="border-b border-[color:var(--nx-line)] p-2">
                <input type="text" x-model="suche" x-ref="suchfeld"
                       placeholder="Suchen …"
                       class="h-8 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
            </div>
        @endif

        <div class="max-h-64 overflow-y-auto py-1">
            <button type="button" x-on:click="$wire.set('{{ $model }}', ''); schliessen()"
                class="flex w-full items-center px-3 py-1.5 text-left text-xs transition-colors hover:bg-[color:var(--nx-hover)]
                       {{ $aktiv === '' ? 'font-semibold text-[color:var(--nx-text)]' : 'text-[color:var(--nx-muted)]' }}">
                {{ $label }}
            </button>

            @foreach ($werte as $wert)
                <button type="button"
                    x-show="passt(@js($wert))"
                    x-on:click="$wire.set('{{ $model }}', @js($wert)); schliessen()"
                    class="flex w-full items-center px-3 py-1.5 text-left text-xs transition-colors hover:bg-[color:var(--nx-hover)]
                           {{ $aktiv === $wert ? 'font-semibold text-[color:var(--nx-text)]' : 'text-[color:var(--nx-text)]' }}">
                    <span class="truncate">{{ $wert }}</span>
                </button>
            @endforeach

            @if ($werte->isEmpty())
                <p class="m-0 px-3 py-2 text-xs text-[color:var(--nx-muted)]">Nichts zu filtern.</p>
            @endif
        </div>
    </div>
</div>
