{{--
    Mitwachsendes Textfeld fuer Tabellenzellen - ohne Hoehen-Rechnerei.

    Die erste Fassung setzte die Hoehe per Alpine (scrollHeight). Nach jeder
    Livewire-Runde - und eine Zelle schickt beim Verlassen eine - tauscht
    morphdom das Element aus; die errechnete Hoehe war weg und der Text klappte
    auf eine Zeile zusammen, waehrend man noch dabei war. Genau das fuehlt sich
    falsch an.

    Jetzt macht es das Layout selbst: Feld und eine unsichtbare Kopie des Textes
    liegen in derselben Rasterzelle (grid-area 1/1). Die Kopie bestimmt die
    Hoehe, das Feld fuellt sie aus. Kein Script, keine Hoehe im Stil - was auch
    immer Livewire mit dem DOM macht, die Hoehe stimmt danach wieder.

    @param string $model        Livewire-Property
    @param string $wert         aktueller Wert (fuer die unsichtbare Kopie)
    @param string $platzhalter  Platzhaltertext
    @param string $klasse       Schrift/Abstaende - MUSS fuer beide gleich sein
--}}
@props(['model' => '', 'wert' => '', 'platzhalter' => '', 'klasse' => ''])

<div class="grid w-full" x-data="{ t: @js((string) $wert) }">
    {{-- Die Kopie haelt die Hoehe. Das angehaengte Leerzeichen sorgt dafuer,
         dass eine frisch begonnene Zeile schon zaehlt. --}}
    <span aria-hidden="true" style="grid-area: 1 / 1"
          class="pointer-events-none invisible whitespace-pre-wrap break-words {{ $klasse }}"
          x-text="t + ' '">{{ $wert }} </span>

    <textarea wire:model.blur="{{ $model }}" rows="1" placeholder="{{ $platzhalter }}"
              style="grid-area: 1 / 1"
              x-on:input="t = $event.target.value"
              class="resize-none overflow-hidden {{ $klasse }}">{{ $wert }}</textarea>
</div>
