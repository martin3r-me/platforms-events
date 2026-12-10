<div class="space-y-4 {{ ($view ?? 'overview') === 'editor' ? '' : 'max-w-[960px]' }}">
    @php
        $fmt = fn($v) => number_format((float)$v, 2, ',', '.');

        $totalVorgaenge = 0;
        $totalArtikel = 0;
        $totalEinkauf = 0.0;
        foreach ($days as $day) {
            $dayItems = $items->get($day->id, collect());
            $totalVorgaenge += $dayItems->count();
            $totalArtikel += $dayItems->sum('artikel');
            $totalEinkauf += (float) $dayItems->sum('einkauf');
        }
    @endphp

    @if($view === 'editor' && $activeItem)
        {{-- ================= Einzel-Vorgang (Editor als Seite) ================= --}}
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-1 h-6 rounded-sm flex-shrink-0" style="background: {{ $activeDay?->color ?? 'var(--nx-tone-amber)' }};"></div>
                <div class="min-w-0">
                    <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0 truncate">Bestellung · {{ $activeItem->typ }}</p>
                    <p class="text-xs text-[color:var(--nx-muted)] m-0">
                        @if($activeDay)
                            {{ $activeDay->label ?? $activeDay->day_of_week }} · {{ $activeDay->datum?->format('d.m.Y') }}
                        @endif
                        · <span class="font-mono">{{ $activeItem->positionen }} Pos · {{ $fmt($activeItem->einkauf) }} €</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                {{-- Empfaenger, PDF und Versand des Bestellscheins liegen auf der eigenen
                     Seite „Bestellscheine" - hier geht es nur um die Positionen. --}}
                @if($activeItemIsExternal ?? false)
                    <button type="button" wire:click="$parent.openOrderVersand({{ $activeItem->id }})"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-text)] text-sm font-semibold"
                            title="Empfänger, PDF und Versand dieses Bestellscheins">
                        @svg('heroicon-o-paper-airplane', 'w-3.5 h-3.5')
                        Bestellschein &amp; Versand
                    </button>
                @endif
                @if(!($activeItemIsExternal ?? false) && ($activeItemHasKitchen ?? false))
                    <span class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)] text-[color:var(--nx-muted)] text-sm font-medium"
                          title="Speisen werden nicht per Bestellschein-Mail, sondern über eine separate Schnittstelle übertragen (in Vorbereitung).">
                        @svg('heroicon-o-arrow-right-circle', 'w-3.5 h-3.5')
                        Speisen → Schnittstelle (folgt)
                    </span>
                @endif
                <button wire:click="closePositions"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-sm font-semibold">
                    @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                    Zurück
                </button>
            </div>
        </div>

        @include('events::partials.order-positions-editor')

    @elseif($view === 'versand')
        {{-- ================= Bestellscheine ================= --}}
        {{-- Eigene Seite unter Bestellungen: je Vorgang (Personal, Speisen,
             Equipment …) eine Zeile mit Empfaenger, PDF und Versand. Vorher stand
             der Empfaenger-Block ueber den Positionen des einzelnen Vorgangs. --}}
        @if(session('orderFormMailOk'))
            <div class="mb-3 px-3 py-2 rounded-md bg-[rgba(47,158,68,.12)] border border-[rgba(47,158,68,.3)] text-sm text-[color:var(--nx-success)] flex items-center gap-1.5">
                @svg('heroicon-o-check-circle', 'w-4 h-4') {{ session('orderFormMailOk') }}
            </div>
        @endif
        @if(session('orderFormMailError'))
            <div class="mb-3 px-3 py-2 rounded-md bg-[rgba(224,49,49,.12)] border border-[rgba(224,49,49,.3)] text-sm text-[color:var(--nx-danger)] flex items-center gap-1.5">
                @svg('heroicon-o-exclamation-triangle', 'w-4 h-4') {{ session('orderFormMailError') }}
            </div>
        @endif


        <x-events::kachel title="Bestellscheine"
            :subtitle="$versand->count() . ($versand->count() === 1 ? ' Vorgang' : ' Vorgänge') . ' · ' . $versand->where('relevant', true)->count() . ' mit Bestellschein'">
            @forelse($versand as $v)
                @php
                    $vi = $v['item'];
                    $offen = $activeItem && $activeItem->id === $vi->id;
                    $bestellt = $vi->status === 'Bestellt';
                @endphp
                <div class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0 {{ $offen ? 'bg-[color:var(--nx-accent-soft)]' : '' }}" wire:key="versand-{{ $vi->id }}"
                     x-data="{ pdfOffen: false }">
                    <div class="flex items-start gap-2.5">
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $v['day']->color ?: 'var(--nx-line-strong)' }};"></span>
                                <span class="text-xs font-bold text-[color:var(--nx-text)]">{{ $vi->typ }}</span>
                                @if($vi->status)
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap {{ $bestellt ? 'bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]' : 'bg-[color:var(--nx-bg)] text-[color:var(--nx-muted)]' }}">{{ $vi->status }}</span>
                                @endif
                                @if(!$v['relevant'])
                                    <span class="rounded-full border border-[color:var(--nx-line)] px-2 py-0.5 text-[10px] font-semibold whitespace-nowrap text-[color:var(--nx-muted)]"
                                          title="Kein externer Dienstleister in den Positionen – es wird kein Bestellschein verschickt">kein Bestellschein</span>
                                @endif
                            </div>
                            <div class="text-xs text-[color:var(--nx-muted)]">
                                {{ $v['day']->label ?: $v['day']->day_of_week }} · <span class="tabular-nums">{{ $v['day']->datum?->format('d.m.Y') }}</span>
                            </div>
                            @if($v['relevant'])
                                <div class="text-xs text-[color:var(--nx-faint)]">
                                    an {{ $vi->lieferant ?: 'noch kein Empfänger' }}
                                    @if($v['email'])
                                        · <span class="text-[color:var(--nx-muted)]">{{ $v['email'] }}</span>
                                    @else
                                        · <span class="text-[color:var(--nx-warning)]">keine E-Mail-Adresse</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="shrink-0 text-right">
                            <div class="text-[1.05rem] font-bold leading-tight tabular-nums text-[color:var(--nx-text)]">{{ $fmt($vi->einkauf) }} €</div>
                            <div class="mt-0.5 text-[10px] tabular-nums text-[color:var(--nx-muted)]">{{ $vi->positionen }} {{ (int) $vi->positionen === 1 ? 'Position' : 'Positionen' }}</div>
                        </div>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        <x-nx-button type="button" wire:click="$parent.openOrderItem({{ $vi->id }})">Positionen</x-nx-button>
                        @if($v['relevant'])
                            <x-nx-button type="button" wire:click="selectVersand({{ $vi->id }})">
                                @svg('heroicon-o-user', 'w-3.5 h-3.5')
                                <span>{{ $offen ? 'Empfänger schließen' : 'Empfänger' }}</span>
                            </x-nx-button>
                            {{-- PDF zum Ansehen: klappt die Vorschau unter den Knoepfen auf --}}
                            <x-nx-button type="button" x-on:click="pdfOffen = !pdfOffen">
                                @svg('heroicon-o-eye', 'w-3.5 h-3.5')
                                <span x-text="pdfOffen ? 'PDF schließen' : 'PDF ansehen'">PDF ansehen</span>
                            </x-nx-button>
                            <x-nx-button variant="primary" type="button" wire:loading.attr="disabled" wire:target="sendOrderFormMail" :disabled="!$v['email']"
                                x-on:click="await $confirm(`Bestellschein „{{ $vi->typ }}“ als PDF per E-Mail an {{ $v['email'] }} senden?{{ $bestellt ? '\n\nDieser Vorgang steht bereits auf „Bestellt“ – er würde erneut verschickt.' : '' }}`) && $wire.sendOrderFormMail({{ $vi->id }})">
                                @svg('heroicon-o-paper-airplane', 'w-3.5 h-3.5')
                                <span>{{ $bestellt ? 'Erneut senden' : 'Per Mail senden' }}</span>
                            </x-nx-button>
                        @endif
                    </div>

                    @if($v['relevant'])
                        {{-- Vorschau wie bei Rechnungen und Projekt Function: A4-Verhaeltnis, Seite auf
                             die Breite gezogen. Der Rahmen entsteht erst beim Aufklappen. Nach einer
                             Aenderung am Empfaenger oder an der Bemerkung: „Neu laden". --}}
                        @php $pdfUrl = route('events.order-form.pdf', ['event' => $event->slug, 'orderItemId' => $vi->id]); @endphp
                        <template x-if="pdfOffen">
                            <div class="mt-3 overflow-hidden rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-1.5 text-xs text-[color:var(--nx-muted)]">
                                    <span>Bestellschein · {{ $vi->typ }}</span>
                                    <span class="flex items-center gap-3">
                                        <button type="button" x-on:click="$refs.pdf.src = $refs.pdf.src"
                                                class="inline-flex items-center gap-1 border-0 bg-transparent p-0 font-semibold text-[color:var(--nx-accent)]">
                                            @svg('heroicon-o-arrow-path', 'w-3 h-3')
                                            Neu laden
                                        </button>
                                        <a href="{{ $pdfUrl }}?preview=1" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                            @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                            In neuem Tab
                                        </a>
                                        <a href="{{ $pdfUrl }}" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                            @svg('heroicon-o-document-arrow-down', 'w-3 h-3')
                                            Herunterladen
                                        </a>
                                    </span>
                                </div>
                                <iframe x-ref="pdf" src="{{ $pdfUrl }}?preview=1#view=FitH"
                                        class="block w-full border-0 bg-[color:var(--nx-bg)]"
                                        style="aspect-ratio: 210 / 312; min-height: 640px;"></iframe>
                            </div>
                        </template>
                    @endif

                    @if($offen && $v['relevant'])
                        {{-- Empfaenger des Bestellscheins: Firma und Ansprechpartner aus dem CRM,
                             Telefon, abweichende E-Mail, Bemerkung --}}
                        <div class="mt-3 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] p-3">
                            <div class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">Empfänger · Dienstleister, an den der Auftrag geht</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Firma (CRM)</label>
                                @include('events::partials.crm-company-picker', [
                                    'slot'          => 'recipient',
                                    'available'     => $recipientPicker['company']['available'] ?? false,
                                    'options'       => $recipientPicker['company']['options']   ?? [],
                                    'label'         => $recipientPicker['company']['label']     ?? null,
                                    'url'           => $recipientPicker['company']['url']       ?? null,
                                    'currentId'     => $recipientPicker['company']['currentId'] ?? null,
                                    'fallbackField' => null,
                                    'placeholder'   => '— CRM-Firma wählen —',
                                ])
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Ansprechpartner (CRM)</label>
                                <div wire:key="order-recipient-contact-{{ $activeItem->id }}-{{ md5(json_encode($recipientPicker['contact']['contacts'] ?? [])) }}">
                                    @include('events::partials.crm-contact-picker', [
                                        'slot'          => 'recipient',
                                        'available'     => $recipientPicker['contact']['available']    ?? false,
                                        'contacts'      => $recipientPicker['contact']['contacts']     ?? [],
                                        'currentId'     => $recipientPicker['contact']['currentId']    ?? null,
                                        'currentLabel'  => $recipientPicker['contact']['currentLabel'] ?? null,
                                        'currentUrl'    => $recipientPicker['contact']['currentUrl']   ?? null,
                                        'hasCompany'    => $recipientPicker['contact']['hasCompany']   ?? false,
                                        'fallbackField' => null,
                                        'placeholder'   => '— Kontakt wählen —',
                                    ])
                                </div>
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Telefon</label>
                                <input type="text" value="{{ $activeItem->empfaenger_tel }}"
                                       wire:change="updateItemTel($event.target.value)"
                                       placeholder="— (CRM liefert kein Telefon)"
                                       class="w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1 text-sm bg-[color:var(--nx-surface)]">
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">E-Mail (Versand)</label>
                                <input type="email" value="{{ $activeItem->empfaenger_email }}"
                                       wire:change="updateItemEmail($event.target.value)"
                                       placeholder="— nutzt sonst die CRM-Kontakt-Mail"
                                       class="w-full border border-[color:var(--nx-line)] rounded-md px-2 py-1 text-sm bg-[color:var(--nx-surface)]">
                            </div>
                            {{-- Mehrzeilig: Zeilenumbrueche stehen so auch auf dem Bestellschein --}}
                            <div class="md:col-span-2">
                                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Bemerkung <span class="font-normal">· erscheint auf dem Bestellschein</span></label>
                                <textarea rows="3" wire:change="updateItemBemerkung($event.target.value)"
                                          placeholder="Bemerkung auf dem Bestellschein, auch mehrzeilig"
                                          class="w-full resize-y border border-[color:var(--nx-line)] rounded-md px-2 py-1.5 text-sm leading-snug bg-[color:var(--nx-surface)]">{{ $activeItem->bemerkung }}</textarea>
                            </div>
                        </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    @svg('heroicon-o-paper-airplane', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                    <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Bestellungen angelegt.</p>
                </div>
            @endforelse
        </x-events::kachel>

    @elseif($view === 'day' && $activeDay)
        {{-- ================= Tages-Übersicht ================= --}}
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-1 h-6 rounded-sm flex-shrink-0" style="background: {{ $activeDay->color ?? 'var(--nx-tone-amber)' }};"></div>
                <div class="min-w-0">
                    <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0 truncate">Bestellung · {{ $activeDay->label ?? $activeDay->day_of_week }}</p>
                    <p class="text-xs text-[color:var(--nx-muted)] m-0">
                        {{ $activeDay->datum?->format('d.m.Y') }} · {{ $activeDay->day_of_week }}
                        @php $dayItems = $items->get($activeDay->id, collect()); @endphp
                        · <span class="font-mono">{{ $dayItems->count() }} Vorgänge · {{ $fmt($dayItems->sum('einkauf')) }} €</span>
                    </p>
                </div>
            </div>
            <button wire:click="backToOverview"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-sm font-semibold">
                @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                Übersicht
            </button>
        </div>

        @php
            $dayItems = $items->get($activeDay->id, collect());
            $dayQuoteItems = $quoteItems->get($activeDay->id, collect());
        @endphp
        @include('events::partials.order-day-card', [
            'day' => $activeDay,
            'dayItems' => $dayItems,
            'dayQuoteItems' => $dayQuoteItems,
            'fmt' => $fmt,
        ])

    @elseif($view === 'articles')
        {{-- Alle Artikel - derselbe Bausatz wie Ablauf, Raeume und Kalkulation:
             eine Kachel, Kopfzeile mit Akzentbalken, Spaltenkopf als grauer
             Streifen, darunter flache Zeilen mit Hairline. --}}
        <x-nx-panel>
            <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
                <div class="min-w-0">
                    <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Alle Bestell-Artikel</h3>
                    <div class="mt-0.5 text-xs text-[color:var(--nx-muted)]">
                        {{ $allPositions->count() }} {{ $allPositions->count() === 1 ? 'Position' : 'Positionen' }} über alle Tage
                    </div>
                </div>
                <x-nx-button class="ml-auto" wire:click="backToOverview">
                    @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                    <span>Übersicht</span>
                </x-nx-button>
            </div>

            @if($allPositions->isEmpty())
                <div class="px-4 py-10 text-center">
                    @svg('heroicon-o-squares-2x2', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                    <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch keine Artikel angelegt.</p>
                </div>
            @else
                <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[color:var(--nx-faint)]">
                    <span class="w-[70px] shrink-0">Tag</span>
                    <span class="w-[110px] shrink-0">Vorgang</span>
                    <span class="w-[110px] shrink-0">Gruppe</span>
                    <span class="flex-1">Name</span>
                    <span class="w-[60px] shrink-0 text-right">Anz</span>
                    <span class="w-[70px] shrink-0">Gebinde</span>
                    <span class="w-[110px] shrink-0 text-right">EK</span>
                    <span class="w-[60px] shrink-0 text-center">MwSt</span>
                    <span class="w-[110px] shrink-0 text-right">Gesamt</span>
                </div>

                @php
                    $allItemsById = $items->flatten()->keyBy('id');
                    $daysById     = $days->keyBy('id');
                @endphp
                @foreach($allPositions as $p)
                    @php
                        $oi = $allItemsById->get($p->order_item_id);
                        $d  = $oi ? $daysById->get($oi->event_day_id) : null;
                    @endphp
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-2 text-xs transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                        <span class="w-[70px] shrink-0">
                            @if($d)
                                <button wire:click="openDay({{ $d->id }})" type="button"
                                        class="flex items-center gap-1 border-0 bg-transparent p-0 text-xs font-semibold tabular-nums text-[color:var(--nx-text)] hover:text-[color:var(--nx-warning)]">
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background: {{ $d->color ?? 'var(--nx-tone-amber)' }};"></span>
                                    {{ $d->datum?->format('d.m.') }}
                                </button>
                            @else
                                <span class="text-[color:var(--nx-faint)]">—</span>
                            @endif
                        </span>
                        <span class="w-[110px] shrink-0 truncate">
                            @if($oi)
                                <button wire:click="openPositions({{ $oi->id }})" type="button"
                                        class="border-0 bg-transparent p-0 text-xs font-semibold text-[color:var(--nx-warning)]">{{ $oi->typ }}</button>
                            @else
                                <span class="text-[color:var(--nx-faint)]">—</span>
                            @endif
                        </span>
                        <span class="w-[110px] shrink-0 truncate text-[color:var(--nx-muted)]">{{ $p->gruppe }}</span>
                        <span class="min-w-0 flex-1 text-[color:var(--nx-text)]">{{ $p->name }}</span>
                        <span class="w-[60px] shrink-0 text-right tabular-nums">{{ $p->anz }}</span>
                        <span class="w-[70px] shrink-0 truncate text-[color:var(--nx-muted)]">{{ $p->gebinde }}</span>
                        <span class="w-[110px] shrink-0 text-right tabular-nums">{{ $fmt($p->ek) }}</span>
                        <span class="w-[60px] shrink-0 text-center text-[color:var(--nx-muted)]">{{ $p->mwst }}</span>
                        <span class="w-[110px] shrink-0 text-right tabular-nums font-semibold">{{ $fmt($p->gesamt) }}</span>
                    </div>
                @endforeach
            @endif
        </x-nx-panel>
    @else
        {{-- ================= Gesamt-Übersicht ================= --}}
        <div class="flex items-center justify-between mb-4">
            <div>
                <p class="text-[1rem] font-bold text-[color:var(--nx-text)]">Bestellungen · Übersicht</p>
                <p class="text-xs text-[color:var(--nx-muted)]">Alle Vorgänge je Tag mit Artikel- und Einkaufszusammenfassung</p>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 mb-4">
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[1.3rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $days->count() }}</p>
                <p class="text-xs text-[color:var(--nx-muted)] mt-1 font-medium">Veranstaltungstage</p>
            </div>
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[1.3rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $totalVorgaenge }}</p>
                <p class="text-xs text-[color:var(--nx-muted)] mt-1 font-medium">Vorgänge gesamt</p>
            </div>
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[1.3rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $totalArtikel }}</p>
                <p class="text-xs text-[color:var(--nx-muted)] mt-1 font-medium">Artikel gesamt</p>
            </div>
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[0.95rem] font-bold text-[color:var(--nx-danger)] m-0 leading-none font-mono">{{ $fmt($totalEinkauf) }} €</p>
                <p class="text-xs text-[color:var(--nx-muted)] mt-1 font-medium">Einkauf gesamt</p>
            </div>
        </div>

        @if($days->isEmpty())
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-10 text-center">
                @svg('heroicon-o-calendar-days', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
                <p class="text-sm text-[color:var(--nx-muted)] m-0">Lege zuerst Event-Tage an, bevor du Bestellpositionen hinzufügen kannst.</p>
            </div>
        @else
            <div class="flex flex-col gap-2.5">
                @foreach($days as $day)
                    @php
                        $dayItems = $items->get($day->id, collect());
                        $dayQuoteItems = $quoteItems->get($day->id, collect());
                    @endphp
                    @include('events::partials.order-day-card', [
                        'day' => $day,
                        'dayItems' => $dayItems,
                        'dayQuoteItems' => $dayQuoteItems,
                        'fmt' => $fmt,
                    ])
                @endforeach
            </div>
        @endif
    @endif

    {{-- Modal: Item anlegen --}}
    <x-nx-modal wire:model="showItemModal" size="md" :hideFooter="true">
        <x-slot name="header">Neuer Bestell-Vorgang</x-slot>
        <form wire:submit.prevent="saveItem" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Typ</label>
                    <input wire:model="itemTyp" type="text" placeholder="Speisen / Getränke / Equipment / …"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Status</label>
                    <input wire:model="itemStatus" type="text"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Lieferant</label>
                    <input wire:model="itemLieferant" type="text"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Preis-Modus</label>
                    <select wire:model="itemPriceMode" class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                        <option value="netto">Netto</option>
                        <option value="brutto">Brutto</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="closeItemModal">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Anlegen</x-nx-button>
            </div>
        </form>
    </x-nx-modal>
</div>
