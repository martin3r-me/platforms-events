<div class="space-y-4 max-w-[960px]">
    @php
        $statusMeta = [
            'open'        => ['label' => 'Offen',         'bg' => 'var(--nx-bg)', 'color' => 'var(--nx-muted)', 'bar' => 'var(--nx-info)'],
            'in_progress' => ['label' => 'In Bearbeitung','bg' => 'rgba(25,113,194,.12)', 'color' => 'var(--nx-info)', 'bar' => 'var(--nx-info)'],
            'packed'      => ['label' => 'Gepackt',       'bg' => 'rgba(232,89,12,.12)', 'color' => 'var(--nx-warning)', 'bar' => 'var(--nx-warning)'],
            'loaded'      => ['label' => 'Verladen',      'bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)', 'bar' => 'var(--nx-success)'],
        ];
        $itemStatusMap = [
            'open'   => ['label' => 'Offen',    'icon' => 'heroicon-o-circle-stack', 'class' => 'text-[color:var(--nx-muted)]'],
            'picked' => ['label' => 'Gepickt',  'icon' => 'heroicon-o-check',        'class' => 'text-[color:var(--nx-info)]'],
            'packed' => ['label' => 'Gepackt',  'icon' => 'heroicon-o-cube',         'class' => 'text-[color:var(--nx-info)]'],
            'loaded' => ['label' => 'Verladen', 'icon' => 'heroicon-o-truck',        'class' => 'text-[color:var(--nx-success)]'],
        ];
    @endphp

    {{-- Eine Kachel wie Rechnungen, Raeume und Kalkulation: Kopfzeile mit
         Akzentbalken, darunter je Packliste eine Zeile mit Hairline. Vorher
         stand die Ueberschrift lose ueber einer Liste einzelner Karten. --}}
    <x-nx-panel>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2.5 border-b border-[color:var(--nx-line)] px-4 py-3 md:flex-nowrap">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0 flex-1">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Packliste</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $lists->count() }} {{ $lists->count() === 1 ? 'Liste' : 'Listen' }}
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <x-nx-button type="button"
                    x-on:click="await $confirm(`Aus aktuellen Bestellungen generieren?`) && $wire.generateFromOrders()">
                    @svg('heroicon-o-arrow-path', 'w-3.5 h-3.5')
                    <span>Aus Bestellungen</span>
                </x-nx-button>
                <x-nx-button variant="primary" type="button" wire:click="openCreate">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                    <span>Neue Packliste</span>
                </x-nx-button>
            </div>
        </div>

        @forelse($lists as $pl)
            @php
                $s = $statusMeta[$pl->status] ?? $statusMeta['open'];
                $total = $pl->items_count ?? $pl->items()->count();
                $picked = $pl->picked_count ?? $pl->items()->whereIn('status', ['picked','packed','loaded'])->count();
                $pct = $total > 0 ? ($picked / $total) * 100 : 0;
                $isActive = $active && $active->id === $pl->id;
            @endphp
            {{-- Der Link steht im x-data der Zeile: in den Attributen einer
                 Blade-Komponente (x-nx-button) werden @-Anweisungen nicht uebersetzt. --}}
            <div class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0 {{ $isActive ? 'bg-[color:var(--nx-accent-soft)]' : '' }}"
                 x-data="{ kopiert: false, link: @js(route('events.public.picklist', ['token' => $pl->token])) }">
                <div class="flex items-start gap-2.5">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap"
                                  style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>
                            <button type="button" wire:click="selectList({{ $pl->id }})"
                                    class="border-0 bg-transparent p-0 text-left text-xs font-bold text-[color:var(--nx-text)] hover:text-[color:var(--nx-accent)]">{{ $pl->title }}</button>
                        </div>
                        <div class="text-xs text-[color:var(--nx-faint)]">
                            angelegt <span class="tabular-nums">{{ $pl->created_at->format('d.m.Y') }}</span>
                        </div>
                    </div>

                    <div class="w-[120px] shrink-0 text-right">
                        <div class="text-[1.05rem] font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">{{ $picked }}<span class="text-xs font-medium text-[color:var(--nx-muted)]"> / {{ $total }}</span></div>
                        <div class="mt-1 h-1 overflow-hidden rounded-full bg-[color:var(--nx-bg)]">
                            <div class="h-full transition-all" style="width: {{ $pct }}%; background: {{ $s['bar'] }};"></div>
                        </div>
                        <div class="mt-0.5 text-[10px] text-[color:var(--nx-muted)]">{{ $total === 1 ? 'Position' : 'Positionen' }} erledigt</div>
                    </div>
                </div>

                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                    <x-nx-button type="button" wire:click="selectList({{ $pl->id }})">Positionen</x-nx-button>
                    <x-nx-button :href="route('events.public.picklist', ['token' => $pl->token])" target="_blank" rel="noopener">
                        @svg('heroicon-o-arrow-top-right-on-square', 'w-3.5 h-3.5')
                        <span>Öffnen</span>
                    </x-nx-button>
                    <x-nx-button type="button" title="Picking-Link kopieren"
                        x-on:click="navigator.clipboard.writeText(link).then(() => { kopiert = true; setTimeout(() => kopiert = false, 1500); })">
                        @svg('heroicon-o-link', 'w-3.5 h-3.5')
                        <span x-text="kopiert ? 'Kopiert' : 'Link'">Link</span>
                    </x-nx-button>
                    <x-nx-button variant="danger" class="ml-auto"
                        x-on:click="await $confirm(`Packliste wirklich löschen?`) && $wire.deleteList({{ $pl->id }})">Löschen</x-nx-button>
                </div>
            </div>
        @empty
            <div class="px-4 py-10 text-center">
                @svg('heroicon-o-cube', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Packlisten.</p>
            </div>
        @endforelse
    </x-nx-panel>

    {{-- Positionen der gewaehlten Packliste: dieselbe Kachel-Form --}}
    @if($active)
        <x-nx-panel>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2.5 border-b border-[color:var(--nx-line)] px-4 py-3 md:flex-nowrap">
                <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
                <div class="min-w-0 flex-1">
                    <h3 class="m-0 truncate text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">{{ $active->title }}</h3>
                    <div class="mt-0.5 truncate text-xs text-[color:var(--nx-muted)]">
                        {{ $items->count() }} {{ $items->count() === 1 ? 'Position' : 'Positionen' }}
                        · Token <span class="tabular-nums">{{ \Illuminate\Support\Str::limit($active->token, 12) }}</span>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    {{-- Dieselbe Auswahl wie ueberall im Modul statt eines nativen <select> --}}
                    @include('events::partials.auswahl', [
                        'aktion'  => 'setStatus',
                        'label'   => 'Status',
                        'options' => collect($statusMeta)->map(fn ($m, $k) => ['value' => $k, 'label' => $m['label']])->values()->all(),
                        'aktiv'   => (string) $active->status,
                        'leerbar' => false,
                        'klein'   => true,
                        'breite'  => 'w-48',
                    ])
                    <x-nx-button type="button" wire:click="openItems">
                        @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                        <span>Position</span>
                    </x-nx-button>
                </div>
            </div>

            @if($items->isEmpty())
                <div class="px-4 py-10 text-center">
                    @svg('heroicon-o-cube', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                    <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Positionen in dieser Packliste.</p>
                </div>
            @else
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]">
                            <th class="px-4 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Gruppe</th>
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Name</th>
                            <th class="px-2 py-1.5 text-right text-xs font-bold text-[color:var(--nx-muted)]">Anz</th>
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Gebinde</th>
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Lagerort</th>
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Status</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            @php $im = $itemStatusMap[$item->status] ?? $itemStatusMap['open']; @endphp
                            <tr class="border-b border-[color:var(--nx-line)] last:border-0">
                                <td class="px-4 py-1.5 text-xs text-[color:var(--nx-muted)]">{{ $item->gruppe }}</td>
                                <td class="px-2 py-1.5 text-xs text-[color:var(--nx-text)]">{{ $item->name }}</td>
                                <td class="px-2 py-1.5 text-right text-xs tabular-nums">{{ $item->quantity }}</td>
                                <td class="px-2 py-1.5 text-xs text-[color:var(--nx-muted)]">{{ $item->gebinde }}</td>
                                <td class="px-2 py-1.5 text-xs text-[color:var(--nx-muted)]">{{ $item->lagerort }}</td>
                                <td class="px-2 py-1.5 text-xs">
                                    <button type="button" wire:click="toggleItemStatus({{ $item->id }})"
                                            class="flex items-center gap-1 border-0 bg-transparent p-0 {{ $im['class'] }}">
                                        @svg($im['icon'], 'w-3 h-3')
                                        {{ $im['label'] }}
                                    </button>
                                </td>
                                <td class="px-4 py-1.5 text-right">
                                    <button type="button" x-on:click="await $confirm(`Löschen?`) && $wire.deleteItem({{ $item->id }})"
                                            class="border-0 bg-transparent p-0 text-[color:var(--nx-danger)]">
                                        @svg('heroicon-o-trash', 'w-3 h-3')
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-nx-panel>
    @endif

    {{-- Review-Modal: unklassifizierte Artikel vor Packliste-Erzeugung --}}
    <x-nx-modal wire:model="showReviewModal" size="xl" :hideFooter="true">
        <x-slot name="header">
            <span class="flex items-center gap-2">
                @svg('heroicon-o-exclamation-triangle', 'w-4 h-4 text-[color:var(--nx-warning)]')
                Unklassifizierte Artikel
            </span>
        </x-slot>
        <div class="space-y-3">
            <p class="text-sm text-[color:var(--nx-text)] m-0">
                Folgende Artikel sind weder im Stamm noch in der Position einem Beschaffungs-Typ zugeordnet.
                Bitte vor dem Erzeugen der Packliste entscheiden.
            </p>
            @if(!empty($reviewAnalysis))
                <div class="grid grid-cols-4 gap-2 bg-[color:var(--nx-bg)] rounded-md p-2 text-xs">
                    <div><span class="text-[color:var(--nx-muted)]">Positionen gesamt:</span> <span class="font-mono font-bold">{{ $reviewAnalysis['total'] }}</span></div>
                    <div><span class="text-[color:var(--nx-muted)]">Lager:</span> <span class="font-mono font-bold text-[color:var(--nx-info)]">{{ $reviewAnalysis['stock'] }}</span></div>
                    <div><span class="text-[color:var(--nx-muted)]">Extern/Küche:</span> <span class="font-mono font-bold text-[color:var(--nx-muted)]">{{ $reviewAnalysis['skipped'] }}</span></div>
                    <div><span class="text-[color:var(--nx-muted)]">Bausteine:</span> <span class="font-mono font-bold text-[color:var(--nx-faint)]">{{ $reviewAnalysis['bausteine'] }}</span></div>
                </div>
            @endif
            <div class="border border-[color:var(--nx-line)] rounded-md overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-[color:var(--nx-bg)] border-b border-[color:var(--nx-line)]">
                        <tr>
                            <th class="text-left px-3 py-1.5 font-semibold text-[color:var(--nx-muted)]">Artikel</th>
                            <th class="text-right px-3 py-1.5 font-semibold text-[color:var(--nx-muted)] w-20">Anzahl</th>
                            <th class="text-left px-3 py-1.5 font-semibold text-[color:var(--nx-muted)] w-64">Zuordnung</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(($reviewAnalysis['unclassified'] ?? []) as $u)
                            @php $key = mb_strtolower(trim($u['name'])); @endphp
                            <tr class="border-b border-[color:var(--nx-line)]">
                                <td class="px-3 py-1.5 text-[color:var(--nx-text)]">{{ $u['name'] }}</td>
                                <td class="px-3 py-1.5 text-right font-mono text-[color:var(--nx-muted)]">{{ $u['count'] }}×</td>
                                <td class="px-3 py-1.5">
                                    <select wire:model="reviewDecisions.{{ $key }}"
                                            class="w-full border border-[color:var(--nx-line-strong)] rounded px-2 py-1 text-sm bg-[color:var(--nx-surface)]">
                                        <option value="stock">Lager (Packliste)</option>
                                        <option value="supplier">Extern (Dienstleister)</option>
                                        <option value="kitchen">Küche (Projekt-Function)</option>
                                        <option value="ignore">Ignorieren</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="closeReviewModal">Abbrechen</x-nx-button>
                <x-nx-button type="button" variant="primary" wire:click="confirmReviewAndGenerate">Packliste erzeugen</x-nx-button>
            </div>
        </div>
    </x-nx-modal>

    <x-nx-modal wire:model="showCreateModal" size="md" :hideFooter="true">
        <x-slot name="header">Neue Packliste</x-slot>
        <form wire:submit.prevent="createList" class="space-y-4">
            <div>
                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Titel *</label>
                <input wire:model="newTitle" type="text" placeholder="z.B. Hauptpackliste"
                       class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="$set('showCreateModal', false)">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Anlegen</x-nx-button>
            </div>
        </form>
    </x-nx-modal>

    <x-nx-modal wire:model="showItemsModal" size="lg" :hideFooter="true">
        <x-slot name="header">Position hinzufügen</x-slot>
        <div class="space-y-4">
            <div class="bg-[color:var(--nx-bg)] rounded-md p-3 space-y-2">
                <div class="grid grid-cols-5 gap-2">
                    <input wire:model="newItem.gruppe" type="text" placeholder="Gruppe" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                    <input wire:model="newItem.name" type="text" placeholder="Name" class="col-span-2 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                    <input wire:model="newItem.quantity" type="number" placeholder="Anz" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono">
                    <input wire:model="newItem.gebinde" type="text" placeholder="Gebinde" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                </div>
                <input wire:model="newItem.lagerort" type="text" placeholder="Lagerort" class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                <div class="flex justify-end">
                    <x-nx-button wire:click="addItem" variant="primary">Hinzufügen</x-nx-button>
                </div>
            </div>
            <div class="flex justify-end pt-3 border-t border-[color:var(--nx-line)]">
                <x-nx-button variant="secondary" wire:click="$set('showItemsModal', false)">Schließen</x-nx-button>
            </div>
        </div>
    </x-nx-modal>
</div>
