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
                    @foreach(array_merge([
                        ['type' => 'rechnung',        'label' => 'Rechnung',         'color' => 'var(--nx-info)'],
                        ['type' => 'teilrechnung',    'label' => 'Teilrechnung (Abschlag)', 'color' => 'var(--nx-tone-indigo)'],
                        ['type' => 'schlussrechnung', 'label' => 'Schlussrechnung',  'color' => 'var(--nx-success)'],
                    ], ($gutschriftFrei ?? false) ? [
                        // Nur wenn die Einstellung freie Gutschriften erlaubt
                        ['type' => 'gutschrift',      'label' => 'Gutschrift (ohne Bezug)', 'color' => 'var(--nx-warning)'],
                    ] : []) as $opt)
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
                    {{-- Abschlag (a conto): Teilrechnung ueber einen Prozentsatz des Angebots --}}
                    <button type="button" wire:click="openAbschlag" @click="dropOpen = false"
                            class="flex w-full items-center gap-2 rounded px-2.5 py-2 text-left text-xs text-[color:var(--nx-text)] transition-colors hover:bg-[color:var(--nx-hover)]">
                        <span class="h-2 w-2 shrink-0 rounded-full" style="background: var(--nx-tone-indigo);"></span>
                        <span class="font-semibold">Abschlag aus Angebot …</span>
                        @svg('heroicon-o-receipt-percent', 'w-3 h-3 ml-auto text-[color:var(--nx-faint)]')
                    </button>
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
            <div class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0 {{ $isSelected ? 'bg-[color:var(--nx-accent-soft)]' : '' }}"
                 wire:key="rechnung-{{ $inv->id }}" x-data="{ pdfOffen: false }">
                <div class="flex items-start gap-2.5">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap text-[color:var(--nx-on-accent)]"
                                  style="background: {{ $typeColors[$inv->type] ?? 'var(--nx-info)' }};">{{ $typeLabel[$inv->type] ?? $inv->type }}</span>

                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap"
                                  style="background: {{ $s['bg'] }}; color: {{ $s['color'] }};">{{ $s['label'] }}</span>

                            @if($inv->hatOffeneAenderungen())
                                <span class="shrink-0 rounded-full bg-[rgba(232,89,12,.12)] px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap text-[color:var(--nx-warning)]"
                                      title="Hier wurde etwas geändert, das in easybill noch nicht steht">Änderungen nicht in easybill</span>
                            @endif
                            @if($alt)
                                <span class="shrink-0 rounded-full border border-[color:var(--nx-line)] px-1.5 py-0.5 text-[10px] font-semibold text-[color:var(--nx-muted)]"
                                      title="Vor der Umstellung lokal gestellt, nicht in easybill">Altbeleg</span>
                            @endif

                            {{-- Die Nummer vergibt easybill beim Abschliessen. Bis dahin steht
                                 hier kein zweites „Entwurf" neben der Status-Pille. --}}
                            <button type="button" wire:click="selectInvoice({{ $inv->id }})"
                                    class="border-0 bg-transparent p-0 text-xs tabular-nums hover:text-[color:var(--nx-accent)] {{ $inv->invoice_number ? 'font-bold text-[color:var(--nx-text)]' : 'text-[color:var(--nx-muted)]' }}">{{ $inv->invoice_number ?: 'noch ohne Nummer' }}</button>

                            @if($inv->notes)
                                <span class="truncate text-xs text-[color:var(--nx-warning)]">{{ \Illuminate\Support\Str::limit($inv->notes, 40) }}</span>
                            @endif
                        </div>

                        <div class="text-xs text-[color:var(--nx-muted)]">
                            {{-- Lokaler Entwurf: der Empfaenger folgt der Rechnungsanschrift
                                 oben. Nach der Uebergabe gilt der Kunde, an den der Beleg ging. --}}
                            @if($lokal)
                                @if(($empfaenger ?? '') !== '')
                                    an {{ $empfaenger }}
                                @else
                                    <span class="text-[color:var(--nx-warning)]">Noch kein Empfänger – bitte oben bei „Rechnung an" wählen</span>
                                @endif
                            @else
                                an {{ $inv->customer_company ?: (($empfaenger ?? '') ?: '—') }}
                            @endif
                        </div>
                        <div class="text-xs text-[color:var(--nx-faint)]">
                            <span class="tabular-nums">{{ $inv->invoice_date?->format('d.m.Y') ?? '—' }}</span>
                            · fällig <span class="tabular-nums">{{ $inv->due_date?->format('d.m.Y') ?? '—' }}</span>
                            @if($inv->created_by) · von {{ $inv->created_by }} @endif
                            @if($inv->type === 'gutschrift' && $inv->related_invoice_id)
                                · zu {{ $invoices->firstWhere('id', $inv->related_invoice_id)?->anzeigeNummer() ?? 'Rechnung' }}
                            @endif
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
                            {{-- Knopf und Rueckfrage sagen, was in easybill passiert. Massgeblich
                                 ist die Einstellung „Verhalten beim Übergeben". --}}
                            @if($easybillAbschliessen ?? false)
                                <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="uebergeben"
                                    x-on:click="await $confirm(`ACHTUNG: Laut Einstellung wird der Beleg in easybill sofort ABGESCHLOSSEN. easybill vergibt eine Rechnungsnummer, der Beleg ist danach nicht mehr änderbar.\n\nNur als Entwurf übergeben? Dann abbrechen und in den Einstellungen unter Rechnungsstellung „Entwurf anlegen“ wählen.`) && $wire.uebergeben({{ $inv->id }})">An easybill übergeben und abschließen</x-nx-button>
                            @else
                                <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="uebergeben"
                                    x-on:click="await $confirm(`Beleg als ENTWURF an easybill übergeben?\n\nIn easybill entsteht nur ein Entwurf: keine Rechnungsnummer, nichts wird festgeschrieben oder versendet. Die Positionen lassen sich hier weiter ändern und erneut übertragen, solange der Beleg in easybill Entwurf ist.`) && $wire.uebergeben({{ $inv->id }})">Als Entwurf an easybill</x-nx-button>
                            @endif
                        @endif
                        <x-nx-button variant="danger" class="ml-auto"
                            x-on:click="await $confirm(`Entwurf wirklich löschen?`) && $wire.deleteInvoice({{ $inv->id }})">Löschen</x-nx-button>
                    @elseif($alt)
                        <x-nx-button :href="route('events.invoice.pdf', ['event' => $event->slug, 'invoiceId' => $inv->id])" target="_blank" rel="noopener">
                            @svg('heroicon-o-document-arrow-down', 'w-3.5 h-3.5')
                            <span>PDF</span>
                        </x-nx-button>
                    @elseif($easybill)
                        {{-- PDF zum Ansehen statt zum Herunterladen: klappt die Vorschau unter den Knoepfen auf --}}
                        <x-nx-button type="button" x-on:click="pdfOffen = !pdfOffen">
                            @svg('heroicon-o-eye', 'w-3.5 h-3.5')
                            <span x-text="pdfOffen ? 'PDF schließen' : 'PDF ansehen'">PDF ansehen</span>
                        </x-nx-button>
                        {{-- Reihenfolge: erst ansehen, dann den Stand holen, dann der Schritt,
                             der etwas festschreibt (Abschliessen bzw. Versenden). --}}
                        <x-nx-button wire:click="standHolen({{ $inv->id }})" wire:loading.attr="disabled" wire:target="standHolen({{ $inv->id }})">
                            @svg('heroicon-o-arrow-path', 'w-3.5 h-3.5')
                            <span>Stand aktualisieren</span>
                        </x-nx-button>
                        @if($zustand === 'draft')
                            {{-- Solange der Beleg in easybill Entwurf ist, bleibt er hier aenderbar.
                                 Mit offenen Aenderungen ist der naechste Schritt das Uebertragen,
                                 erst danach das Abschliessen. --}}
                            <x-nx-button type="button" wire:click="selectInvoice({{ $inv->id }}); $wire.openItems()">Positionen</x-nx-button>
                            @if($inv->hatOffeneAenderungen())
                                <x-nx-button variant="primary" wire:click="aktualisieren({{ $inv->id }})" wire:loading.attr="disabled" wire:target="aktualisieren"
                                    title="Schreibt den geänderten Stand als Entwurf nach easybill">
                                    @svg('heroicon-o-arrow-up-tray', 'w-3.5 h-3.5')
                                    <span>easybill aktualisieren</span>
                                </x-nx-button>
                            @else
                                <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="abschliessen"
                                    x-on:click="await $confirm(`Beleg abschließen? easybill vergibt die Rechnungsnummer, danach ist der Beleg nicht mehr änderbar.`) && $wire.abschliessen({{ $inv->id }})">Abschließen</x-nx-button>
                            @endif
                        @endif
                        @if($zustand === 'done' && !$inv->sent_at && $inv->type !== 'storno')
                            <x-nx-button variant="primary" wire:loading.attr="disabled" wire:target="versenden"
                                x-on:click="await $confirm(`Rechnung {{ $inv->anzeigeNummer() }} jetzt per E-Mail über easybill versenden?`) && $wire.versenden({{ $inv->id }})">Versenden</x-nx-button>
                        @endif
                        @if($zustand === 'draft')
                            {{-- Ein Entwurf laesst sich noch loeschen - dann auch in easybill --}}
                            <x-nx-button variant="danger" class="ml-auto" wire:loading.attr="disabled" wire:target="entwurfLoeschen"
                                x-on:click="await $confirm(`Entwurf wirklich löschen?\n\nEr wird auch in easybill gelöscht. Das lässt sich nicht rückgängig machen.`) && $wire.entwurfLoeschen({{ $inv->id }})">Löschen</x-nx-button>
                        @endif
                        @if($inv->istAbgeschlossen() && !in_array($inv->type, ['gutschrift', 'storno'], true))
                            {{-- Legt nur einen lokalen Entwurf an; uebergeben und abschliessen bleiben eigene Schritte --}}
                            <x-nx-button type="button" wire:loading.attr="disabled" wire:target="createGutschrift"
                                x-on:click="await $confirm(`Gutschrift zu {{ $inv->anzeigeNummer() }} als Entwurf anlegen?\n\nDie Positionen der Rechnung werden übernommen und lassen sich für eine Teilgutschrift kürzen. In easybill passiert dabei noch nichts.`) && $wire.createGutschrift({{ $inv->id }})">Gutschrift</x-nx-button>
                        @endif
                        @if($zustand === 'done' && $inv->type !== 'storno')
                            <x-nx-button variant="danger" class="ml-auto" wire:loading.attr="disabled" wire:target="stornieren"
                                x-on:click="await $confirm(`Rechnung {{ $inv->anzeigeNummer() }} wirklich stornieren? easybill erzeugt einen Stornobeleg. Das lässt sich nicht rückgängig machen.`) && $wire.stornieren({{ $inv->id }})">Stornieren</x-nx-button>
                        @endif
                    @endif
                </div>

                @if($inv->easybill_document_id && $easybill)
                    {{-- Vorschau wie bei Projekt Function: im A4-Verhaeltnis, Seite auf die
                         Breite gezogen. Der Rahmen entsteht erst beim Aufklappen - vorher
                         wird easybill nicht abgefragt (Limit: 10 Anfragen pro Minute). --}}
                    <template x-if="pdfOffen">
                        <div class="mt-3 overflow-hidden rounded-[6px] border border-[color:var(--nx-line)]">
                            <div class="flex items-center justify-between gap-3 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-1.5 text-xs text-[color:var(--nx-muted)]">
                                <span>
                                    @if($inv->hatOffeneAenderungen())
                                        <span class="font-semibold text-[color:var(--nx-warning)]">Stand in easybill – die Änderungen von hier sind noch nicht übertragen</span>
                                    @else
                                        {{ $zustand === 'draft' ? 'Entwurf aus easybill – noch ohne Rechnungsnummer' : 'Beleg aus easybill' }}
                                    @endif
                                </span>
                                <a href="{{ route('events.invoice.beleg', ['event' => $event->slug, 'invoiceId' => $inv->id]) }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                    @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                    In neuem Tab
                                </a>
                            </div>
                            <iframe src="{{ route('events.invoice.beleg', ['event' => $event->slug, 'invoiceId' => $inv->id]) }}#view=FitH"
                                    class="block w-full border-0 bg-[color:var(--nx-bg)]"
                                    style="aspect-ratio: 210 / 312; min-height: 640px;"></iframe>
                        </div>
                    </template>
                @endif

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

    {{-- Modal: Abschlag (a conto) aus dem Angebot --}}
    <x-nx-modal wire:model="showAbschlagModal" size="md" :hideFooter="true">
        <x-slot name="header">Abschlag aus Angebot</x-slot>
        <form wire:submit.prevent="createAbschlag" class="space-y-4">
            <p class="m-0 text-xs text-[color:var(--nx-muted)]">
                Legt eine Teilrechnung als Entwurf an: je Steuersatz eine Position über den gewählten Anteil des aktuellen Angebots (netto). In easybill passiert dabei noch nichts.
            </p>
            <div>
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">Abschlag in Prozent</label>
                <div class="flex items-center gap-2">
                    <input wire:model="abschlagProzent" type="number" min="1" max="100" step="0.01"
                           class="w-28 border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs font-mono">
                    <span class="text-xs text-[color:var(--nx-muted)]">% vom Angebot</span>
                    @foreach([30, 50, 70] as $p)
                        <button type="button" wire:click="$set('abschlagProzent', {{ $p }})"
                                class="rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2 py-1 text-xs text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]">{{ $p }} %</button>
                    @endforeach
                </div>
                @error('abschlagProzent') <p class="mt-1.5 mb-0 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-[color:var(--nx-line)] pt-4">
                <x-nx-button type="button" variant="secondary" wire:click="$set('showAbschlagModal', false)">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Abschlag anlegen</x-nx-button>
            </div>
        </form>
    </x-nx-modal>

    {{-- Modal: Belegdaten + Positionen. Aenderbar nur, solange der Beleg ein
         lokaler Entwurf ist - danach fuehrt easybill den Beleg. --}}
    <x-nx-modal wire:model="showItemsModal" size="xl" :hideFooter="true">
        <x-slot name="header">Rechnungs-Positionen</x-slot>
        @php
            // Aenderbar als lokaler Entwurf und auch noch als Entwurf in easybill
            $editierbar = $active && $active->istBearbeitbar();
            $in = 'w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-2 py-1.5 text-xs';
            $lb = 'mb-1 block text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]';
            $zahl = fn($v) => rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ',');
        @endphp
        <div class="space-y-4">
            @if($editierbar && $active->istEntwurfInEasybill())
                <div class="rounded-md border border-[rgba(232,89,12,.30)] bg-[rgba(232,89,12,.08)] px-3 py-2 text-xs text-[color:var(--nx-warning)]">
                    Dieser Beleg liegt als Entwurf in easybill. Änderungen von hier gehen erst mit „easybill aktualisieren" in der Rechnungsliste hinüber.
                </div>
            @endif
            @if($editierbar)
                {{-- Belegdaten --}}
                <div class="bg-[color:var(--nx-bg)] rounded-md p-3 space-y-3">
                    <p class="m-0 text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">Belegdaten</p>
                    <div class="grid grid-cols-2 gap-2 md:grid-cols-6">
                        <div class="md:col-span-2">
                            <label class="{{ $lb }}">Rechnungsdatum</label>
                            <input wire:model="beleg.invoice_date" type="date" class="{{ $in }}">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Zahlungsziel (Tage)</label>
                            <input wire:model="beleg.zahlungsziel" type="number" min="0" step="1" class="{{ $in }} font-mono">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Gesamtrabatt</label>
                            <div class="flex gap-1">
                                <input wire:model="beleg.discount" type="number" min="0" step="0.01" class="{{ $in }} font-mono">
                                <select wire:model="beleg.discount_type" class="{{ $in }} !w-14 shrink-0">
                                    <option value="percent">%</option>
                                    <option value="amount">€</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="{{ $lb }}">Skonto (%)</label>
                            <input wire:model="beleg.cash_allowance" type="number" min="0" max="100" step="0.01" placeholder="—" class="{{ $in }} font-mono">
                        </div>
                        <div>
                            <label class="{{ $lb }}">Skonto bis (Tage)</label>
                            <input wire:model="beleg.cash_allowance_days" type="number" min="0" step="1" placeholder="—" class="{{ $in }} font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                        <div>
                            <label class="{{ $lb }}">Einleitungstext (über den Positionen)</label>
                            <textarea wire:model="beleg.text_prefix" rows="2" class="{{ $in }}"></textarea>
                        </div>
                        <div>
                            <label class="{{ $lb }}">Schlusstext (unter den Positionen)</label>
                            <textarea wire:model="beleg.notes" rows="2" class="{{ $in }}"></textarea>
                        </div>
                    </div>
                    @foreach(['beleg.invoice_date', 'beleg.zahlungsziel', 'beleg.discount', 'beleg.cash_allowance', 'beleg.cash_allowance_days'] as $feld)
                        @error($feld) <p class="m-0 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                    @endforeach
                    <div class="flex items-center justify-end gap-3">
                        <span class="text-xs text-[color:var(--nx-success)]" wire:loading.remove wire:target="saveBeleg" x-data="{ ok: false }"
                              x-on:rechnungen-geaendert.window="ok = true; setTimeout(() => ok = false, 1500)" x-show="ok" x-cloak>Gespeichert</span>
                        <x-nx-button wire:click="saveBeleg" variant="primary">Belegdaten speichern</x-nx-button>
                    </div>
                </div>
            @endif

            @if($editierbar && $active->type === 'schlussrechnung')
                {{-- Schlussrechnung: abgeschlossene Teilrechnungen als Abzugspositionen.
                     Der Knopf baut nur diese Abzuege neu auf, alles andere bleibt stehen. --}}
                @php $abzuege = $active->items->whereNotNull('related_invoice_id')->pluck('related_invoice_id')->unique()->count(); @endphp
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-2">
                    <span class="text-xs text-[color:var(--nx-muted)]">
                        @if($abzuege > 0)
                            {{ $abzuege }} {{ $abzuege === 1 ? 'Teilrechnung ist' : 'Teilrechnungen sind' }} abgezogen.
                        @else
                            Keine Teilrechnung abgezogen.
                        @endif
                        Abgezogen werden nur abgeschlossene, nicht stornierte Teilrechnungen{{ ($abzugAktiv ?? true) ? '' : ' (automatischer Abzug ist in den Einstellungen aus)' }}.
                    </span>
                    <x-nx-button type="button" wire:click="teilrechnungenAbziehen" wire:loading.attr="disabled" wire:target="teilrechnungenAbziehen">
                        @svg('heroicon-o-arrow-path', 'w-3.5 h-3.5')
                        <span>Teilrechnungen abziehen</span>
                    </x-nx-button>
                </div>
            @endif

            {{-- Positionen --}}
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
                            <th class="px-2 py-1.5 text-right text-xs font-bold text-[color:var(--nx-muted)]">Rabatt</th>
                            <th class="px-2 py-1.5 text-center text-xs font-bold text-[color:var(--nx-muted)]">MwSt</th>
                            <th class="px-2 py-1.5 text-right text-xs font-bold text-[color:var(--nx-muted)]">Gesamt</th>
                            @if($editierbar)<th class="w-20"></th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($active->items as $it)
                            <tr class="border-b border-[color:var(--nx-line)] {{ $editItemId === $it->id ? 'bg-[color:var(--nx-accent-soft)]' : '' }}">
                                <td class="px-2 py-1 text-xs text-[color:var(--nx-muted)] align-top">{{ $it->gruppe }}</td>
                                <td class="px-2 py-1 text-xs text-[color:var(--nx-text)] align-top">
                                    {{ $it->name }}
                                    @if($it->related_invoice_id)
                                        <span class="ml-1 rounded-full bg-[color:var(--nx-bg)] px-1.5 py-0.5 text-[10px] font-semibold text-[color:var(--nx-muted)]" title="Automatisch aus einer Teilrechnung – wird mit „Teilrechnungen abziehen“ neu aufgebaut">Abzug</span>
                                    @endif
                                    @if(trim((string) $it->description) !== '')
                                        <div class="mt-0.5 whitespace-pre-line text-[11px] text-[color:var(--nx-muted)]">{{ $it->description }}</div>
                                    @endif
                                </td>
                                <td class="px-2 py-1 text-xs font-mono text-right align-top whitespace-nowrap">
                                    {{ $zahl($it->quantity) }}@if((float) $it->quantity2 > 0) × {{ $zahl($it->quantity2) }}@endif
                                </td>
                                <td class="px-2 py-1 text-xs text-[color:var(--nx-muted)] align-top">{{ $it->gebinde }}</td>
                                <td class="px-2 py-1 text-xs font-mono text-right align-top">{{ $fmt($it->unit_price) }}</td>
                                <td class="px-2 py-1 text-xs font-mono text-right align-top whitespace-nowrap">
                                    @if((float) $it->discount > 0)
                                        {{ $it->discount_type === 'amount' ? $fmt($it->discount) . ' €' : $zahl($it->discount) . ' %' }}
                                    @else
                                        <span class="text-[color:var(--nx-faint)]">—</span>
                                    @endif
                                </td>
                                <td class="px-2 py-1 text-xs text-center align-top">{{ $it->mwst_rate }}%</td>
                                <td class="px-2 py-1 text-xs font-mono text-right align-top">{{ $fmt($it->total) }}</td>
                                @if($editierbar)
                                    <td class="px-2 py-1 align-top">
                                        <div class="flex items-center justify-end gap-1.5 text-[color:var(--nx-muted)]">
                                            <button type="button" wire:click="moveItem({{ $it->id }}, -1)" title="Nach oben" @disabled($loop->first)
                                                    class="border-0 bg-transparent p-0 hover:text-[color:var(--nx-text)] disabled:opacity-30">@svg('heroicon-o-chevron-up', 'w-3 h-3')</button>
                                            <button type="button" wire:click="moveItem({{ $it->id }}, 1)" title="Nach unten" @disabled($loop->last)
                                                    class="border-0 bg-transparent p-0 hover:text-[color:var(--nx-text)] disabled:opacity-30">@svg('heroicon-o-chevron-down', 'w-3 h-3')</button>
                                            <button type="button" wire:click="editItem({{ $it->id }})" title="Bearbeiten"
                                                    class="border-0 bg-transparent p-0 hover:text-[color:var(--nx-accent)]">@svg('heroicon-o-pencil-square', 'w-3 h-3')</button>
                                            <button type="button" x-on:click="await $confirm(`Position löschen?`) && $wire.deleteItem({{ $it->id }})" title="Löschen"
                                                    class="border-0 bg-transparent p-0 text-[color:var(--nx-danger)]">@svg('heroicon-o-trash', 'w-3 h-3')</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Summen: Zwischensumme, Gesamtrabatt, Netto, Steuer, Brutto --}}
                @php
                    $zwischen = (float) $active->items->sum('total');
                    $rabattGesamt = $active->gesamtrabatt($zwischen);
                @endphp
                <div class="flex justify-end">
                    <table class="text-xs">
                        @if($rabattGesamt > 0)
                            <tr><td class="pr-6 py-0.5 text-[color:var(--nx-muted)]">Zwischensumme</td><td class="py-0.5 text-right font-mono">{{ $fmt($zwischen) }} €</td></tr>
                            <tr><td class="pr-6 py-0.5 text-[color:var(--nx-muted)]">Gesamtrabatt{{ $active->discount_type === 'amount' ? '' : ' ' . $zahl($active->discount) . ' %' }}</td><td class="py-0.5 text-right font-mono text-[color:var(--nx-danger)]">−{{ $fmt($rabattGesamt) }} €</td></tr>
                        @endif
                        <tr><td class="pr-6 py-0.5 text-[color:var(--nx-muted)]">Netto</td><td class="py-0.5 text-right font-mono font-semibold">{{ $fmt($active->netto) }} €</td></tr>
                        @if((float) $active->mwst_7 != 0)
                            <tr><td class="pr-6 py-0.5 text-[color:var(--nx-muted)]">MwSt 7 %</td><td class="py-0.5 text-right font-mono">{{ $fmt($active->mwst_7) }} €</td></tr>
                        @endif
                        @if((float) $active->mwst_19 != 0)
                            <tr><td class="pr-6 py-0.5 text-[color:var(--nx-muted)]">MwSt 19 %</td><td class="py-0.5 text-right font-mono">{{ $fmt($active->mwst_19) }} €</td></tr>
                        @endif
                        <tr class="border-t border-[color:var(--nx-line)]"><td class="pr-6 pt-1 font-semibold text-[color:var(--nx-text)]">Brutto</td><td class="pt-1 text-right font-mono font-bold">{{ $fmt($active->brutto) }} €</td></tr>
                        @if((float) $active->cash_allowance > 0)
                            <tr><td class="pr-6 pt-1 text-[color:var(--nx-muted)]">bei Zahlung {{ $active->cash_allowance_days ? 'binnen ' . $active->cash_allowance_days . ' Tagen' : 'mit Skonto' }} ({{ $zahl($active->cash_allowance) }} %)</td><td class="pt-1 text-right font-mono">{{ $fmt((float) $active->brutto * (1 - (float) $active->cash_allowance / 100)) }} €</td></tr>
                        @endif
                    </table>
                </div>
            @endif

            @if($editierbar)
            <div class="bg-[color:var(--nx-bg)] rounded-md p-3 space-y-2">
                <p class="m-0 text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)]">{{ $editItemId ? 'Position bearbeiten' : 'Neue Rechnungsposition' }}</p>
                <div class="grid grid-cols-2 gap-2 md:grid-cols-12">
                    <div class="md:col-span-2"><label class="{{ $lb }}">Gruppe</label><input wire:model="newItem.gruppe" type="text" class="{{ $in }}"></div>
                    <div class="md:col-span-4"><label class="{{ $lb }}">Name</label><input wire:model="newItem.name" type="text" class="{{ $in }}"></div>
                    <div class="md:col-span-1"><label class="{{ $lb }}">Anz</label><input wire:model="newItem.quantity" type="number" step="0.01" class="{{ $in }} font-mono"></div>
                    <div class="md:col-span-1"><label class="{{ $lb }}" title="Zweite Menge, z. B. Tage. Leer oder 0 = nicht verwendet.">× Anz 2</label><input wire:model="newItem.quantity2" type="number" step="0.01" min="0" class="{{ $in }} font-mono"></div>
                    <div class="md:col-span-2"><label class="{{ $lb }}">Gebinde</label><input wire:model="newItem.gebinde" type="text" placeholder="z. B. Tag, Pers." class="{{ $in }}"></div>
                    <div class="md:col-span-2"><label class="{{ $lb }}">Einzelpreis netto</label><input wire:model="newItem.unit_price" type="number" step="0.01" class="{{ $in }} font-mono"></div>

                    <div class="col-span-2 md:col-span-6"><label class="{{ $lb }}">Beschreibung (erscheint unter dem Namen)</label><textarea wire:model="newItem.description" rows="1" class="{{ $in }}"></textarea></div>
                    <div class="md:col-span-2">
                        <label class="{{ $lb }}">Rabatt</label>
                        <div class="flex gap-1">
                            <input wire:model="newItem.discount" type="number" min="0" step="0.01" class="{{ $in }} font-mono">
                            <select wire:model="newItem.discount_type" class="{{ $in }} !w-14 shrink-0">
                                <option value="percent">%</option>
                                <option value="amount">€</option>
                            </select>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lb }}">MwSt</label>
                        <select wire:model="newItem.mwst_rate" class="{{ $in }}">
                            <option value="0">0%</option>
                            <option value="7">7%</option>
                            <option value="19">19%</option>
                        </select>
                    </div>
                    <div class="md:col-span-2"><label class="{{ $lb }}" title="Leer oder 0 = wird aus Menge, Einzelpreis und Rabatt berechnet. Ein eingetragener Betrag hat Vorrang.">Gesamt (optional)</label><input wire:model="newItem.total" type="number" step="0.01" placeholder="autom." class="{{ $in }} font-mono"></div>
                </div>
                @foreach(['newItem.name', 'newItem.quantity', 'newItem.unit_price', 'newItem.discount'] as $feld)
                    @error($feld) <p class="m-0 text-xs text-[color:var(--nx-danger)]">{{ $message }}</p> @enderror
                @endforeach
                <div class="flex justify-end gap-2">
                    @if($editItemId)
                        <x-nx-button wire:click="cancelEdit" variant="secondary">Abbrechen</x-nx-button>
                    @endif
                    <x-nx-button wire:click="addItem" variant="primary">{{ $editItemId ? 'Position speichern' : 'Position hinzufügen' }}</x-nx-button>
                </div>
            </div>
            @endif

            <div class="flex justify-end pt-3 border-t border-[color:var(--nx-line)]">
                <x-nx-button variant="secondary" wire:click="closeItems">Schließen</x-nx-button>
            </div>
        </div>
    </x-nx-modal>
</div>
