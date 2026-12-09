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

    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-2.5">
            <div class="w-[3px] h-4 bg-[color:var(--nx-accent)] rounded-sm"></div>
            <h2 class="text-[0.9rem] font-bold text-[color:var(--nx-text)]">Packliste</h2>
        </div>
        <div class="flex items-center gap-1.5">
            <button type="button" wire:click="openCreate"
                    class="flex items-center gap-1.5 px-3.5 py-1.5 border-0 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] text-[0.68rem] font-bold cursor-pointer">
                @svg('heroicon-o-plus', 'w-3 h-3')
                Neue Packliste
            </button>
            <button type="button" x-on:click="await $confirm(`Aus aktuellen Bestellungen generieren?`) && $wire.generateFromOrders()"
                    class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.65rem] font-semibold cursor-pointer">
                @svg('heroicon-o-arrow-path', 'w-3 h-3')
                Aus Bestellungen
            </button>
        </div>
    </div>

    {{-- Empty state --}}
    @if($lists->isEmpty())
        <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-10 text-center">
            @svg('heroicon-o-cube', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
            <p class="text-[0.72rem] text-[color:var(--nx-muted)] m-0">
                Noch keine Packlisten. Klicke oben auf „Neue Packliste" oder „Aus Bestellungen", um eine Liste anzulegen.
            </p>
        </div>
    @else
        {{-- Existing pick-lists --}}
        <div class="flex flex-col gap-2 mb-4">
            @foreach($lists as $pl)
                @php
                    $s = $statusMeta[$pl->status] ?? $statusMeta['open'];
                    $total = $pl->items_count ?? $pl->items()->count();
                    $picked = $pl->picked_count ?? $pl->items()->whereIn('status', ['picked','packed','loaded'])->count();
                    $pct = $total > 0 ? ($picked / $total) * 100 : 0;
                    $isActive = $active && $active->id === $pl->id;
                @endphp
                <div class="bg-[color:var(--nx-surface)] border rounded-lg px-4 py-3 transition {{ $isActive ? 'border-[rgba(25,113,194,.25)] ring-1 ring-[color:var(--nx-accent)]' : 'border-[color:var(--nx-line)]' }}">
                    <div class="flex items-center gap-3">
                        <span class="px-2 py-0.5 rounded text-[0.58rem] font-bold whitespace-nowrap"
                              style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>
                        <button wire:click="selectList({{ $pl->id }})" class="flex-1 min-w-0 text-left">
                            <p class="text-[0.72rem] font-semibold text-[color:var(--nx-text)] m-0">{{ $pl->title }}</p>
                            <div class="flex gap-2 mt-0.5">
                                <span class="text-[0.58rem] text-[color:var(--nx-muted)] font-mono">{{ $total }} Positionen</span>
                                <span class="text-[0.58rem] text-[color:var(--nx-muted)]">{{ $pl->created_at->format('d.m.Y') }}</span>
                            </div>
                        </button>
                        <div class="w-[60px] flex-shrink-0">
                            <div class="h-1 bg-[color:var(--nx-bg)] rounded-sm overflow-hidden">
                                <div class="h-full transition-all" style="width: {{ $pct }}%; background: {{ $s['bar'] }};"></div>
                            </div>
                            <p class="text-[0.55rem] text-[color:var(--nx-muted)] mt-0.5 text-center font-mono">{{ $picked }}/{{ $total }}</p>
                        </div>
                        <div class="flex gap-1 flex-shrink-0">
                            <a href="{{ route('events.public.picklist', ['token' => $pl->token]) }}" target="_blank"
                               class="px-2.5 py-1 rounded text-[0.6rem] font-semibold text-[color:var(--nx-info)] bg-[rgba(25,113,194,.12)] border border-[rgba(25,113,194,.25)] hover:bg-[color:var(--nx-hover)] no-underline">
                                Öffnen
                            </a>
                            <button type="button"
                                    x-data="{ copied: false }"
                                    @click="navigator.clipboard.writeText('{{ route('events.public.picklist', ['token' => $pl->token]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                    :class="copied ? 'bg-[rgba(47,158,68,.12)] border-[rgba(47,158,68,.3)] text-[color:var(--nx-success)]' : 'bg-[color:var(--nx-bg)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                    class="px-2 py-1 rounded border cursor-pointer text-[0.6rem]" title="Picking-Link kopieren">
                                @svg('heroicon-o-link', 'w-3 h-3')
                            </button>
                            <button x-on:click="await $confirm(`Packliste wirklich löschen?`) && $wire.deleteList({{ $pl->id }})"
                                    class="px-2 py-1 rounded bg-[rgba(224,49,49,.12)] border border-[rgba(224,49,49,.3)] text-[color:var(--nx-danger)] hover:bg-[rgba(224,49,49,.08)] cursor-pointer">
                                @svg('heroicon-o-trash', 'w-3 h-3')
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Active pick-list details --}}
        @if($active)
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
                <div class="px-4 py-3 border-b border-[color:var(--nx-line)] flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-3">
                        <span class="text-[0.72rem] font-semibold text-[color:var(--nx-text)]">{{ $active->title }}</span>
                        <select wire:change="setStatus($event.target.value)"
                                class="border border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1 text-xs bg-[color:var(--nx-surface)] cursor-pointer">
                            @foreach($statusMeta as $key => $meta)
                                <option value="{{ $key }}" @selected($active->status === $key)>{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                        <span class="text-[0.58rem] text-[color:var(--nx-muted)]">Token: <span class="font-mono">{{ \Illuminate\Support\Str::limit($active->token, 12) }}</span></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button wire:click="openItems"
                                class="px-2.5 py-1 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.65rem] font-semibold">
                            Position hinzufügen
                        </button>
                    </div>
                </div>

                @if($items->isEmpty())
                    <div class="px-4 py-6 text-center">
                        <p class="text-[0.7rem] text-[color:var(--nx-muted)] m-0">Noch keine Positionen in dieser Packliste.</p>
                    </div>
                @else
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-[color:var(--nx-bg)] border-b border-[color:var(--nx-line)]">
                                <th class="px-2 py-1.5 text-left text-[0.58rem] font-bold text-[color:var(--nx-muted)] uppercase tracking-wider">Gruppe</th>
                                <th class="px-2 py-1.5 text-left text-[0.58rem] font-bold text-[color:var(--nx-muted)] uppercase tracking-wider">Name</th>
                                <th class="px-2 py-1.5 text-right text-[0.58rem] font-bold text-[color:var(--nx-muted)] uppercase tracking-wider">Anz.</th>
                                <th class="px-2 py-1.5 text-left text-[0.58rem] font-bold text-[color:var(--nx-muted)] uppercase tracking-wider">Gebinde</th>
                                <th class="px-2 py-1.5 text-left text-[0.58rem] font-bold text-[color:var(--nx-muted)] uppercase tracking-wider">Lagerort</th>
                                <th class="px-2 py-1.5 text-left text-[0.58rem] font-bold text-[color:var(--nx-muted)] uppercase tracking-wider">Status</th>
                                <th class="w-8"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                @php $im = $itemStatusMap[$item->status] ?? $itemStatusMap['open']; @endphp
                                <tr class="border-b border-[color:var(--nx-line)]">
                                    <td class="px-2 py-1.5 text-[0.65rem] text-[color:var(--nx-muted)]">{{ $item->gruppe }}</td>
                                    <td class="px-2 py-1.5 text-[0.68rem] text-[color:var(--nx-text)]">{{ $item->name }}</td>
                                    <td class="px-2 py-1.5 text-[0.68rem] font-mono text-right">{{ $item->quantity }}</td>
                                    <td class="px-2 py-1.5 text-[0.65rem] text-[color:var(--nx-muted)]">{{ $item->gebinde }}</td>
                                    <td class="px-2 py-1.5 text-[0.65rem] text-[color:var(--nx-muted)]">{{ $item->lagerort }}</td>
                                    <td class="px-2 py-1.5 text-[0.65rem]">
                                        <button wire:click="toggleItemStatus({{ $item->id }})"
                                                class="flex items-center gap-1 {{ $im['class'] }}">
                                            @svg($im['icon'], 'w-3 h-3')
                                            {{ $im['label'] }}
                                        </button>
                                    </td>
                                    <td class="px-2 py-1.5">
                                        <button x-on:click="await $confirm(`Löschen?`) && $wire.deleteItem({{ $item->id }})"
                                                class="text-[color:var(--nx-danger)] hover:text-[color:var(--nx-danger)]">
                                            @svg('heroicon-o-trash', 'w-3 h-3')
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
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
            <p class="text-[0.72rem] text-[color:var(--nx-text)] m-0">
                Folgende Artikel sind weder im Stamm noch in der Position einem Beschaffungs-Typ zugeordnet.
                Bitte vor dem Erzeugen der Packliste entscheiden.
            </p>
            @if(!empty($reviewAnalysis))
                <div class="grid grid-cols-4 gap-2 bg-[color:var(--nx-bg)] rounded-md p-2 text-[0.62rem]">
                    <div><span class="text-[color:var(--nx-muted)]">Positionen gesamt:</span> <span class="font-mono font-bold">{{ $reviewAnalysis['total'] }}</span></div>
                    <div><span class="text-[color:var(--nx-muted)]">Lager:</span> <span class="font-mono font-bold text-[color:var(--nx-info)]">{{ $reviewAnalysis['stock'] }}</span></div>
                    <div><span class="text-[color:var(--nx-muted)]">Extern/Küche:</span> <span class="font-mono font-bold text-[color:var(--nx-muted)]">{{ $reviewAnalysis['skipped'] }}</span></div>
                    <div><span class="text-[color:var(--nx-muted)]">Bausteine:</span> <span class="font-mono font-bold text-[color:var(--nx-faint)]">{{ $reviewAnalysis['bausteine'] }}</span></div>
                </div>
            @endif
            <div class="border border-[color:var(--nx-line)] rounded-md overflow-hidden">
                <table class="w-full text-[0.7rem]">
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
                                            class="w-full border border-[color:var(--nx-line-strong)] rounded px-2 py-1 text-[0.68rem] bg-[color:var(--nx-surface)]">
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
                <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Titel *</label>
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
