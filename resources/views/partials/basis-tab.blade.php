{{--
    Basis-Tab — die Stammdaten der Veranstaltung als Kacheln untereinander
    (nx-Design-System). Loest das fruehere Kanban-Board ab.
    Das EventBoard-Backend (Slots/Cards) bleibt bestehen, wird hier nicht gerendert.

    View-Daten (aus Detail::render, wie zuvor board-panel-card):
      $event, $days, $teamUsers, $settings, $orderNumber, $locations,
      $notesByType, $crmSlots, $crmContactSlots, $crmCompanyAvailable, $crmContactAvailable
--}}
@php
    // Feldgeometrie wie x-nx-input-* size="sm" in PausePlus - die Felder im
    // Basis-Tab sind normale Formularfelder, keine dichten Tabellenzellen.
    $nxIn = 'w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-xs text-[color:var(--nx-text)] transition-colors focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)] focus:border-[color:var(--nx-accent)]';
    $nxInMn = $nxIn . ' font-mono';
@endphp

{{-- Alle Abschnitte untereinander, jeder als Kachel (x-events::kachel) wie in
     den anderen Tabs. Reihenfolge: was, wer, wohin - dann der Vorgang
     (Eingang, Follow-Up) und zuletzt die Texte. Vorher standen die Abschnitte
     in zwei Spalten nebeneinander.

     Die Termine haben einen eigenen Tab (partials/tage-tab). Der Abschnitt
     "Weiterleitung" ist aus der Oberflaeche genommen (10.12.2026); die Felder
     forwarded / forwarding_date / forwarding_time bleiben am Event. --}}
<div class="space-y-4 max-w-[960px] pb-10">

    {{-- Eckdaten --}}
    <x-events::kachel title="Eckdaten" subtitle="Name und Anlass der Veranstaltung">
        <div class="p-2 space-y-0.5">
            <x-nx-property-row icon="heroicon-o-sparkles" label="Veranstaltung">
                <input wire:model.blur="event.name" type="text" placeholder="Name der Veranstaltung"
                       class="{{ $nxIn }} font-medium">
            </x-nx-property-row>
            <x-nx-property-row icon="heroicon-o-rectangle-group" label="Anlassgruppe">
                <input wire:model.blur="event.group" type="text" placeholder="z. B. Messe" class="{{ $nxIn }}">
            </x-nx-property-row>
            <x-nx-property-row icon="heroicon-o-tag" label="Anlass">
                {{-- Dieselbe Auswahl wie ueberall im Modul statt eines Textfelds mit
                     Browser-Liste. Ein eigener Anlass laesst sich weiter eintragen:
                     ins Suchfeld tippen und uebernehmen. --}}
                @if(!empty($settings['event_types']))
                    @include('events::partials.auswahl', [
                        'model'    => 'event.event_type',
                        'label'    => '— Anlass wählen —',
                        'options'  => $settings['event_types'],
                        'aktiv'    => (string) ($event->event_type ?? ''),
                        'freitext' => true,
                        'voll'     => true,
                        'klein'    => true,
                        'breite'   => 'w-72',
                    ])
                @else
                    <input wire:model.blur="event.event_type" type="text" class="{{ $nxIn }}">
                @endif
            </x-nx-property-row>
        </div>
    </x-events::kachel>

    {{-- Beteiligte --}}
    <x-events::kachel title="Beteiligte" subtitle="Veranstalter und Besteller">
        <div class="p-2 space-y-3">
            {{-- Veranstalter --}}
            <div class="space-y-0.5">
                <p class="px-1.5 text-sm font-semibold text-[color:var(--nx-muted)]">Veranstalter</p>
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
                            'companyUrl' => $c['companyUrl'] ?? null,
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
                            'companyUrl' => $c['companyUrl'] ?? null,
                            'fallbackField' => 'organizer_contact_onsite', 'placeholder' => '— Kontakt wählen —',
                        ])
                    </div>
                </x-nx-property-row>
            </div>

            {{-- Besteller --}}
            <div class="space-y-0.5 border-t border-[color:var(--nx-line)] pt-2.5">
                <p class="px-1.5 text-sm font-semibold text-[color:var(--nx-muted)]">Besteller</p>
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
                            'companyUrl' => $c['companyUrl'] ?? null,
                            'fallbackField' => 'orderer_contact', 'placeholder' => '— Kontakt wählen —',
                        ])
                    </div>
                </x-nx-property-row>
            </div>

        </div>
    </x-events::kachel>

    {{-- Zuständigkeit --}}
    <x-events::kachel title="Zuständigkeit" subtitle="Verantwortliche, Kostenstelle und Kostenträger">
        <div class="p-2 space-y-0.5">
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
                    @include('events::partials.auswahl', [
                        'model'   => 'event.cost_center',
                        'label'   => '— Kostenstelle wählen —',
                        'options' => $settings['cost_centers'],
                        'aktiv'   => (string) ($event->cost_center ?? ''),
                        'suchbar' => count($settings['cost_centers']) >= 8,
                        'voll'    => true,
                        'klein'   => true,
                        'breite'  => 'w-72',
                    ])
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
        </div>
    </x-events::kachel>

    {{-- Lieferung --}}
    <x-events::kachel title="Lieferung an" subtitle="Eigene Location oder externe Adresse">
        <div class="p-2 space-y-0.5">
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
        </div>
    </x-events::kachel>

    {{-- Eingang --}}
    <x-events::kachel title="Eingang" subtitle="Wann und wie die Anfrage kam">
        <div class="p-2 space-y-0.5">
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
            {{-- wire:key mit dem Wert: nach einer Auswahl baut Livewire den Block neu
                 auf, sonst bliebe der Balken auf dem alten Prozentwert stehen. --}}
            <div class="px-1.5 py-1" wire:key="potenzial-{{ $pct }}" x-data="{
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
                @include('events::partials.auswahl', [
                    'model'   => 'event.potential',
                    'label'   => '— bitte wählen —',
                    'options' => array_merge(
                        $isCustomPotential ? [['value' => $currentPotential, 'label' => $currentPotential . ' (extern gesetzt)']] : [],
                        $potentialOptions
                    ),
                    'aktiv'   => $currentPotential,
                    'voll'    => true,
                    'klein'   => true,
                    'breite'  => 'w-80',
                ])
            </div>
        </div>
    </x-events::kachel>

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
    <x-events::kachel title="Follow-Up" subtitle="Nächster Kontakt und offene Punkte">
        @if($followStatus)
            <x-slot name="action"><x-nx-badge variant="{{ $followStatus['variant'] }}" dot>{{ $followStatus['label'] }}</x-nx-badge></x-slot>
        @endif
        <div class="p-2 space-y-2">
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
                                class="text-xs px-1.5 py-0.5 rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] hover:bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)] transition">{{ $lbl }}</button>
                    @endforeach
                </div>
            </div>
            <textarea wire:model.blur="event.follow_up_note" rows="3" placeholder="Was ist offen?" class="{{ $nxIn }}"></textarea>
        </div>
    </x-events::kachel>

    {{-- Absprachen & Texte --}}
    <x-events::kachel title="Erste Absprache" :subtitle="($notesByType ?? collect())->get('absprache', collect())->count() . (($notesByType ?? collect())->get('absprache', collect())->count() === 1 ? ' Eintrag' : ' Einträge')">
        @include('events::partials.note-stream', ['type' => 'absprache', 'notes' => ($notesByType ?? collect())->get('absprache', collect())])
    </x-events::kachel>

    <x-events::kachel title="Liefertext" :subtitle="($notesByType ?? collect())->get('liefertext', collect())->count() . (($notesByType ?? collect())->get('liefertext', collect())->count() === 1 ? ' Eintrag' : ' Einträge')">
        @include('events::partials.note-stream', ['type' => 'liefertext', 'notes' => ($notesByType ?? collect())->get('liefertext', collect())])
    </x-events::kachel>

    <x-events::kachel title="Vereinbarung" :subtitle="($notesByType ?? collect())->get('vereinbarung', collect())->count() . (($notesByType ?? collect())->get('vereinbarung', collect())->count() === 1 ? ' Eintrag' : ' Einträge')">
        @include('events::partials.note-stream', ['type' => 'vereinbarung', 'notes' => ($notesByType ?? collect())->get('vereinbarung', collect())])
    </x-events::kachel>

</div>
