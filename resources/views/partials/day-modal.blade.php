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
    <div class="relative z-[100] w-full max-w-2xl bg-white rounded-[10px] shadow-[0_10px_40px_rgba(0,0,0,0.2)] p-5 max-h-[90vh] overflow-y-auto"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-bold text-slate-800 m-0">{{ $editingDayUuid ? 'Tag bearbeiten' : 'Neuer Tag' }}</h3>
            <button type="button" @click="open = false"
                    class="text-2xl leading-none text-slate-400 hover:text-slate-600 bg-transparent border-0 cursor-pointer">&times;</button>
        </div>

        <form wire:submit.prevent="saveDay" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Label *</label>
                    <input wire:model="dayForm.label" type="text" placeholder="Tag 1 / Aufbau"
                           class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                    @error('dayForm.label') <p class="mt-1 text-[0.62rem] text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Datum *</label>
                    <input wire:model="dayForm.datum" type="date"
                           class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                    @error('dayForm.datum') <p class="mt-1 text-[0.62rem] text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Typ</label>
                @php $dayTypeOptions = $settings['day_types'] ?? ['Veranstaltungstag']; @endphp
                <select wire:model="dayForm.day_type"
                        class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                    @foreach($dayTypeOptions as $dt)
                        <option value="{{ $dt }}">{{ $dt }}</option>
                    @endforeach
                    @if($dayForm['day_type'] ?? null && !in_array($dayForm['day_type'], $dayTypeOptions, true))
                        <option value="{{ $dayForm['day_type'] }}">{{ $dayForm['day_type'] }}</option>
                    @endif
                </select>
                @error('dayForm.day_type') <p class="mt-1 text-[0.62rem] text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Von</label>
                    @include('events::partials.time-input', ['model' => 'dayForm.start_time', 'modifier' => 'defer', 'placeholder' => '10:00', 'class' => 'w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30'])
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Bis</label>
                    @include('events::partials.time-input', ['model' => 'dayForm.end_time', 'modifier' => 'defer', 'placeholder' => '18:00', 'class' => 'w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30'])
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Pers. von</label>
                    <input wire:model="dayForm.pers_von" type="text" placeholder="50"
                           class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Pers. bis</label>
                    <input wire:model="dayForm.pers_bis" type="text" placeholder="80"
                           class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Status</label>
                    <select wire:model="dayForm.day_status"
                            class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                        @foreach($statusOptions as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Farbe</label>
                    <input wire:model="dayForm.color" type="color"
                           class="w-full h-[34px] border border-[var(--ui-border)] rounded-md cursor-pointer">
                </div>
            </div>

            <div class="grid grid-cols-[1fr_90px] gap-3 items-end">
                <div x-data="{ a: Number(@js($dayForm['split_a'] ?? 50)) }"
                     x-init="$watch('a', v => $wire.set('dayForm.split_a', v, false))">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)]">Verteilung</label>
                        <div class="text-[0.62rem] font-mono tabular-nums">
                            <span class="text-blue-600 font-semibold">A <span x-text="a"></span>%</span>
                            <span class="text-[var(--ui-muted)] mx-1">·</span>
                            <span class="text-pink-600 font-semibold">B <span x-text="100 - a"></span>%</span>
                        </div>
                    </div>
                    <div class="relative h-2 rounded-full overflow-hidden bg-slate-100 mb-1.5">
                        <div class="absolute inset-y-0 left-0 bg-blue-500 transition-[width] duration-75" :style="`width: ${a}%`"></div>
                        <div class="absolute inset-y-0 right-0 bg-pink-500 transition-[width] duration-75" :style="`width: ${100 - a}%`"></div>
                    </div>
                    <input x-model.number="a" type="range" min="0" max="100" step="1"
                           class="w-full cursor-pointer accent-[var(--ui-primary)]">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[var(--ui-muted)] block mb-1">Kinder</label>
                    <input wire:model="dayForm.children_count" type="number" min="0" placeholder="0"
                           class="w-full border border-[var(--ui-border)] rounded-md px-3 py-2 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[var(--ui-primary)]/30">
                </div>
            </div>

            {{-- Footer (wie Signatur-Modal: Abbrechen + gruener Speichern-Button) --}}
            <div class="flex justify-end gap-2 pt-4 border-t border-slate-200">
                <button type="button" @click="open = false"
                        class="px-3.5 py-2 rounded-md border border-slate-300 bg-white text-slate-600 text-xs font-medium hover:bg-slate-50">Abbrechen</button>
                <button type="submit"
                        class="px-4 py-2 rounded-md bg-green-600 hover:bg-green-700 text-white text-xs font-semibold border-0">Speichern</button>
            </div>
        </form>
    </div>
</div>
