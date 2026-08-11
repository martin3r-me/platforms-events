{{--
    Globaler Bestätigungs-Dialog — ersetzt die nativen Browser-confirm()
    (wire:confirm / JS confirm). Design wie Tag-/Signatur-Modal: weisser
    Karten-Dialog, Backdrop ohne Blur.

    Einmal pro Top-Level-Livewire-View einbinden (detail/manage/settings).
    Verschachtelte Sub-Components teilen sich diese eine Instanz.

    Nutzung an Buttons/Links (statt wire:click + wire:confirm):
        <button x-on:click="await $confirm(`Wirklich löschen?`) && $wire.deleteX('{{ $uuid }}')">…</button>
        <button x-on:click.stop="await $confirm(`Position löschen?`) && $wire.deletePosition({{ $id }})">…</button>

    $confirm(message, title?) liefert ein Promise<boolean> (true = OK).
--}}
<div x-data="eventsConfirmModal()"
     x-show="open"
     x-cloak
     @keydown.window.escape="cancel()"
     class="fixed inset-0 z-[120] flex items-center justify-center p-4"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">

    <div class="absolute inset-0 bg-[rgba(15,23,42,0.6)]" @click="cancel()"></div>

    <div class="relative z-[120] w-full max-w-md bg-white rounded-[10px] shadow-[0_10px_40px_rgba(0,0,0,0.2)] p-5"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">
        <h3 class="text-base font-bold text-slate-800 m-0 mb-2" x-text="title"></h3>
        <p class="text-[0.8rem] text-slate-600 leading-relaxed m-0 whitespace-pre-line" x-text="message"></p>
        <div class="flex justify-end gap-2 mt-5">
            <button type="button" @click="cancel()"
                    class="px-3.5 py-2 rounded-md border border-slate-300 bg-white text-slate-600 text-xs font-medium hover:bg-slate-50">Abbrechen</button>
            <button type="button" x-ref="okBtn" @click="confirmIt()"
                    class="px-4 py-2 rounded-md bg-[var(--ui-primary)] hover:opacity-90 text-white text-xs font-semibold border-0">OK</button>
        </div>
    </div>
</div>

@assets
<script>
    document.addEventListener('alpine:init', () => {
        // Alpine-Magic: await $confirm(`Nachricht`) -> Promise<boolean>
        Alpine.magic('confirm', () => (message, title) => new Promise((resolve) => {
            window.dispatchEvent(new CustomEvent('events-confirm-open', {
                detail: { message: message ?? '', title: title ?? 'Bestätigung', resolve },
            }));
        }));

        Alpine.data('eventsConfirmModal', () => ({
            open: false,
            title: 'Bestätigung',
            message: '',
            _resolve: null,
            init() {
                window.addEventListener('events-confirm-open', (e) => {
                    // Falls ein vorheriger Dialog noch offen ist: abbrechen.
                    if (this._resolve) { this._resolve(false); }
                    this.message = e.detail.message;
                    this.title = e.detail.title;
                    this._resolve = e.detail.resolve;
                    this.open = true;
                    this.$nextTick(() => this.$refs.okBtn?.focus());
                });
            },
            confirmIt() {
                this.open = false;
                const r = this._resolve; this._resolve = null;
                if (r) r(true);
            },
            cancel() {
                this.open = false;
                const r = this._resolve; this._resolve = null;
                if (r) r(false);
            },
        }));
    });
</script>
@endassets
