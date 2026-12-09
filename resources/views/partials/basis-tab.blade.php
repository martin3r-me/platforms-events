{{--
    Basis-Tab — ruhige, sektionierte Notion-Detailseite (nx-Design-System),
    verdichtet auf die Modul-Umgebung. Loest das fruehere Kanban-Board ab.
    Das EventBoard-Backend (Slots/Cards) bleibt bestehen, wird hier nicht gerendert.

    View-Daten (aus Detail::render, wie zuvor board-panel-card):
      $event, $days, $teamUsers, $settings, $orderNumber, $locations,
      $notesByType, $crmSlots, $crmContactSlots, $crmCompanyAvailable, $crmContactAvailable
--}}
@php
    // Feldgeometrie wie x-nx-input-* size="sm" in PausePlus - die Felder im
    // Basis-Tab sind normale Formularfelder, keine dichten Tabellenzellen.
    $nxIn = 'w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-sm text-[color:var(--nx-text)] transition-colors focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)] focus:border-[color:var(--nx-accent)]';
    $nxInMn = $nxIn . ' font-mono';
@endphp

<div class="mx-auto max-w-6xl pb-10">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-6 gap-y-5 items-start">

        {{-- ==================== LINKE SPALTE ==================== --}}
        <div class="space-y-5 min-w-0">

            {{-- Eckdaten --}}
            <x-nx-section icon="heroicon-o-identification" title="Eckdaten">
                <x-nx-card flush class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-sparkles" label="Veranstaltung">
                        <input wire:model.blur="event.name" type="text" placeholder="Name der Veranstaltung"
                               class="{{ $nxIn }} font-medium">
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-rectangle-group" label="Anlassgruppe">
                        <input wire:model.blur="event.group" type="text" placeholder="z. B. Messe" class="{{ $nxIn }}">
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-tag" label="Anlass">
                        <input wire:model.blur="event.event_type" type="text" list="event-type-options"
                               placeholder="{{ !empty($settings['event_types']) ? 'Freitext oder Auswahl…' : '' }}"
                               class="{{ $nxIn }}">
                        @if(!empty($settings['event_types']))
                            <datalist id="event-type-options">
                                @foreach($settings['event_types'] as $t)<option value="{{ $t }}">@endforeach
                            </datalist>
                        @endif
                    </x-nx-property-row>
                </x-nx-card>
            </x-nx-section>

            {{-- Beteiligte --}}
            <x-nx-section icon="heroicon-o-users" title="Beteiligte">
                <x-nx-card flush class="p-2 space-y-3">
                    {{-- Veranstalter --}}
                    <div class="space-y-0.5">
                        <p class="px-1.5 text-[0.7rem] font-semibold text-[color:var(--nx-muted)]">Veranstalter</p>
                        <x-nx-property-row icon="heroicon-o-building-office-2" label="Unternehmen">
                            @php $s = ($crmSlots ?? [])['organizer'] ?? []; @endphp
                            @include('events::partials.crm-company-picker', [
                                'slot' => 'organizer', 'available' => $crmCompanyAvailable ?? false,
                                'options' => $s['options'] ?? [], 'label' => ($s['label'] ?? null) ?: $event->customer,
                                'url' => $s['url'] ?? null, 'currentId' => $s['currentId'] ?? null,
                                'fallbackField' => 'customer', 'placeholder' => '— CRM-Firma wählen —',
                            ])
                        </x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-user" label="Ansprechpartner">
                            @php $c = ($crmContactSlots ?? [])['organizer'] ?? []; @endphp
                            <div wire:key="crm-contact-organizer-{{ md5(json_encode($c['contacts'] ?? [])) }}">
                                @include('events::partials.crm-contact-picker', [
                                    'slot' => 'organizer', 'available' => $crmContactAvailable ?? false,
                                    'contacts' => $c['contacts'] ?? [], 'currentId' => $c['currentId'] ?? null,
                                    'currentLabel' => $c['currentLabel'] ?? $event->organizer_contact,
                                    'currentUrl' => $c['currentUrl'] ?? null, 'hasCompany' => $c['hasCompany'] ?? false,
                                    'fallbackField' => 'organizer_contact', 'placeholder' => '— Kontakt wählen —',
                                ])
                            </div>
                        </x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-user" label="Asp. vor Ort">
                            @php $c = ($crmContactSlots ?? [])['organizer_onsite'] ?? []; @endphp
                            <div wire:key="crm-contact-organizer-onsite-{{ md5(json_encode($c['contacts'] ?? [])) }}">
                                @include('events::partials.crm-contact-picker', [
                                    'slot' => 'organizer_onsite', 'available' => $crmContactAvailable ?? false,
                                    'contacts' => $c['contacts'] ?? [], 'currentId' => $c['currentId'] ?? null,
                                    'currentLabel' => $c['currentLabel'] ?? $event->organizer_contact_onsite,
                                    'currentUrl' => $c['currentUrl'] ?? null, 'hasCompany' => $c['hasCompany'] ?? false,
                                    'fallbackField' => 'organizer_contact_onsite', 'placeholder' => '— Kontakt wählen —',
                                ])
                            </div>
                        </x-nx-property-row>
                    </div>

                    {{-- Besteller --}}
                    <div class="space-y-0.5 border-t border-[color:var(--nx-line)] pt-2.5">
                        <p class="px-1.5 text-[0.7rem] font-semibold text-[color:var(--nx-muted)]">Besteller</p>
                        <x-nx-property-row icon="heroicon-o-building-office-2" label="Unternehmen">
                            @php $s = ($crmSlots ?? [])['orderer'] ?? []; @endphp
                            @include('events::partials.crm-company-picker', [
                                'slot' => 'orderer', 'available' => $crmCompanyAvailable ?? false,
                                'options' => $s['options'] ?? [], 'label' => ($s['label'] ?? null) ?: $event->orderer_company,
                                'url' => $s['url'] ?? null, 'currentId' => $s['currentId'] ?? null,
                                'fallbackField' => 'orderer_company', 'placeholder' => '— CRM-Firma wählen —',
                            ])
                        </x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-user" label="Ansprechpartner">
                            @php $c = ($crmContactSlots ?? [])['orderer'] ?? []; @endphp
                            <div wire:key="crm-contact-orderer-{{ md5(json_encode($c['contacts'] ?? [])) }}">
                                @include('events::partials.crm-contact-picker', [
                                    'slot' => 'orderer', 'available' => $crmContactAvailable ?? false,
                                    'contacts' => $c['contacts'] ?? [], 'currentId' => $c['currentId'] ?? null,
                                    'currentLabel' => $c['currentLabel'] ?? $event->orderer_contact,
                                    'currentUrl' => $c['currentUrl'] ?? null, 'hasCompany' => $c['hasCompany'] ?? false,
                                    'fallbackField' => 'orderer_contact', 'placeholder' => '— Kontakt wählen —',
                                ])
                            </div>
                        </x-nx-property-row>
                    </div>

                    {{-- Rechnung --}}
                    <div class="space-y-0.5 border-t border-[color:var(--nx-line)] pt-2.5">
                        <p class="px-1.5 text-[0.7rem] font-semibold text-[color:var(--nx-muted)]">Rechnung</p>
                        <x-nx-property-row icon="heroicon-o-building-office-2" label="Rechnung an">
                            @php $s = ($crmSlots ?? [])['invoice'] ?? []; @endphp
                            @include('events::partials.crm-company-picker', [
                                'slot' => 'invoice', 'available' => $crmCompanyAvailable ?? false,
                                'options' => $s['options'] ?? [], 'label' => ($s['label'] ?? null) ?: $event->invoice_to,
                                'url' => $s['url'] ?? null, 'currentId' => $s['currentId'] ?? null,
                                'fallbackField' => 'invoice_to', 'placeholder' => '— CRM-Firma wählen —',
                            ])
                        </x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-user" label="Ansprechpartner">
                            @php $c = ($crmContactSlots ?? [])['invoice'] ?? []; @endphp
                            <div wire:key="crm-contact-invoice-{{ md5(json_encode($c['contacts'] ?? [])) }}">
                                @include('events::partials.crm-contact-picker', [
                                    'slot' => 'invoice', 'available' => $crmContactAvailable ?? false,
                                    'contacts' => $c['contacts'] ?? [], 'currentId' => $c['currentId'] ?? null,
                                    'currentLabel' => $c['currentLabel'] ?? $event->invoice_contact,
                                    'currentUrl' => $c['currentUrl'] ?? null, 'hasCompany' => $c['hasCompany'] ?? false,
                                    'fallbackField' => 'invoice_contact', 'placeholder' => '— Kontakt wählen —',
                                ])
                            </div>
                        </x-nx-property-row>
                        <x-nx-property-row icon="heroicon-o-calendar-days" label="Rechnungsdatum">
                            <select wire:model.live="event.invoice_date_type" class="{{ $nxIn }}">
                                <option value="">— wählen —</option>
                                @foreach($days as $d)
                                    <option value="{{ $d->datum?->format('Y-m-d') }}">{{ $d->datum?->format('d.m.Y') }}@if($d->day_of_week) ({{ $d->day_of_week }})@endif</option>
                                @endforeach
                            </select>
                        </x-nx-property-row>
                    </div>
                </x-nx-card>
            </x-nx-section>

            {{-- Zuständigkeit --}}
            <x-nx-section icon="heroicon-o-user-circle" title="Zuständigkeit">
                <x-nx-card flush class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-user" label="Verantwortlich">
                        @include('events::partials.user-picker', [
                            'field' => 'event.responsible', 'users' => $teamUsers,
                            'current' => $event->responsible, 'placeholder' => '— Teammitglied wählen —',
                        ])
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-map-pin" label="Vor Ort">
                        @include('events::partials.user-picker', [
                            'field' => 'event.responsible_onsite', 'users' => $teamUsers,
                            'current' => $event->responsible_onsite, 'placeholder' => '— Teammitglied wählen —',
                        ])
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-banknotes" label="Kostenstelle">
                        @if(!empty($settings['cost_centers']))
                            <select wire:model.blur="event.cost_center" class="{{ $nxInMn }}">
                                <option value="">— wählen —</option>
                                @foreach($settings['cost_centers'] as $cc)<option value="{{ $cc }}">{{ $cc }}</option>@endforeach
                            </select>
                        @else
                            <input wire:model.blur="event.cost_center" type="text" class="{{ $nxInMn }}">
                        @endif
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-hashtag" label="Kostenträger">
                        <input wire:model.blur="event.cost_carrier" type="text" placeholder="{{ $event->event_number }}" class="{{ $nxInMn }}">
                    </x-nx-property-row>
                    @if(!empty($orderNumber))
                        <x-nx-property-row icon="heroicon-o-identification" label="Ordernummer">
                            <div class="flex items-center gap-1.5" x-data="{ copied: false }">
                                <span class="flex-1 font-mono text-xs font-medium text-[color:var(--nx-text)] truncate">{{ $orderNumber }}</span>
                                <button type="button"
                                        @click="navigator.clipboard.writeText(@js($orderNumber)).then(() => { copied = true; setTimeout(() => copied = false, 1500); })"
                                        :title="copied ? 'Kopiert!' : 'In Zwischenablage kopieren'"
                                        class="p-0.5 text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] transition">
                                    <template x-if="!copied">@svg('heroicon-o-clipboard', 'w-3.5 h-3.5')</template>
                                    <template x-if="copied">@svg('heroicon-o-check', 'w-3.5 h-3.5 text-[color:var(--nx-success)]')</template>
                                </button>
                            </div>
                        </x-nx-property-row>
                    @endif
                </x-nx-card>
            </x-nx-section>

            {{-- Lieferung --}}
            <x-nx-section icon="heroicon-o-truck" title="Lieferung an">
                <x-nx-card flush class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-building-storefront" label="Eigene Location">
                        @include('events::partials.location-picker', [
                            'model' => 'event.delivery_location_id', 'locations' => $locations,
                            'current' => $event->delivery_location_id, 'placeholder' => '— Location wählen —',
                        ])
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-building-office-2" label="Externe Adr. (CRM)">
                        @php $sa = ($crmSlots ?? [])['delivery_address'] ?? []; @endphp
                        @include('events::partials.crm-company-picker', [
                            'slot' => 'delivery_address', 'available' => $crmCompanyAvailable ?? false,
                            'options' => $sa['options'] ?? [], 'label' => ($sa['label'] ?? null) ?: $event->delivery_address,
                            'url' => $sa['url'] ?? null, 'currentId' => $sa['currentId'] ?? null,
                            'fallbackField' => 'delivery_address', 'placeholder' => '— CRM-Firma wählen —',
                        ])
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-chat-bubble-bottom-center-text" label="Bemerkung">
                        <input wire:model.blur="event.delivery_note" type="text"
                               placeholder="z. B. Haupteingang, Anlieferung über Hof…" class="{{ $nxIn }}">
                    </x-nx-property-row>
                </x-nx-card>
            </x-nx-section>

        </div>

        {{-- ==================== RECHTE SPALTE ==================== --}}
        <div class="space-y-5 min-w-0">

            {{-- Termine --}}
            <x-nx-section icon="heroicon-o-calendar-days" title="Termine" :hint="$days->count()">
                <x-slot name="action">
                    <x-nx-button variant="secondary" size="sm" type="button" wire:click="openDayCreate">+ Tag</x-nx-button>
                </x-slot>
                @if($days->isEmpty())
                    <x-nx-empty icon="heroicon-o-calendar">Noch keine Termine angelegt.</x-nx-empty>
                @else
                    @php
                        $typeBadge = fn ($dt) => match($dt) {
                            'Veranstaltungstag' => ['info', 'VA'],
                            'Aufbautag'         => ['warning', 'AUF'],
                            'Abbautag'          => ['neutral', 'AB'],
                            'Rüsttag'           => ['accent', 'RÜST'],
                            default             => ['neutral', $dt],
                        };
                        $statusVariant = fn ($st) => match($st) {
                            'Vertrag', 'Definitiv' => 'success',
                            'Option'               => 'warning',
                            'Storno'               => 'danger',
                            default                => 'neutral',
                        };
                    @endphp
                    <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($days as $day)
                            @php [$typeVar, $typeTxt] = $typeBadge($day->day_type ?: 'Veranstaltungstag'); @endphp
                            <div wire:click="openDayEdit('{{ $day->uuid }}')"
                                 class="group flex items-start gap-2.5 px-2.5 py-2 cursor-pointer transition-colors hover:bg-[color:var(--nx-hover)]">
                                <div class="flex flex-col items-center rounded-[6px] bg-[color:var(--nx-bg)] px-1.5 py-0.5 min-w-[36px] border-l-2" style="border-color: {{ $day->color }}">
                                    <span class="text-[0.5rem] font-bold uppercase text-[color:var(--nx-faint)] leading-none">{{ $day->day_of_week ?: '—' }}</span>
                                    <span class="text-xs font-bold text-[color:var(--nx-text)] leading-tight">{{ $day->datum?->format('d.m') ?: '—' }}</span>
                                </div>
                                <div class="flex-1 min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <x-nx-badge variant="{{ $typeVar }}">{{ $typeTxt }}</x-nx-badge>
                                        @if($day->day_status)<x-nx-badge variant="{{ $statusVariant($day->day_status) }}">{{ $day->day_status }}</x-nx-badge>@endif
                                        <button x-on:click.stop="await $confirm(`Tag löschen?`) && $wire.deleteDay('{{ $day->uuid }}')"
                                                class="ml-auto opacity-0 group-hover:opacity-100 text-[color:var(--nx-faint)] hover:text-[color:var(--nx-danger)] p-0.5 transition">
                                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                        </button>
                                    </div>
                                    @if($day->start_time || $day->end_time)
                                        <div class="flex items-center gap-1 text-[0.65rem] font-mono text-[color:var(--nx-muted)]">
                                            @svg('heroicon-o-clock', 'w-3 h-3')
                                            {{ $day->start_time ?: '00:00' }}–{{ $day->end_time ?: '00:00' }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </x-nx-card>
                @endif
            </x-nx-section>

            {{-- Eingang --}}
            <x-nx-section icon="heroicon-o-inbox-arrow-down" title="Eingang">
                <x-nx-card flush class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-calendar" label="Eingangsdatum">
                        <div class="flex items-center gap-2">
                            <input wire:model.live="event.inquiry_date" type="date" class="{{ $nxInMn }} flex-1">
                            <div class="w-20 shrink-0">
                                @include('events::partials.time-input', ['model' => 'event.inquiry_time', 'placeholder' => '10:00', 'class' => $nxInMn.' text-center'])
                            </div>
                        </div>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-arrow-right-circle" label="Bestellt über">
                        @php
                            $currentVia = match (mb_strtolower(trim((string) ($event->orderer_via ?? '')))) {
                                'mail', 'e-mail', 'email', 'mails', 'mailing' => 'Mail',
                                'telefon', 'tel', 'tel.', 'phone', 'anruf', 'fon' => 'Telefon',
                                'web', 'website', 'webseite', 'homepage', 'online', 'formular', 'kontaktformular', 'web-formular' => 'Web',
                                default => null,
                            };
                        @endphp
                        <div class="flex gap-0.5 bg-[color:var(--nx-bg)] rounded-md p-0.5 w-fit">
                            @foreach(['Mail' => 'heroicon-o-envelope', 'Telefon' => 'heroicon-o-phone', 'Web' => 'heroicon-o-computer-desktop'] as $via => $icon)
                                <button type="button" wire:click="$set('event.orderer_via', '{{ $via }}')" title="{{ $via }}"
                                        class="p-1 rounded transition {{ $currentVia === $via ? 'bg-[color:var(--nx-surface)] shadow-sm text-[color:var(--nx-info)]' : 'text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)]' }}">
                                    @svg($icon, 'w-3 h-3')
                                </button>
                            @endforeach
                        </div>
                    </x-nx-property-row>
                    @php $pct = (int) preg_replace('/[^0-9]/', '', (string) ($event->potential ?? '')); @endphp
                    <div class="px-1.5 py-1" x-data="{
                            pct: {{ $pct }},
                            bg()   { return this.pct >= 70 ? 'rgba(47,158,68,.12)' : this.pct >= 50 ? 'rgba(232,89,12,.12)' : this.pct >= 30 ? 'rgba(232,89,12,.12)' : this.pct >= 10 ? 'rgba(224,49,49,.12)' : 'var(--nx-bg)'; },
                            fill() { return this.pct >= 90 ? 'var(--nx-success)' : this.pct >= 70 ? 'var(--nx-success)' : this.pct >= 50 ? 'var(--nx-warning)' : this.pct >= 30 ? 'var(--nx-tone-amber)' : this.pct >= 10 ? 'var(--nx-danger)' : 'var(--nx-line-strong)'; },
                            txt()  { return this.pct >= 90 ? 'var(--nx-success)' : this.pct >= 70 ? 'var(--nx-success)' : this.pct >= 50 ? 'var(--nx-warning)' : this.pct >= 30 ? 'var(--nx-tone-amber)' : this.pct >= 10 ? 'var(--nx-danger)' : 'var(--nx-faint)'; }
                         }">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs text-[color:var(--nx-muted)] whitespace-nowrap">Potenzialanalyse</span>
                            <div class="flex-1 h-1.5 rounded-full overflow-hidden" :style="'background:' + bg()">
                                <div class="h-full rounded-full transition-all duration-300" :style="'width:' + pct + '%; background:' + fill()"></div>
                            </div>
                            <span class="text-xs font-bold font-mono min-w-[2.5rem] text-right" :style="'color:' + txt()" x-text="pct ? pct + '%' : '—'"></span>
                        </div>
                        @php
                            $potentialOptions = ['10% (unwahrscheinlich)','30% (unverbindliche Anfrage)','50% (Tendenz offen)','70% (deutliche Tendenz zur Buchung)','90% (ziemlich definitiv)'];
                            $currentPotential = (string) ($event->potential ?? '');
                            $isCustomPotential = $currentPotential !== '' && !in_array($currentPotential, $potentialOptions, true);
                        @endphp
                        <select wire:model.blur="event.potential" @change="pct = parseInt($event.target.value) || 0" class="{{ $nxIn }}">
                            <option value="">— bitte wählen —</option>
                            @if($isCustomPotential)<option value="{{ $currentPotential }}">{{ $currentPotential }} (extern gesetzt)</option>@endif
                            @foreach($potentialOptions as $opt)<option value="{{ $opt }}">{{ $opt }}</option>@endforeach
                        </select>
                    </div>
                </x-nx-card>
            </x-nx-section>

            {{-- Weiterleitung --}}
            <x-nx-section icon="heroicon-o-arrow-uturn-right" title="Weiterleitung">
                <x-nx-card flush class="p-2 space-y-2">
                    <label class="flex items-start gap-2 cursor-pointer select-none rounded-[6px] bg-[color:var(--nx-bg)] px-2.5 py-1.5">
                        <input wire:model.live="event.forwarded" type="checkbox" class="w-3.5 h-3.5 mt-0.5 accent-[color:var(--nx-accent)] cursor-pointer shrink-0">
                        <span class="text-xs font-medium text-[color:var(--nx-text)]">Bearbeitung nach Weiterleitung</span>
                    </label>
                    <x-nx-property-row icon="heroicon-o-calendar" label="Eingangsdatum">
                        <div class="flex items-center gap-2">
                            <input wire:model.live="event.forwarding_date" type="date" class="{{ $nxInMn }} flex-1">
                            <div class="w-20 shrink-0">
                                @include('events::partials.time-input', ['model' => 'event.forwarding_time', 'placeholder' => '14:30', 'class' => $nxInMn.' text-center'])
                            </div>
                        </div>
                    </x-nx-property-row>
                </x-nx-card>
            </x-nx-section>

            {{-- Follow-Up --}}
            @php
                $followDate = $event->follow_up_date;
                $followStatus = null;
                if ($followDate) {
                    $diff = (int) \Carbon\Carbon::today()->diffInDays($followDate, false);
                    if ($diff < 0)       { $followStatus = ['label' => abs($diff) . ' Tage überfällig', 'variant' => 'danger']; }
                    elseif ($diff === 0) { $followStatus = ['label' => 'heute',                          'variant' => 'warning']; }
                    elseif ($diff <= 14) { $followStatus = ['label' => 'in ' . $diff . ' Tagen',         'variant' => 'info']; }
                    else                 { $followStatus = ['label' => 'in ' . $diff . ' Tagen',         'variant' => 'success']; }
                }
            @endphp
            <x-nx-section icon="heroicon-o-flag" title="Follow-Up">
                @if($followStatus)
                    <x-slot name="action"><x-nx-badge variant="{{ $followStatus['variant'] }}" dot>{{ $followStatus['label'] }}</x-nx-badge></x-slot>
                @endif
                <x-nx-card flush class="p-2 space-y-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <input wire:model.live="event.follow_up_date" type="date" class="{{ $nxInMn }} flex-1">
                            @if($event->follow_up_date)
                                <button type="button" wire:click="$set('event.follow_up_date', null)" title="Termin entfernen"
                                        class="p-1 text-[color:var(--nx-faint)] hover:text-[color:var(--nx-danger)] transition">
                                    @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 mt-1 flex-wrap">
                            @foreach(['heute' => now()->toDateString(), '+1W' => now()->addDays(7)->toDateString(), '+2W' => now()->addDays(14)->toDateString(), '+1M' => now()->addMonth()->toDateString()] as $lbl => $date)
                                <button type="button" wire:click="$set('event.follow_up_date', '{{ $date }}')"
                                        class="text-[0.65rem] px-1.5 py-0.5 rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] transition">{{ $lbl }}</button>
                            @endforeach
                        </div>
                    </div>
                    <textarea wire:model.blur="event.follow_up_note" rows="3" placeholder="Was ist offen?" class="{{ $nxIn }}"></textarea>
                </x-nx-card>
            </x-nx-section>

            {{-- Absprachen & Texte --}}
            <x-nx-section icon="heroicon-o-chat-bubble-left-right" title="Erste Absprache"
                          :hint="($notesByType ?? collect())->get('absprache', collect())->count()">
                @include('events::partials.note-stream', ['type' => 'absprache', 'notes' => ($notesByType ?? collect())->get('absprache', collect())])
            </x-nx-section>

            <x-nx-section icon="heroicon-o-document-text" title="Liefertext"
                          :hint="($notesByType ?? collect())->get('liefertext', collect())->count()">
                @include('events::partials.note-stream', ['type' => 'liefertext', 'notes' => ($notesByType ?? collect())->get('liefertext', collect())])
            </x-nx-section>

            <x-nx-section icon="heroicon-o-hand-raised" title="Vereinbarung"
                          :hint="($notesByType ?? collect())->get('vereinbarung', collect())->count()">
                @include('events::partials.note-stream', ['type' => 'vereinbarung', 'notes' => ($notesByType ?? collect())->get('vereinbarung', collect())])
            </x-nx-section>

        </div>
    </div>
</div>
