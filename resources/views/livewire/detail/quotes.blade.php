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
                    <p class="text-[0.65rem] text-[color:var(--nx-muted)] m-0">
                        @if($activeDay)
                            {{ $activeDay->label ?? $activeDay->day_of_week }} · {{ $activeDay->datum?->format('d.m.Y') }}
                        @endif
                        · <span class="font-mono">{{ $activeItem->positionen }} Pos · {{ $fmt($activeItem->umsatz) }} €</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <div class="flex items-center gap-1.5">
                    <span class="text-[0.6rem] uppercase tracking-wide text-[color:var(--nx-muted)] font-semibold">Positions-Modus</span>
                    <select wire:change="setItemBeverageMode({{ $activeItem->id }}, $event.target.value)"
                            class="text-[0.65rem] border border-[color:var(--nx-line)] rounded px-1.5 py-1 bg-[color:var(--nx-surface)]">
                        <option value="__none__" @selected(empty($activeItem->beverage_mode))>— kein Modus —</option>
                        @foreach(($beverageModes ?? []) as $mode)
                            <option value="{{ $mode }}" @selected($activeItem->beverage_mode === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>
                <button wire:click="closePositions"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.68rem] font-semibold">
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
                    <p class="text-[0.65rem] text-[color:var(--nx-muted)] m-0">
                        {{ $activeDay->datum?->format('d.m.Y') }} · {{ $activeDay->day_of_week }}
                        @php $dayItems = $items->get($activeDay->id, collect()); @endphp
                        · <span class="font-mono">{{ $dayItems->count() }} Vorgänge · {{ $fmt($dayItems->sum('umsatz')) }} €</span>
                    </p>
                </div>
            </div>
            <button wire:click="backToOverview"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.68rem] font-semibold">
                @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                Übersicht
            </button>
        </div>

        @php $dayItems = $items->get($activeDay->id, collect()); @endphp
        @include('events::partials.quote-day-card', ['day' => $activeDay, 'dayItems' => $dayItems, 'fmt' => $fmt])

    @elseif($view === 'articles')
        {{-- ================= Modus: Alle Artikel (flache Liste über alle Tage) ================= --}}
        <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
            <div>
                <p class="text-[1rem] font-bold text-[color:var(--nx-text)] m-0">Alle Artikel</p>
                <p class="text-[0.65rem] text-[color:var(--nx-muted)] m-0">{{ $allPositions->count() }} Positionen über alle Tage</p>
            </div>
            <button wire:click="backToOverview"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.68rem] font-semibold">
                @svg('heroicon-o-arrow-left', 'w-3.5 h-3.5')
                Übersicht
            </button>
        </div>

        <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg overflow-hidden">
            @if($allPositions->isEmpty())
                <div class="p-10 text-center">
                    @svg('heroicon-o-squares-2x2', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
                    <p class="text-[0.72rem] text-[color:var(--nx-muted)] m-0">Noch keine Artikel angelegt.</p>
                </div>
            @else
                <table class="w-full border-collapse text-[0.65rem]">
                    <thead>
                        <tr class="bg-[color:var(--nx-bg)] border-b border-[color:var(--nx-line)]">
                            <th class="text-left py-1.5 px-2.5 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Tag</th>
                            <th class="text-left py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Vorgang</th>
                            <th class="text-left py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Gruppe</th>
                            <th class="text-left py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Name</th>
                            <th class="text-right py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Anz</th>
                            <th class="text-left py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Gebinde</th>
                            <th class="text-right py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Preis</th>
                            <th class="text-center py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">MwSt</th>
                            <th class="text-right py-1.5 px-2 text-[0.56rem] font-semibold text-[color:var(--nx-muted)] uppercase tracking-wider">Gesamt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $allItemsById = $items->flatten()->keyBy('id');
                            $daysById     = $days->keyBy('id');
                        @endphp
                        @foreach($allPositions as $p)
                            @php
                                $qi = $allItemsById->get($p->quote_item_id);
                                $d  = $qi ? $daysById->get($qi->event_day_id) : null;
                            @endphp
                            <tr class="border-b border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)]">
                                <td class="py-1.5 px-2.5">
                                    @if($d)
                                        <button wire:click="openDay({{ $d->id }})"
                                                class="text-[0.62rem] font-semibold text-[color:var(--nx-text)] hover:text-[color:var(--nx-info)] bg-transparent border-0 cursor-pointer p-0 flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" style="background: {{ $d->color ?? 'var(--nx-info)' }};"></span>
                                            {{ $d->datum?->format('d.m.') }}
                                        </button>
                                    @else —
                                    @endif
                                </td>
                                <td class="py-1.5 px-2">
                                    @if($qi)
                                        <button wire:click="openPositions({{ $qi->id }})"
                                                class="text-[0.62rem] font-semibold text-[color:var(--nx-info)] hover:text-[color:var(--nx-info)] bg-transparent border-0 cursor-pointer p-0">
                                            {{ $qi->typ }}
                                        </button>
                                    @else — @endif
                                </td>
                                <td class="py-1.5 px-2 text-[color:var(--nx-muted)]">{{ $p->gruppe }}</td>
                                <td class="py-1.5 px-2 text-[color:var(--nx-text)]">{{ $p->name }}</td>
                                <td class="py-1.5 px-2 text-right font-mono">{{ $p->anz }}</td>
                                <td class="py-1.5 px-2 text-[color:var(--nx-muted)]">{{ $p->gebinde }}</td>
                                <td class="py-1.5 px-2 text-right font-mono">{{ $fmt($p->preis) }}</td>
                                <td class="py-1.5 px-2 text-center text-[color:var(--nx-muted)]">{{ $p->mwst }}</td>
                                <td class="py-1.5 px-2 text-right font-mono font-semibold">{{ $fmt($p->gesamt) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

    @else
        {{-- ================= Modus: Gesamt-Übersicht (alle Tage + KPIs + Angebots-Versand) ================= --}}

        <div class="flex items-center justify-between mb-4">
            <div>
                <p class="text-[1rem] font-bold text-[color:var(--nx-text)]">Angebote · Übersicht</p>
                <p class="text-[0.65rem] text-[color:var(--nx-muted)]">Alle Vorgänge je Tag mit Artikel- und Umsatzzusammenfassung</p>
            </div>
            @if($totalVorgaenge > 0)
                <button x-on:click="await $confirm(`Alle {{ $totalVorgaenge }} Vorgänge aller Tage in Bestellungen überführen?`) && $wire.convertAllQuoteItemsToOrder()"
                        class="flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] text-[0.68rem] font-bold cursor-pointer">
                    @svg('heroicon-o-arrows-right-left', 'w-3.5 h-3.5')
                    Alle in Bestellung
                </button>
            @endif
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 mb-4">
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[1.3rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $days->count() }}</p>
                <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Veranstaltungstage</p>
            </div>
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[1.3rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $totalVorgaenge }}</p>
                <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Vorgänge gesamt</p>
            </div>
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[1.3rem] font-bold text-[color:var(--nx-text)] m-0 leading-none">{{ $totalArtikel }}</p>
                <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Artikel gesamt</p>
            </div>
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg px-3.5 py-3 text-center">
                <p class="text-[0.95rem] font-bold text-[color:var(--nx-success)] m-0 leading-none font-mono">{{ $fmt($totalUmsatz) }} €</p>
                <p class="text-[0.6rem] text-[color:var(--nx-muted)] mt-1 font-medium">Umsatz gesamt</p>
            </div>
        </div>

        @if($days->isEmpty())
            <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-10 text-center">
                @svg('heroicon-o-calendar-days', 'w-10 h-10 text-[color:var(--nx-faint)] mx-auto mb-3')
                <p class="text-[0.72rem] text-[color:var(--nx-muted)] m-0">Noch keine Event-Tage angelegt. Lege zuerst Tage im Basis-Tab an, bevor du Angebots-Vorgänge erstellst.</p>
            </div>
        @else
            <div class="flex flex-col gap-2.5 mb-5">
                @foreach($days as $day)
                    @php $dayItems = $items->get($day->id, collect()); @endphp
                    @include('events::partials.quote-day-card', ['day' => $day, 'dayItems' => $dayItems, 'fmt' => $fmt])
                @endforeach
            </div>
        @endif

        {{-- Angebote versenden --}}
        <div class="mt-7 pt-6 border-t border-[color:var(--nx-line)]">
            <div class="flex items-center justify-between mb-3.5">
                <div>
                    <p class="text-[0.85rem] font-bold text-[color:var(--nx-text)] mb-0.5">Angebote versenden</p>
                    <p class="text-[0.65rem] text-[color:var(--nx-muted)]">PDF erstellen · Kundenlink generieren · Antwort verfolgen</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <button wire:click="createQuote"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-md bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)] text-[color:var(--nx-on-accent)] border-0 cursor-pointer text-[0.65rem] font-semibold">
                        @svg('heroicon-o-plus', 'w-3 h-3')
                        Neues Angebot
                    </button>
                    @if($activeQuote)
                        <button x-on:click="await $confirm(`Neue Version anlegen?`) && $wire.newVersion()"
                                class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold">
                            @svg('heroicon-o-document-duplicate', 'w-3 h-3')
                            Neue Version
                        </button>
                    @endif
                </div>
            </div>

            @if($quotes->isEmpty())
                <div class="bg-[color:var(--nx-surface)] border border-[color:var(--nx-line)] rounded-lg p-8 text-center">
                    <p class="text-[0.7rem] text-[color:var(--nx-muted)] m-0">Noch kein Angebot als Dokument versendet.</p>
                </div>
            @else
                <div class="space-y-2">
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
                        <div class="bg-[color:var(--nx-surface)] border rounded-lg px-4 py-3 {{ $activeQuote && $activeQuote->id === $q->id ? 'border-[rgba(25,113,194,.25)] ring-1 ring-[color:var(--nx-accent)]' : 'border-[color:var(--nx-line)]' }}">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="text-[0.56rem] font-bold px-1.5 py-0.5 rounded-full bg-[rgba(25,113,194,.12)] text-[color:var(--nx-info)] border border-[rgba(25,113,194,.25)] flex-shrink-0">v{{ $q->version }}</span>
                                <span class="text-[0.58rem] font-bold px-2 py-0.5 rounded-full whitespace-nowrap"
                                      style="background: {{ $qs['bg'] }}; color: {{ $qs['color'] }};">{{ $qs['label'] }}</span>
                                @if($apMeta)
                                    <span class="text-[0.58rem] font-bold px-2 py-0.5 rounded-full whitespace-nowrap"
                                          style="background: {{ $apMeta['bg'] }}; color: {{ $apMeta['color'] }};">{{ $apMeta['label'] }}</span>
                                @endif
                                @if(!$q->is_current)
                                    <span class="text-[0.54rem] font-semibold text-[color:var(--nx-muted)] italic">Alte Version</span>
                                @endif

                                <div class="flex-1 min-w-0">
                                    @php $qExpired = $q->valid_until && $q->isExpired(); @endphp
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <button wire:click="selectQuote({{ $q->id }})"
                                                class="text-[0.72rem] font-semibold text-[color:var(--nx-text)] bg-transparent border-0 cursor-pointer p-0">
                                            Angebot · {{ $q->created_at->format('d.m.Y') }}
                                        </button>

                                        {{-- Inline-Editor fuer das Gueltigkeits-Datum --}}
                                        <span class="inline-flex items-center gap-1 text-[0.6rem] {{ $qExpired ? 'text-[color:var(--nx-danger)] font-semibold' : 'text-[color:var(--nx-muted)]' }}"
                                              title="{{ $qExpired ? 'Abgelaufen — Kunde kann nicht mehr zusagen' : 'Gültigkeits-Datum dieses Angebots' }}">
                                            <span>{{ $qExpired ? 'abgelaufen am' : 'gültig bis' }}</span>
                                            <input type="date"
                                                   value="{{ $q->valid_until?->format('Y-m-d') }}"
                                                   x-data
                                                   @change="$wire.updateQuoteValidUntil({{ $q->id }}, $event.target.value)"
                                                   @click.stop
                                                   class="border border-[color:var(--nx-line)] rounded px-1 py-0.5 text-[0.6rem] font-mono bg-[color:var(--nx-surface)]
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
                                            <span class="text-[0.52rem] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded bg-[rgba(224,49,49,.12)] text-[color:var(--nx-danger)] border border-[rgba(224,49,49,.3)]">Abgelaufen</span>
                                        @endif
                                    </div>
                                    @if($q->sent_at)
                                        <p class="text-[0.58rem] text-[color:var(--nx-muted)] mt-0.5">Versendet {{ $q->sent_at->format('d.m.Y H:i') }}</p>
                                    @endif
                                    @if($apStatus === 'pending' && $q->approver)
                                        <p class="text-[0.58rem] text-[color:var(--nx-warning)] mt-0.5">Wartet auf Freigabe von <strong>{{ $q->approver->name }}</strong>@if($q->approval_requested_at) (angefragt {{ $q->approval_requested_at->format('d.m.Y H:i') }})@endif</p>
                                    @elseif($apStatus === 'approved' && $q->approver)
                                        <p class="text-[0.58rem] text-[color:var(--nx-success)] mt-0.5">Freigegeben von <strong>{{ $q->approver->name }}</strong>@if($q->approval_decided_at) am {{ $q->approval_decided_at->format('d.m.Y H:i') }}@endif</p>
                                    @elseif($apStatus === 'rejected' && $q->approver)
                                        <p class="text-[0.58rem] text-[color:var(--nx-danger)] mt-0.5">Abgelehnt von <strong>{{ $q->approver->name }}</strong>@if($q->approval_decided_at) am {{ $q->approval_decided_at->format('d.m.Y H:i') }}@endif</p>
                                    @endif
                                    @if($q->approval_comment)
                                        <p class="text-[0.58rem] text-[color:var(--nx-muted)] italic mt-0.5">„{{ $q->approval_comment }}"</p>
                                    @endif

                                    @php
                                        $fpOverride = $q->attach_floor_plans;
                                        $fpValue    = $fpOverride === null ? 'default' : ($fpOverride ? 'on' : 'off');
                                        $fpEffective = $q->shouldAttachFloorPlans();
                                    @endphp
                                    @if($floorPlanRoomCount > 0)
                                        <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                            <span class="text-[0.58rem] text-[color:var(--nx-muted)] flex items-center gap-1">
                                                @svg('heroicon-o-map', 'w-3 h-3')
                                                Raumgrundrisse:
                                            </span>
                                            <select wire:change="setQuoteFloorPlans({{ $q->id }}, $event.target.value)"
                                                    class="text-[0.6rem] border border-[color:var(--nx-line)] rounded px-1.5 py-0.5 bg-[color:var(--nx-surface)]">
                                                <option value="default" @selected($fpValue === 'default')>Standard ({{ $floorPlansTeamDefault ? 'an' : 'aus' }})</option>
                                                <option value="on"      @selected($fpValue === 'on')>Anhaengen</option>
                                                <option value="off"     @selected($fpValue === 'off')>Weglassen</option>
                                            </select>
                                            @if($fpEffective)
                                                <span class="text-[0.58rem] text-[color:var(--nx-success)] font-semibold">
                                                    {{ $floorPlanReadyCount }}/{{ $floorPlanRoomCount }} Raeume mit Plan
                                                </span>
                                            @else
                                                <span class="text-[0.58rem] text-[color:var(--nx-muted)] italic">nicht angehaengt</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="flex gap-1.5 flex-wrap">
                                    @if($isApprover)
                                        <button wire:click="approveQuote({{ $q->id }})"
                                                class="px-2.5 py-1 border-0 rounded-md bg-[color:var(--nx-success)] hover:bg-[var(--nx-success)] text-[color:var(--nx-on-accent)] text-[0.62rem] font-bold cursor-pointer">
                                            Freigeben
                                        </button>
                                        <button x-on:click="await $confirm(`Angebot wirklich ablehnen?`) && $wire.rejectQuote({{ $q->id }})"
                                                class="px-2.5 py-1 border border-[rgba(224,49,49,.3)] rounded-md bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] text-[0.62rem] font-bold cursor-pointer">
                                            Ablehnen
                                        </button>
                                    @endif
                                    @if($apStatus === 'none' || $apStatus === 'rejected')
                                        @php $canRequestApproval = $q->status === 'draft'; @endphp
                                        <button @if($canRequestApproval) wire:click="openApprovalRequest({{ $q->id }})" @else disabled title="Angebot bereits versendet – Freigabe nicht mehr moeglich" @endif
                                                class="px-2.5 py-1 border rounded-md text-[0.62rem] font-semibold
                                                       {{ $canRequestApproval
                                                          ? 'border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-warning)] cursor-pointer'
                                                          : 'border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] text-[color:var(--nx-faint)] cursor-not-allowed opacity-60' }}">
                                            Freigabe anfordern
                                        </button>
                                    @elseif($apStatus === 'pending' && (int) $q->approval_requested_by === (int) $currentUserId)
                                        <button x-on:click="await $confirm(`Freigabe-Anfrage zurueckziehen?`) && $wire.cancelApprovalRequest({{ $q->id }})"
                                                class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold cursor-pointer">
                                            Anfrage zurück
                                        </button>
                                    @endif
                                    <a href="{{ route('events.quote.pdf', ['event' => $event->slug, 'quoteId' => $q->id]) }}" target="_blank"
                                       class="px-2.5 py-1 border border-[color:var(--nx-line)] rounded-md bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] text-[0.62rem] font-semibold no-underline">
                                        PDF
                                    </a>
                                    <button type="button"
                                            x-data="{ copied: false }"
                                            @click="navigator.clipboard.writeText('{{ route('events.public.quote', ['token' => $q->token]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                            :class="copied ? 'bg-[rgba(47,158,68,.12)] border-[rgba(47,158,68,.3)] text-[color:var(--nx-success)]' : 'bg-[color:var(--nx-surface)] border-[color:var(--nx-line)] text-[color:var(--nx-muted)]'"
                                            class="px-2.5 py-1 border rounded-md hover:bg-[color:var(--nx-hover)] text-[0.62rem] font-semibold cursor-pointer {{ $canSend ? '' : 'opacity-50 cursor-not-allowed' }}"
                                            @if(!$canSend) disabled @endif>
                                        <span x-text="copied ? 'Kopiert' : 'Link'"></span>
                                    </button>
                                    @if($q->status === 'draft')
                                        <button wire:click="selectQuote({{ $q->id }}); $wire.setQuoteStatus('sent')"
                                                @if(!$canSend) disabled title="Erst Freigabe einholen" @endif
                                                class="px-2.5 py-1 border-0 rounded-md text-[color:var(--nx-on-accent)] text-[0.62rem] font-bold cursor-pointer {{ $canSend ? 'bg-[color:var(--nx-accent)] hover:bg-[color:var(--nx-accent-hover)]' : 'bg-[color:var(--nx-line)] cursor-not-allowed' }}">
                                            Versenden
                                        </button>
                                    @endif
                                    <button x-on:click="await $confirm(`Angebot-Version löschen?`) && $wire.deleteQuote({{ $q->id }})"
                                            class="px-2.5 py-1 border border-[rgba(224,49,49,.3)] rounded-md bg-[rgba(224,49,49,.12)] hover:bg-[rgba(224,49,49,.08)] text-[color:var(--nx-danger)] text-[0.62rem] font-semibold cursor-pointer">
                                        Löschen
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Modal: Freigabe anfordern --}}
    <x-nx-modal wire:model="showApprovalModal" size="md" :hideFooter="true">
        <x-slot name="header">Freigabe anfordern</x-slot>
        <form wire:submit.prevent="requestApproval" class="space-y-4">
            <div>
                <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Vorgesetzter / Freigeber *</label>
                <select wire:model="approvalApproverId"
                        class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                    <option value="">— Team-Mitglied wählen —</option>
                    @foreach($teamUsers ?? [] as $u)
                        <option value="{{ $u['id'] }}">{{ $u['name'] }}@if(!empty($u['email'])) ({{ $u['email'] }})@endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Hinweis / Kommentar (optional)</label>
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
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Typ</label>
                    <input wire:model="itemTyp" type="text" placeholder="Speisen / Getränke / Personal / …"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Status</label>
                    <input wire:model="itemStatus" type="text"
                           class="w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="text-[0.65rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Positions-Modus <span class="text-[color:var(--nx-muted)] font-normal">(optional, gilt für alle Positionen ohne Override)</span></label>
                <select wire:model="itemBeverageMode" class="w-full border border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm bg-[color:var(--nx-surface)]">
                    <option value="">— kein Modus —</option>
                    @foreach(($beverageModes ?? []) as $mode)
                        <option value="{{ $mode }}">{{ $mode }}</option>
                    @endforeach
                </select>
            </div>
            <p class="text-[0.62rem] text-[color:var(--nx-muted)] italic">
                Preis-Modus (Netto/Brutto) gilt angebotsweit und lässt sich im Positions-Editor umschalten.
            </p>
            <div class="flex justify-end gap-2 pt-4 border-t border-[color:var(--nx-line)]">
                <x-nx-button type="button" variant="secondary" wire:click="closeItemModal">Abbrechen</x-nx-button>
                <x-nx-button type="submit" variant="primary">Anlegen</x-nx-button>
            </div>
        </form>
    </x-nx-modal>

    {{-- Modal: Pauschal-Regel anwenden --}}
    <x-nx-modal wire:model="showFlatRateModal" size="md" :hideFooter="true">
        <x-slot name="header">Pauschale anwenden</x-slot>
        @if(($eligibleFlatRates ?? collect())->isEmpty())
            <div class="p-6 text-center text-[0.72rem] text-[color:var(--nx-muted)] italic">
                Keine passenden Regeln für diesen Vorgang. Neue Regel in Einstellungen → Pauschalen anlegen.
            </div>
        @else
            <div class="space-y-2">
                @foreach($eligibleFlatRates as $rule)
                    @php
                        $existing = ($activeFlatRateApplications ?? collect())->get($rule->id);
                        $isOverridden = $existing?->isOverridden() ?? false;
                        $currentPrice = $existing?->currentPrice();
                        $computed = $existing ? (float) $existing->result_value : null;
                        $fmt = fn ($v) => number_format((float) $v, 2, ',', '.');
                    @endphp
                    <div class="border {{ $isOverridden ? 'border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)]/30' : 'border-[color:var(--nx-line)]' }} rounded-md p-3 hover:bg-[color:var(--nx-hover)]">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[0.74rem] font-bold text-[color:var(--nx-text)]">{{ $rule->name }}</span>
                                    @if($existing && !$isOverridden)
                                        <span class="text-[0.55rem] font-semibold px-1.5 py-0.5 rounded-full bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]">aktiv: {{ $fmt($computed) }} €</span>
                                    @endif
                                    @if($isOverridden)
                                        <span class="text-[0.55rem] font-semibold px-1.5 py-0.5 rounded-full bg-[rgba(232,89,12,.12)] text-[color:var(--nx-warning)]" title="Preis wurde manuell angepasst">manuell angepasst</span>
                                    @endif
                                </div>
                                @if($rule->description)
                                    <div class="mt-0.5 text-[0.62rem] text-[color:var(--nx-muted)]">{{ $rule->description }}</div>
                                @endif
                                <div class="mt-1 text-[0.58rem] font-mono text-[color:var(--nx-muted)] break-all">{{ $rule->formula }}</div>
                                <div class="mt-1 text-[0.56rem] text-[color:var(--nx-muted)]">
                                    Output: {{ $rule->output_name }} · Gruppe {{ $rule->output_gruppe }} · MwSt {{ $rule->output_mwst }}
                                </div>
                                @if($isOverridden)
                                    <div class="mt-1.5 text-[0.62rem] font-mono flex items-center gap-2">
                                        <span class="text-[color:var(--nx-muted)]">aktuell:</span>
                                        <span class="font-semibold text-[color:var(--nx-warning)]">{{ $fmt($currentPrice) }} €</span>
                                        <span class="text-[color:var(--nx-muted)]">→ Regel würde liefern:</span>
                                        <span class="font-semibold text-[color:var(--nx-text)]">{{ $fmt($computed) }} €</span>
                                    </div>
                                @endif
                            </div>
                            @if($isOverridden)
                                <x-nx-button variant="secondary"
                                             x-on:click="await $confirm(`Der aktuelle Preis ({{ $fmt($currentPrice) }} €) wurde manuell angepasst. Durch „Neu berechnen“ wird er mit {{ $fmt($computed) }} € ueberschrieben. Wirklich?`) && $wire.applyFlatRate({{ $rule->id }})">
                                    Neu berechnen
                                </x-nx-button>
                            @else
                                <x-nx-button variant="primary" wire:click="applyFlatRate({{ $rule->id }})">
                                    {{ $existing ? 'Neu berechnen' : 'Anwenden' }}
                                </x-nx-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="flex justify-end pt-3 border-t border-[color:var(--nx-line)] mt-3">
            <x-nx-button type="button" variant="secondary" wire:click="closeFlatRatePicker">Schliessen</x-nx-button>
        </div>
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
            <div class="p-6 text-center text-[0.72rem] text-[color:var(--nx-muted)] italic">
                Keine Locations am Tag dieses Vorgangs vorhanden.
            </div>
        @else
            {{-- Location-Auswahl (wenn mehrere Bookings am Tag) --}}
            @if($lpLocations->count() > 1)
                <div class="mb-3">
                    <label class="text-[0.62rem] font-semibold text-[color:var(--nx-muted)] block mb-1">Location</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($lpLocations as $loc)
                            <button type="button"
                                    wire:click="selectLocationForPricing({{ $loc->id }})"
                                    class="px-2 py-1 rounded text-[0.65rem] font-semibold border
                                           {{ $loc->id == $locationPricingLocationId ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)]' : 'border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                                {{ $loc->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="mb-3 text-[0.62rem] text-[color:var(--nx-muted)]">
                    Location: <span class="font-semibold text-[color:var(--nx-text)]">{{ $lpLocations->first()->name }}</span>
                    @if($lpDayType)
                        · Tag-Typ: <span class="font-semibold text-[color:var(--nx-text)]">{{ $lpDayType }}</span>
                    @endif
                </div>
            @endif

            @if(!empty($locationPricingWarnings))
                <div class="mb-3 p-2 rounded border border-[rgba(232,89,12,0.30)] bg-[rgba(232,89,12,.12)] text-[0.62rem] text-[color:var(--nx-warning)]">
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
                        <p class="text-[0.62rem] text-[color:var(--nx-muted)] italic">Keine Mietpreise an dieser Location gepflegt.</p>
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
                                        <span class="text-[0.55rem] font-semibold px-1.5 py-0.5 rounded-full bg-[rgba(47,158,68,.12)] text-[color:var(--nx-success)]">passt zu Tag-Typ</span>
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
                        <p class="text-[0.62rem] text-[color:var(--nx-muted)] italic">Keine aktiven Add-ons an dieser Location gepflegt.</p>
                    @else
                        @foreach($addons as $addon)
                            <div class="grid grid-cols-[1fr_140px_120px] gap-2 items-center p-2 rounded border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)]">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-[color:var(--nx-text)]">{{ $addon->label }}</div>
                                    <div class="text-[0.6rem] text-[color:var(--nx-muted)]">
                                        {{ number_format((float) $addon->price_net, 2, ',', '.') }} € · {{ $addon->unitLabel() }}
                                    </div>
                                </div>
                                <input type="number" step="0.01" min="0" placeholder="Menge"
                                       wire:model.live.debounce.300ms="locationPricingAddonQtys.{{ $addon->id }}"
                                       class="w-full border border-[color:var(--nx-line)] rounded px-2 py-1 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-accent)]">
                                <span class="text-[0.6rem] text-[color:var(--nx-muted)] text-right">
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

            <div class="text-[0.6rem] text-[color:var(--nx-muted)] mt-3 italic">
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
