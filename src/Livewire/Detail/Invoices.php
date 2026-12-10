<?php

namespace Platform\Events\Livewire\Detail;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\InvoiceItem;
use Platform\Events\Services\ActivityLogger;
use Platform\Events\Services\EasybillBridge;
use Platform\Events\Services\QuoteInvoiceConverter;
use Platform\Events\Services\RechnungsAufbau;
use Platform\Events\Services\SettingsService;

class Invoices extends Component
{
    public int $eventId;
    public ?int $activeInvoiceId = null;

    public bool $showCreateModal = false;
    public string $newType = 'rechnung';

    /** Abschlag (a conto) aus dem Angebot: Dialog und Prozentsatz. */
    public bool $showAbschlagModal = false;
    public $abschlagProzent = 50;

    /** Rueckmeldung der letzten easybill-Aktion (Fehler bleiben stehen, bis die naechste Aktion laeuft). */
    public ?string $meldung = null;
    public ?string $fehler = null;

    public bool $showItemsModal = false;
    public array $newItem = [
        'name' => '', 'gruppe' => '', 'description' => '',
        'quantity' => 1, 'quantity2' => 0, 'gebinde' => '',
        'unit_price' => 0, 'discount' => 0, 'discount_type' => 'percent',
        'mwst_rate' => 19, 'total' => 0,
    ];
    /** Position, die gerade im Formular bearbeitet wird (null = neue Position). */
    public ?int $editItemId = null;

    /** Belegdaten des lokalen Entwurfs: Datum, Zahlungsziel, Gesamtrabatt, Skonto, Texte. */
    public array $beleg = [
        'invoice_date' => '', 'zahlungsziel' => 14,
        'discount' => 0, 'discount_type' => 'percent',
        'cash_allowance' => '', 'cash_allowance_days' => '',
        'text_prefix' => '', 'notes' => '',
    ];

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
        $this->activeInvoiceId = Invoice::where('event_id', $eventId)
            ->where('is_current', true)
            ->latest('id')
            ->value('id');
    }

    /**
     * Die Rechnungsanschrift steht in der Kachel darueber (Detail-Komponente).
     * Aendert sie sich, zeigt die Liste den neuen Empfaenger der Entwuerfe.
     */
    #[On('rechnungsanschrift-geaendert')]
    public function rechnungsanschriftGeaendert(): void
    {
        // Leer mit Absicht: der Aufruf allein loest das Neuzeichnen aus.
    }

    protected function event(): Event
    {
        $event = Event::findOrFail($this->eventId);
        $team = Auth::user()->currentTeam;
        if ($event->team_id !== $team?->id) abort(403);
        return $event;
    }

    // ========== Invoice Create ==========

    public function openCreate(): void
    {
        $this->newType = 'rechnung';
        $this->showCreateModal = true;
    }

    /**
     * Legt einen lokalen Entwurf an. Eine Belegnummer gibt es hier nicht mehr -
     * sie entsteht beim Abschliessen in easybill.
     */
    public function createInvoice(): void
    {
        $event = $this->event();

        $erlaubt = ['rechnung', 'teilrechnung', 'schlussrechnung'];
        if (SettingsService::gutschriftModus($event->team_id) === 'free') {
            $erlaubt[] = 'gutschrift';
        }
        if (!in_array($this->newType, $erlaubt, true)) {
            $this->newType = 'rechnung';
        }

        $invoice = app(RechnungsAufbau::class)->entwurf($event, $this->newType);
        $abgezogen = $this->abzugBeiSchlussrechnung($invoice);

        $this->activeInvoiceId = $invoice->id;
        $this->showCreateModal = false;
        ActivityLogger::log($event, 'invoice', "Rechnungsentwurf ({$invoice->type}) angelegt"
            . ($abgezogen > 0 ? " — {$abgezogen} Teilrechnung(en) abgezogen" : ''));

        $this->dispatch('rechnungen-geaendert');
    }

    /**
     * Neue Schlussrechnung: abgeschlossene Teilrechnungen abziehen, wenn die
     * Einstellung das vorsieht. Liefert die Anzahl abgezogener Teilrechnungen.
     */
    protected function abzugBeiSchlussrechnung(Invoice $invoice): int
    {
        if ($invoice->type !== 'schlussrechnung' || SettingsService::schlussrechnungAbzug($invoice->team_id) !== 'positions') {
            return 0;
        }

        return app(RechnungsAufbau::class)->teilrechnungenAbziehen($invoice);
    }

    /** Abzugspositionen der Schlussrechnung neu aufbauen (Knopf im Positions-Dialog). */
    public function teilrechnungenAbziehen(): void
    {
        $invoice = $this->entwurf();
        if (!$invoice || $invoice->type !== 'schlussrechnung') return;

        app(RechnungsAufbau::class)->teilrechnungenAbziehen($invoice);
        $this->geaendert($invoice);
    }

    // ========== Abschlag / Gutschrift ==========

    public function openAbschlag(): void
    {
        $this->resetErrorBag();
        $this->abschlagProzent = 50;
        $this->showAbschlagModal = true;
    }

    /** Abschlagsrechnung (a conto) ueber einen Prozentsatz des Angebots anlegen. */
    public function createAbschlag(): void
    {
        $this->validate(['abschlagProzent' => 'required|numeric|gt:0|max:100'], [], ['abschlagProzent' => 'Abschlag']);
        $event = $this->event();

        try {
            $invoice = app(RechnungsAufbau::class)->abschlagAusAngebot($event, (float) $this->abschlagProzent);
        } catch (\RuntimeException $e) {
            $this->addError('abschlagProzent', $e->getMessage());
            return;
        }

        $this->activeInvoiceId = $invoice->id;
        $this->showAbschlagModal = false;
        ActivityLogger::log($event, 'invoice', 'Abschlagsrechnung ueber ' . (float) $this->abschlagProzent . ' % des Angebots als Entwurf angelegt');
        $this->dispatch('rechnungen-geaendert');
    }

    /** Gutschrift zu einer abgeschlossenen Rechnung als Entwurf anlegen. */
    public function createGutschrift(int $invoiceId): void
    {
        $this->meldung = null;
        $this->fehler = null;
        $event = $this->event();
        $rechnung = Invoice::where('event_id', $event->id)->find($invoiceId);
        if (!$rechnung) return;

        try {
            $gutschrift = app(RechnungsAufbau::class)->gutschriftZu($rechnung);
        } catch (\RuntimeException $e) {
            $this->fehler = $e->getMessage();
            return;
        }

        $this->activeInvoiceId = $gutschrift->id;
        $this->meldung = 'Gutschrift zu ' . $rechnung->anzeigeNummer() . ' als Entwurf angelegt – bitte Positionen prüfen und dann übergeben';
        ActivityLogger::log($event, 'invoice', 'Gutschrift zu ' . $rechnung->anzeigeNummer() . ' als Entwurf angelegt');
        $this->dispatch('rechnungen-geaendert');
    }

    /**
     * Rechnung anlegen und alle abrechenbaren Angebots-Positionen des
     * Events uebernehmen (Quote -> Invoice, analog Quote -> Order).
     */
    public function createInvoiceFromQuote(string $type = 'rechnung'): void
    {
        $event = $this->event();

        if (!in_array($type, ['rechnung', 'teilrechnung', 'schlussrechnung'], true)) {
            $type = 'rechnung';
        }

        $result = QuoteInvoiceConverter::createFromEvent($event, $type);
        $this->abzugBeiSchlussrechnung($result['invoice']);

        $this->activeInvoiceId = $result['invoice']->id;
        ActivityLogger::log($event, 'invoice', sprintf(
            'Rechnungsentwurf (%s) aus Angebot erzeugt — %d Position(en) uebernommen%s',
            $type,
            $result['items'],
            $result['skipped_bausteine'] > 0 ? ", {$result['skipped_bausteine']} Text-Baustein(e) uebersprungen" : '',
        ));

        $this->dispatch('rechnungen-geaendert');
    }

    public function selectInvoice(int $invoiceId): void
    {
        if (Invoice::where('event_id', $this->eventId)->where('id', $invoiceId)->exists()) {
            $this->activeInvoiceId = $invoiceId;
        }
    }

    // ========== easybill ==========

    /**
     * Fuehrt eine easybill-Aktion am Beleg aus und zeigt Erfolg oder Fehler an.
     * Kein stiller Fehlschlag: was easybill ablehnt, steht ueber der Liste.
     */
    protected function easybill(int $invoiceId, callable $aktion, string $erfolg): void
    {
        $this->meldung = null;
        $this->fehler = null;

        $event = $this->event();
        $invoice = Invoice::where('event_id', $event->id)->find($invoiceId);
        if (!$invoice) {
            return;
        }
        $this->activeInvoiceId = $invoice->id;
        $bridge = app(EasybillBridge::class);

        try {
            $aktion($bridge, $invoice, $event);
            $invoice->refresh();
            $this->meldung = str_replace(':nr', $invoice->anzeigeNummer(), $erfolg);
            ActivityLogger::log($event, 'invoice', $this->meldung);
        } catch (\Throwable $e) {
            $this->fehler = $bridge->fehlertext($e);
        }

        $this->dispatch('rechnungen-geaendert');
    }

    /** Lokalen Entwurf an easybill uebergeben; je nach Einstellung gleich abschliessen. */
    public function uebergeben(int $invoiceId): void
    {
        $this->easybill($invoiceId, function (EasybillBridge $bridge, Invoice $invoice, Event $event) {
            $bridge->uebergeben($invoice, Auth::user(), SettingsService::easybillMode($event->team_id) === 'complete');
        }, 'Beleg an easybill übergeben (:nr)');
    }

    public function abschliessen(int $invoiceId): void
    {
        $this->easybill($invoiceId, fn (EasybillBridge $bridge, Invoice $invoice) => $bridge->abschliessen($invoice, Auth::user()),
            'Rechnung :nr in easybill abgeschlossen');
    }

    public function versenden(int $invoiceId): void
    {
        $this->easybill($invoiceId, fn (EasybillBridge $bridge, Invoice $invoice) => $bridge->versenden($invoice, Auth::user()),
            'Rechnung :nr über easybill versendet');
    }

    public function stornieren(int $invoiceId): void
    {
        $this->easybill($invoiceId, fn (EasybillBridge $bridge, Invoice $invoice) => $bridge->stornieren($invoice, Auth::user()),
            'Rechnung :nr in easybill storniert');
    }

    /** Geaenderten Entwurf erneut nach easybill bringen (nur solange er dort noch Entwurf ist). */
    public function aktualisieren(int $invoiceId): void
    {
        $this->easybill($invoiceId, fn (EasybillBridge $bridge, Invoice $invoice) => $bridge->aktualisieren($invoice, Auth::user()),
            'Entwurf in easybill aktualisiert');
    }

    /** Entwurf in easybill und hier loeschen (nur solange er dort noch Entwurf ist). */
    public function entwurfLoeschen(int $invoiceId): void
    {
        $this->easybill($invoiceId, fn (EasybillBridge $bridge, Invoice $invoice) => $bridge->entwurfLoeschen($invoice, Auth::user()),
            'Entwurf in easybill und hier gelöscht');

        if (!Invoice::where('event_id', $this->eventId)->where('id', $this->activeInvoiceId)->exists()) {
            $this->activeInvoiceId = Invoice::where('event_id', $this->eventId)->latest('id')->value('id');
        }
    }

    public function standHolen(int $invoiceId): void
    {
        $this->easybill($invoiceId, fn (EasybillBridge $bridge, Invoice $invoice) => $bridge->standHolen($invoice, Auth::user()),
            'Stand von :nr aus easybill aktualisiert');
    }

    /** Stand aller uebergebenen Belege des Events holen (Sammelabruf, siehe Bruecke). */
    public function alleAktualisieren(): void
    {
        $this->meldung = null;
        $this->fehler = null;
        $bridge = app(EasybillBridge::class);

        try {
            $anzahl = $bridge->standHolenFuerEvent($this->event(), Auth::user());
            $this->meldung = $anzahl . ($anzahl === 1 ? ' Beleg' : ' Belege') . ' aus easybill aktualisiert';
        } catch (\Throwable $e) {
            $this->fehler = $bridge->fehlertext($e);
        }

        $this->dispatch('rechnungen-geaendert');
    }

    /** Loeschen geht nur, solange der Beleg ein lokaler Entwurf ist. */
    public function deleteInvoice(int $invoiceId): void
    {
        $i = Invoice::where('event_id', $this->eventId)->find($invoiceId);
        if ($i && $i->istLokalerEntwurf()) {
            $i->delete();
            if ($this->activeInvoiceId === $invoiceId) {
                $this->activeInvoiceId = Invoice::where('event_id', $this->eventId)
                    ->latest('id')->value('id');
            }
        }

        $this->dispatch('rechnungen-geaendert');
    }

    // ========== Items ==========

    /**
     * Der aktive Beleg, sofern er noch aenderbar ist: als lokaler Entwurf und
     * auch noch als Entwurf in easybill. Abgeschlossene Belege sind gesperrt.
     */
    protected function entwurf(): ?Invoice
    {
        if (!$this->activeInvoiceId) return null;
        $invoice = Invoice::where('event_id', $this->eventId)->find($this->activeInvoiceId);

        return $invoice && $invoice->istBearbeitbar() ? $invoice : null;
    }

    /**
     * Nach jeder Aenderung an einem Entwurf, der schon in easybill liegt:
     * merken, dass der Stand dort veraltet ist ("easybill aktualisieren").
     */
    protected function geaendert(Invoice $invoice): void
    {
        if ($invoice->istEntwurfInEasybill()) {
            $invoice->update(['easybill_dirty_at' => now()]);
        }
        $this->dispatch('rechnungen-geaendert');
    }

    public function openItems(): void
    {
        if (!$this->activeInvoiceId) return;
        $this->resetNewItem();
        $this->resetErrorBag();

        $invoice = Invoice::where('event_id', $this->eventId)->find($this->activeInvoiceId);
        if ($invoice) {
            $datum = $invoice->invoice_date ?: now();
            $this->beleg = [
                'invoice_date'        => $datum->format('Y-m-d'),
                'zahlungsziel'        => $invoice->due_date
                    ? max(0, (int) $datum->copy()->startOfDay()->diffInDays($invoice->due_date->copy()->startOfDay(), false))
                    : 14,
                'discount'            => (float) $invoice->discount,
                'discount_type'       => $invoice->discount_type ?: 'percent',
                'cash_allowance'      => $invoice->cash_allowance !== null ? (float) $invoice->cash_allowance : '',
                'cash_allowance_days' => $invoice->cash_allowance_days ?? '',
                'text_prefix'         => (string) $invoice->text_prefix,
                'notes'               => (string) $invoice->notes,
            ];
        }
        $this->showItemsModal = true;
    }

    public function closeItems(): void
    {
        $this->showItemsModal = false;
    }

    /** Belegdaten speichern: Datum, Zahlungsziel, Gesamtrabatt, Skonto, Texte. */
    public function saveBeleg(): void
    {
        $invoice = $this->entwurf();
        if (!$invoice) return;

        $this->validate([
            'beleg.invoice_date'        => 'required|date',
            'beleg.zahlungsziel'        => 'required|integer|min:0|max:365',
            'beleg.discount'            => 'nullable|numeric|min:0',
            'beleg.discount_type'       => 'in:percent,amount',
            'beleg.cash_allowance'      => 'nullable|numeric|min:0|max:100',
            'beleg.cash_allowance_days' => 'nullable|integer|min:0|max:365',
            'beleg.text_prefix'         => 'nullable|string|max:5000',
            'beleg.notes'               => 'nullable|string|max:5000',
        ], [], [
            'beleg.invoice_date' => 'Rechnungsdatum', 'beleg.zahlungsziel' => 'Zahlungsziel',
            'beleg.discount' => 'Gesamtrabatt', 'beleg.cash_allowance' => 'Skonto',
            'beleg.cash_allowance_days' => 'Skonto-Tage',
        ]);

        $rabatt = (float) ($this->beleg['discount'] ?: 0);
        if ($this->beleg['discount_type'] === 'percent' && $rabatt > 100) {
            $this->addError('beleg.discount', 'Der Gesamtrabatt kann höchstens 100 % betragen.');
            return;
        }
        $skonto = $this->beleg['cash_allowance'] === '' || $this->beleg['cash_allowance'] === null ? null : (float) $this->beleg['cash_allowance'];
        $datum = \Illuminate\Support\Carbon::parse($this->beleg['invoice_date']);

        $invoice->update([
            'invoice_date'        => $datum->toDateString(),
            'due_date'            => $datum->copy()->addDays((int) $this->beleg['zahlungsziel'])->toDateString(),
            'discount'            => $rabatt,
            'discount_type'       => $this->beleg['discount_type'],
            'cash_allowance'      => $skonto ?: null,
            'cash_allowance_days' => $skonto ? ((int) ($this->beleg['cash_allowance_days'] ?: 0) ?: null) : null,
            'text_prefix'         => trim((string) $this->beleg['text_prefix']) ?: null,
            'notes'               => trim((string) $this->beleg['notes']) ?: null,
        ]);
        $invoice->recalculate();

        $this->geaendert($invoice);
    }

    protected function resetNewItem(): void
    {
        $this->editItemId = null;
        $this->newItem = [
            'name' => '', 'gruppe' => '', 'description' => '',
            'quantity' => 1, 'quantity2' => 0, 'gebinde' => '',
            'unit_price' => 0, 'discount' => 0, 'discount_type' => 'percent',
            'mwst_rate' => 19, 'total' => 0,
        ];
    }

    /** Position zum Bearbeiten ins Formular laden. */
    public function editItem(int $itemId): void
    {
        $invoice = $this->entwurf();
        $item = $invoice ? InvoiceItem::where('invoice_id', $invoice->id)->find($itemId) : null;
        if (!$item) return;

        $berechnet = InvoiceItem::berechne((float) $item->quantity, (float) $item->quantity2, (float) $item->unit_price, (float) $item->discount, $item->discount_type);
        $this->resetErrorBag();
        $this->editItemId = $item->id;
        $this->newItem = [
            'name' => (string) $item->name, 'gruppe' => (string) $item->gruppe, 'description' => (string) $item->description,
            'quantity' => (float) $item->quantity, 'quantity2' => (float) $item->quantity2, 'gebinde' => (string) $item->gebinde,
            'unit_price' => (float) $item->unit_price,
            'discount' => (float) $item->discount, 'discount_type' => $item->discount_type ?: 'percent',
            'mwst_rate' => (int) $item->mwst_rate,
            // Nur ein von Hand gesetzter Gesamtbetrag bleibt stehen; sonst rechnet das Formular.
            'total' => abs($berechnet - (float) $item->total) > 0.004 ? (float) $item->total : 0,
        ];
    }

    public function cancelEdit(): void
    {
        $this->resetNewItem();
        $this->resetErrorBag();
    }

    /**
     * Position anlegen oder die bearbeitete speichern.
     * Gesamt = Menge x Einzelpreis abzueglich Rabatt. Ein von Hand
     * eingetragener Gesamtbetrag hat Vorrang (z. B. Pauschalen).
     */
    public function addItem(): void
    {
        $invoice = $this->entwurf();
        if (!$invoice) return;

        $this->validate([
            'newItem.name'          => 'required|string|max:255',
            'newItem.quantity'      => 'required|numeric',
            'newItem.quantity2'     => 'nullable|numeric|min:0',
            'newItem.unit_price'    => 'required|numeric',
            'newItem.discount'      => 'nullable|numeric|min:0',
            'newItem.discount_type' => 'nullable|in:percent,amount',
            'newItem.mwst_rate'     => 'in:0,7,19',
            'newItem.total'         => 'nullable|numeric',
        ], [], [
            'newItem.name' => 'Name', 'newItem.quantity' => 'Menge', 'newItem.unit_price' => 'Einzelpreis',
            'newItem.discount' => 'Rabatt',
        ]);

        $rabatt = (float) (($this->newItem['discount'] ?? 0) ?: 0);
        $rabattArt = ($this->newItem['discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
        if ($rabattArt === 'percent' && $rabatt > 100) {
            $this->addError('newItem.discount', 'Der Rabatt kann höchstens 100 % betragen.');
            return;
        }

        $menge = (float) $this->newItem['quantity'];
        $menge2 = (float) ($this->newItem['quantity2'] ?: 0);
        $preis = (float) $this->newItem['unit_price'];
        $manuell = (float) ($this->newItem['total'] ?: 0);
        $total = $manuell != 0.0 ? $manuell : InvoiceItem::berechne($menge, $menge2, $preis, $rabatt, $rabattArt);

        $daten = [
            'gruppe'        => (string) $this->newItem['gruppe'],
            'name'          => (string) $this->newItem['name'],
            'description'   => (string) $this->newItem['description'],
            'quantity'      => $menge,
            'quantity2'     => $menge2,
            'gebinde'       => (string) $this->newItem['gebinde'],
            'unit_price'    => $preis,
            'discount'      => $rabatt,
            'discount_type' => $rabattArt,
            'mwst_rate'     => (int) $this->newItem['mwst_rate'],
            'total'         => $total,
        ];

        $item = $this->editItemId ? InvoiceItem::where('invoice_id', $invoice->id)->find($this->editItemId) : null;
        if ($item) {
            $item->update($daten);
        } else {
            InvoiceItem::create($daten + [
                'team_id'    => $invoice->team_id,
                'user_id'    => Auth::id(),
                'invoice_id' => $invoice->id,
                'sort_order' => (int) InvoiceItem::where('invoice_id', $invoice->id)->max('sort_order') + 1,
            ]);
        }

        $invoice->recalculate();
        $this->resetNewItem();
        $this->geaendert($invoice);
    }

    /** Position eine Zeile nach oben (-1) oder unten (+1) schieben. */
    public function moveItem(int $itemId, int $richtung): void
    {
        $invoice = $this->entwurf();
        if (!$invoice) return;

        $items = InvoiceItem::where('invoice_id', $invoice->id)->orderBy('sort_order')->orderBy('id')->get()->values();
        $von = $items->search(fn ($i) => $i->id === $itemId);
        $nach = $von === false ? null : $von + ($richtung < 0 ? -1 : 1);
        if ($nach === null || $nach < 0 || $nach >= $items->count()) return;

        $liste = $items->all();
        [$liste[$von], $liste[$nach]] = [$liste[$nach], $liste[$von]];
        foreach ($liste as $pos => $item) {
            if ((int) $item->sort_order !== $pos + 1) {
                $item->update(['sort_order' => $pos + 1]);
            }
        }
        $this->geaendert($invoice);
    }

    public function deleteItem(int $itemId): void
    {
        $invoice = $this->entwurf();
        if (!$invoice) return;

        $item = InvoiceItem::where('invoice_id', $invoice->id)->find($itemId);
        if ($item) {
            $item->delete();
            $invoice->recalculate();
            if ($this->editItemId === $itemId) {
                $this->resetNewItem();
            }
            $this->geaendert($invoice);
        }
    }

    public function render()
    {
        $event = Event::findOrFail($this->eventId);
        $invoices = Invoice::where('event_id', $event->id)->orderByDesc('id')->get();
        $active = $this->activeInvoiceId ? Invoice::with('items')->find($this->activeInvoiceId) : null;

        return view('events::livewire.detail.invoices', [
            'event'    => $event,
            'invoices' => $invoices,
            'active'   => $active,
            'easybill' => app(EasybillBridge::class)->verfuegbar(Auth::user()),
            // Entwurf oder gleich abschliessen? Steht im Knopf und in der Rueckfrage.
            'easybillAbschliessen' => SettingsService::easybillMode($event->team_id) === 'complete',
            'gutschriftFrei'       => SettingsService::gutschriftModus($event->team_id) === 'free',
            'abzugAktiv'           => SettingsService::schlussrechnungAbzug($event->team_id) === 'positions',
            // Empfaenger der lokalen Entwuerfe: folgt der Rechnungsanschrift des Events
            'empfaenger' => app(EasybillBridge::class)->rechnungsanschrift($event)['company_name'],
        ]);
    }
}
