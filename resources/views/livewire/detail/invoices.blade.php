<div class="space-y-4 max-w-[960px]">
    @php
        $fmt = fn($v) => number_format((float)$v, 2, ',', '.');
        $typeColors = [
            'rechnung'        => 'var(--nx-info)',
            'teilrechnung'    => 'var(--nx-tone-indigo)',
            'schlussrechnung' => 'var(--nx-success)',
            'gutschrift'      => 'var(--nx-warning)',
            'storno'          => 'var(--nx-danger)',
        ];
        $typeLabel = [
            'rechnung'        => 'Rechnung',
            'teilrechnung'    => 'Teilrechnung',
            'schlussrechnung' => 'Schlussrechnung',
            'gutschrift'      => 'Gutschrift',
            'storno'          => 'Storno',
        ];
        $statusMeta = [
            'draft'     => ['bg' => 'var(--nx-bg)', 'color' => 'var(--nx-muted)', 'label' => 'Entwurf'],
            'sent'      => ['bg' => 'rgba(25,113,194,.12)', 'color' => 'var(--nx-info)', 'label' => 'Versendet'],
            'paid'      => ['bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)', 'label' => 'Bezahlt'],
            'overdue'   => ['bg' => 'rgba(232,89,12,.12)', 'color' => 'var(--nx-warning)', 'label' => 'Überfällig'],
            'cancelled' => ['bg' => 'rgba(224,49,49,.12)', 'color' => 'var(--nx-danger)', 'label' => 'Storniert'],
        ];

        $openAmount = 0;
        $paidAmount = 0;
        $overdueAmount = 0;
        foreach ($invoices as $inv) {
            $isNegative = in_array($inv->type, ['gutschrift', 'storno']);
            $amount = $isNegative ? -(float)$inv->brutto : (float)$inv->brutto;
            if ($inv->status === 'sent')    $openAmount    += $amount;
            if ($inv->status === 'paid')    $paidAmount    += $amount;
            if ($inv->status === 'overdue') $overdueAmount += $amount;
        }
    @endphp

    {{-- Header row --}}
    <div class="flex items-start justify-between mb-4 flex-wrap gap-3">
        <div>
            <div class="flex items-center gap-2.5 mb-2">
                <div class="w-[3px] h-4 bg-[color:var(--nx-accent)] rounded-sm"></div>
                <h2 class="text-[0.9rem] font-bold text-[color:var(--nx-text)]">Rechnungen</h2>
            </div>
            <div class="flex gap-4 flex-wrap">
                <div class="text-[0.62rem] text-[color:var(--nx-muted)]">
                    Offen: <span class="font-bold text-[color:var(--nx-info)] font-mono">{{ $fmt($openAmount) }} €</span>
                </div>
                <div class="text-[0.62rem] text-[color:var(--nx-muted)]">
                    Bezahlt: <span class="font-bold text-[color:var(--nx-success)] font-mono">{{ $fmt($paidAmount) }} €</span>
                </div>
                <div class="text-[0.62rem] text-[color:var(--nx-muted)]">
                    Überfällig: <span class="font-bold text-[color:var(--nx-danger)] font-mono">{{ $fmt($overdueAmount) }} €</span>
                </div>
            </div>
        </div>
        <div class="relative" x-data="{ dropOpen: false }">
            <button type="button" @click="dropOpen = !dropOpen"
                    class="flex items-center gap-1.5 px-3.5 py-1.5 border-0 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] text-[0.68rem] font-bold cursor-pointer">
                @svg('heroicon-o-plus', 'w-3 h-3')
                Neue Rechnung
                @svg('heroicon-o-chevron-down', 'w-2.5 h-2.5 ml-0.5')
            </button>
            <div x-show="dropOpen" @click.outside="dropOpen = false" x-cloak
                 class="absolute right-0 top-[calc(100%+4px)] z-[100] bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-1 shadow-[var(--nx-shadow-pop)] min-w-[220px]">
                @foreach([
                    ['type' => 'rechnung',        'label' => 'Rechnung',         'color' => 'var(--nx-info)'],
                    ['type' => 'teilrechnung',    'label' => 'Teilrechnung',     'color' => 'var(--nx-tone-indigo)'],
                    ['type' => 'schlussrechnung', 'label' => 'Schlussrechnung',  'color' => 'var(--nx-success)'],
                ] as $opt)
                    <button type="button" wire:click="$set('newType', '{{ $opt['type'] }}'); $wire.createInvoice()" @click="dropOpen = false"
                            class="flex items-center gap-2 w-full px-2.5 py-2 border-0 rounded bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] cursor-pointer text-left text-[0.65rem] text-[color:var(--nx-text)] transition">
                        <div class="w-2 h-2 rounded-full flex-shrink-0" style="background: {{ $opt['color'] }};"></div>
                        <span class="font-semibold">{{ $opt['label'] }}</span>
                    </button>
                @endforeach

                <div class="border-t border-[color:var(--nx-line)] my-1"></div>
                <p class="text-[0.55rem] font-bold uppercase tracking-wider text-[color:var(--nx-faint)] px-2.5 pt-1 pb-0.5 m-0">Positionen aus Angebot übernehmen</p>
                @foreach([
                    ['type' => 'rechnung',        'label' => 'Rechnung aus Angebot',        'color' => 'var(--nx-info)'],
                    ['type' => 'schlussrechnung', 'label' => 'Schlussrechnung aus Angebot', 'color' => 'var(--nx-success)'],
                ] as $opt)
                    <button type="button" wire:click="createInvoiceFromQuote('{{ $opt['type'] }}')" @click="dropOpen = false"
                            class="flex items-center gap-2 w-full px-2.5 py-2 border-0 rounded bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] cursor-pointer text-left text-[0.65rem] text-[color:var(--nx-text)] transition">
                        <div class="w-2 h-2 rounded-full flex-shrink-0" style="background: {{ $opt['color'] }};"></div>
                        <span class="font-semibold">{{ $opt['label'] }}</span>
                        @svg('heroicon-o-arrow-down-on-square', 'w-3 h-3 text-[color:var(--nx-faint)] ml-auto')
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if($invoices->isEmpty())
        <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-10 text-center">
            @svg('heroicon-o-document-text', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
            <p class="text-[0.72rem] text-[color:var(--nx-muted)] m-0">Noch keine Rechnungen erstellt.</p>
        </div>
    @else
        <div class="space-y-2">
            @foreach($invoices as $inv)
                @php
                    $s = $statusMeta[$inv->status] ?? $statusMeta['draft'];
                    $isNegative = in_array($inv->type, ['gutschrift', 'storno']);
                    $isSelected = $active && $active->id === $inv->id;
                @endphp
                <div class="bg-[color:var(--nx-surface)] border rounded-lg px-4 py-3.5 {{ $isSelected ? 'border-[rgba(25,113,194,.25)] ring-1 ring-[color:var(--nx-accent)]' : 'border-[color:var(--nx-line)]' }}">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <span class="text-[0.56rem] font-bold px-2 py-0.5 rounded-full whitespace-nowrap text-[color:var(--nx-on-accent)]"
                              style="background: {{ $typeColors[$inv->type] ?? 'var(--nx-info)' }};">{{ $typeLabel[$inv->type] ?? $inv->type }}</span>

                        @if(!empty($inv->version))
                            <span class="text-[0.56rem] font-bold px-1.5 py-0.5 rounded-full bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)] border border-[rgba(25,113,194,.25)] flex-shrink-0">v{{ $inv->version }}</span>
                        @endif

                        <span class="text-[0.58rem] font-bold px-2 py-0.5 rounded-full whitespace-nowrap"
                              style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>

                        @if(($inv->reminder_level ?? 0) > 0)
                            <span class="text-[0.56rem] font-bold px-1.5 py-0.5 rounded-full bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)] border border-[rgba(232,89,12,0.30)] flex-shrink-0">Mahnstufe {{ $inv->reminder_level }}</span>
                        @endif

                        <div class="flex-1 min-w-0">
                            <p class="text-[0.72rem] font-semibold text-[color:var(--nx-text)] m-0">
                                <button wire:click="selectInvoice({{ $inv->id }})" class="font-mono">{{ $inv->invoice_number }}</button>
                                @if($inv->notes)
                                    <span class="text-[0.6rem] font-medium text-[color:var(--nx-warning)] ml-1.5">{{ \Illuminate\Support\Str::limit($inv->notes, 40) }}</span>
                                @endif
                            </p>
                            <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-0.5">
                                {{ $inv->customer_company ?? $event->customer ?: 'Kein Kunde' }}
                                @if($inv->customer_contact) · {{ $inv->customer_contact }} @endif
                            </p>
                            <p class="text-[0.58rem] text-[color:var(--nx-faint)] mt-0.5">
                                Datum: {{ $inv->invoice_date?->format('d.m.Y') ?? '—' }}
                                · Fällig: {{ $inv->due_date?->format('d.m.Y') ?? '—' }}
                                @if($inv->created_by) · von {{ $inv->created_by }} @endif
                            </p>
                        </div>

                        <div class="text-right flex-shrink-0">
                            <p class="text-[1.1rem] font-bold font-mono m-0 leading-tight {{ $isNegative ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-success)]' }}">
                                {{ $isNegative ? '−' : '' }}{{ $fmt($inv->brutto) }} €
                            </p>
                            <p class="text-[0.54rem] text-[color:var(--nx-muted)] mt-0.5">Netto: {{ $fmt($inv->netto) }} €</p>
                        </div>
                    </div>

                    <div class="flex gap-1.5 flex-wrap mt-2.5 pt-2.5 border-t border-[color:var(--nx-line)]">
                        @if($inv->status === 'draft')
                            <button wire:click="selectInvoice({{ $inv->id }}); $wire.openItems()"
                                    class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold cursor-pointer">
                                Bearbeiten
                            </button>
                        @endif
                        <a href="{{ route('events.invoice.pdf', ['event' => $event->slug, 'invoiceId' => $inv->id]) }}" target="_blank"
                           class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold no-underline">
                            PDF
                        </a>
                        <button type="button"
                                x-data="{ copied: false }"
                                @click="navigator.clipboard.writeText('{{ route('events.public.invoice', ['token' => $inv->token]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                :class="copied ? 'bg-[rgba(47,158,68,.12)] border-[rgba(47,158,68,.3)] text-[color:var(--nx-success)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                class="px-2.5 py-1 border rounded-md hover:bg-[color:var(--nx-hover)] text-[0.62rem] font-semibold cursor-pointer">
                            <span x-text="copied ? 'Kopiert' : 'Link'"></span>
                        </button>
                        @if($inv->status === 'draft')
                            <button wire:click="selectInvoice({{ $inv->id }}); $wire.setStatus('sent')"
                                    class="px-2.5 py-1 border-0 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] text-[0.62rem] font-bold cursor-pointer">
                                Versenden
                            </button>
                        @endif
                        @if(in_array($inv->status, ['sent', 'overdue']))
                            <button x-on:click="if (await $confirm(`Als bezahlt markieren?`)) { $wire.selectInvoice({{ $inv->id }}); $wire.setStatus('paid'); }"
                                    class="px-2.5 py-1 border-0 rounded-md bg-[color:var(--nx-success)] hover:bg-[var(--nx-success)] text-[color:var(--nx-on-accent)] text-[0.62rem] font-bold cursor-pointer">
                                Bezahlt
                            </button>
                            <button x-on:click="if (await $confirm(`Mahnstufe erhöhen?`)) { $wire.selectInvoice({{ $inv->id }}); $wire.markReminded(); }"
                                    class="px-2.5 py-1 border border-[rgba(232,89,12,0.30)] rounded-md bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] text-[0.62rem] font-semibold cursor-pointer">
                                Mahnung
                            </button>
                        @endif
                        @if(in_array($inv->status, ['sent', 'paid']) && !in_array($inv->type, ['gutschrift', 'storno']))
                            <button x-on:click="if (await $confirm(`Gutschrift erstellen?`)) { $wire.selectInvoice({{ $inv->id }}); $wire.createGutschrift(); }"
                                    class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] text-[0.62rem] font-semibold cursor-pointer">
                                Gutschrift
                            </button>
                        @endif
                        @if($inv->status === 'draft')
                            <button x-on:click="await $confirm(`Rechnung wirklich löschen?`) && $wire.deleteInvoice({{ $inv->id }})"
                                    class="ml-auto px-2.5 py-1 border border-[rgba(224,49,49,.3)] rounded-md bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] text-[0.62rem] font-semibold cursor-pointer">
                                Löschen
                            </button>
                        @endif
                    </div>

                    @if($isSelected)
                        <div class="mt-3 pt-3 border-t border-[color:var(--nx-line)] grid grid-cols-2 md:grid-cols-4 gap-3 text-[0.65rem]">
                            <div>
                                <div class="text-[0.56rem] font-bold uppercase text-[color:var(--nx-muted)] tracking-wider mb-0.5">Netto</div>
                                <div class="font-mono font-bold">{{ $fmt($active->netto) }} €</div>
                            </div>
                            <div>
                                <div class="text-[0.56rem] font-bold uppercase text-[color:var(--nx-muted)] tracking-wider mb-0.5">MwSt 7%</div>
                                <div class="font-mono">{{ $fmt($active->mwst_7) }} €</div>
                            </div>
                            <div>
                                <div class="text-[0.56rem] font-bold uppercase text-[color:var(--nx-muted)] tracking-wider mb-0.5">MwSt 19%</div>
                                <div class="font-mono">{{ $fmt($active->mwst_19) }} €</div>
                            </div>
                            <div>
                                <div class="text-[0.56rem] font-bold uppercase text-[color:var(--nx-muted)] tracking-wider mb-0.5">Brutto</div>
                                <div class="font-mono font-bold text-[color:var(--nx-info)]">{{ $fmt($active->brutto) }} €</div>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal: Items --}}
    <x-nx-modal wire:model="showItemsModal" size="xl" :hideFooter="true">
        <x-slot name="header">Rechnungs-Positionen</x-slot>
        <div class="space-y-4">
            @if($active && $active->items->isEmpty())
                <p class="text-xs text-[color:var(--nx-muted)] text-center py-4">Noch keine Positionen.</p>
            @elseif($active)
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-[color:var(--nx-bg)] border-b border-[color:var(--nx-line)]">
                            <th class="px-2 py-1.5 text-left text-[0.62rem] font-bold text-[color:var(--nx-muted)]">Gruppe</th>
                            <th class="px-2 py-1.5 text-left text-[0.62rem] font-bold text-[color:var(--nx-muted)]">Name</th>
                            <th class="px-2 py-1.5 text-right text-[0.62rem] font-bold text-[color:var(--nx-muted)]">Anz</th>
                            <th class="px-2 py-1.5 text-left text-[0.62rem] font-bold text-[color:var(--nx-muted)]">Gebinde</th>
                            <th class="px-2 py-1.5 text-right text-[0.62rem] font-bold text-[color:var(--nx-muted)]">Einzelpreis</th>
                            <th class="px-2 py-1.5 text-center text-[0.62rem] font-bold text-[color:var(--nx-muted)]">MwSt</th>
                            <th class="px-2 py-1.5 text-right text-[0.62rem] font-bold text-[color:var(--nx-muted)]">Gesamt</th>
                            <th class="w-8"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($active->items as $it)
                            <tr class="border-b border-[color:var(--nx-line)]">
                                <td class="px-2 py-1 text-xs text-[color:var(--nx-muted)]">{{ $it->gruppe }}</td>
                                <td class="px-2 py-1 text-xs text-[color:var(--nx-text)]">{{ $it->name }}</td>
                                <td class="px-2 py-1 text-xs font-mono text-right">{{ (float) $it->quantity }}</td>
                                <td class="px-2 py-1 text-xs text-[color:var(--nx-muted)]">{{ $it->gebinde }}</td>
                                <td class="px-2 py-1 text-xs font-mono text-right">{{ $fmt($it->unit_price) }}</td>
                                <td class="px-2 py-1 text-xs text-center">{{ $it->mwst_rate }}%</td>
                                <td class="px-2 py-1 text-xs font-mono text-right">{{ $fmt($it->total) }}</td>
                                <td class="px-2 py-1">
                                    <button x-on:click="await $confirm(`Löschen?`) && $wire.deleteItem({{ $it->id }})" class="text-[color:var(--nx-danger)] hover:text-[color:var(--nx-danger)]">
                                        @svg('heroicon-o-trash', 'w-3 h-3')
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="bg-[color:var(--nx-bg)] rounded-md p-3 space-y-2">
                <p class="text-[0.62rem] font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Neue Rechnungsposition</p>
                <div class="grid grid-cols-8 gap-2">
                    <input wire:model="newItem.gruppe" type="text" placeholder="Gruppe" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                    <input wire:model="newItem.name" type="text" placeholder="Name" class="col-span-2 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                    <input wire:model="newItem.quantity" type="number" step="0.01" placeholder="Anz" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono">
                    <input wire:model="newItem.gebinde" type="text" placeholder="Gebinde" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                    <input wire:model="newItem.unit_price" type="number" step="0.01" placeholder="Einzelpr." class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono">
                    <select wire:model="newItem.mwst_rate" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs">
                        <option value="0">0%</option>
                        <option value="7">7%</option>
                        <option value="19">19%</option>
                    </select>
                    <input wire:model="newItem.total" type="number" step="0.01" placeholder="Gesamt" class="border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono">
                </div>
                <div class="flex justify-end">
                    <x-nx-button wire:click="addItem" variant="primary">Position hinzufügen</x-nx-button>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-[color:var(--nx-line)]">
                <x-nx-button variant="secondary" wire:click="closeItems">Schließen</x-nx-button>
            </div>
        </div>
    </x-nx-modal>
</div>
