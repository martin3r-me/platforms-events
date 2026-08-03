{{--
    events::prop-row — kompakte Property-Zeile (Icon + Label + Wert) fuer den
    Basis-Tab. Dichter als x-nx-property-row (schmaleres Label, weniger Padding),
    passt sich der dichten Modul-Umgebung an. nx-Tokens, kein --ui-*.

    <x-events::prop-row icon="heroicon-o-user" label="Verantwortlich">…Wert…</x-events::prop-row>
--}}
@props(['icon' => null, 'label' => ''])

<div {{ $attributes->class(['flex items-center gap-2 px-1.5 py-1 rounded-[6px] transition-colors hover:bg-[color:var(--nx-hover)]']) }}>
    <div class="flex w-28 shrink-0 items-center gap-1.5 text-[color:var(--nx-muted)]">
        @if($icon)@svg($icon, 'w-3.5 h-3.5 shrink-0 opacity-80')@endif
        <span class="truncate text-xs">{{ $label }}</span>
    </div>
    <div class="min-w-0 flex-1 text-xs text-[color:var(--nx-text)]">
        {{ $slot }}
    </div>
</div>
