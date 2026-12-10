<?php

namespace Platform\Events\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;

/**
 * Bruecke zu easybill (ueber den Connector in platform-integrations).
 *
 * Rechnungen werden nicht mehr in diesem Modul gestellt: hier entsteht nur der
 * Entwurf mit Positionen, easybill fuehrt den Beleg (Nummer, PDF, Versand,
 * Zahlungen). Diese Klasse kapselt ALLE Aufrufe - der Rest des Moduls kennt
 * easybill nicht. Siehe docs-intern/PLAN-rechnungen-easybill.md.
 *
 * Lose gekoppelt wie CRM und Formulare: fehlt platform-integrations oder die
 * Verbindung, liefert verfuegbar() false und die Oberflaeche zeigt einen Hinweis.
 *
 * Fehler: jede Methode wirft bei Problemen eine Exception. fehlertext() macht
 * daraus eine Meldung fuer die Oberflaeche - keine stillen Fehlschlaege.
 */
class EasybillBridge
{
    private const API_CLASS = 'Platform\\Integrations\\Services\\EasybillApiService';
    private const INTEGRATION_CLASS = 'Platform\\Integrations\\Services\\EasybillIntegrationService';

    public function installiert(): bool
    {
        return class_exists(self::API_CLASS) && class_exists(self::INTEGRATION_CLASS);
    }

    /** Ob der Benutzer eine easybill-Verbindung nutzen kann (eigene oder im Team geteilte). */
    public function verfuegbar($user): bool
    {
        if (!$user || !$this->installiert()) {
            return false;
        }

        try {
            return app(self::INTEGRATION_CLASS)->getConnectionForUser($user) !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    // ------------------------------------------------------------------
    // Uebergeben / Abschliessen / Versenden / Stornieren
    // ------------------------------------------------------------------

    /**
     * Legt den lokalen Entwurf als Beleg in easybill an. Jeder Beleg entsteht
     * dort als Entwurf; $abschliessen fuehrt direkt den zweiten Schritt aus.
     */
    public function uebergeben(Invoice $invoice, $user, bool $abschliessen = false): void
    {
        if ($invoice->easybill_document_id) {
            throw new \RuntimeException('Der Beleg wurde bereits an easybill übergeben.');
        }
        if (!$invoice->istLokalerEntwurf()) {
            throw new \RuntimeException('Nur ein lokaler Entwurf kann übergeben werden.');
        }
        $invoice->loadMissing(['items', 'event']);
        if ($invoice->items->isEmpty()) {
            throw new \RuntimeException('Der Beleg hat keine Positionen.');
        }

        $connection = app(self::INTEGRATION_CLASS)->getConnectionForUser($user);
        if (!$connection) {
            throw new \RuntimeException('Keine easybill-Verbindung vorhanden.');
        }
        $api = app(self::API_CLASS)->forConnection((int) $connection->id);

        $customerId = $this->kunde($invoice, $user, $api, (int) $connection->id);

        $doc = $api->createDocument($user, $this->belegDaten($invoice, $customerId));
        if (empty($doc['id'])) {
            throw new \RuntimeException('easybill hat keinen Beleg zurückgegeben.');
        }

        // Verweis sofort sichern: schlaegt ein Folgeschritt fehl, ist der Beleg
        // drueben trotzdem bekannt und wird nicht doppelt angelegt.
        $invoice->update([
            'easybill_document_id'   => (int) $doc['id'],
            'easybill_customer_id'   => $customerId,
            'easybill_connection_id' => (int) $connection->id,
        ]);
        $this->anwenden($invoice, $doc);

        if ($abschliessen) {
            $this->abschliessen($invoice, $user);
        }
    }

    /** Entwurf drueben festschreiben: vergibt die Belegnummer. */
    public function abschliessen(Invoice $invoice, $user): void
    {
        $doc = $this->api($invoice)->completeDocument($user, $this->belegId($invoice));
        // Nicht jede Antwort traegt den ganzen Beleg - dann den Stand nachladen.
        if (empty($doc['id'])) {
            $doc = $this->api($invoice)->getDocument($user, $this->belegId($invoice));
        }
        $this->anwenden($invoice, $doc);
    }

    /** Beleg per E-Mail ueber easybill versenden. Ohne $empfaenger nimmt easybill die Adresse des Kunden. */
    public function versenden(Invoice $invoice, $user, ?string $empfaenger = null): void
    {
        if ($invoice->easybill_state !== 'done') {
            throw new \RuntimeException('Nur ein abgeschlossener Beleg kann versendet werden.');
        }

        $data = array_filter(['to' => $empfaenger ?: $this->rechnungsMail($invoice)]);
        $this->api($invoice)->sendDocument($user, $this->belegId($invoice), 'email', $data);

        $invoice->update(['sent_at' => now()]);
    }

    /**
     * Abgeschlossenen Beleg stornieren. easybill erzeugt dafuer einen
     * Stornobeleg; der erscheint hier als eigener Eintrag.
     */
    public function stornieren(Invoice $invoice, $user): ?Invoice
    {
        if ($invoice->easybill_state !== 'done') {
            throw new \RuntimeException('Nur ein abgeschlossener Beleg kann storniert werden.');
        }

        $storno = $this->api($invoice)->cancelDocument($user, $this->belegId($invoice));

        $invoice->update([
            'status'             => 'cancelled',
            'easybill_state'     => 'cancelled',
            'easybill_synced_at' => now(),
        ]);

        $stornoId = (int) ($storno['id'] ?? 0);
        if ($stornoId === 0 || $stornoId === (int) $invoice->easybill_document_id) {
            return null;
        }

        $eintrag = Invoice::create([
            'team_id'                => $invoice->team_id,
            'user_id'                => $invoice->user_id,
            'event_id'               => $invoice->event_id,
            'type'                   => 'storno',
            // Zaehlt wie der stornierte Beleg in keiner Kachel mit.
            'status'                 => 'cancelled',
            'customer_company'       => $invoice->customer_company,
            'customer_contact'       => $invoice->customer_contact,
            'cost_center'            => $invoice->cost_center,
            'cost_carrier'           => $invoice->cost_carrier,
            'related_invoice_id'     => $invoice->id,
            'easybill_document_id'   => $stornoId,
            'easybill_customer_id'   => $invoice->easybill_customer_id,
            'easybill_connection_id' => $invoice->easybill_connection_id,
            'version'                => 1,
            'is_current'             => true,
            'created_by'             => $invoice->created_by,
        ]);
        $this->anwenden($eintrag, $storno, statusFest: 'cancelled');

        return $eintrag;
    }

    // ------------------------------------------------------------------
    // PDF / Stand
    // ------------------------------------------------------------------

    /** @return array{inhalt: string, name: string, mime: string} */
    public function pdf(Invoice $invoice, $user): array
    {
        $pdf = $this->api($invoice)->getDocumentPdf($user, $this->belegId($invoice));

        return [
            'inhalt' => base64_decode((string) ($pdf['data_base64'] ?? '')),
            'name'   => 'Rechnung-' . ($invoice->invoice_number ?: 'Entwurf-' . $invoice->id) . '.pdf',
            'mime'   => (string) ($pdf['mime'] ?? 'application/pdf'),
        ];
    }

    /** Stand eines Belegs aus easybill holen (Nummer, Status, Zahlung). Mehrfach aufrufbar. */
    public function standHolen(Invoice $invoice, $user): void
    {
        $this->anwenden($invoice, $this->api($invoice)->getDocument($user, $this->belegId($invoice)));
    }

    /**
     * Stand aller uebergebenen Belege eines Events holen.
     *
     * easybill erlaubt im PLUS-Tarif nur 10 Anfragen pro Minute. Deshalb ab
     * drei Belegen ein Sammelabruf je Kunde statt eines Abrufs je Beleg.
     *
     * @return int Anzahl aktualisierter Belege
     */
    public function standHolenFuerEvent(Event $event, $user): int
    {
        $invoices = Invoice::where('event_id', $event->id)->whereNotNull('easybill_document_id')->get();
        $aktualisiert = 0;

        foreach ($invoices->groupBy(fn (Invoice $i) => $i->easybill_connection_id . ':' . $i->easybill_customer_id) as $gruppe) {
            $erste = $gruppe->first();

            if ($gruppe->count() < 3 || !$erste->easybill_customer_id) {
                foreach ($gruppe as $invoice) {
                    $this->standHolen($invoice, $user);
                    $aktualisiert++;
                }
                continue;
            }

            $docs = $this->belegeDesKunden($erste, $user);
            foreach ($gruppe as $invoice) {
                $doc = $docs->get((int) $invoice->easybill_document_id);
                if ($doc) {
                    $this->anwenden($invoice, $doc);
                } else {
                    // Nicht in der Liste (z. B. archiviert): einzeln nachladen.
                    $this->standHolen($invoice, $user);
                }
                $aktualisiert++;
            }
        }

        return $aktualisiert;
    }

    /** Meldung fuer die Oberflaeche aus einem Fehler der Bruecke oder des Connectors. */
    public function fehlertext(\Throwable $e): string
    {
        return match ((int) $e->getCode()) {
            429     => 'easybill-Limit erreicht (im PLUS-Tarif 10 Anfragen pro Minute). Bitte in einer Minute erneut versuchen.',
            401     => 'easybill lehnt den Zugang ab. Bitte die Verbindung im Integrations-Modul prüfen.',
            404     => 'Der Beleg wurde in easybill nicht gefunden.',
            // Eigene Pruefungen der Bruecke sprechen fuer sich; Meldungen des Connectors bekommen die Herkunft dazu.
            default => $e instanceof \RuntimeException ? $e->getMessage() : 'easybill: ' . $e->getMessage(),
        };
    }

    // ------------------------------------------------------------------
    // Umrechnung
    // ------------------------------------------------------------------

    /**
     * Euro (Dezimalzahl, hier) -> Cent (Ganzzahl, easybill).
     * Die einzige Stelle fuer diese Umrechnung.
     */
    public static function cent(float|int|string|null $euro): int
    {
        return (int) round(((float) $euro) * 100);
    }

    public static function euro(int|float|string|null $cent): float
    {
        return round(((float) $cent) / 100, 2);
    }

    /** @return array<string, mixed> Beleg-Daten fuer POST /documents */
    public function belegDaten(Invoice $invoice, int $customerId): array
    {
        $datum = $invoice->invoice_date ?: now();
        $faellig = $invoice->due_date ? max(0, (int) $datum->copy()->startOfDay()->diffInDays($invoice->due_date->copy()->startOfDay(), false)) : 14;

        $titel = match ($invoice->type) {
            'teilrechnung'    => 'Teilrechnung',
            'schlussrechnung' => 'Schlussrechnung',
            default           => null,
        };

        return array_filter([
            'type'          => $invoice->type === 'gutschrift' ? 'CREDIT' : 'INVOICE',
            'customer_id'   => $customerId,
            'document_date' => $datum->format('Y-m-d'),
            'due_in_days'   => $faellig,
            'title'         => $titel,
            'external_id'   => (string) $invoice->uuid,
            'order_number'  => $invoice->event?->event_number ?: null,
            'service_date'  => $this->leistungszeitraum($invoice->event),
            'text_prefix'   => $invoice->text_prefix ?: null,
            'text'          => $invoice->notes ?: null,
            'items'         => $this->positionen($invoice),
        ] + $this->gesamtrabatt($invoice) + $this->skonto($invoice), fn ($v) => $v !== null && $v !== '');
    }

    /** Gesamtrabatt des Belegs: Prozent als Zahl, Betrag in Cent. */
    private function gesamtrabatt(Invoice $invoice): array
    {
        $rabatt = (float) $invoice->discount;
        if ($rabatt <= 0) {
            return [];
        }

        return $invoice->discount_type === 'amount'
            ? ['discount' => self::cent($rabatt), 'discount_type' => 'AMOUNT']
            : ['discount' => $rabatt, 'discount_type' => 'PERCENT'];
    }

    /** Skonto: Prozent und Frist in Tagen. */
    private function skonto(Invoice $invoice): array
    {
        if ((float) $invoice->cash_allowance <= 0) {
            return [];
        }

        return array_filter([
            'cash_allowance'      => (float) $invoice->cash_allowance,
            'cash_allowance_days' => $invoice->cash_allowance_days ?: null,
        ], fn ($v) => $v !== null);
    }

    /**
     * Rechnungspositionen -> items[].
     *
     * easybill rechnet Menge x Einzelpreis (abzueglich Rabatt) selbst. Der
     * lokale Gesamtpreis kann davon abweichen (von Hand gesetzter Betrag,
     * Rabatt als fester Betrag). Damit der Beleg drueben auf den Cent
     * denselben Betrag traegt, gibt es drei Wege:
     *   - Zeile geht ohne Rabatt auf            -> Menge x Einzelpreis
     *   - Zeile geht mit Prozent-Rabatt auf     -> dazu discount/PERCENT
     *   - alles andere                          -> 1 x Gesamtbetrag, die
     *     Rechnung dahinter (Menge, Preis, Rabatt) steht im Text
     *
     * @return array<int, array<string, mixed>>
     */
    public function positionen(Invoice $invoice): array
    {
        $out = [];
        foreach ($invoice->items as $item) {
            $menge = \Platform\Events\Models\InvoiceItem::menge((float) $item->quantity, (float) $item->quantity2);
            $einzel = self::cent($item->unit_price);
            $gesamt = self::cent($item->total);
            $basis = (int) round($menge * $einzel);
            $rabatt = (float) $item->discount;
            $prozent = $rabatt > 0 && $item->discount_type !== 'amount';
            $einheit = trim((string) $item->gebinde);

            $text = trim((string) $item->name);
            if (trim((string) $item->description) !== '') {
                $text .= "\n" . trim((string) $item->description);
            }

            $position = ['type' => 'POSITION', 'vat_percent' => (int) $item->mwst_rate];

            if ($menge > 0 && $rabatt <= 0 && $basis === $gesamt) {
                $position += ['quantity' => $menge, 'single_price_net' => $einzel];
            } elseif ($menge > 0 && $prozent && (int) round($basis * (1 - $rabatt / 100)) === $gesamt) {
                $position += ['quantity' => $menge, 'single_price_net' => $einzel, 'discount' => $rabatt, 'discount_type' => 'PERCENT'];
            } else {
                $position += ['quantity' => 1, 'single_price_net' => $gesamt];
                if ($menge > 0 && $einzel !== 0) {
                    $text .= "\n" . self::zahl($menge) . ($einheit !== '' ? ' ' . $einheit : '')
                        . ' à ' . number_format((float) $item->unit_price, 2, ',', '.') . ' €';
                    if ($rabatt > 0 && $basis - $gesamt === self::cent(\Platform\Events\Models\InvoiceItem::rabattBetrag($basis / 100, $rabatt, $item->discount_type))) {
                        $text .= ', abzüglich Rabatt ' . ($prozent
                            ? self::zahl($rabatt) . ' %'
                            : number_format($rabatt, 2, ',', '.') . ' €');
                    }
                }
            }

            if (isset($position['quantity']) && $position['quantity'] !== 1 && $einheit !== '') {
                $position['unit'] = $einheit;
            }

            $position['description'] = $text !== '' ? $text : 'Position';
            $out[] = $position;
        }

        return $out;
    }

    /** Zahl ohne ueberfluessige Nachkommastellen: 3 statt 3,00, 2,5 statt 2,50. */
    private static function zahl(float $wert): string
    {
        return rtrim(rtrim(number_format($wert, 2, ',', '.'), '0'), ',');
    }

    /**
     * Rueckmeldung aus easybill auf den lokalen Beleg uebertragen.
     * Der Status der Oberflaeche wird nur noch von hier gesetzt.
     *
     * 'sent' heisst lokal: abgeschlossen und offen. Ob der Beleg schon
     * verschickt wurde, steht in sent_at.
     */
    public function anwenden(Invoice $invoice, array $doc, ?string $statusFest = null): void
    {
        $entwurf = (bool) ($doc['is_draft'] ?? false);
        $storniert = strtoupper((string) ($doc['status'] ?? '')) === 'CANCEL' || !empty($doc['cancel_id']);
        $zustand = $entwurf ? 'draft' : ($storniert ? 'cancelled' : 'done');

        $daten = ['easybill_state' => $zustand, 'easybill_synced_at' => now()];

        if (!$entwurf && !empty($doc['number'])) {
            $daten['invoice_number'] = (string) $doc['number'];
        }
        if (isset($doc['amount'])) {
            $daten['brutto'] = abs(self::euro($doc['amount']));
        }
        if (isset($doc['amount_net'])) {
            $daten['netto'] = abs(self::euro($doc['amount_net']));
        }
        if (!empty($doc['document_date'])) {
            $daten['invoice_date'] = Carbon::parse($doc['document_date'])->toDateString();
        }
        if (!empty($doc['due_date'])) {
            $daten['due_date'] = Carbon::parse($doc['due_date'])->toDateString();
        }

        $bezahlt = !empty($doc['paid_at'])
            || (isset($doc['amount'], $doc['paid_amount']) && (int) $doc['amount'] > 0 && (int) $doc['paid_amount'] >= (int) $doc['amount']);
        $faellig = $daten['due_date'] ?? $invoice->due_date?->toDateString();

        if ($statusFest !== null) {
            $daten['status'] = $statusFest;
        } elseif ($entwurf) {
            $daten['status'] = 'draft';
        } elseif ($storniert) {
            $daten['status'] = 'cancelled';
        } elseif ($bezahlt) {
            $daten['status'] = 'paid';
            $daten['payment_date'] = !empty($doc['paid_at']) ? Carbon::parse($doc['paid_at'])->toDateString() : now()->toDateString();
        } elseif ($faellig && Carbon::parse($faellig)->endOfDay()->isPast()) {
            $daten['status'] = 'overdue';
        } else {
            $daten['status'] = 'sent';
        }

        if (!$invoice->sent_at && !empty($doc['last_postbox_id'])) {
            $daten['sent_at'] = now();
        }

        $invoice->update($daten);
    }

    // ------------------------------------------------------------------
    // Intern
    // ------------------------------------------------------------------

    /** Connector mit der Verbindung, ueber die der Beleg uebergeben wurde. */
    private function api(Invoice $invoice)
    {
        if (!$this->installiert()) {
            throw new \RuntimeException('Das Integrations-Modul ist nicht installiert.');
        }

        return app(self::API_CLASS)->forConnection($invoice->easybill_connection_id ?: null);
    }

    private function belegId(Invoice $invoice): int
    {
        if (!$invoice->easybill_document_id) {
            throw new \RuntimeException('Der Beleg wurde noch nicht an easybill übergeben.');
        }

        return (int) $invoice->easybill_document_id;
    }

    /** Alle Belege des Kunden in einem Abruf, nach Beleg-Id. */
    private function belegeDesKunden(Invoice $invoice, $user): Collection
    {
        $antwort = $this->api($invoice)->listDocuments($user, [
            'customer_id' => (int) $invoice->easybill_customer_id,
            'limit'       => 1000,
        ]);
        $items = $antwort['items'] ?? (array_is_list($antwort) ? $antwort : []);

        return collect($items)->filter(fn ($d) => is_array($d) && !empty($d['id']))->keyBy(fn ($d) => (int) $d['id']);
    }

    /**
     * Kunde in easybill bestimmen, in dieser Reihenfolge:
     *   1. derselbe Rechnungsempfaenger (CRM-Firma) wurde ueber diese Verbindung
     *      schon einmal abgerechnet -> dessen easybill-Kunde
     *   2. Kunde mit exakt diesem Firmennamen existiert in easybill
     *   3. neu anlegen
     * So legt ein zweiter Beleg fuer dieselbe Firma keinen zweiten Kunden an.
     */
    private function kunde(Invoice $invoice, $user, $api, int $connectionId): int
    {
        $event = $invoice->event;
        $firma = $this->rechnungsFirma($invoice);
        if ($firma['company_name'] === '') {
            throw new \RuntimeException('Die Rechnungsanschrift fehlt: bitte am Event eine Firma als Rechnungsempfänger wählen.');
        }

        if ($event?->invoice_crm_company_id) {
            $bekannt = Invoice::query()
                ->where('team_id', $invoice->team_id)
                ->where('easybill_connection_id', $connectionId)
                ->whereNotNull('easybill_customer_id')
                ->whereHas('event', fn ($q) => $q->where('invoice_crm_company_id', $event->invoice_crm_company_id))
                ->latest('id')
                ->value('easybill_customer_id');
            if ($bekannt) {
                return (int) $bekannt;
            }
        }

        $treffer = $api->listCustomers($user, ['company_name' => $firma['company_name'], 'limit' => 10]);
        foreach (($treffer['items'] ?? (array_is_list($treffer) ? $treffer : [])) as $kunde) {
            if (is_array($kunde) && !empty($kunde['id'])
                && mb_strtolower(trim((string) ($kunde['company_name'] ?? ''))) === mb_strtolower($firma['company_name'])) {
                return (int) $kunde['id'];
            }
        }

        $neu = $api->createCustomer($user, array_filter($firma, fn ($v) => $v !== null && $v !== '' && $v !== []));
        if (empty($neu['id'])) {
            throw new \RuntimeException('easybill hat keinen Kunden zurückgegeben.');
        }

        return (int) $neu['id'];
    }

    /**
     * Rechnungsempfaenger als easybill-Kundendaten: aus der CRM-Firma des
     * Events (Name, Hauptanschrift, Haupt-E-Mail), sonst der Freitext am Beleg.
     *
     * @return array{company_name: string, street: ?string, zip_code: ?string, city: ?string, country: ?string, emails: array<int, string>, vat_identifier: ?string}
     */
    private function rechnungsFirma(Invoice $invoice): array
    {
        $daten = [
            'company_name'   => trim((string) $invoice->customer_company),
            'street'         => null,
            'zip_code'       => null,
            'city'           => null,
            'country'        => null,
            'emails'         => [],
            'vat_identifier' => null,
        ];

        $crm = $this->crmFirma($invoice);
        if (!$crm) {
            return $daten;
        }

        $name = $crm->legal_name ?: ($crm->name ?: $crm->trading_name);
        if ($name) {
            $daten['company_name'] = trim((string) $name);
        }
        $daten['vat_identifier'] = $crm->vat_number ?: null;

        try {
            $adresse = $crm->postalAddresses()->where('is_active', true)->orderByDesc('is_primary')->first();
            if ($adresse) {
                $daten['street'] = trim($adresse->street . ' ' . $adresse->house_number) ?: null;
                $daten['zip_code'] = $adresse->postal_code ?: null;
                $daten['city'] = $adresse->city ?: null;
                $code = strtoupper((string) ($adresse->country?->code ?? ''));
                $daten['country'] = strlen($code) === 2 ? $code : null;
            }
            $mail = $crm->emailAddresses()->where('is_active', true)->orderByDesc('is_primary')->value('email_address');
            if ($mail) {
                $daten['emails'] = [(string) $mail];
            }
        } catch (\Throwable $e) {
            // Anschrift ist Beiwerk: fehlt sie im CRM, reicht der Firmenname.
        }

        return $daten;
    }

    private function rechnungsMail(Invoice $invoice): ?string
    {
        $crm = $this->crmFirma($invoice);
        if (!$crm) {
            return null;
        }

        try {
            return $crm->emailAddresses()->where('is_active', true)->orderByDesc('is_primary')->value('email_address') ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function crmFirma(Invoice $invoice)
    {
        $id = $invoice->event?->invoice_crm_company_id;
        $class = '\\Platform\\Crm\\Models\\CrmCompany';
        if (!$id || !class_exists($class)) {
            return null;
        }

        try {
            return $class::find($id);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Leistungszeitraum = Veranstaltungszeitraum. */
    private function leistungszeitraum(?Event $event): ?array
    {
        if (!$event || !$event->start_date) {
            return null;
        }

        $von = $event->start_date->format('Y-m-d');
        $bis = $event->end_date?->format('Y-m-d');

        return $bis && $bis !== $von
            ? ['type' => 'SERVICE', 'date_from' => $von, 'date_to' => $bis]
            : ['type' => 'SERVICE', 'date' => $von];
    }
}
