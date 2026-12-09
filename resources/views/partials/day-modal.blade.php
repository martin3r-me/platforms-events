{{--
    Tag-Modal (anlegen/bearbeiten). Wird sowohl im Basis-Tab als auch in den
    uebrigen Tabs eingebunden, damit "+ Tag" ueberall funktioniert. Nutzt den
    Detail-Component-State (dayForm, editingDayUuid, settings, statusOptions).

    Design bewusst wie das Signatur-Modal: klarer weisser Karten-Dialog,
    Backdrop ohne Blur, Header mit ×, gruener Speichern-Button. Sichtbarkeit
    ueber Livewire (showDayModal) via Alpine-entangle.
--}}
<div x-data="{ open: $wire.entangle('showDayModal') }"
     x-show="open"
     x-cloak
     @keydown.window.escape="open = false"
     class="fixed inset-0 z-[100] flex items-center justify-center p-4"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">

    {{-- Backdrop (ohne Blur, wie Signatur-Modal) --}}
    <div class="absolute inset-0 bg-[rgba(15,23,42,0.6)]" @click="open = false"></div>

    {{-- Karte --}}
    <div class="relative z-[100] w-full max-w-2xl bg-[color:var(--nx-surface)] rounded-[10px] shadow-[var(--nx-shadow-pop)] p-5 max-h-[90vh] overflow-y-auto"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-bold text-[color:var(--nx-text)] m-0">{{ $editingDayUuid ? 'Tag bearbeiten' : 'Neuer Tag' }}</h3>
            <button type="button" @click="open = false"
                    class="text-2xl leading-none text-[color:var(--nx-faint)] hover:text-[color:var(--nx-muted)] bg-transparent border-0 cursor-pointer">&times;</button>
        </div>

        <form wire:submit.prevent="saveDay" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Label *</label>
                    <input wire:model="dayForm.label" type="text" placeholder="Tag 1 / Aufbau"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    @error('dayForm.label') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Datum *</label>
                    <input wire:model="dayForm.datum" type="date"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    @error('dayForm.datum') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Typ</label>
                @php $dayTypeOptions = $settings['day_types'] ?? ['Veranstaltungstag']; @endphp
                <select wire:model="dayForm.day_type"
                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                    @foreach($dayTypeOptions as $dt)
                        <option value="{{ $dt }}">{{ $dt }}</option>
                    @endforeach
                    @if($dayForm['day_type'] ?? null && !in_array($dayForm['day_type'], $dayTypeOptions, true))
                        <option value="{{ $dayForm['day_type'] }}">{{ $dayForm['day_type'] }}</option>
                    @endif
                </select>
                @error('dayForm.day_type') <p class="mt-1 text-[0.62rem] text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Von</label>
                    @include('events::partials.time-input', ['model' => 'dayForm.start_time', 'modifier' => 'defer', 'placeholder' => '10:00', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Bis</label>
                    @include('events::partials.time-input', ['model' => 'dayForm.end_time', 'modifier' => 'defer', 'placeholder' => '18:00', 'class' => 'w-full border border-[color:var(--nx-line)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]'])
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Pers. von</label>
                    <input wire:model="dayForm.pers_von" type="text" placeholder="50"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Pers. bis</label>
                    <input wire:model="dayForm.pers_bis" type="text" placeholder="80"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Status</label>
                    <select wire:model="dayForm.day_status"
                            class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                        @foreach($statusOptions as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Farbe</label>
                    <input wire:model="dayForm.color" type="color"
                           class="w-full h-[34px] border border-[color:var(--nx-line-strong)] rounded-[6px] cursor-pointer">
                </div>
            </div>

            <div class="grid grid-cols-[1fr_90px] gap-3 items-end">
                <div x-data="{ a: Number(@js($dayForm['split_a'] ?? 50)) }"
                     x-init="$watch('a', v => $wire.set('dayForm.split_a', v, false))">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)]">Verteilung</label>
                        <div class="text-[0.62rem] font-mono tabular-nums">
                            <span class="text-[color:var(--nx-info)] font-semibold">A <span x-text="a"></span>%</span>
                            <span class="text-[color:var(--nx-muted)] mx-1">·</span>
                            <span class="text-[color:var(--nx-accent)] font-semibold">B <span x-text="100 - a"></span>%</span>
                        </div>
                    </div>
                    <div class="relative h-2 rounded-full overflow-hidden bg-[color:var(--nx-bg)] mb-1.5">
                        <div class="absolute inset-y-0 left-0 bg-[color:var(--nx-accent)] transition-[width] duration-75" :style="`width: ${a}%`"></div>
                        <div class="absolute inset-y-0 right-0 bg-[color:var(--nx-accent)] transition-[width] duration-75" :style="`width: ${100 - a}%`"></div>
                    </div>
                    <input x-model.number="a" type="range" min="0" max="100" step="1"
                           class="w-full cursor-pointer accent-[var(--nx-accent)]">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Kinder</label>
                    <input wire:model="dayForm.children_count" type="number" min="0" placeholder="0"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                </div>
            </div>

            {{-- Footer (wie Signatur-Modal: Abbrechen + gruener Speichern-Button) --}}
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <button type="button" @click="open = false"
                        class="px-3.5 py-2 rounded-md border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] text-[color:var(--nx-muted)] text-xs font-medium hover:bg-[color:var(--nx-hover)]">Abbrechen</button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-[color:var(--nx-success)] hover:bg-[var(--nx-success)] text-[color:var(--nx-on-accent)] text-xs font-semibold border-0">Speichern</button>
            </div>
        </form>
    </div>
</div>
