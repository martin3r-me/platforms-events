<?php

namespace Platform\Events\Livewire;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Platform\Events\Models\Activity;
use Platform\Events\Models\Booking;
use Platform\Events\Models\Contract;
use Platform\Events\Models\MrFieldConfig;
use Platform\Events\Models\DocumentSignature;
use Platform\Events\Models\EmailLog;
use Platform\Events\Models\Event;
use Platform\Events\Models\EventBoardCard;
use Platform\Events\Models\EventBoardSlot;
use Platform\Events\Models\EventDay;
use Platform\Events\Models\EventNote;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\OrderItem;
use Platform\Events\Models\PickList;
use Platform\Events\Models\QuoteItem;
use Platform\Events\Models\ScheduleItem;
use Platform\Events\Services\ActivityLogger;
use Platform\Events\Services\MultiSelectHelper;
use Platform\Events\Services\OrderNumberBuilder;
use Platform\Events\Services\SettingsService;
use Platform\Locations\Models\Location;

class Detail extends Component
{
    public const STATUS_OPTIONS = ['Option', 'Definitiv', 'Vertrag', 'Abgeschlossen', 'Storno', 'Warteliste', 'Tendenz'];
    public const BOOKING_RANGS  = ['1. Option', '2. Option', '3. Option', 'Definitiv', 'Vertrag', 'Abgesagt'];
    public const NOTE_TYPES     = [
        'liefertext'   => 'Liefertext',
        'absprache'    => 'Absprache',
        'vereinbarung' => 'Vereinbarung',
        'intern'       => 'Interne Info',
    ];

    public const PANEL_KEYS = [
        'termine'       => 'Termine',
        'name'          => 'Event-Name',
        'veranstalter'  => 'Veranstalter',
        'besteller'     => 'Besteller',
        'rechnung'      => 'Rechnung',
        'zustaendigkeit'=> 'Zuständigkeit',
        'anlass'        => 'Anlass',
        'lieferung'     => 'Lieferung an',
        'follow_up'     => 'Follow-Up',
        'liefertext'    => 'Liefertext',
        'eingang'       => 'Eingang',
        'weiterleitung' => 'Weiterleitung',
        'absprache'     => 'Erste Absprache',
        'vereinbarung'  => 'Vereinbarung',
    ];

    public ?Event $event = null;

    #[Url(as: 'tab', history: true, except: 'basis')]
    public string $activeTab = 'basis';

    // Day-Modal
    public bool $showDayModal = false;
    public ?string $editingDayUuid = null;
    public array $dayForm = [];

    // Booking-Modal
    public bool $showBookingModal = false;
    public ?string $editingBookingUuid = null;
    public array $bookingForm = [];

    /** Verfuegbarkeits-Warnungen nach Booking-Aktionen (Banner im Termine-Tab). */
    public array $bookingWarnings = [];

    /** Live-Warnung im Booking-Modal, sobald Location + Datum gewaehlt sind. */
    public ?string $bookingModalWarning = null;

    // Inline-Edit: Bookings (Raeume) – Map UUID → Felder
    public array $inlineBookings = [];

    // Mehrfachauswahl fuer Bulk-Delete in der Raeume-Tabelle
    public array $selectedBookingUuids = [];
    public array $newBookingInline = [
        'datum'       => '', 'start_time' => '', 'end_time' => '',
        'pers'        => '', 'location_id' => null, 'raum' => '',
        'bestuhlung'  => '', 'optionsrang' => '1. Option', 'absprache' => '',
        'taeglich'    => false,
        // Nur zusammen mit 'taeglich': Zeiten und Personenzahl kommen dann
        // aus dem jeweiligen Tag im Basis-Tab statt aus dieser Zeile.
        'zeiten_je_tag' => false,
    ];

    // Schedule-Modal
    public bool $showScheduleModal = false;
    public ?string $editingScheduleUuid = null;
    public array $scheduleForm = [];

    // Inline-Edit: Ablaufplan – Map UUID → Felder
    public array $inlineSchedule = [];

    // Mehrfachauswahl fuer Bulk-Delete in der Ablauf-Tabelle
    public array $selectedScheduleUuids = [];
    public array $newScheduleInline = [
        'datum'        => '', 'start_time' => '', 'end_time' => '',
        'beschreibung' => '', 'raum' => '', 'bemerkung' => '',
    ];

    // Note-Modal
    public bool $showNoteModal = false;
    public ?string $editingNoteUuid = null;
    public array $noteForm = [];

    // Drilldown aus Sidebar: Initial-State für die Angebote-/Bestellungen-Child-Components.
    //
    // Alle in der Adresse, und zwar mit history: true. Sonst ersetzt Livewire
    // den Eintrag im Verlauf, und "Zurueck" im Browser verlaesst die
    // Veranstaltung, statt dorthin zurueckzugehen, wo man herkam - aus einem
    // Vorgang zurueck in die Kalkulation zum Beispiel. Nebenbei wird damit
    // jede Stelle im Detail verlinkbar.
    #[Url(as: 'angebot_vorgang', history: true)]
    public ?int $pendingQuoteItemId = null;

    #[Url(as: 'bestellung_vorgang', history: true)]
    public ?int $pendingOrderItemId = null;

    #[Url(as: 'angebot_tag', history: true)]
    public ?int $pendingQuoteDayId  = null;

    #[Url(as: 'bestellung_tag', history: true)]
    public ?int $pendingOrderDayId  = null;

    #[Url(as: 'angebot_ansicht', history: true)]
    public ?string $pendingQuoteView = null;

    #[Url(as: 'bestellung_ansicht', history: true)]
    public ?string $pendingOrderView = null;

    protected function resetPendingQuote(): void
    {
        $this->pendingQuoteItemId = null;
        $this->pendingQuoteDayId  = null;
        $this->pendingQuoteView   = null;
    }

    protected function resetPendingOrder(): void
    {
        $this->pendingOrderItemId = null;
        $this->pendingOrderDayId  = null;
        $this->pendingOrderView   = null;
    }

    public function openQuoteItem(int $itemId): void
    {
        $this->resetPendingQuote();
        $this->pendingQuoteItemId = $itemId;
        $this->activeTab = 'angebote';
    }

    public function openOrderItem(int $itemId): void
    {
        $this->resetPendingOrder();
        $this->pendingOrderItemId = $itemId;
        $this->activeTab = 'bestellungen';
    }

    /**
     * Die Rechnungsliste ist eine eigene Komponente; die Kacheln darueber
     * gehoeren zu dieser. Ohne dieses Signal blieben sie nach einer Zahlung
     * oder einem neuen Beleg auf dem alten Stand stehen.
     */
    #[On('rechnungen-geaendert')]
    public function rechnungenGeaendert(): void
    {
        // Leer mit Absicht: der Aufruf allein loest das Neuzeichnen aus.
    }

    public function openQuoteDay(int $dayId): void
    {
        $this->resetPendingQuote();
        $this->pendingQuoteDayId = $dayId;
        $this->activeTab = 'angebote';
    }

    public function openOrderDay(int $dayId): void
    {
        $this->resetPendingOrder();
        $this->pendingOrderDayId = $dayId;
        $this->activeTab = 'bestellungen';
    }

    /**
     * Angebote versenden: eigene Seite unter Angebote - die Angebots-Versionen
     * mit PDF, Kundenlink, Freigabe, Versand und easybill.
     */
    public function openQuoteVersand(): void
    {
        $this->resetPendingQuote();
        $this->pendingQuoteView = 'versand';
        $this->activeTab = 'angebote';
    }

    public function openQuoteArticles(): void
    {
        $this->resetPendingQuote();
        $this->pendingQuoteView = 'articles';
        $this->activeTab = 'angebote';
    }

    public function openOrderArticles(): void
    {
        $this->resetPendingOrder();
        $this->pendingOrderView = 'articles';
        $this->activeTab = 'bestellungen';
    }

    public function resetQuoteView(): void
    {
        $this->resetPendingQuote();
        $this->activeTab = 'angebote';
    }

    /**
     * Bestellscheine: eigene Seite unter Bestellungen - je Vorgang Empfaenger,
     * PDF und Versand. Mit $itemId ist dieser Vorgang gleich aufgeklappt.
     */
    public function openOrderVersand(?int $itemId = null): void
    {
        $this->resetPendingOrder();
        $this->pendingOrderView = 'versand';
        $this->pendingOrderItemId = $itemId;
        $this->activeTab = 'bestellungen';
    }

    public function resetOrderView(): void
    {
        $this->resetPendingOrder();
        $this->activeTab = 'bestellungen';
    }

    /**
     * CRM-Company-Picker: Slot → Event-Spalten (FK + Display-Cache).
     * organizer = Veranstalter, invoice = "Rechnung an", delivery = "Lieferung an".
     */
    public array $crmSearch = [
        'organizer' => '',
        'orderer'   => '',
        'invoice'   => '',
    ];

    protected const CRM_SLOTS = [
        'organizer'        => ['id' => 'crm_company_id',                   'label' => 'customer'],
        'orderer'          => ['id' => 'orderer_crm_company_id',           'label' => 'orderer_company'],
        'invoice'          => ['id' => 'invoice_crm_company_id',           'label' => 'invoice_to'],
        'delivery_address' => ['id' => 'delivery_address_crm_company_id',  'label' => 'delivery_address'],
    ];

    /**
     * Kontakt-Slots sind an einen Company-Slot gebunden. Die Kontakt-Liste wird
     * serverseitig anhand der jeweiligen crm_company_id gefiltert.
     */
    protected const CRM_CONTACT_SLOTS = [
        'organizer'        => ['company_slot' => 'organizer', 'id' => 'organizer_crm_contact_id',        'label' => 'organizer_contact'],
        'organizer_onsite' => ['company_slot' => 'organizer', 'id' => 'organizer_onsite_crm_contact_id', 'label' => 'organizer_contact_onsite'],
        'orderer'          => ['company_slot' => 'orderer',   'id' => 'orderer_crm_contact_id',          'label' => 'orderer_contact'],
        'invoice'          => ['company_slot' => 'invoice',   'id' => 'invoice_crm_contact_id',          'label' => 'invoice_contact'],
    ];

    public function pickCrmCompany(string $slot, ?int $companyId, ?string $label = null): void
    {
        if (!$this->event) return;
        $cfg = self::CRM_SLOTS[$slot] ?? null;
        if (!$cfg) return;

        $this->event->{$cfg['id']} = $companyId ?: null;
        if ($label !== null && $label !== '') {
            $this->event->{$cfg['label']} = $label;
        }

        // Wechselt die Firma, sind die bisherigen Kontakt-Bindungen nicht mehr gueltig.
        // Neben der ID auch den Text-Fallback leeren, damit das Feld nicht den
        // alten Kontakt-Namen weiter anzeigt.
        foreach (self::CRM_CONTACT_SLOTS as $contactSlot => $contactCfg) {
            if ($contactCfg['company_slot'] === $slot) {
                $this->event->{$contactCfg['id']} = null;
                $this->event->{$contactCfg['label']} = null;
            }
        }

        $this->event->save();
        $this->rechnungsanschriftMelden($slot);
        $this->crmSearch[$slot] = '';
    }

    public function clearCrmCompany(string $slot): void
    {
        $this->pickCrmCompany($slot, null);
    }

    public function pickCrmContact(string $slot, ?int $contactId, ?string $label = null): void
    {
        if (!$this->event) return;
        $cfg = self::CRM_CONTACT_SLOTS[$slot] ?? null;
        if (!$cfg) return;

        $this->event->{$cfg['id']} = $contactId ?: null;
        if ($label !== null && $label !== '') {
            $this->event->{$cfg['label']} = $label;
        }
        $this->event->save();
        $this->rechnungsanschriftMelden($slot);
    }

    /**
     * Veranstalter oder Besteller als Rechnungsempfaenger uebernehmen: Firma
     * und Ansprechpartner des Slots werden in "Rechnung an" kopiert, damit
     * dieselbe Firma nicht noch einmal gesucht werden muss.
     */
    public function rechnungsempfaengerUebernehmen(string $von): void
    {
        if (!$this->event || !in_array($von, ['organizer', 'orderer'], true)) return;

        $firma = self::CRM_SLOTS[$von];
        $kontakt = self::CRM_CONTACT_SLOTS[$von];
        $firmaId = $this->event->{$firma['id']} ?: null;
        $firmaName = trim((string) $this->event->{$firma['label']});
        if (!$firmaId && $firmaName === '') return;

        $this->event->invoice_crm_company_id = $firmaId;
        $this->event->invoice_to             = $firmaName !== '' ? $firmaName : null;
        $this->event->invoice_crm_contact_id = $this->event->{$kontakt['id']} ?: null;
        $this->event->invoice_contact        = trim((string) $this->event->{$kontakt['label']}) ?: null;
        $this->event->save();

        $this->rechnungsanschriftMelden('invoice');
    }

    /**
     * Rechnungsempfaenger oder -Ansprechpartner (oder der Kunde, auf den die
     * Rechnung zurueckfaellt) hat sich geaendert: die Rechnungsliste ist eine
     * eigene Komponente und erfaehrt es nur ueber dieses Signal.
     */
    protected function rechnungsanschriftMelden(string $slot): void
    {
        if (in_array($slot, ['invoice', 'organizer'], true)) {
            $this->dispatch('rechnungsanschrift-geaendert');
        }
    }

    public function clearCrmContact(string $slot): void
    {
        $this->pickCrmContact($slot, null);
    }

    protected function rules(): array
    {
        return [
            'event.name'                     => 'required|string|max:255',
            'event.customer'                 => 'nullable|string|max:255',
            'event.crm_company_id'           => 'nullable|integer',
            'event.invoice_to'                    => 'nullable|string|max:255',
            'event.invoice_crm_company_id'        => 'nullable|integer',
            'event.invoice_contact'               => 'nullable|string|max:255',
            'event.invoice_crm_contact_id'        => 'nullable|integer',
            'event.delivery_address'              => 'nullable|string|max:255',
            'event.delivery_address_crm_company_id' => 'nullable|integer',
            'event.delivery_location_id'          => 'nullable|integer',
            'event.delivery_note'                 => 'nullable|string|max:255',
            'event.organizer_contact'             => 'nullable|string|max:255',
            'event.organizer_crm_contact_id'      => 'nullable|integer',
            'event.organizer_contact_onsite'      => 'nullable|string|max:255',
            'event.organizer_onsite_crm_contact_id' => 'nullable|integer',
            'event.group'                    => 'nullable|string|max:255',
            'event.location'                 => 'nullable|string|max:255',
            'event.start_date'               => 'nullable|date',
            'event.end_date'                 => 'nullable|date',
            'event.status'                   => 'nullable|string|max:64',
            'event.event_type'               => 'nullable|string|max:255',
            'event.organizer_contact'        => 'nullable|string|max:255',
            'event.organizer_contact_onsite' => 'nullable|string|max:255',
            'event.organizer_for_whom'       => 'nullable|string|max:255',
            'event.orderer_company'          => 'nullable|string|max:255',
            'event.orderer_crm_company_id'   => 'nullable|integer',
            'event.orderer_contact'          => 'nullable|string|max:255',
            'event.orderer_crm_contact_id'   => 'nullable|integer',
            'event.orderer_via'              => 'nullable|string|max:32',
            'event.invoice_to'               => 'nullable|string|max:255',
            'event.invoice_contact'          => 'nullable|string|max:255',
            'event.invoice_date_type'        => 'nullable|string|max:64',
            'event.responsible'              => 'nullable|string|max:255',
            'event.responsible_onsite'       => 'nullable|string|max:255',
            'event.cost_center'              => 'nullable|string|max:255',
            'event.cost_carrier'             => 'nullable|string|max:255',
            'event.sign_left'                => 'nullable|string|max:255',
            'event.sign_right'               => 'nullable|string|max:255',
            'event.follow_up_date'           => 'nullable|date',
            'event.follow_up_note'           => 'nullable|string',
            'event.inquiry_date'             => 'nullable|date',
            'event.inquiry_time'             => 'nullable|string|max:32',
            'event.potential'                => 'nullable|string|max:64',
            'event.forwarded'                => 'boolean',
            'event.forwarding_date'          => 'nullable|date',
            'event.forwarding_time'          => 'nullable|string|max:32',
        ];
    }

    public function mount(string $slug): void
    {
        $user = Auth::user();
        $team = $user->currentTeam;

        $event = Event::resolveFromSlug($slug, $team?->id);
        if (!$event) {
            abort(404);
        }

        // Kostentraeger mit Event-Nummer vorbelegen, falls leer (Altbestaende).
        if (empty($event->cost_carrier) && !empty($event->event_number)) {
            $event->cost_carrier = $event->event_number;
            $event->save();
        }

        $this->event = $event;
    }

    public function saveEvent(): void
    {
        $this->validate();
        $this->event->save();
        $this->dispatch('events:toast', message: 'Grunddaten gespeichert');
    }

    /**
     * Live-Save: bei jedem Wechsel eines event.*-Felds sofort persistieren
     * (analog zum Alt-System: @change saveEventData()). Validierungsfehler
     * werden still verschluckt – die UI wuerde sie sonst bei jedem blur anzeigen.
     */
    public function updated($property): void
    {
        if (str_starts_with($property, 'event.') && $this->event) {
            // Lieferadresse: Location und CRM-Firma schliessen sich gegenseitig aus.
            if ($property === 'event.delivery_location_id' && $this->event->delivery_location_id) {
                $this->event->delivery_address_crm_company_id = null;
                $this->event->delivery_address = null;
            } elseif ($property === 'event.delivery_address_crm_company_id' && $this->event->delivery_address_crm_company_id) {
                $this->event->delivery_location_id = null;
            }

            try {
                $this->event->save();
            } catch (\Throwable $e) {
                // ignore – eventuelle Validierungsprobleme werden erst beim
                // expliziten saveEvent() Button gemeldet.
            }
        }
    }

    /**
     * Schneller Inline-Notiz-Creator (Alt-System: add-input in Stream).
     */
    public function addInlineNote(string $type, string $text): void
    {
        $text = trim($text);
        if ($text === '' || !in_array($type, array_keys(self::NOTE_TYPES), true)) {
            return;
        }
        EventNote::create([
            'event_id'  => $this->event->id,
            'team_id'   => $this->event->team_id,
            'user_id'   => Auth::id(),
            'type'      => $type,
            'text'      => $text,
            'user_name' => Auth::user()?->name ?? 'Benutzer',
        ]);
    }

    public function setStatus(string $status): void
    {
        if (!in_array($status, self::STATUS_OPTIONS, true)) {
            return;
        }
        $this->event->status = $status;
        $this->event->save();
    }

    /**
     * Toggle "Highlight"-Markierung. Highlights sind besonders sehenswerte
     * Veranstaltungen, die das Team gerne dokumentiert (Foto, vor Ort sein).
     */
    public function toggleHighlight(): void
    {
        $this->event->is_highlight = !$this->event->is_highlight;
        $this->event->save();
    }

    public function duplicate(): void
    {
        $copy = \Platform\Events\Services\EventCloner::clone(
            $this->event,
            Auth::user(),
            [], // keine Overrides – UI-Default ("(Kopie)" + Status Option)
            // include defaults: days/bookings/schedule_items=true, notes=false
        );

        $this->redirectRoute('events.show', ['slug' => $copy->slug], navigate: true);
    }

    // ========== Projektstatus (frueher Management Report) ==========

    public function setMrField(string $key, string $value): void
    {
        // Felder mit Quelle ergeben sich aus dem Event und lassen sich nicht von Hand setzen.
        $id = (int) preg_replace('/\D/', '', $key);
        if ($id && MrFieldConfig::where('team_id', $this->event->team_id)->whereKey($id)->whereNotNull('source')->where('source', '!=', '')->exists()) {
            return;
        }

        $data = $this->event->mr_data ?? [];
        $data[$key] = $value;
        $this->event->mr_data = $data;
        $this->event->save();
    }

    public static function mrDefaults(): array
    {
        return [
            ['group' => 'Logistik & Personal', 'key' => 'logistik',              'label' => 'Logistik',              'options' => ['fehlende Eingabe', 'in Bearbeitung', 'OK', 'abgeschlossen', 'nicht benötigt']],
            ['group' => 'Logistik & Personal', 'key' => 'getraenkelogistik',     'label' => 'Getränkelogistik',      'options' => ['fehlende Eingabe', 'in Bearbeitung', 'OK', 'abgeschlossen', 'nicht benötigt']],
            ['group' => 'Logistik & Personal', 'key' => 'personaldienstleister', 'label' => 'Personaldienstleister', 'options' => ['fehlende Eingabe', 'in Bearbeitung', 'OK', 'abgeschlossen', 'nicht benötigt']],
            ['group' => 'Logistik & Personal', 'key' => 'kuechenpersonal',       'label' => 'Küchenpersonal',        'options' => ['fehlende Eingabe', 'Bedarf', 'kein Bedarf', 'OK', 'abgeschlossen']],
            ['group' => 'Produktion',          'key' => 'kuechenproduktion',     'label' => 'Küchenproduktion',      'options' => ['fehlende Eingabe', 'in Bearbeitung', 'OK', 'abgeschlossen', 'nicht benötigt']],
            ['group' => 'Produktion',          'key' => 'ort_kueche',            'label' => 'Ort Küchenproduktion',  'options' => ['fehlende Eingabe', 'in Klärung', 'bestätigt', 'nicht benötigt']],
            ['group' => 'Rechnungen',          'key' => 'aconto_location',       'label' => 'A-Conto (Location)',    'options' => ['noch nicht erstellt', 'erstellt', 'versandt', 'bezahlt', 'keine Rechnung']],
            ['group' => 'Rechnungen',          'key' => 'aconto_catering',       'label' => 'A-Conto (Catering)',    'options' => ['noch nicht erstellt', 'erstellt', 'versandt', 'bezahlt', 'keine Rechnung']],
            ['group' => 'Rechnungen',          'key' => 'abschlussrechnung',     'label' => 'Abschlussrechnung',     'options' => ['keine Rechnung', 'noch nicht erstellt', 'erstellt', 'versandt', 'bezahlt']],
            ['group' => 'Controlling',         'key' => 'ctrl_getraenke',        'label' => 'Getränke Lieferant',    'options' => ['fehlende Eingabe', 'ausstehend', 'OK', 'abgeschlossen', 'nicht benötigt']],
            ['group' => 'Controlling',         'key' => 'ablaufplan_kuelo',      'label' => 'Ablaufplan (KÜLO)',     'options' => ['unbekannt (PL)', 'fehlende Eingabe', 'vorhanden', 'in Bearbeitung', 'abgeschlossen']],
            ['group' => 'Controlling',         'key' => 'ctrl_verbrauch',        'label' => 'Getränkeverbrauch',     'options' => ['fehlende Eingabe', 'ausstehend', 'OK', 'abgeschlossen', 'nicht benötigt']],
        ];
    }

    // ========== Event-Tage ==========

    public function openDayCreate(): void
    {
        $this->dayForm = [
            'label'          => '',
            'day_type'       => 'Veranstaltungstag',
            'datum'          => $this->event->start_date?->format('Y-m-d') ?? '',
            'color'          => '#6b6fc4',
            'day_of_week'    => '',
            'start_time'            => '',
            'end_time'            => '',
            'pers_von'       => '',
            'pers_bis'       => '',
            'split_a'        => 50,
            'children_count' => null,
            'day_status'     => $this->event->status ?: 'Option',
        ];
        $this->editingDayUuid = null;
        $this->resetErrorBag();
        $this->showDayModal = true;
    }

    public function openDayEdit(string $uuid): void
    {
        $day = $this->event->days()->where('uuid', $uuid)->firstOrFail();
        $this->dayForm = [
            'label'          => $day->label,
            'day_type'       => $day->day_type ?: 'Veranstaltungstag',
            'datum'          => $day->datum?->format('Y-m-d') ?? '',
            'color'          => $day->color ?: '#6b6fc4',
            'day_of_week'    => $day->day_of_week ?? '',
            'start_time'            => $day->start_time ?? '',
            'end_time'            => $day->end_time ?? '',
            'pers_von'       => $day->pers_von ?? '',
            'pers_bis'       => $day->pers_bis ?? '',
            'split_a'        => $day->split_a ?? 50,
            'children_count' => $day->children_count,
            'day_status'     => $day->day_status ?: 'Option',
        ];
        $this->editingDayUuid = $uuid;
        $this->resetErrorBag();
        $this->showDayModal = true;
    }

    public function closeDayModal(): void
    {
        $this->showDayModal = false;
    }

    public function saveDay(): void
    {
        $this->validate([
            'dayForm.label'          => 'required|string|max:50',
            'dayForm.day_type'       => 'nullable|string|max:40',
            'dayForm.datum'          => 'required|date',
            'dayForm.day_status'     => 'nullable|string|max:64',
            'dayForm.split_a'        => 'nullable|integer|min:0|max:100',
            'dayForm.children_count' => 'nullable|integer|min:0|max:65535',
        ]);

        $payload = $this->dayForm;

        // Doppelte Datumseintraege pro Event vermeiden.
        $dupeQuery = $this->event->days()->whereDate('datum', $payload['datum']);
        if ($this->editingDayUuid) {
            $dupeQuery->where('uuid', '!=', $this->editingDayUuid);
        }
        if ($dupeQuery->exists()) {
            $this->addError('dayForm.datum', 'Fuer dieses Datum existiert bereits ein Termin.');
            return;
        }

        // Wochentag automatisch setzen
        try {
            $weekdays = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
            $payload['day_of_week'] = $weekdays[Carbon::parse($payload['datum'])->dayOfWeek];
        } catch (\Throwable $e) {
            // Datum ungültig – Wochentag leer lassen
        }

        if ($this->editingDayUuid) {
            $this->event->days()->where('uuid', $this->editingDayUuid)->update($payload);
        } else {
            $maxSort = (int) $this->event->days()->max('sort_order');
            EventDay::create(array_merge($payload, [
                'event_id'   => $this->event->id,
                'team_id'    => $this->event->team_id,
                'user_id'    => Auth::id(),
                'sort_order' => $maxSort + 1,
            ]));
        }

        $this->showDayModal = false;
    }

    public function deleteDay(string $uuid): void
    {
        $this->event->days()->where('uuid', $uuid)->delete();
    }

    // ========== Buchungen ==========

    /**
     * Verfuegbarkeits-Warnungen fuer eine Location an gegebenen Tagen —
     * eigene Buchungen dieses Events ausgeklammert. Nicht blockierend;
     * Logik zentral in Services\LocationAvailabilityWarnings (geteilt mit
     * den Booking-Tools).
     *
     * @param array<int, string|null> $dates  YYYY-MM-DD
     * @return array<int, string>
     */
    protected function availabilityWarnings(?int $locationId, array $dates, ?string $pers = null): array
    {
        return app(\Platform\Events\Services\LocationAvailabilityWarnings::class)
            ->for($locationId, $this->event?->id, $dates, $pers);
    }

    public function dismissBookingWarnings(): void
    {
        $this->bookingWarnings = [];
    }

    /**
     * Live-Warnung im Booking-Modal, sobald Location und Datum gewaehlt sind.
     */
    public function updatedBookingForm($value, $key): void
    {
        if (!in_array($key, ['location_id', 'datum'], true)) {
            return;
        }

        $locationId = !empty($this->bookingForm['location_id']) ? (int) $this->bookingForm['location_id'] : null;
        $datum = $this->bookingForm['datum'] ?? null;

        $this->bookingModalWarning = ($locationId && $datum)
            ? (implode(' ', $this->availabilityWarnings($locationId, [$datum])) ?: null)
            : null;
    }

    public function openBookingCreate(): void
    {
        $this->bookingForm = [
            'location_id' => null,
            'raum'        => '',
            'datum'       => $this->event->start_date?->format('Y-m-d') ?? '',
            'start_time'      => '',
            'end_time'        => '',
            'pers'         => '',
            'bestuhlung'   => '',
            'optionsrang'  => '1. Option',
            'option_until' => '',
            'absprache'    => '',
        ];
        $this->editingBookingUuid = null;
        $this->bookingModalWarning = null;
        $this->resetErrorBag();
        $this->showBookingModal = true;
    }

    public function openBookingEdit(string $uuid): void
    {
        $booking = $this->event->bookings()->where('uuid', $uuid)->firstOrFail();
        $this->bookingForm = [
            'location_id' => $booking->location_id,
            'raum'        => $booking->raum ?? '',
            'datum'       => $booking->datum ?? '',
            'start_time'      => $booking->start_time ?? '',
            'end_time'        => $booking->end_time ?? '',
            'pers'         => $booking->pers ?? '',
            'bestuhlung'   => $booking->bestuhlung ?? '',
            'optionsrang'  => $booking->optionsrang ?: '1. Option',
            'option_until' => $booking->option_until?->format('Y-m-d') ?? '',
            'absprache'    => $booking->absprache ?? '',
        ];
        $this->editingBookingUuid = $uuid;
        $this->bookingModalWarning = $booking->location_id && $booking->datum
            ? (implode(' ', $this->availabilityWarnings((int) $booking->location_id, [$booking->datum])) ?: null)
            : null;
        $this->resetErrorBag();
        $this->showBookingModal = true;
    }

    public function closeBookingModal(): void
    {
        $this->showBookingModal = false;
        $this->bookingModalWarning = null;
    }

    public function saveBooking(): void
    {
        $this->validate([
            'bookingForm.location_id' => 'nullable|integer|exists:locations_locations,id',
            'bookingForm.raum'        => 'nullable|string|max:255',
            'bookingForm.datum'       => 'nullable|string|max:32',
            'bookingForm.beginn'      => 'nullable|string|max:10',
            'bookingForm.ende'        => 'nullable|string|max:10',
            'bookingForm.optionsrang' => 'nullable|string|max:32',
            'bookingForm.option_until' => 'nullable|date',
        ]);

        if (empty($this->bookingForm['location_id']) && empty($this->bookingForm['raum'])) {
            $this->addError('bookingForm.location_id', 'Entweder Location oder Raum-Kürzel angeben.');
            return;
        }

        $payload = $this->bookingForm;
        $payload['location_id'] = $payload['location_id'] ?: null;
        $payload['option_until'] = $payload['option_until'] ?: null;

        if ($this->editingBookingUuid) {
            $this->event->bookings()->where('uuid', $this->editingBookingUuid)->update($payload);
            $label = self::bookingLabel($payload);
            ActivityLogger::log($this->event, 'booking', "Raumbuchung aktualisiert: {$label}");
        } else {
            $maxSort = (int) $this->event->bookings()->max('sort_order');
            $booking = Booking::create(array_merge($payload, [
                'event_id'   => $this->event->id,
                'team_id'    => $this->event->team_id,
                'user_id'    => Auth::id(),
                'sort_order' => $maxSort + 1,
            ]));
            $label = self::bookingLabel($payload);
            ActivityLogger::log($this->event, 'booking', "Raum gebucht: {$label}");
        }

        $this->bookingWarnings = $this->availabilityWarnings(
            $payload['location_id'] ? (int) $payload['location_id'] : null,
            [$payload['datum'] ?? null],
            $payload['pers'] ?? null,
        );

        $this->showBookingModal = false;
        $this->bookingModalWarning = null;
    }

    /**
     * Kurzbeschreibung einer Buchung fuer den Activity-Log.
     */
    protected static function bookingLabel(array $data): string
    {
        $parts = [];
        if (!empty($data['datum'])) {
            try {
                $parts[] = Carbon::parse($data['datum'])->format('d.m.Y');
            } catch (\Throwable $e) {
                $parts[] = (string) $data['datum'];
            }
        }
        $raum = trim((string) ($data['raum'] ?? ''));
        if ($raum === '' && !empty($data['location_id'])) {
            $loc = \Platform\Locations\Models\Location::find($data['location_id']);
            $raum = (string) ($loc?->kuerzel ?? $loc?->name ?? '');
        }
        if ($raum !== '') $parts[] = $raum;

        return $parts ? implode(' · ', $parts) : 'Eintrag';
    }

    public function deleteBooking(string $uuid): void
    {
        $booking = $this->event->bookings()->where('uuid', $uuid)->first();
        if ($booking) {
            $label = self::bookingLabel([
                'datum'       => $booking->datum,
                'raum'        => $booking->raum,
                'location_id' => $booking->location_id,
            ]);
            $booking->delete();
            ActivityLogger::log($this->event, 'booking', "Raumbuchung geloescht: {$label}");
        }
        $this->selectedBookingUuids = MultiSelectHelper::remove($this->selectedBookingUuids, [$uuid]);
    }

    public function toggleAllBookings(): void
    {
        $all = $this->event->bookings()->pluck('uuid')->map(fn ($u) => (string) $u)->all();
        $this->selectedBookingUuids = MultiSelectHelper::toggleAll($this->selectedBookingUuids, $all);
    }

    public function toggleBookingSelection(string $uuid): void
    {
        $this->selectedBookingUuids = MultiSelectHelper::toggleSingle($this->selectedBookingUuids, $uuid);
    }

    public function toggleBookingRange(int $from, int $to, bool $select): void
    {
        $uuids = $this->event->bookings()->orderBy('sort_order')->pluck('uuid')
            ->map(fn ($u) => (string) $u)->toArray();
        $this->selectedBookingUuids = MultiSelectHelper::toggleRange($this->selectedBookingUuids, $uuids, $from, $to, $select);
    }

    public function clearBookingSelection(): void
    {
        $this->selectedBookingUuids = [];
    }

    /**
     * Neue Sortierung aus Drag-&-Drop uebernehmen (Array von UUIDs in
     * gewuenschter Reihenfolge).
     */
    public function reorderBookings(array $uuids): void
    {
        foreach ($uuids as $index => $uuid) {
            $this->event->bookings()->where('uuid', $uuid)->update(['sort_order' => $index]);
        }
    }

    public function deleteSelectedBookings(): void
    {
        if (empty($this->selectedBookingUuids)) {
            return;
        }
        $count = count($this->selectedBookingUuids);
        $this->event->bookings()->whereIn('uuid', $this->selectedBookingUuids)->delete();
        ActivityLogger::log($this->event, 'booking', "{$count} Raumbuchung(en) geloescht");
        $this->selectedBookingUuids = [];
    }

    // ---------- Inline-Edit: Bookings ----------

    public function updatedInlineBookings($value, $key): void
    {
        // $key = "uuid.feldname"
        if (!str_contains($key, '.')) return;
        [$uuid, $field] = explode('.', $key, 2);

        $allowed = ['datum', 'start_time', 'end_time', 'pers', 'location_id', 'raum', 'bestuhlung', 'optionsrang', 'option_until', 'absprache'];
        if (!in_array($field, $allowed, true)) return;

        $this->event->bookings()->where('uuid', $uuid)->update([
            $field => $value === '' ? null : $value,
        ]);

        // Bei belegungsrelevanten Feldern direkt gegen Verfuegbarkeit pruefen.
        if (in_array($field, ['datum', 'location_id', 'optionsrang', 'pers'], true)) {
            $booking = $this->event->bookings()->where('uuid', $uuid)->first();
            $this->bookingWarnings = $booking && $booking->location_id
                ? $this->availabilityWarnings((int) $booking->location_id, [$booking->datum], $booking->pers)
                : [];
        }
    }

    /**
     * Wenn bei der neuen Raumbuchung ein Tag gewaehlt wird, Uhrzeit und
     * Personenzahl aus dem EventDay uebernehmen. Unabhaengig voneinander:
     * wenn nur Zeitraum gesetzt ist, wird der vorgeschlagen; wenn nur Pers
     * gesetzt ist, wird nur Pers vorgeschlagen.
     */
    public function updatedNewBookingInline($value, $key): void
    {
        if ($key !== 'datum') {
            return;
        }

        if (empty($value)) {
            $this->newBookingInline['start_time'] = '';
            $this->newBookingInline['end_time']   = '';
            $this->newBookingInline['pers']   = '';
            return;
        }

        // Frische Query – Relation koennte gecached sein und aktuelle Aenderungen
        // am Tag (von/bis/pers) nicht enthalten.
        $target = trim((string) $value);
        $day = $this->event->days()->whereDate('datum', $target)->first();

        if (!$day) {
            return;
        }

        // Leere von/bis als 00:00 behandeln (so wird es in der Sidebar angezeigt).
        $von  = trim((string) ($day->start_time  ?? '')) ?: '00:00';
        $bis  = trim((string) ($day->end_time  ?? '')) ?: '00:00';
        $pers = trim((string) ($day->pers_bis ?: $day->pers_von ?: ''));

        $this->newBookingInline['start_time'] = $von;
        $this->newBookingInline['end_time']   = $bis;
        $this->newBookingInline['pers']   = $pers;
    }

    public function addInlineBooking(): void
    {
        $data = $this->newBookingInline;
        $taeglich = !empty($data['taeglich']);

        if (empty($data['location_id']) && empty($data['raum'])) {
            return;
        }

        // Zwei Schalter, ein Weg: "taeglich" bestimmt, auf wie vielen Tagen
        // gebucht wird, "Zeiten je Tag" bestimmt, woher Beginn, Ende und
        // Personenzahl kommen - aus dieser Zeile oder aus dem jeweiligen Tag
        // im Basis-Tab. Frueher war der zweite Fall ein eigener Dialog.
        $jeTag = $taeglich && !empty($data['zeiten_je_tag']);

        // je Ziel: [datum, start, end, pers]
        $ziele = [];

        if ($taeglich) {
            foreach ($this->event->days()->orderBy('sort_order')->get() as $d) {
                $datum = $d->datum?->format('Y-m-d');
                if (!$datum) {
                    continue;
                }

                $ziele[] = $jeTag
                    ? [
                        'datum' => $datum,
                        'start' => $d->start_time ?: null,
                        'end'   => $d->end_time ?: null,
                        'pers'  => ($d->pers_bis ?: $d->pers_von) ? (string) ($d->pers_bis ?: $d->pers_von) : null,
                    ]
                    : [
                        'datum' => $datum,
                        'start' => $data['start_time'] ?: null,
                        'end'   => $data['end_time'] ?: null,
                        'pers'  => $data['pers'] ?: null,
                    ];
            }
        } else {
            // Fallback: kein Datum → ersten Event-Tag nehmen, sonst start_date
            $datum = $data['datum'] ?: null;
            if (!$datum) {
                $firstDay = $this->event->days()->orderBy('sort_order')->first();
                $datum = $firstDay?->datum?->format('Y-m-d')
                    ?? $this->event->start_date?->format('Y-m-d');
            }
            $ziele = [[
                'datum' => $datum,
                'start' => $data['start_time'] ?: null,
                'end'   => $data['end_time'] ?: null,
                'pers'  => $data['pers'] ?: null,
            ]];
        }

        $maxSort = (int) Booking::where('event_id', $this->event->id)->max('sort_order');

        foreach ($ziele as $ziel) {
            $maxSort++;
            Booking::create([
                'event_id'    => $this->event->id,
                'team_id'     => $this->event->team_id,
                'user_id'     => Auth::id(),
                'location_id' => !empty($data['location_id']) ? (int) $data['location_id'] : null,
                'raum'        => $data['raum'] ?: null,
                'datum'       => $ziel['datum'],
                'start_time'  => $ziel['start'],
                'end_time'    => $ziel['end'],
                'pers'        => $ziel['pers'],
                'bestuhlung'  => $data['bestuhlung'] ?: null,
                'optionsrang' => $data['optionsrang'] ?: '1. Option',
                'absprache'   => $data['absprache'] ?: null,
                'sort_order'  => $maxSort,
            ]);
        }

        $targetDates = array_column($ziele, 'datum');
        $count = count($ziele);
        $label = self::bookingLabel(['location_id' => $data['location_id'] ?? null, 'raum' => $data['raum'] ?? '']);
        ActivityLogger::log($this->event, 'booking', $count > 1
            ? "{$count} Raumbuchungen angelegt ({$label})"
            : "Raum gebucht: {$label}");

        $this->bookingWarnings = $this->availabilityWarnings(
            !empty($data['location_id']) ? (int) $data['location_id'] : null,
            $targetDates,
            $data['pers'] ?? null,
        );

        $this->newBookingInline = [
            'datum'       => '', 'start_time' => '', 'end_time' => '',
            'pers'        => '', 'location_id' => null, 'raum' => '',
            'bestuhlung'  => '', 'optionsrang' => '1. Option', 'absprache' => '',
            'taeglich'    => false, 'zeiten_je_tag' => false,
        ];
    }

    // ========== Ablaufplan ==========

    public function openScheduleCreate(): void
    {
        $this->scheduleForm = [
            'datum'        => $this->event->start_date?->format('Y-m-d') ?? '',
            'start_time'          => '',
            'end_time'          => '',
            'beschreibung' => '',
            'raum'         => '',
            'bemerkung'    => '',
            'linked'       => false,
        ];
        $this->editingScheduleUuid = null;
        $this->resetErrorBag();
        $this->showScheduleModal = true;
    }

    public function openScheduleEdit(string $uuid): void
    {
        $item = $this->event->scheduleItems()->where('uuid', $uuid)->firstOrFail();
        $this->scheduleForm = [
            'datum'        => $item->datum ?? '',
            'start_time'          => $item->start_time ?? '',
            'end_time'          => $item->end_time ?? '',
            'beschreibung' => $item->beschreibung,
            'raum'         => $item->raum ?? '',
            'bemerkung'    => $item->bemerkung ?? '',
            'linked'       => (bool) $item->linked,
        ];
        $this->editingScheduleUuid = $uuid;
        $this->resetErrorBag();
        $this->showScheduleModal = true;
    }

    public function closeScheduleModal(): void
    {
        $this->showScheduleModal = false;
    }

    public function saveSchedule(): void
    {
        $this->validate([
            'scheduleForm.beschreibung' => 'required|string|max:255',
            'scheduleForm.datum'        => 'nullable|string|max:32',
            'scheduleForm.von'          => 'nullable|string|max:10',
            'scheduleForm.bis'          => 'nullable|string|max:10',
        ]);

        $payload = $this->scheduleForm;

        $label = trim((string) ($payload['beschreibung'] ?? '')) ?: 'Eintrag';

        if ($this->editingScheduleUuid) {
            $this->event->scheduleItems()->where('uuid', $this->editingScheduleUuid)->update($payload);
            ActivityLogger::log($this->event, 'schedule', "Ablauf-Eintrag aktualisiert: {$label}");
        } else {
            $maxSort = (int) $this->event->scheduleItems()->max('sort_order');
            ScheduleItem::create(array_merge($payload, [
                'event_id'   => $this->event->id,
                'team_id'    => $this->event->team_id,
                'user_id'    => Auth::id(),
                'sort_order' => $maxSort + 1,
            ]));
            ActivityLogger::log($this->event, 'schedule', "Ablauf-Eintrag angelegt: {$label}");
        }

        $this->showScheduleModal = false;
    }

    public function deleteSchedule(string $uuid): void
    {
        $item = $this->event->scheduleItems()->where('uuid', $uuid)->first();
        if ($item) {
            $label = trim((string) $item->beschreibung) ?: 'Eintrag';
            $item->delete();
            ActivityLogger::log($this->event, 'schedule', "Ablauf-Eintrag geloescht: {$label}");
        }
        $this->selectedScheduleUuids = MultiSelectHelper::remove($this->selectedScheduleUuids, [$uuid]);
    }

    public function toggleAllSchedule(): void
    {
        $all = $this->event->scheduleItems()->pluck('uuid')->map(fn ($u) => (string) $u)->all();
        $this->selectedScheduleUuids = MultiSelectHelper::toggleAll($this->selectedScheduleUuids, $all);
    }

    public function toggleScheduleSelection(string $uuid): void
    {
        $this->selectedScheduleUuids = MultiSelectHelper::toggleSingle($this->selectedScheduleUuids, $uuid);
    }

    public function toggleScheduleRange(int $from, int $to, bool $select): void
    {
        $uuids = $this->event->scheduleItems()->orderBy('sort_order')->pluck('uuid')
            ->map(fn ($u) => (string) $u)->toArray();
        $this->selectedScheduleUuids = MultiSelectHelper::toggleRange($this->selectedScheduleUuids, $uuids, $from, $to, $select);
    }

    public function clearScheduleSelection(): void
    {
        $this->selectedScheduleUuids = [];
    }

    public function reorderSchedule(array $uuids): void
    {
        foreach ($uuids as $index => $uuid) {
            $this->event->scheduleItems()->where('uuid', $uuid)->update(['sort_order' => $index]);
        }
    }

    public function deleteSelectedSchedule(): void
    {
        if (empty($this->selectedScheduleUuids)) return;
        $count = count($this->selectedScheduleUuids);
        $this->event->scheduleItems()->whereIn('uuid', $this->selectedScheduleUuids)->delete();
        ActivityLogger::log($this->event, 'schedule', "{$count} Ablauf-Eintrag/Eintraege geloescht");
        $this->selectedScheduleUuids = [];
    }

    // ---------- Inline-Edit: Schedule ----------

    public function updatedInlineSchedule($value, $key): void
    {
        if (!str_contains($key, '.')) return;
        [$uuid, $field] = explode('.', $key, 2);

        $allowed = ['datum', 'start_time', 'end_time', 'beschreibung', 'raum', 'bemerkung'];
        if (!in_array($field, $allowed, true)) return;

        $this->event->scheduleItems()->where('uuid', $uuid)->update([
            $field => $value === '' ? null : $value,
        ]);
    }

    public function addInlineSchedule(): void
    {
        $data = $this->newScheduleInline;
        if (trim((string) ($data['beschreibung'] ?? '')) === '') {
            return;
        }

        $maxSort = (int) ScheduleItem::where('event_id', $this->event->id)->max('sort_order');

        // Fallback: kein Datum angegeben → ersten Event-Tag nehmen, sonst start_date des Events
        $datum = $data['datum'] ?: null;
        if (!$datum) {
            $firstDay = $this->event->days()->orderBy('sort_order')->first();
            $datum = $firstDay?->datum?->format('Y-m-d')
                ?? $this->event->start_date?->format('Y-m-d');
        }

        ScheduleItem::create([
            'event_id'     => $this->event->id,
            'team_id'      => $this->event->team_id,
            'user_id'      => Auth::id(),
            'datum'        => $datum,
            'start_time'          => $data['start_time'] ?: null,
            'end_time'          => $data['end_time'] ?: null,
            'beschreibung' => $data['beschreibung'],
            'raum'         => $data['raum'] ?: null,
            'bemerkung'    => $data['bemerkung'] ?: null,
            'sort_order'   => $maxSort + 1,
        ]);

        ActivityLogger::log($this->event, 'schedule', "Ablauf-Eintrag angelegt: {$data['beschreibung']}");

        $this->newScheduleInline = [
            'datum' => '', 'start_time' => '', 'end_time' => '',
            'beschreibung' => '', 'raum' => '', 'bemerkung' => '',
        ];
    }

    // ========== Notizen ==========

    public function openNoteCreate(string $type = 'absprache'): void
    {
        $this->noteForm = [
            'type'      => in_array($type, array_keys(self::NOTE_TYPES), true) ? $type : 'absprache',
            'text'      => '',
            'user_name' => Auth::user()?->name ?? 'Benutzer',
        ];
        $this->editingNoteUuid = null;
        $this->resetErrorBag();
        $this->showNoteModal = true;
    }

    public function openNoteEdit(string $uuid): void
    {
        $note = $this->event->notes()->where('uuid', $uuid)->firstOrFail();
        $this->noteForm = [
            'type'      => $note->type,
            'text'      => $note->text,
            'user_name' => $note->user_name ?: 'Benutzer',
        ];
        $this->editingNoteUuid = $uuid;
        $this->resetErrorBag();
        $this->showNoteModal = true;
    }

    public function closeNoteModal(): void
    {
        $this->showNoteModal = false;
    }

    public function saveNote(): void
    {
        $this->validate([
            'noteForm.type' => 'required|string|in:' . implode(',', array_keys(self::NOTE_TYPES)),
            'noteForm.text' => 'required|string',
        ]);

        $payload = $this->noteForm;

        if ($this->editingNoteUuid) {
            $this->event->notes()->where('uuid', $this->editingNoteUuid)->update($payload);
        } else {
            EventNote::create(array_merge($payload, [
                'event_id' => $this->event->id,
                'team_id'  => $this->event->team_id,
                'user_id'  => Auth::id(),
            ]));
        }

        $this->showNoteModal = false;
    }

    public function deleteNote(string $uuid): void
    {
        $userId = Auth::id();
        // Nur eigene Notizen loeschen
        $note = $this->event->notes()->where('uuid', $uuid)->first();
        if (!$note || $note->user_id !== $userId) {
            return;
        }
        $note->delete();
    }

    public function updateInlineNote(string $uuid, string $text): void
    {
        $userId = Auth::id();
        $note = $this->event->notes()->where('uuid', $uuid)->first();
        if (!$note || $note->user_id !== $userId) {
            return;
        }
        $text = trim($text);
        if ($text === '') {
            return;
        }
        $note->update(['text' => $text]);
    }

    // ========== Board (Kanban) ==========

    /**
     * Erstellt Default-Spalten und Backlog-Cards, wenn das Event
     * noch keine Board-Konfiguration hat.
     */
    protected function initBoardDefaults(): void
    {
        if ($this->event->boardSlots()->exists() || $this->event->boardCards()->exists()) {
            return;
        }

        $defaults = ['To Do' => 0, 'Do' => 1, 'Done' => 2];
        foreach ($defaults as $name => $order) {
            EventBoardSlot::create([
                'event_id' => $this->event->id,
                'name'     => $name,
                'order'    => $order,
            ]);
        }

        $order = 0;
        foreach (array_keys(self::PANEL_KEYS) as $key) {
            EventBoardCard::create([
                'event_id'  => $this->event->id,
                'slot_id'   => null,
                'panel_key' => $key,
                'order'     => $order++,
            ]);
        }
    }

    /**
     * Drag & Drop: Card zwischen Spalten/Backlog verschieben.
     * Format: [{ value: slotId|'null', items: [{ value: cardId, order: N }] }]
     */
    public function updateCardOrder($groups): void
    {
        foreach ($groups as $group) {
            $slotId = ($group['value'] === 'null' || $group['value'] === '' || (int) $group['value'] === 0)
                ? null
                : (int) $group['value'];

            foreach ($group['items'] as $item) {
                EventBoardCard::where('id', $item['value'])
                    ->where('event_id', $this->event->id)
                    ->update([
                        'slot_id' => $slotId,
                        'order'   => $item['order'],
                    ]);
            }
        }
    }

    /**
     * Drag & Drop: Spalten-Reihenfolge aktualisieren.
     * Format: [{ value: slotId, order: N }]
     */
    public function updateSlotOrder($groups): void
    {
        foreach ($groups as $group) {
            EventBoardSlot::where('id', $group['value'])
                ->where('event_id', $this->event->id)
                ->update(['order' => $group['order']]);
        }
    }

    public function createBoardSlot(): void
    {
        $maxOrder = (int) $this->event->boardSlots()->max('order');
        EventBoardSlot::create([
            'event_id' => $this->event->id,
            'name'     => 'Neue Spalte',
            'order'    => $maxOrder + 1,
        ]);
    }

    public function renameBoardSlot(int $slotId, string $name): void
    {
        $name = trim($name);
        if ($name === '') return;

        EventBoardSlot::where('id', $slotId)
            ->where('event_id', $this->event->id)
            ->update(['name' => $name]);
    }

    public function deleteBoardSlot(int $slotId): void
    {
        $slot = EventBoardSlot::where('id', $slotId)
            ->where('event_id', $this->event->id)
            ->first();

        if (!$slot) return;

        // Cards in Backlog verschieben (slot_id = NULL)
        EventBoardCard::where('slot_id', $slotId)
            ->where('event_id', $this->event->id)
            ->update(['slot_id' => null]);

        $slot->delete();
    }

    // ========== Rendered (Core-Terminal-Dispatches) ==========

    public function rendered()
    {
        if (!$this->event) {
            return;
        }

        // Comms-Kontext setzen — Chat/Threads im Terminal
        $this->dispatch('comms', [
            'model'        => get_class($this->event),
            'modelId'      => $this->event->id,
            'subject'      => $this->event->name ?: $this->event->event_number,
            'description'  => $this->event->customer ?? '',
            'url'          => route('events.show', $this->event->slug),
            'source'       => 'events.detail.view',
            'recipients'   => [],
            'capabilities' => [
                'manage_channels' => true,
                'threads'         => true,
            ],
            'meta' => [
                'status'       => $this->event->status,
                'start_date'   => $this->event->start_date?->toIso8601String(),
                'end_date'     => $this->event->end_date?->toIso8601String(),
                'customer'     => $this->event->customer,
                'event_number' => $this->event->event_number,
            ],
        ]);

        // Terminal-Tabs aktivieren
        $this->dispatch('terminal:app:activity');
        $this->dispatch('terminal:app:files');
        $this->dispatch('terminal:app:tags');

        // Organization-Kontext — Zeiten, keine Entities/Dimensionen
        $this->dispatch('organization', [
            'context_type'  => get_class($this->event),
            'context_id'    => $this->event->id,
            'allow_time_entry'  => true,
            'allow_entities'    => false,
            'allow_dimensions'  => false,
        ]);

    }

    // ========== Render ==========

    public function render()
    {
        $team = Auth::user()->currentTeam;

        $days      = $this->event->days()->orderBy('sort_order')->get();
        $bookings  = $this->event->bookings()->with('location')->orderBy('datum')->orderBy('sort_order')->get();
        $schedule  = $this->event->scheduleItems()->orderBy('datum')->orderBy('sort_order')->get();
        $notes     = $this->event->notes()->with('user:id,name')->orderByDesc('created_at')->get();

        // Inline-State aus DB in Livewire-Properties mappen (ueberschreibt nach jedem Request,
        // was im updated-Hook zuvor persistierte Aenderungen enthaelt).
        $this->inlineBookings = $bookings->mapWithKeys(fn ($b) => [
            $b->uuid => [
                'datum'       => $b->datum,
                'start_time'      => $b->start_time,
                'end_time'        => $b->end_time,
                'pers'        => $b->pers,
                'location_id' => $b->location_id,
                'raum'        => $b->raum,
                'bestuhlung'   => $b->bestuhlung,
                'optionsrang'  => $b->optionsrang,
                'option_until' => $b->option_until?->format('Y-m-d'),
                'absprache'    => $b->absprache,
            ],
        ])->toArray();

        $this->inlineSchedule = $schedule->mapWithKeys(fn ($s) => [
            $s->uuid => [
                'datum'        => $s->datum,
                'start_time'          => $s->start_time,
                'end_time'          => $s->end_time,
                'beschreibung' => $s->beschreibung,
                'raum'         => $s->raum,
                'bemerkung'    => $s->bemerkung,
            ],
        ])->toArray();
        $locations = Location::where('team_id', $team->id)
            ->with('seatingOptions')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Bestuhlungsoptionen je Location (aus dem Locations-Stamm) — die
        // Bestuhlungs-Selects zeigen sie bevorzugt; Locations ohne gepflegte
        // Optionen fallen auf die Team-Settings-Liste zurueck.
        $seatingByLocation = $locations
            ->mapWithKeys(fn ($l) => [
                $l->id => $l->seatingOptions->map(fn ($s) => [
                    'label' => (string) $s->label,
                    'pax'   => (int) $s->pax_max_ca,
                ])->values()->all(),
            ])
            ->filter(fn ($opts) => $opts !== [])
            ->toArray();

        // Sidebar-Counts + Drilldown-Baum
        $dayIds = $days->pluck('id');
        $quoteItems = QuoteItem::whereIn('event_day_id', $dayIds)->orderBy('sort_order')->get();
        $orderItems = OrderItem::whereIn('event_day_id', $dayIds)->orderBy('sort_order')->get();

        // Farbpalette fuer Tages-Bullets, wenn EventDay keine eigene Farbe hat
        // Tage bekommen Toene aus der nx-Palette, damit der Kalender nicht
        // greller ist als der Rest der Plattform.
        $dayPalette = ['#6b6fc4', '#4f9d69', '#cb7b2e', '#c15b58', '#8b6fc0', '#3d9797', '#4a8dbf', '#c56b9e', '#8a8a86'];

        $quoteTree = $days->values()->map(function (EventDay $day, int $idx) use ($quoteItems, $dayPalette) {
            $dayItems = $quoteItems->where('event_day_id', $day->id)->values();
            return [
                'day_id'       => $day->id,
                'label'        => $day->label,
                'datum'        => $day->datum?->format('d.m.Y'),
                'color'        => $day->color ?: $dayPalette[$idx % count($dayPalette)],
                'positions'    => (int) $dayItems->sum('positionen'),
                'types'        => $dayItems->map(fn ($i) => [
                    'id'         => $i->id,
                    'typ'        => $i->typ,
                    'positions'  => (int) $i->positionen,
                ])->values()->all(),
            ];
        })->values();

        $orderTree = $days->values()->map(function (EventDay $day, int $idx) use ($orderItems, $dayPalette) {
            $dayItems = $orderItems->where('event_day_id', $day->id)->values();
            return [
                'day_id'       => $day->id,
                'label'        => $day->label,
                'datum'        => $day->datum?->format('d.m.Y'),
                'color'        => $day->color ?: $dayPalette[$idx % count($dayPalette)],
                'positions'    => (int) $dayItems->sum('positionen'),
                'types'        => $dayItems->map(fn ($i) => [
                    'id'        => $i->id,
                    'typ'       => $i->typ,
                    'positions' => (int) $i->positionen,
                ])->values()->all(),
            ];
        })->values();

        $counts = [
            'ablauf'                => $schedule->count(),
            'aktivitaeten'          => Activity::where('event_id', $this->event->id)->count(),
            'vertraege'             => Contract::where('event_id', $this->event->id)->count(),
            'packliste'             => PickList::where('event_id', $this->event->id)->count(),
            'kommunikation'         => EmailLog::where('event_id', $this->event->id)->count(),
            'angebote_items'        => $quoteItems->count(),
            'angebote_positionen'   => (int) $quoteItems->sum('positionen'),
            'bestellungen_items'    => $orderItems->count(),
            'bestellungen_positionen'=> (int) $orderItems->sum('positionen'),
            'rechnungen'            => Invoice::where('event_id', $this->event->id)->count(),
            'feedback'              => app(\Platform\Events\Services\FormsBridge::class)->responseCount($this->event),
            'notizen'               => $notes->count(),
            'buchungen'             => $bookings->count(),
            'tage'                  => $days->count(),
        ];

        // Kennzahlen fuer die Kacheln im Tab Rechnungen. Sie stehen ueber der
        // Rechnungsanschrift und damit in dieser Komponente - die Liste
        // darunter ist eine eigene. Gutschrift und Storno zaehlen negativ.
        $rechnungSummen = ['offen' => 0.0, 'bezahlt' => 0.0, 'ueberfaellig' => 0.0];
        foreach (Invoice::where('event_id', $this->event->id)->get(['status', 'type', 'brutto']) as $r) {
            $betrag = in_array($r->type, ['gutschrift', 'storno'], true) ? -(float) $r->brutto : (float) $r->brutto;
            match ($r->status) {
                'sent'    => $rechnungSummen['offen']        += $betrag,
                'paid'    => $rechnungSummen['bezahlt']      += $betrag,
                'overdue' => $rechnungSummen['ueberfaellig'] += $betrag,
                default   => null,
            };
        }

        // MR-Felder: team-spezifische Konfiguration aus DB (seeded einmalig mit Defaults)
        if ($team) {
            MrFieldConfig::seedDefaultsFor($team->id, Auth::id());
        }
        $mrConfigs = $team
            ? MrFieldConfig::where('team_id', $team->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
            : collect();

        // Felder mit Quelle: Status aus dem Event ableiten und in mr_data festhalten
        if ($this->event && $mrConfigs->contains(fn ($c) => (string) $c->source !== '')) {
            app(\Platform\Events\Services\ProjektStatus::class)->abgleichen($this->event, $mrConfigs);
        }

        $mrFields = $mrConfigs->map(fn ($c) => [
            'group'   => $c->group_label,
            'key'     => 'mrf_' . $c->id,
            'label'   => $c->label,
            // Quelle gesetzt = Status kommt automatisch, keine Auswahl von Hand
            'quelle'  => \Platform\Events\Services\ProjektStatus::bezeichnung($c->source),
            'options' => array_map(fn ($o) => is_array($o) ? ($o['label'] ?? '') : (string) $o, $c->options ?? []),
            'colors'  => $c->source
                ? \Platform\Events\Services\ProjektStatus::farben()
                : collect($c->options ?? [])->mapWithKeys(fn ($o) => [
                    (is_array($o) ? ($o['label'] ?? '') : (string) $o) => (is_array($o) ? ($o['color'] ?? 'gray') : 'gray'),
                ])->toArray(),
        ])->groupBy('group')->toArray();

        // Settings-Dropdowns (team-scoped mit Defaults)
        $teamId = $team?->id;
        $settings = [
            'cost_centers'          => SettingsService::costCenters($teamId),
            'cost_carriers'         => SettingsService::costCarriers($teamId),
            'event_types'           => SettingsService::eventTypes($teamId),
            'bestuhlung'            => SettingsService::bestuhlungOptions($teamId),
            'schedule_descriptions' => SettingsService::scheduleDescriptions($teamId),
            'day_types'             => SettingsService::dayTypes($teamId),
        ];
        $orderNumber = OrderNumberBuilder::build($this->event, SettingsService::orderNumberSchema($teamId));

        // Signaturen pro role
        $signatures = DocumentSignature::where('event_id', $this->event->id)
            ->with('user:id,name')
            ->get()
            ->keyBy('role');

        // Team-Mitglieder fuer User-Picker (Verantwortlich / Unterschriften)
        $teamUsers = $team
            ? $team->users()->orderBy('name')->get(['users.id', 'users.name', 'users.email'])
                ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])
                ->values()
                ->all()
            : [];

        // CRM-Company-Slots (Veranstalter / Rechnung / Lieferung) – lose via Contracts aus platform-crm.
        // Ohne CRM-Modul bleiben Listen leer und der Picker faellt auf den Freitext-Fallback zurueck.
        $crmCompanyAvailable = app()->bound(\Platform\Core\Contracts\CrmCompanyOptionsProviderInterface::class);
        $crmProvider = $crmCompanyAvailable ? app(\Platform\Core\Contracts\CrmCompanyOptionsProviderInterface::class) : null;
        $crmResolver = app()->bound(\Platform\Core\Contracts\CrmCompanyResolverInterface::class)
            ? app(\Platform\Core\Contracts\CrmCompanyResolverInterface::class)
            : null;

        $crmSlots = [];
        foreach (self::CRM_SLOTS as $slot => $cfg) {
            $query = trim($this->crmSearch[$slot] ?? '');
            $currentId = $this->event?->{$cfg['id']};
            $crmSlots[$slot] = [
                'options'   => $crmProvider ? $crmProvider->options($query !== '' ? $query : null, 30) : [],
                'label'     => $currentId && $crmResolver ? $crmResolver->displayName($currentId) : null,
                'url'       => $currentId && $crmResolver ? $crmResolver->url($currentId) : null,
                'currentId' => $currentId,
                'fallback'  => $this->event?->{$cfg['label']},
            ];
        }

        // Contact-Slots via Service auflösen (Fallback auf Veranstalter,
        // Liste, Label, URL, hasCompany-Flag).
        $contactResolver = new \Platform\Events\Services\ContactPickerResolver(
            self::CRM_SLOTS,
            self::CRM_CONTACT_SLOTS
        );
        $contactData = $this->event ? $contactResolver->resolve($this->event) : ['available' => false, 'slots' => []];
        $crmContactAvailable = $contactData['available'];
        $crmContactSlots = $contactData['slots'];

        $notesByType = $notes->groupBy('type');

        // Board: Default-Spalten anlegen falls noetig, dann Gruppen laden
        if ($this->activeTab === 'basis') {
            $this->initBoardDefaults();
        }

        $boardSlots = $this->event->boardSlots()->with('cards')->get();
        $backlogCards = $this->event->boardCards()->whereNull('slot_id')->orderBy('order')->get();

        $boardGroups = collect();
        $boardGroups->push((object) [
            'id'        => null,
            'label'     => 'Backlog',
            'isBacklog' => true,
            'cards'     => $backlogCards,
        ]);
        foreach ($boardSlots as $slot) {
            $boardGroups->push((object) [
                'id'        => $slot->id,
                'label'     => $slot->name,
                'isBacklog' => false,
                'cards'     => $slot->cards,
            ]);
        }

        // Räume, die beim Event tatsaechlich gebucht sind → Auswahlliste fuer Ablaufplan.
        // value = was gespeichert wird (bevorzugt Kuerzel)
        // short = kurze Anzeige (Kuerzel) in Closed-State
        // label = Lange Anzeige (Kuerzel — Name) im Dropdown
        $eventRooms = $bookings
            ->map(function ($b) {
                $kuerzel = trim((string) ($b->location?->kuerzel ?? ''));
                $name    = trim((string) ($b->location?->name ?? ''));
                $raum    = trim((string) ($b->raum ?? ''));
                $value   = $kuerzel !== '' ? $kuerzel : ($name !== '' ? $name : $raum);
                if ($value === '') return null;
                $short = $value;
                $label = $value;
                if ($kuerzel !== '' && $name !== '' && $kuerzel !== $name) {
                    $label = $kuerzel . ' — ' . $name;
                } elseif ($kuerzel === '' && $name !== '' && $raum !== '' && $name !== $raum) {
                    $label = $name . ' — ' . $raum;
                }
                return ['value' => $value, 'short' => $short, 'label' => $label];
            })
            ->filter()
            ->unique(fn ($r) => $r['value'])
            ->values()
            ->all();

        return view('events::livewire.detail', [
            'days'           => $days,
            'bookings'       => $bookings,
            'schedule'       => $schedule,
            'notes'          => $notes,
            'notesByType'    => $notesByType,
            'locations'      => $locations,
            'seatingByLocation' => $seatingByLocation,
            'statusOptions'  => self::STATUS_OPTIONS,
            'bookingRangs'   => self::BOOKING_RANGS,
            'noteTypes'      => self::NOTE_TYPES,
            'mrFields'       => $mrFields,
            'counts'         => $counts,
            'rechnungSummen' => $rechnungSummen,
            // Nur im Tab Rechnungen gebraucht: die Anschrift, wie sie auf den Beleg geht
            'rechnungsanschrift' => $this->activeTab === 'rechnungen'
                ? app(\Platform\Events\Services\EasybillBridge::class)->rechnungsanschrift($this->event)
                : [],
            'quoteTree'      => $quoteTree,
            'orderTree'      => $orderTree,
            'settings'       => $settings,
            'orderNumber'    => $orderNumber,
            'signatures'     => $signatures,
            'teamUsers'      => $teamUsers,
            'crmCompanyAvailable' => $crmCompanyAvailable,
            'crmSlots'            => $crmSlots,
            'crmContactAvailable' => $crmContactAvailable,
            'crmContactSlots'     => $crmContactSlots,
            'eventRooms'          => $eventRooms,
            'boardGroups'         => $boardGroups,
            'panelConfig'         => self::PANEL_KEYS,
        ])->layout('platform::layouts.app');
    }
}
