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
    @endphp

    {{-- Eine Kachel wie Ablauf, Raeume und Kalkulation: Kopfzeile mit
         Akzentbalken, darunter je Rechnung eine Zeile mit Hairline. Vorher
         war jede Rechnung eine eigene Karte in einer Liste von Karten. --}}
    <x-nx-panel>
        <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
            <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
            <div class="min-w-0">
                <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Rechnungen</h3>
                <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                    {{ $invoices->count() }} {{ $invoices->count() === 1 ? 'Beleg' : 'Belege' }}
                </div>
            </div>

            @if($easybill && $invoices->whereNotNull('easybill_document_id')->isNotEmpty())
                <x-nx-button class="ml-auto" type="button" wire:click="alleAktualisieren" wire:loading.attr="disabled" wire:target="alleAktualisieren">
                    @svg('heroicon-o-arrow-path', 'w-3.5 h-3.5')
                    <span>Stand aktualisieren</span>
                </x-nx-button>
            @endif

            <div class="relative {{ $easybill && $invoices->whereNotNull('easybill_document_id')->isNotEmpty() ? '' : 'ml-auto' }}" x-data="{ dropOpen: false }">
                <x-nx-button variant="primary" type="button" x-on:click="dropOpen = !dropOpen">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                    <span>Neue Rechnung</span>
                    @svg('heroicon-o-chevron-down', 'w-3 h-3')
                </x-nx-button>
                <div x-show="dropOpen" @click.outside="dropOpen = false" x-cloak
                     class="absolute right-0 top-[calc(100%+4px)] z-[100] min-w-[220px] rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] p-1 shadow-[var(--nx-shadow-pop)]">
                    @foreach([
                        ['type' => 'rechnung',        'label' => 'Rechnung',         'color' => 'var(--nx-info)'],
                        ['type' => 'teilrechnung',    'label' => 'Teilrechnung',     'color' => 'var(--nx-tone-indigo)'],
                        ['type' => 'schlussrechnung', 'label' => 'Schlussrechnung',  'color' => 'var(--nx-success)'],
                    ] as $opt)
                        <button type="button" wire:click="$set('newType', '{{ $opt['type'] }}'); $wire.createInvoice()" @click="dropOpen = false"
                                class="flex w-full items-center gap-2 rounded px-2.5 py-2 text-left text-xs text-[color:var(--nx-text)] transition-colors hover:bg-[color:var(--nx-hover)]">
                            <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $opt['color'] }};"></span>
                            <span class="font-semibold">{{ $opt['label'] }}</span>
                        </button>
                    @endforeach

                    <div class="my-1 border-t border-[color:var(--nx-line)]"></div>
                    <p class="m-0 px-2.5 pb-0.5 pt-1 text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">Positionen aus Angebot übernehmen</p>
                    @foreach([
                        ['type' => 'rechnung',        'label' => 'Rechnung aus Angebot',        'color' => 'var(--nx-info)'],
                        ['type' => 'schlussrechnung', 'label' => 'Schlussrechnung aus Angebot', 'color' => 'var(--nx-success)'],
                    ] as $opt)
                        <button type="button" wire:click="createInvoiceFromQuote('{{ $opt['type'] }}')" @click="dropOpen = false"
                                class="flex w-full items-center gap-2 rounded px-2.5 py-2 text-left text-xs text-[color:var(--nx-text)] transition-colors hover:bg-[color:var(--nx-hover)]">
                            <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $opt['color'] }};"></span>
                            <span class="font-semibold">{{ $opt['label'] }}</span>
                            @svg('heroicon-o-arrow-down-on-square', 'w-3 h-3 ml-auto text-[color:var(--nx-faint)]')
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Rechnungen laufen ueber easybill. Ohne Verbindung gibt es hier nur
             den lokalen Entwurf - das steht da, statt dass Knoepfe still fehlen. --}}
        @if(!$easybill)
            <div class="border-b border-[color:var(--nx-line)] bg-[rgba(232,89,12,.08)] px-4 py-2.5 text-xs text-[color:var(--nx-warning)]">
                Keine easybill-Verbindung vorhanden. Belege lassen sich vorbereiten, aber nicht stellen.
                Die Verbindung wird im Integrations-Modul eingerichtet oder für das Team freigegeben.
            </div>
        @endif
        @if($fehler)
            <div class="border-b border-[color:var(--nx-line)] bg-[rgba(224,49,49,.08)] px-4 py-2.5 text-xs text-[color:var(--nx-danger)]">{{ $fehler }}</div>
        @endif
        @if($meldung)
            <div class="border-b border-[color:var(--nx-line)] bg-[rgba(47,158,68,.08)] px-4 py-2.5 text-xs text-[color:var(--nx-success)]">{{ $meldung }}</div>
        @endif

        @forelse($invoices as $inv)
            @php
                $s = $statusMeta[$inv->status] ?? $statusMeta['draft'];
                // 'sent' heisst: abgeschlossen und offen. Verschickt ist der Beleg erst mit sent_at.
                if ($inv->easybill_document_id && $inv->status === 'draft') {
                    $s['label'] = 'Entwurf in easybill';
                } elseif ($inv->easybill_document_id && $inv->status === 'sent' && !$inv->sent_at) {
                    $s['label'] = 'Offen';
                }
                $lokal = $inv->istLokalerEntwurf();
                $alt = $inv->istAltbeleg();
                $zustand = $inv->easybill_state;
                $isNegative = in_array($inv->type, ['gutschrift', 'storno']);
                $isSelected = $active && $active->id === $inv->id;
            @endphp
            <div class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0 {{ $isSelected ? 'bg-[color:var(--nx-accent-soft)]' : '' }}">
                <div class="flex items-start gap-2.5">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap text-[color:var(--nx-on-accent)]"
                                  style="background: {{ $typeColors[$inv->type] ?? 'var(--nx-info)' }};">{{ $typeLabel[$inv->type] ?? $inv->type }}</span>

                            @if(!empty($inv->version))
                                <span class="shrink-0 rounded-full border border-[rgba(25,113,194,.25)] bg-[rgba(25,113,194,.12)] px-1.5 py-0.5 text-[10px] font-semibold text-[color:var(--nx-info)]">v{{ $inv->version }}</span>
                            @endif

                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap"
                                  style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>

                            @if($alt)
                                <span class="shrink-0 rounded-full border border-[color:var(--nx-line)] px-1.5 py-0.5 text-[10px] font-semibold text-[color:var(--nx-muted)]"
                                      title="Vor der Umstellung lokal gestellt, nicht in easybill">Altbeleg</span>
                            @endif

                            <button type="button" wire:click="selectInvoice({{ $inv->id }})"
                                    class="border-0 bg-transparent p-0 text-xs font-bold tabular-nums text-[color:var(--nx-text)] hover:text-[color:var(--nx-accent)]">{{ $inv->anzeigeNummer() }}</button>

                            @if($inv->notes)
                                <span class="truncate text-xs text-[color:var(--nx-warning)]">{{ \Illuminate\Support\Str::limit($inv->notes, 40) }}</span>
                            @endif
                        </div>

                        <div class="text-xs text-[color:var(--nx-muted)]">
                            {{ $inv->customer_company ?? $event->customer ?: 'Kein Kunde' }}
                            @if($inv->customer_contact) · {{ $inv->customer_contact }} @endif
                        </div>
                        <div class="text-xs text-[color:var(--nx-faint)]">
                            <span class="tabular-nums">{{ $inv->invoice_date?->format('d.m.Y') ?? '—' }}</span>
                            · fällig <span class="tabular-nums">{{ $inv->due_date?->format('d.m.Y') ?? '—' }}</span>
                            @if($inv->created_by) · von {{ $inv->created_by }} @endif
                            @if($inv->sent_at) · versendet <span class="tabular-nums">{{ $inv->sent_at->format('d.m.Y') }}</span> @endif
                            @if($inv->easybill_synced_at) · Stand <span class="tabular-nums">{{ $inv->easybill_synced_at->format('d.m.Y H:i') }}</span> @endif
                        </div>
                    </div>

                    <div class="shrink-0 text-right">
                        <div class="text-[1.05rem] font-bold leading-tight tabular-nums {{ $isNegative ? 'text-[color:var(--nx-danger)]' : 'text-[color:var(--nx-text)]' }}">
                            {{ $isNegative ? '−' : '' }}{{ $fmt($inv->brutto) }} €
                        </div>
                        <div class="mt-0.5 text-[10px] tabular-nums text-[color:var(--nx-muted)]">netto {{ $fmt($inv->netto) }} €</div>
                    </div>
                </div>

                {{-- Knoepfe je Zustand (siehe docs-intern/PLAN-rechnungen-easybill.md):
                     lokaler Entwurf -> uebergeben · Entwurf drueben -> abschliessen ·
                     abgeschlossen -> versenden/stornieren. Altbelege sind nur lesbar. --}}
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                    @if($lokal)
                        <x-nx-button wire:click="selectInvoice({{ $inv->id }}); $wire.openItems()">Positionen</x-nx-button>
                        @if($easybill)
                            <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="uebergeben"
                                x-on:click="await $confirm(`Beleg an easybill übergeben? Danach lassen sich die Positionen hier nicht mehr ändern.`) && $wire.uebergeben({{ $inv->id }})">An easybill übergeben</x-nx-button>
                        @endif
                        <x-nx-button variant="danger" class="ml-auto"
                            x-on:click="await $confirm(`Entwurf wirklich löschen?`) && $wire.deleteInvoice({{ $inv->id }})">Löschen</x-nx-button>
                    @elseif($alt)
                        <x-nx-button :href="route('events.invoice.pdf', ['event' => $event->slug, 'invoiceId' => $inv->id])" target="_blank" rel="noopener">
                            @svg('heroicon-o-document-arrow-down', 'w-3.5 h-3.5')
                            <span>PDF</span>
                        </x-nx-button>
                    @elseif($easybill)
                        <x-nx-button wire:click="pdf({{ $inv->id }})" wire:loading.attr="disabled" wire:target="pdf({{ $inv->id }})">
                            @svg('heroicon-o-document-arrow-down', 'w-3.5 h-3.5')
                            <span>PDF</span>
                        </x-nx-button>
                        @if($zustand === 'draft')
                            <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="abschliessen"
                                x-on:click="await $confirm(`Beleg abschließen? easybill vergibt die Rechnungsnummer, danach ist der Beleg nicht mehr änderbar.`) && $wire.abschliessen({{ $inv->id }})">Abschließen</x-nx-button>
                        @endif
                        @if($zustand === 'done' && !$inv->sent_at && $inv->type !== 'storno')
                            <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="versenden"
                                x-on:click="await $confirm(`Rechnung {{ $inv->anzeigeNummer() }} jetzt per E-Mail über easybill versenden?`) && $wire.versenden({{ $inv->id }})">Versenden</x-nx-button>
                        @endif
                        <x-nx-button wire:click="standHolen({{ $inv->id }})" wire:loading.attr="disabled" wire:target="standHolen({{ $inv->id }})">
                            @svg('heroicon-o-arrow-path', 'w-3.5 h-3.5')
                            <span>Stand aktualisieren</span>
                        </x-nx-button>
                        @if($zustand === 'done' && $inv->type !== 'storno')
                            <x-nx-button variant="danger" class="ml-auto" wire:loading.attr="disabled" wire:target="stornieren"
                                x-on:click="await $confirm(`Rechnung {{ $inv->anzeigeNummer() }} wirklich stornieren? easybill erzeugt einen Stornobeleg. Das lässt sich nicht rückgängig machen.`) && $wire.stornieren({{ $inv->id }})">Stornieren</x-nx-button>
                        @endif
                    @endif
                </div>

                @if($isSelected)
                    <div class="mt-3 flex flex-wrap gap-x-8 gap-y-2 border-t border-[color:var(--nx-line)] pt-3 text-xs">
                        @foreach([
                            ['Netto', $fmt($active->netto) . ' €', 'font-semibold text-[color:var(--nx-text)]'],
                            ['MwSt 7%', $fmt($active->mwst_7) . ' €', 'text-[color:var(--nx-muted)]'],
                            ['MwSt 19%', $fmt($active->mwst_19) . ' €', 'text-[color:var(--nx-muted)]'],
                            ['Brutto', $fmt($active->brutto) . ' €', 'font-semibold text-[color:var(--nx-text)]'],
                        ] as [$titel, $wert, $klasse])
                            <div>
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">{{ $titel }}</div>
                                <div class="mt-0.5 tabular-nums {{ $klasse }}">{{ $wert }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="px-4 py-10 text-center">
                @svg('heroicon-o-document-text', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Rechnungen erstellt.</p>
            </div>
        @endforelse
    </x-nx-panel>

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
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Gruppe</th>
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Name</th>
                            <th class="px-2 py-1.5 text-right text-xs font-bold text-[color:var(--nx-muted)]">Anz</th>
                            <th class="px-2 py-1.5 text-left text-xs font-bold text-[color:var(--nx-muted)]">Gebinde</th>
                            <th class="px-2 py-1.5 text-right text-xs font-bold text-[color:var(--nx-muted)]">Einzelpreis</th>
                            <th class="px-2 py-1.5 text-center text-xs font-bold text-[color:var(--nx-muted)]">MwSt</th>
                            <th class="px-2 py-1.5 text-right text-xs font-bold text-[color:var(--nx-muted)]">Gesamt</th>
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
                                    @if($active->istLokalerEntwurf())
                                        <button x-on:click="await $confirm(`Löschen?`) && $wire.deleteItem({{ $it->id }})" class="text-[color:var(--nx-danger)] hover:text-[color:var(--nx-danger)]">
                                            @svg('heroicon-o-trash', 'w-3 h-3')
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if($active && $active->istLokalerEntwurf())
            <div class="bg-[color:var(--nx-bg)] rounded-md p-3 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Neue Rechnungsposition</p>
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
            @endif

            <div class="flex justify-end pt-3 border-t border-[color:var(--nx-line)]">
                <x-nx-button variant="secondary" wire:click="closeItems">Schließen</x-nx-button>
            </div>
        </div>
    </x-nx-modal>
</div>
