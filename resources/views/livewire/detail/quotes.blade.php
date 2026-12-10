<div class="space-y-4 {{ ($view ?? 'overview') === 'editor' ? '' : 'max-w-[960px]' }}">
    @php
        $fmt = fn($v) => number_format((float)$v, 2, ',', '.');
        $quoteStatusMeta = [
            'draft'    => ['bg' => 'var(--nx-bg)', 'color' => 'var(--nx-muted)', 'label' => 'Entwurf'],
            'sent'     => ['bg' => 'rgba(25,113,194,.12)', 'color' => 'var(--nx-info)', 'label' => 'Versendet'],
            'accepted' => ['bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)', 'label' => 'Angenommen'],
            'rejected' => ['bg' => 'rgba(224,49,49,.12)', 'color' => 'var(--nx-danger)', 'label' => 'Abgelehnt'],
        ];

        $totalVorgaenge = 0;
        $totalArtikel = 0;
        $totalUmsatz = 0.0;
        foreach ($days as $day) {
            $dayItems = $items->get($day->id, collect());
            $totalVorgaenge += $dayItems->count();
            $totalArtikel += $dayItems->sum('artikel');
            $totalUmsatz += (float) $dayItems->sum('umsatz');
        }
    @endphp

    @if($view === 'editor' && $activeItem)
        {{-- ================= Modus: Einzel-Vorgang (Positions-Editor als Seite) ================= --}}
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-1 h-6 rounded-sm flex-shrink-0" style="background: {{ $activeDay?->color ?? 'var(--nx-info)' }};"></div>
                <div class="min-w-0">
                    <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0 truncate">Angebot · {{ $activeItem->typ }}</p>
                    <p class="text-xs text-[color:var(--nx-muted)] m-0">
                        @if($activeDay)
                            {{ $activeDay->label ?? $activeDay->day_of_week }} · {{ $activeDay->datum?->format('d.m.Y') }}
                        @endif
                        · <span class="font-mono">{{ $activeItem->positionen }} Pos · {{ $fmt($activeItem->umsatz) }} €</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs uppercase tracking-wide text-[color:var(--nx-muted)] font-semibold">Positions-Modus</span>
                    <select wire:change="setItemBeverageMode({{ $activeItem->id }}, $event.target.value)"
                            class="text-xs border border-[color:var(--nx-line)] rounded px-1.5 py-1 bg-[color:var(--nx-surface)]">
                        <option value="__none__" @selected(empty($activeItem->beverage_mode))>— kein Modus —</option>
                        @foreach(($beverageModes ?? []) as $mode)
                            <option value="{{ $mode }}" @selected($activeItem->beverage_mode === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>
                <button wire:click="closePositions"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-sm font-semibold">
                    @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                    Zurück
                </button>
            </div>
        </div>

        @include('events::partials.quote-positions-editor')

    @elseif($view === 'day' && $activeDay)
        {{-- ================= Modus: Tages-Übersicht (eine einzelne Tag-Karte) ================= --}}
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-1 h-6 rounded-sm flex-shrink-0" style="background: {{ $activeDay->color ?? 'var(--nx-info)' }};"></div>
                <div class="min-w-0">
                    <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0 truncate">Angebot · {{ $activeDay->label ?? $activeDay->day_of_week }}</p>
                    <p class="text-xs text-[color:var(--nx-muted)] m-0">
                        {{ $activeDay->datum?->format('d.m.Y') }} · {{ $activeDay->day_of_week }}
                        @php $dayItems = $items->get($activeDay->id, collect()); @endphp
                        · <span class="font-mono">{{ $dayItems->count() }} Vorgänge · {{ $fmt($dayItems->sum('umsatz')) }} €</span>
                    </p>
                </div>
            </div>
            <button wire:click="backToOverview"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-sm font-semibold">
                @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                Übersicht
            </button>
        </div>

        @php $dayItems = $items->get($activeDay->id, collect()); @endphp
        @include('events::partials.quote-day-card', ['day' => $activeDay, 'dayItems' => $dayItems, 'fmt' => $fmt])

    @elseif($view === 'articles')
        {{-- Alle Artikel - derselbe Bausatz wie Ablauf, Raeume und Kalkulation:
             eine Kachel, Kopfzeile mit Akzentbalken, Spaltenkopf als grauer
             Streifen, darunter flache Zeilen mit Hairline. --}}
        <x-nx-panel>
            <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
                <div class="min-w-0">
                    <h3 class="m-0 text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">Alle Artikel</h3>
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
                    <span class="w-[110px] shrink-0 text-right">Preis</span>
                    <span class="w-[60px] shrink-0 text-center">MwSt</span>
                    <span class="w-[110px] shrink-0 text-right">Gesamt</span>
                </div>

                @php
                    $allItemsById = $items->flatten()->keyBy('id');
                    $daysById     = $days->keyBy('id');
                @endphp
                @foreach($allPositions as $p)
                    @php
                        $qi = $allItemsById->get($p->quote_item_id);
                        $d  = $qi ? $daysById->get($qi->event_day_id) : null;
                    @endphp
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-2 text-xs transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                        <span class="w-[70px] shrink-0">
                            @if($d)
                                <button wire:click="openDay({{ $d->id }})" type="button"
                                        class="flex items-center gap-1 border-0 bg-transparent p-0 text-xs font-semibold tabular-nums text-[color:var(--nx-text)] hover:text-[color:var(--nx-info)]">
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background: {{ $d->color ?? 'var(--nx-info)' }};"></span>
                                    {{ $d->datum?->format('d.m.') }}
                                </button>
                            @else
                                <span class="text-[color:var(--nx-faint)]">—</span>
                            @endif
                        </span>
                        <span class="w-[110px] shrink-0 truncate">
                            @if($qi)
                                <button wire:click="openPositions({{ $qi->id }})" type="button"
                                        class="border-0 bg-transparent p-0 text-xs font-semibold text-[color:var(--nx-info)]">{{ $qi->typ }}</button>
                            @else
                                <span class="text-[color:var(--nx-faint)]">—</span>
                            @endif
                        </span>
                        <span class="w-[110px] shrink-0 truncate text-[color:var(--nx-muted)]">{{ $p->gruppe }}</span>
                        <span class="min-w-0 flex-1 text-[color:var(--nx-text)]">{{ $p->name }}</span>
                        <span class="w-[60px] shrink-0 text-right tabular-nums">{{ $p->anz }}</span>
                        <span class="w-[70px] shrink-0 truncate text-[color:var(--nx-muted)]">{{ $p->gebinde }}</span>
                        <span class="w-[110px] shrink-0 text-right tabular-nums">{{ $fmt($p->preis) }}</span>
                        <span class="w-[60px] shrink-0 text-center text-[color:var(--nx-muted)]">{{ $p->mwst }}</span>
                        <span class="w-[110px] shrink-0 text-right tabular-nums font-semibold">{{ $fmt($p->gesamt) }}</span>
                    </div>
                @endforeach
            @endif
        </x-nx-panel>

    @elseif($view === 'versand')
        {{-- ================= Modus: Angebote versenden ================= --}}
        {{-- Eigene Seite unter Angebote, wie „Bestellscheine" bei den Bestellungen:
             je Angebots-Version eine Zeile mit PDF, Kundenlink, Freigabe, Versand
             und easybill. Vorher stand der Block unter der Gesamt-Uebersicht. --}}
        <x-events::kachel title="Angebote versenden"
            :subtitle="$quotes->count() . ($quotes->count() === 1 ? ' Version' : ' Versionen') . ' · PDF erstellen, Kundenlink generieren, Antwort verfolgen'">
            <x-slot name="action">
                <div class="flex items-center gap-1.5">
                    @if($activeQuote)
                        <x-nx-button type="button" x-on:click="await $confirm(`Neue Version anlegen?`) && $wire.newVersion()">
                            @svg('heroicon-o-document-duplicate', 'w-3.5 h-3.5')
                            <span>Neue Version</span>
                        </x-nx-button>
                    @endif
                    <x-nx-button variant="primary" type="button" wire:click="createQuote">
                        @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                        <span>Neues Angebot</span>
                    </x-nx-button>
                </div>
            </x-slot>

            @if($easybillFehler)
                <div class="border-b border-[color:var(--nx-line)] bg-[rgba(224,49,49,.08)] px-4 py-2.5 text-xs text-[color:var(--nx-danger)]">{{ $easybillFehler }}</div>
            @endif
            @if($easybillMeldung)
                <div class="border-b border-[color:var(--nx-line)] bg-[rgba(47,158,68,.08)] px-4 py-2.5 text-xs text-[color:var(--nx-success)]">{{ $easybillMeldung }}</div>
            @endif

            @if($quotes->isEmpty())
                <div class="px-4 py-10 text-center">
                    @svg('heroicon-o-document-duplicate', 'w-8 h-8 text-[color:var(--nx-faint)] mx-auto mb-2')
                    <p class="m-0 text-xs text-[color:var(--nx-muted)]">Noch kein Angebot als Dokument angelegt.</p>
                </div>
            @else
                <div>
                    @foreach($quotes as $q)
                        @php
                            $qs = $quoteStatusMeta[$q->status] ?? $quoteStatusMeta['draft'];
                            $apStatus = $q->approval_status ?? 'none';
                            $apMeta = match ($apStatus) {
                                'pending'  => ['bg' => 'rgba(232,89,12,.12)', 'color' => 'var(--nx-warning)', 'label' => 'Freigabe: ausstehend'],
                                'approved' => ['bg' => 'rgba(47,158,68,.12)', 'color' => 'var(--nx-success)', 'label' => 'Freigegeben'],
                                'rejected' => ['bg' => 'rgba(224,49,49,.12)', 'color' => 'var(--nx-danger)', 'label' => 'Abgelehnt'],
                                default    => null,
                            };
                            $isApprover = $apStatus === 'pending' && (int) $q->approver_id === (int) $currentUserId;
                            $canSend = $apStatus === 'approved' || $apStatus === 'none';
                        @endphp
                        <div class="border-b border-[color:var(--nx-line)] px-4 py-3 last:border-0 {{ $activeQuote && $activeQuote->id === $q->id ? 'bg-[color:var(--nx-accent-soft)]' : '' }}" wire:key="angebot-{{ $q->id }}" x-data="{ vorschau: null }">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="text-xs font-bold px-1.5 py-0.5 rounded-full bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)] border border-[rgba(25,113,194,.25)] flex-shrink-0">v{{ $q->version }}</span>
                                <span class="text-xs font-bold px-2 py-0.5 rounded-full whitespace-nowrap"
                                      style="background: {{ $qs['bg'] }}; color: {{ $qs['color'] }};">{{ $qs['label'] }}</span>
                                @if($apMeta)
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-full whitespace-nowrap"
                                          style="background: {{ $apMeta['bg'] }}; color: {{ $apMeta['color'] }};">{{ $apMeta['label'] }}</span>
                                @endif
                                @if(!$q->is_current)
                                    <span class="text-[0.54rem] font-semibold text-[color:var(--nx-muted)] italic">Alte Version</span>
                                @endif
                                @if($q->easybill_document_id)
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full whitespace-nowrap border border-[color:var(--nx-line)] text-[color:var(--nx-muted)]"
                                          title="Für die Buchhaltung in easybill angelegt{{ $q->easybill_synced_at ? ' · Stand ' . $q->easybill_synced_at->format('d.m.Y H:i') : '' }}">
                                        easybill: {{ match($q->easybill_state) { 'done' => $q->easybill_number ?: 'abgeschlossen', 'cancelled' => 'storniert', default => 'Entwurf' } }}
                                    </span>
                                @endif

                                <div class="flex-1 min-w-0">
                                    @php $qExpired = $q->valid_until && $q->isExpired(); @endphp
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <button wire:click="selectQuote({{ $q->id }})"
                                                class="text-sm font-semibold text-[color:var(--nx-text)] bg-transparent border-0 cursor-pointer p-0">
                                            Angebot · {{ $q->created_at->format('d.m.Y') }}
                                        </button>

                                        {{-- Inline-Editor fuer das Gueltigkeits-Datum --}}
                                        <span class="inline-flex items-center gap-1 text-xs {{ $qExpired ? 'text-[color:var(--nx-danger)] font-semibold' : 'text-[color:var(--nx-muted)]' }}"
                                              title="{{ $qExpired ? 'Abgelaufen — Kunde kann nicht mehr zusagen' : 'Gültigkeits-Datum dieses Angebots' }}">
                                            <span>{{ $qExpired ? 'abgelaufen am' : 'gültig bis' }}</span>
                                            <input type="date"
                                                   value="{{ $q->valid_until?->format('Y-m-d') }}"
                                                   x-data
                                                   @change="$wire.updateQuoteValidUntil({{ $q->id }}, $event.target.value)"
                                                   @click.stop
                                                   class="border border-[color:var(--nx-line)] rounded px-1 py-0.5 text-xs font-mono bg-[color:var(--nx-surface)]
                                                          {{ $qExpired ? 'text-[color:var(--nx-danger)] border-[rgba(224,49,49,.3)]' : 'text-[color:var(--nx-text)]' }}
                                                          focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
                                            @if($q->valid_until)
                                                <button type="button"
                                                        wire:click="updateQuoteValidUntil({{ $q->id }}, '')"
                                                        title="Gültigkeits-Datum entfernen"
                                                        class="text-[color:var(--nx-muted)] hover:text-[color:var(--nx-danger)] p-0.5">
                                                    @svg('heroicon-o-x-mark', 'w-3 h-3')
                                                </button>
                                            @endif
                                        </span>
                                        @if($qExpired)
                                            <span class="text-xs font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)] border border-[rgba(224,49,49,.3)]">Abgelaufen</span>
                                        @endif
                                    </div>
                                    @if($q->sent_at)
                                        <p class="text-xs text-[color:var(--nx-muted)] mt-0.5">Versendet {{ $q->sent_at->format('d.m.Y H:i') }}</p>
                                    @endif
                                    @if($apStatus === 'pending' && $q->approver)
                                        <p class="text-xs text-[color:var(--nx-warning)] mt-0.5">Wartet auf Freigabe von <strong>{{ $q->approver->name }}</strong>@if($q->approval_requested_at) (angefragt {{ $q->approval_requested_at->format('d.m.Y H:i') }})@endif</p>
                                    @elseif($apStatus === 'approved' && $q->approver)
                                        <p class="text-xs text-[color:var(--nx-success)] mt-0.5">Freigegeben von <strong>{{ $q->approver->name }}</strong>@if($q->approval_decided_at) am {{ $q->approval_decided_at->format('d.m.Y H:i') }}@endif</p>
                                    @elseif($apStatus === 'rejected' && $q->approver)
                                        <p class="text-xs text-[color:var(--nx-danger)] mt-0.5">Abgelehnt von <strong>{{ $q->approver->name }}</strong>@if($q->approval_decided_at) am {{ $q->approval_decided_at->format('d.m.Y H:i') }}@endif</p>
                                    @endif
                                    @if($q->approval_comment)
                                        <p class="text-xs text-[color:var(--nx-muted)] italic mt-0.5">„{{ $q->approval_comment }}"</p>
                                    @endif

                                    @php
                                        $fpOverride = $q->attach_floor_plans;
                                        $fpValue    = $fpOverride === null ? 'default' : ($fpOverride ? 'on' : 'off');
                                        $fpEffective = $q->shouldAttachFloorPlans();
                                    @endphp
                                    @if($floorPlanRoomCount > 0)
                                        <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                            <span class="text-xs text-[color:var(--nx-muted)] flex items-center gap-1">
                                                @svg('heroicon-o-map', 'w-3 h-3')
                                                Raumgrundrisse:
                                            </span>
                                            <select wire:change="setQuoteFloorPlans({{ $q->id }}, $event.target.value)"
                                                    class="text-xs border border-[color:var(--nx-line)] rounded px-1.5 py-0.5 bg-[color:var(--nx-surface)]">
                                                <option value="default" @selected($fpValue === 'default')>Standard ({{ $floorPlansTeamDefault ? 'an' : 'aus' }})</option>
                                                <option value="on"      @selected($fpValue === 'on')>Anhaengen</option>
                                                <option value="off"     @selected($fpValue === 'off')>Weglassen</option>
                                            </select>
                                            @if($fpEffective)
                                                <span class="text-xs text-[color:var(--nx-success)] font-semibold">
                                                    {{ $floorPlanReadyCount }}/{{ $floorPlanRoomCount }} Raeume mit Plan
                                                </span>
                                            @else
                                                <span class="text-xs text-[color:var(--nx-muted)] italic">nicht angehaengt</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="flex gap-1.5 flex-wrap">
                                    @if($isApprover)
                                        <button wire:click="approveQuote({{ $q->id }})"
                                                class="px-2.5 py-1 border-0 rounded-md bg-[color:var(--nx-success)] hover:bg-[var(--nx-success)] text-[color:var(--nx-on-accent)] text-xs font-bold cursor-pointer">
                                            Freigeben
                                        </button>
                                        <button x-on:click="await $confirm(`Angebot wirklich ablehnen?`) && $wire.rejectQuote({{ $q->id }})"
                                                class="px-2.5 py-1 border border-[rgba(224,49,49,.3)] rounded-md bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] text-xs font-bold cursor-pointer">
                                            Ablehnen
                                        </button>
                                    @endif
                                    @if($apStatus === 'none' || $apStatus === 'rejected')
                                        @php $canRequestApproval = $q->status === 'draft'; @endphp
                                        <button @if($canRequestApproval) wire:click="openApprovalRequest({{ $q->id }})" @else disabled title="Angebot bereits versendet – Freigabe nicht mehr moeglich" @endif
                                                class="px-2.5 py-1 border rounded-md text-xs font-semibold
                                                       {{ $canRequestApproval
                                                          ? 'border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] cursor-pointer'
                                                          : 'border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] text-[color:var(--nx-faint)] cursor-not-allowed opacity-60' }}">
                                            Freigabe anfordern
                                        </button>
                                    @elseif($apStatus === 'pending' && (int) $q->approval_requested_by === (int) $currentUserId)
                                        <button x-on:click="await $confirm(`Freigabe-Anfrage zurueckziehen?`) && $wire.cancelApprovalRequest({{ $q->id }})"
                                                class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-xs font-semibold cursor-pointer">
                                            Anfrage zurück
                                        </button>
                                    @endif
                                    {{-- PDF zum Ansehen: das eigene Angebot (geht an den Kunden) und, falls
                                         uebergeben, das aus easybill (Buchhaltung). Es ist immer nur eine
                                         Vorschau offen. --}}
                                    <button type="button" x-on:click="vorschau = vorschau === 'eigen' ? null : 'eigen'"
                                            :class="vorschau === 'eigen' ? 'border-[color:var(--nx-accent)] text-[color:var(--nx-text)]' : 'border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                            class="px-2.5 py-1 border rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-xs font-semibold cursor-pointer">
                                        <span x-text="vorschau === 'eigen' ? 'PDF schließen' : 'PDF ansehen'">PDF ansehen</span>
                                    </button>
                                    @if($easybill && $q->easybill_document_id)
                                        <button type="button" x-on:click="vorschau = vorschau === 'easybill' ? null : 'easybill'"
                                                :class="vorschau === 'easybill' ? 'border-[color:var(--nx-accent)] text-[color:var(--nx-text)]' : 'border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                                class="px-2.5 py-1 border rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-xs font-semibold cursor-pointer"
                                                title="Das Angebot, wie es für die Buchhaltung in easybill liegt">
                                            <span x-text="vorschau === 'easybill' ? 'easybill-PDF schließen' : 'easybill-PDF ansehen'">easybill-PDF ansehen</span>
                                        </button>
                                    @endif
                                    <button type="button"
                                            x-data="{ copied: false }"
                                            @click="navigator.clipboard.writeText('{{ route('events.public.quote', ['token' => $q->token]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                            :class="copied ? 'bg-[rgba(47,158,68,.12)] border-[rgba(47,158,68,.3)] text-[color:var(--nx-success)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                            class="px-2.5 py-1 border rounded-md hover:bg-[color:var(--nx-hover)] text-xs font-semibold cursor-pointer {{ $canSend ? '' : 'opacity-50 cursor-not-allowed' }}"
                                            @if(!$canSend) disabled @endif>
                                        <span x-text="copied ? 'Kopiert' : 'Link'"></span>
                                    </button>
                                    @if($q->status === 'draft')
                                        <button wire:click="selectQuote({{ $q->id }}); $wire.setQuoteStatus('sent')"
                                                @if(!$canSend) disabled title="Erst Freigabe einholen" @endif
                                                class="px-2.5 py-1 border-0 rounded-md text-[color:var(--nx-on-accent)] text-xs font-bold cursor-pointer {{ $canSend ? 'bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)]' : 'bg-[color:var(--nx-line)] cursor-not-allowed' }}">
                                            Versenden
                                        </button>
                                    @endif
                                    {{-- easybill: nur fuer die Buchhaltung. Der Kunde bekommt das Angebot
                                         weiter von hier (PDF, Link, Versenden). --}}
                                    @if($easybill)
                                        @php $ebBtn = 'px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-xs font-semibold cursor-pointer'; @endphp
                                        @if(!$q->easybill_document_id)
                                            <button type="button" class="{{ $ebBtn }}" wire:loading.attr="disabled" wire:target="easybillUebergeben"
                                                    title="Legt den aktuellen Angebotsstand als Angebot in easybill an (für die Buchhaltung)"
                                                    x-on:click="await $confirm(`Angebot v{{ $q->version }} für die Buchhaltung in easybill anlegen? Der Kunde bekommt davon nichts.`) && $wire.easybillUebergeben({{ $q->id }})">
                                                An easybill
                                            </button>
                                        @elseif($q->easybill_state === 'draft')
                                            <button type="button" class="{{ $ebBtn }}" wire:click="easybillAktualisieren({{ $q->id }})" wire:loading.attr="disabled" wire:target="easybillAktualisieren"
                                                    title="Schreibt den aktuellen Angebotsstand erneut nach easybill">
                                                easybill aktualisieren
                                            </button>
                                            <button type="button" class="{{ $ebBtn }}" wire:loading.attr="disabled" wire:target="easybillAbschliessen"
                                                    x-on:click="await $confirm(`Angebot in easybill abschließen? easybill vergibt die Angebotsnummer, danach ist der Beleg dort nicht mehr änderbar.`) && $wire.easybillAbschliessen({{ $q->id }})">
                                                easybill abschließen
                                            </button>
                                        @else
                                            <button type="button" class="{{ $ebBtn }}" wire:click="easybillStand({{ $q->id }})" wire:loading.attr="disabled" wire:target="easybillStand"
                                                    title="Stand aus easybill holen">
                                                easybill-Stand
                                            </button>
                                        @endif
                                    @endif
                                    <button x-on:click="await $confirm(`Angebot-Version löschen?`) && $wire.deleteQuote({{ $q->id }})"
                                            class="px-2.5 py-1 border border-[rgba(224,49,49,.3)] rounded-md bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] text-xs font-semibold cursor-pointer">
                                        Löschen
                                    </button>
                                </div>
                            </div>

                            {{-- Vorschau wie bei Rechnungen und Bestellscheinen: A4-Verhaeltnis, Seite
                                 auf die Breite gezogen. Die Rahmen entstehen erst beim Aufklappen. --}}
                            @php
                                $eigenUrl = route('events.quote.pdf', ['event' => $event->slug, 'quoteId' => $q->id]);
                                $easybillUrl = ($easybill && $q->easybill_document_id) ? route('events.quote.beleg', ['event' => $event->slug, 'quoteId' => $q->id]) : null;
                            @endphp
                            <template x-if="vorschau === 'eigen'">
                                <div class="mt-3 overflow-hidden rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-1.5 text-xs text-[color:var(--nx-muted)]">
                                        <span>Angebot v{{ $q->version }} · so geht es an den Kunden</span>
                                        <span class="flex items-center gap-3">
                                            <a href="{{ $eigenUrl }}?preview=1" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                                @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                                In neuem Tab
                                            </a>
                                            <a href="{{ $eigenUrl }}" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                                @svg('heroicon-o-document-arrow-down', 'w-3 h-3')
                                                Herunterladen
                                            </a>
                                        </span>
                                    </div>
                                    <iframe src="{{ $eigenUrl }}?preview=1#view=FitH" class="block w-full border-0 bg-[color:var(--nx-bg)]" style="aspect-ratio: 210 / 312; min-height: 640px;"></iframe>
                                </div>
                            </template>
                            @if($easybillUrl)
                                <template x-if="vorschau === 'easybill'">
                                    <div class="mt-3 overflow-hidden rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-3 py-1.5 text-xs text-[color:var(--nx-muted)]">
                                            <span>{{ $q->easybill_state === 'draft' ? 'Entwurf aus easybill' : 'Angebot aus easybill' . ($q->easybill_number ? ' · ' . $q->easybill_number : '') }} · für die Buchhaltung</span>
                                            <a href="{{ $easybillUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-[color:var(--nx-accent)] no-underline">
                                                @svg('heroicon-o-arrow-top-right-on-square', 'w-3 h-3')
                                                In neuem Tab
                                            </a>
                                        </div>
                                        <iframe src="{{ $easybillUrl }}#view=FitH" class="block w-full border-0 bg-[color:var(--nx-bg)]" style="aspect-ratio: 210 / 312; min-height: 640px;"></iframe>
                                    </div>
                                </template>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-events::kachel>

    @else
        {{-- ================= Modus: Gesamt-Übersicht (alle Tage + KPIs) ================= --}}

        <div class="flex items-center justify-between mb-4">
            <div>
                <p class="text-[1rem] font-bold text-[color:var(--nx-text)]">Angebote · Übersicht</p>
                <p class="text-xs text-[color:var(--nx-muted)]">Alle Vorgänge je Tag mit Artikel- und Umsatzzusammenfassung</p>
            </div>
            @if($totalVorgaenge > 0)
                <button x-on:click="await $confirm(`Alle {{ $totalVorgaenge }} Vorgänge aller Tage in Bestellungen überführen?`) && $wire.convertAllQuoteItemsToOrder()"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] text-sm font-bold cursor-pointer">
                    @svg('heroicon-o-arrows-right-left', 'w-3.5 h-3.5')
                    Alle in Bestellung
                </button>
            @endif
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
                <p class="text-[0.95rem] font-bold text-[color:var(--nx-success)] m-0 leading-none font-mono">{{ $fmt($totalUmsatz) }} €</p>
                <p class="text-xs text-[color:var(--nx-muted)] mt-1 font-medium">Umsatz gesamt</p>
            </div>
        </div>

        @if($days->isEmpty())
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-10 text-center">
                @svg('heroicon-o-calendar-days', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
                <p class="text-sm text-[color:var(--nx-muted)] m-0">Noch keine Event-Tage angelegt. Lege zuerst Tage im Basis-Tab an, bevor du Angebots-Vorgänge erstellst.</p>
            </div>
        @else
            <div class="flex flex-col gap-2.5 mb-5">
                @foreach($days as $day)
                    @php $dayItems = $items->get($day->id, collect()); @endphp
                    @include('events::partials.quote-day-card', ['day' => $day, 'dayItems' => $dayItems, 'fmt' => $fmt])
                @endforeach
            </div>
        @endif

        {{-- Die Angebots-Versionen (PDF, Kundenlink, Freigabe, Versand, easybill)
             liegen auf der eigenen Seite „Angebote versenden". --}}
        <div class="flex items-center justify-between gap-3 rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] px-4 py-3">
            <div class="min-w-0 text-xs text-[color:var(--nx-muted)]">
                {{ $quotes->count() }} {{ $quotes->count() === 1 ? 'Angebots-Version' : 'Angebots-Versionen' }} · PDF, Kundenlink, Freigabe und Versand
            </div>
            <x-nx-button type="button" wire:click="$parent.openQuoteVersand()">
                @svg('heroicon-o-paper-airplane', 'w-3.5 h-3.5')
                <span>Angebote versenden</span>
            </x-nx-button>
        </div>
    @endif

    {{-- Modal: Freigabe anfordern --}}
    <x-nx-modal wire:model="showApprovalModal" size="md" :hideFooter="true">
        <x-slot name="header">Freigabe anfordern</x-slot>
        <form wire:submit.prevent="requestApproval" class="space-y-4">
            <div>
                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Vorgesetzter / Freigeber *</label>
                <select wire:model="approvalApproverId"
                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                    <option value="">— Team-Mitglied wählen —</option>
                    @foreach($teamUsers ?? [] as $u)
                        <option value="{{ $u['id'] }}">{{ $u['name'] }}@if(!empty($u['email'])) ({{ $u['email'] }})@endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Hinweis / Kommentar (optional)</label>
                <textarea wire:model="approvalComment" rows="3"
                          placeholder="z.B. Bitte bis Freitag freigeben"
                          class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="closeApprovalModal">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Freigabe anfordern</x-nx-button>
            </div>
        </form>
    </x-nx-modal>

    {{-- Modal: Item anlegen --}}
    <x-nx-modal wire:model="showItemModal" size="md" :hideFooter="true">
        <x-slot name="header">Neuer Angebots-Vorgang</x-slot>
        <form wire:submit.prevent="saveItem" class="space-y-4">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Typ</label>
                    <input wire:model="itemTyp" type="text" placeholder="Speisen / Getränke / Personal / …"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Status</label>
                    <input wire:model="itemStatus" type="text"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Positions-Modus <span class="text-[color:var(--nx-muted)] font-normal">(optional, gilt für alle Positionen ohne Override)</span></label>
                <select wire:model="itemBeverageMode" class="w-full border border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm bg-[color:var(--nx-surface)]">
                    <option value="">— kein Modus —</option>
                    @foreach(($beverageModes ?? []) as $mode)
                        <option value="{{ $mode }}">{{ $mode }}</option>
                    @endforeach
                </select>
            </div>
            <p class="text-xs text-[color:var(--nx-muted)] italic">
                Preis-Modus (Netto/Brutto) gilt angebotsweit und lässt sich im Positions-Editor umschalten.
            </p>
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="closeItemModal">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Anlegen</x-nx-button>
            </div>
        </form>
    </x-nx-modal>

    {{-- Modal: Location-Preise einbuchen --}}
    <x-nx-modal wire:model="showLocationPricingModal" size="lg" :hideFooter="true">
        <x-slot name="header">Location-Preise einbuchen</x-slot>

        @php
            $lpItem = $locationPricingTargetItemId
                ? \Platform\Events\Models\QuoteItem::with('eventDay')->find($locationPricingTargetItemId)
                : null;
            $lpLocations = $lpItem ? $this->locationsForItem($lpItem) : collect();
            $lpLocation = $lpLocations->firstWhere('id', $locationPricingLocationId);
            $lpDayType = $lpItem?->eventDay?->day_type;
        @endphp

        @if(!$lpItem || $lpLocations->isEmpty())
            <div class="p-6 text-center text-sm text-[color:var(--nx-muted)] italic">
                Keine Locations am Tag dieses Vorgangs vorhanden.
            </div>
        @else
            {{-- Location-Auswahl (wenn mehrere Bookings am Tag) --}}
            @if($lpLocations->count() > 1)
                <div class="mb-3">
                    <label class="text-xs font-semibold text-[color:var(--nx-muted)] block mb-1">Location</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($lpLocations as $loc)
                            <button type="button"
                                    wire:click="selectLocationForPricing({{ $loc->id }})"
                                    class="px-2 py-1 rounded text-xs font-semibold border
                                           {{ $loc->id == $locationPricingLocationId ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]' : 'border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                                {{ $loc->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="mb-3 text-xs text-[color:var(--nx-muted)]">
                    Location: <span class="font-semibold text-[color:var(--nx-text)]">{{ $lpLocations->first()->name }}</span>
                    @if($lpDayType)
                        · Tag-Typ: <span class="font-semibold text-[color:var(--nx-text)]">{{ $lpDayType }}</span>
                    @endif
                </div>
            @endif

            @if(!empty($locationPricingWarnings))
                <div class="mb-3 p-2 rounded border border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] text-xs text-[color:var(--nx-warning)]">
                    @foreach($locationPricingWarnings as $w)
                        <div class="flex items-start gap-1.5">
                            @svg('heroicon-o-exclamation-triangle', 'w-3.5 h-3.5 flex-shrink-0 mt-0.5')
                            <span>{{ $w }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Pricings --}}
            @if($lpLocation)
                @php $pricings = $lpLocation->pricings; @endphp
                <div class="space-y-2 mb-4">
                    <h4 class="text-xs font-semibold text-[color:var(--nx-muted)]">Mietpreise</h4>
                    @if($pricings->isEmpty())
                        <p class="text-xs text-[color:var(--nx-muted)] italic">Keine Mietpreise an dieser Location gepflegt.</p>
                    @else
                        @foreach($pricings as $p)
                            @php
                                $isMatch = $lpDayType && $p->day_type_label === $lpDayType;
                                $checked = in_array($p->id, $locationPricingPricingIds, true);
                            @endphp
                            <label class="flex items-center gap-2 p-2 rounded border cursor-pointer
                                          {{ $checked ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)]' : 'border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)]' }}">
                                <input type="checkbox"
                                       wire:click="toggleLocationPricing({{ $p->id }})"
                                       @checked($checked)
                                       class="w-3.5 h-3.5 accent-[var(--nx-accent)]">
                                <div class="flex-1 min-w-0 flex items-center gap-2">
                                    <span class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $p->displayLabel() }}</span>
                                    @if($isMatch)
                                        <span class="text-xs font-semibold px-1.5 py-0.5 rounded-full bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]">passt zu Tag-Typ</span>
                                    @endif
                                </div>
                                <span class="text-xs font-mono font-semibold text-[color:var(--nx-text)]">
                                    {{ number_format((float) $p->price_net, 2, ',', '.') }} €
                                </span>
                            </label>
                        @endforeach
                    @endif
                </div>

                {{-- Add-ons --}}
                @php $addons = $lpLocation->activeAddons(); @endphp
                <div class="space-y-2 pt-3 border-t border-[color:var(--nx-line)]">
                    <h4 class="text-xs font-semibold text-[color:var(--nx-muted)]">Add-ons</h4>
                    @if($addons->isEmpty())
                        <p class="text-xs text-[color:var(--nx-muted)] italic">Keine aktiven Add-ons an dieser Location gepflegt.</p>
                    @else
                        @foreach($addons as $addon)
                            <div class="grid grid-cols-[1fr_140px_120px] gap-2 items-center p-2 rounded border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)]">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $addon->label }}</div>
                                    <div class="text-xs text-[color:var(--nx-muted)]">
                                        {{ number_format((float) $addon->price_net, 2, ',', '.') }} € · {{ $addon->unitLabel() }}
                                    </div>
                                </div>
                                <input type="number" step="0.01" min="0" placeholder="Menge"
                                       wire:model.live.debounce.300ms="locationPricingAddonQtys.{{ $addon->id }}"
                                       class="w-full border border-[color:var(--nx-line)] rounded px-2 py-1 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]">
                                <span class="text-xs text-[color:var(--nx-muted)] text-right">
                                    @php
                                        $qty = (float) ($locationPricingAddonQtys[$addon->id] ?? 0);
                                        $sum = $qty * (float) $addon->price_net;
                                    @endphp
                                    @if($qty > 0)
                                        = {{ number_format($sum, 2, ',', '.') }} €
                                    @else
                                        leer = nicht buchen
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    @endif
                </div>
            @endif

            <div class="text-xs text-[color:var(--nx-muted)] mt-3 italic">
                Re-Apply ersetzt vorherige Location-Positionen dieser Location auf diesem Vorgang. Die alte Auswertung bleibt im Audit-Trail.
            </div>
        @endif

        @php
            $lpHasAddon = !empty(array_filter($locationPricingAddonQtys ?? [], fn ($v) => $v !== null && $v !== '' && ((float) $v) > 0));
            $lpApplyDisabled = empty($locationPricingPricingIds) && !$lpHasAddon;
        @endphp
        <div class="flex justify-end gap-2 pt-3 border-t border-[color:var(--nx-line)] mt-3">
            <x-nx-button type="button" variant="secondary" wire:click="closeLocationPricingPicker">Abbrechen</x-nx-button>
            <x-nx-button type="button" variant="primary" wire:click="applyLocationPricing" :disabled="$lpApplyDisabled">
                <span wire:loading.remove wire:target="applyLocationPricing">Einbuchen</span>
                <span wire:loading wire:target="applyLocationPricing">Einbuchen …</span>
            </x-nx-button>
        </div>
    </x-nx-modal>
</div>
