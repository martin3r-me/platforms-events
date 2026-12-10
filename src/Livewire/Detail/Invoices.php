<?php

namespace Platform\Events\Livewire\Detail;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\InvoiceItem;
use Platform\Events\Services\ActivityLogger;
use Platform\Events\Services\EasybillBridge;
use Platform\Events\Services\QuoteInvoiceConverter;
use Platform\Events\Services\SettingsService;

class Invoices extends Component
{
    public int $eventId;
    public ?int $activeInvoiceId = null;

    public bool $showCreateModal = false;
    public string $newType = 'rechnung';

    /** Rueckmeldung der letzten easybill-Aktion (Fehler bleiben stehen, bis die naechste Aktion laeuft). */
    public ?string $meldung = null;
    public ?string $fehler = null;

    public bool $showItemsModal = false;
    public array $newItem = [
        'name' => '', 'gruppe' => '', 'description' => '',
        'quantity' => 1, 'quantity2' => 0, 'gebinde' => '',
        'unit_price' => 0, 'mwst_rate' => 19, 'total' => 0,
    ];

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
        $this->activeInvoiceId = Invoice::where('event_id', $eventId)
            ->where('is_current', true)
            ->latest('id')
            ->value('id');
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
        $user = Auth::user();

        if (!in_array($this->newType, ['rechnung', 'teilrechnung', 'schlussrechnung'], true)) {
            $this->newType = 'rechnung';
        }

        $invoice = Invoice::create([
            'team_id'          => $event->team_id,
            'user_id'          => $user->id,
            'event_id'         => $event->id,
            'type'             => $this->newType,
            'status'           => 'draft',
            'customer_company' => $event->invoice_to ?: $event->customer ?: '',
            'customer_contact' => $event->invoice_contact ?: '',
            'invoice_date'     => now(),
            'due_date'         => now()->addDays(14),
            'cost_center'      => $event->cost_center ?: '',
            'cost_carrier'     => $event->cost_carrier ?: '',
            'version'          => 1,
            'is_current'       => true,
            'created_by'       => $user->name ?? null,
        ]);

        $this->activeInvoiceId = $invoice->id;
        $this->showCreateModal = false;
        ActivityLogger::log($event, 'invoice', "Rechnungsentwurf ({$invoice->type}) angelegt");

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

    /** PDF des Belegs aus easybill laden. */
    public function pdf(int $invoiceId)
    {
        $this->meldung = null;
        $this->fehler = null;
        $invoice = Invoice::where('event_id', $this->event()->id)->find($invoiceId);
        if (!$invoice) {
            return null;
        }
        $bridge = app(EasybillBridge::class);

        try {
            $pdf = $bridge->pdf($invoice, Auth::user());
        } catch (\Throwable $e) {
            $this->fehler = $bridge->fehlertext($e);
            return null;
        }

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf['inhalt'];
        }, $pdf['name'], ['Content-Type' => $pdf['mime']]);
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

    public function openItems(): void
    {
        if (!$this->activeInvoiceId) return;
        $this->resetNewItem();
        $this->showItemsModal = true;
    }

    public function closeItems(): void
    {
        $this->showItemsModal = false;
    }

    protected function resetNewItem(): void
    {
        $this->newItem = [
            'name' => '', 'gruppe' => '', 'description' => '',
            'quantity' => 1, 'quantity2' => 0, 'gebinde' => '',
            'unit_price' => 0, 'mwst_rate' => 19, 'total' => 0,
        ];
    }

    public function addItem(): void
    {
        if (!$this->activeInvoiceId) return;
        $invoice = Invoice::where('event_id', $this->eventId)->find($this->activeInvoiceId);
        if (!$invoice || !$invoice->istLokalerEntwurf()) return;

        $maxSort = (int) InvoiceItem::where('invoice_id', $invoice->id)->max('sort_order');

        $total = (float) $this->newItem['total'];
        if ($total <= 0) {
            $total = (float) $this->newItem['quantity'] * (float) $this->newItem['unit_price'];
        }

        InvoiceItem::create([
            'team_id'    => $invoice->team_id,
            'user_id'    => Auth::id(),
            'invoice_id' => $invoice->id,
            'gruppe'     => $this->newItem['gruppe'],
            'name'       => $this->newItem['name'],
            'description'=> $this->newItem['description'],
            'quantity'   => (float) $this->newItem['quantity'],
            'quantity2'  => (float) $this->newItem['quantity2'],
            'gebinde'    => $this->newItem['gebinde'],
            'unit_price' => (float) $this->newItem['unit_price'],
            'mwst_rate'  => (int) $this->newItem['mwst_rate'],
            'total'      => $total,
            'sort_order' => $maxSort + 1,
        ]);

        $invoice->recalculate();
        $this->resetNewItem();
        $this->dispatch('rechnungen-geaendert');
    }

    public function deleteItem(int $itemId): void
    {
        if (!$this->activeInvoiceId) return;
        $invoice = Invoice::where('event_id', $this->eventId)->find($this->activeInvoiceId);
        if (!$invoice || !$invoice->istLokalerEntwurf()) return;

        $item = InvoiceItem::where('invoice_id', $invoice->id)->find($itemId);
        if ($item) {
            $item->delete();
            $invoice->recalculate();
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
        ]);
    }
}
