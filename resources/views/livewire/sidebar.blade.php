<div>
    <div x-show="!collapsed" class="p-3 text-sm italic text-[color:var(--nx-muted)] uppercase border-b border-[color:var(--nx-line)] mb-2">
        Events
    </div>

    {{-- Aufgeklappt --}}
    <x-ui-sidebar-list label="Übersicht">
        <x-ui-sidebar-item :href="route('events.dashboard')">
            @svg('heroicon-o-home', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Dashboard</span>
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    <x-ui-sidebar-list label="Planung">
        <x-ui-sidebar-item :href="route('events.manage')">
            @svg('heroicon-o-calendar-days', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Veranstaltungen</span>
            @if ($this->kommendeCount > 0)
                <span class="ml-auto inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[color:var(--nx-accent-soft)] px-1 text-[10px] font-semibold text-[color:var(--nx-muted)]"
                      title="{{ $this->kommendeCount }} laufend oder bevorstehend">{{ $this->badge($this->kommendeCount) }}</span>
            @endif
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    <x-ui-sidebar-list label="Verwaltung">
        <x-ui-sidebar-item :href="route('events.settings')">
            @svg('heroicon-o-cog-6-tooth', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Einstellungen</span>
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    {{-- Zugeklappt: nur Symbole --}}
    <div x-show="collapsed" class="px-2 py-2 border-b border-[color:var(--nx-line)]">
        <div class="flex flex-col gap-2">
            <a href="{{ route('events.dashboard') }}" wire:navigate class="flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Dashboard">
                @svg('heroicon-o-home', 'w-5 h-5')
            </a>
            <a href="{{ route('events.manage') }}" wire:navigate class="relative flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Veranstaltungen">
                @svg('heroicon-o-calendar-days', 'w-5 h-5')
                @if ($this->kommendeCount > 0)
                    <span class="absolute right-1 top-1 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[color:var(--nx-accent)] px-1 text-[9px] font-semibold text-[color:var(--nx-on-accent)]">{{ $this->badge($this->kommendeCount) }}</span>
                @endif
            </a>
            <a href="{{ route('events.settings') }}" wire:navigate class="flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Einstellungen">
                @svg('heroicon-o-cog-6-tooth', 'w-5 h-5')
            </a>
        </div>
    </div>
</div>
