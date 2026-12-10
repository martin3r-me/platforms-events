<?php

namespace Platform\Events\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\InvoiceItem;
use Platform\Events\Models\Quote;
use Platform\Events\Models\QuoteItem;

/**
 * Bruecke zu easybill (ueber den Connector in platform-integrations).
 *
 * Rechnungen werden nicht mehr in diesem Modul gestellt: hier entsteht nur der
 * Entwurf mit Positionen, easybill fuehrt den Beleg (Nummer, PDF, Versand,
 * Zahlungen). Siehe docs-intern/PLAN-rechnungen-easybill.md.
 *
 * Angebote bleiben dagegen hier (Darstellung, PDF, Versand an den Kunden).
 * Eine Angebots-Version wird nur zusaetzlich fuer die Buchhaltung als Beleg
 * in easybill angelegt, damit dort eine Rechnung darauf aufbauen kann.
 *
 * Diese Klasse kapselt ALLE Aufrufe - der Rest des Moduls kennt easybill nicht.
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

        $this->anlegen($invoice, $user);

        if ($abschliessen) {
            $this->abschliessen($invoice, $user);
        }
    }

    /**
     * Geaenderten Entwurf erneut nach easybill bringen. Geht nur, solange der
     * Beleg dort noch Entwurf ist.
     *
     * Der Entwurf wird drueben ERSETZT, nicht ueberschrieben: erst entsteht der
     * neue Entwurf, dann wird der alte geloescht. So steht in easybill immer
     * genau der Stand von hier - unabhaengig davon, wie easybill ein
     * Ueberschreiben von Positionen behandelt. Ein Entwurf hat keine Nummer,
     * es geht dabei also nichts verloren ausser dem, was von Hand im alten
     * Entwurf in easybill ergaenzt wurde.
     *
     * Der Empfaenger wird dabei neu bestimmt: wurde die Rechnungsanschrift
     * geaendert, geht der neue Entwurf an den neuen Kunden.
     */
    public function aktualisieren(Invoice $invoice, $user): void
    {
        if (!$invoice->istEntwurfInEasybill()) {
            throw new \RuntimeException('Der Beleg ist in easybill kein Entwurf mehr und lässt sich nicht mehr ändern.');
        }
        $altId = $this->belegId($invoice);
        $altApi = $this->api($invoice);

        $alt = $this->entwurfPruefen($altApi, $altId, $user);
        if ($alt !== null && !($alt['is_draft'] ?? false)) {
            // easybill_dirty_at leeren, damit anwenden() die Betraege von drueben uebernimmt
            $invoice->update(['easybill_dirty_at' => null]);
            $this->anwenden($invoice, $alt);
            throw new \RuntimeException('Der Beleg ist in easybill inzwischen abgeschlossen'
                . (!empty($alt['number']) ? ' (Nr. ' . $alt['number'] . ')' : '')
                . ' und lässt sich nicht mehr ändern. Der Stand wurde aktualisiert.');
        }

        $this->anlegen($invoice, $user);

        if ($alt !== null) {
            try {
                $altApi->deleteDocument($user, $altId);
            } catch (\Throwable $e) {
                throw new \RuntimeException('Der neue Stand liegt in easybill. Der alte Entwurf (ID ' . $altId
                    . ') konnte dort aber nicht gelöscht werden – bitte in easybill von Hand löschen. (' . $e->getMessage() . ')');
            }
        }
    }

    /**
     * Beleg in easybill anlegen und am lokalen Beleg vermerken: Kunde
     * bestimmen, Entwurf anlegen, Verweise speichern, Rueckmeldung anwenden.
     */
    private function anlegen(Invoice $invoice, $user): void
    {
        $invoice->load(['items', 'event']);
        if ($invoice->items->isEmpty()) {
            throw new \RuntimeException('Der Beleg hat keine Positionen.');
        }

        $connection = app(self::INTEGRATION_CLASS)->getConnectionForUser($user);
        if (!$connection) {
            throw new \RuntimeException('Keine easybill-Verbindung vorhanden.');
        }
        $api = app(self::API_CLASS)->forConnection((int) $connection->id);

        // Lokaler Entwurf: der Freitext am Beleg zaehlt mit. Nach der ersten
        // Uebergabe steht dort der festgehaltene Kunde - dann gilt wieder die
        // Rechnungsanschrift des Events.
        $empfaenger = $this->empfaenger($invoice->event, $invoice->easybill_document_id ? '' : (string) $invoice->customer_company);
        $customerId = $this->kunde((int) $invoice->team_id, $empfaenger, $user, $api, (int) $connection->id);

        $daten = $this->belegDaten($invoice, $customerId);
        $bezug = $this->angebotsBezug($invoice, (int) $connection->id);
        try {
            $doc = $api->createDocument($user, $daten + ($bezug ? ['ref_id' => $bezug] : []));
        } catch (\Throwable $e) {
            // Der Bezug aufs Angebot ist Beiwerk. Lehnt easybill ihn ab, entsteht
            // die Rechnung ohne ihn - sie soll daran nicht scheitern.
            if (!$bezug || !in_array((int) $e->getCode(), [400, 404, 409, 422], true)) {
                throw $e;
            }
            $doc = $api->createDocument($user, $daten);
        }
        if (empty($doc['id'])) {
            throw new \RuntimeException('easybill hat keinen Beleg zurückgegeben.');
        }

        // Verweis sofort sichern: schlaegt ein Folgeschritt fehl, ist der Beleg
        // drueben trotzdem bekannt und wird nicht doppelt angelegt.
        $invoice->update([
            'easybill_document_id'   => (int) $doc['id'],
            'easybill_customer_id'   => $customerId,
            'easybill_connection_id' => (int) $connection->id,
            'easybill_dirty_at'      => null,
            // Empfaenger festhalten, wie er uebergeben wurde: aendert sich danach
            // die Rechnungsanschrift am Event, bleibt der Beleg bei seinem Kunden.
            'customer_company'       => $this->firmaDaten($empfaenger)['company_name'],
        ]);
        $this->anwenden($invoice, $doc);
    }

    /**
     * Stand eines Belegs holen, der Entwurf sein sollte. null, wenn es ihn
     * in easybill nicht mehr gibt (404); andere Fehler gehen durch.
     */
    private function entwurfPruefen($api, int $id, $user): ?array
    {
        try {
            return $api->getDocument($user, $id);
        } catch (\Throwable $e) {
            if ((int) $e->getCode() !== 404) {
                throw $e;
            }

            return null;
        }
    }

    /** Entwurf drueben festschreiben: vergibt die Belegnummer. */
    public function abschliessen(Invoice $invoice, $user): void
    {
        if ($invoice->hatOffeneAenderungen()) {
            throw new \RuntimeException('Es gibt Änderungen, die noch nicht in easybill stehen. Bitte erst „easybill aktualisieren“, dann abschließen.');
        }

        $doc = $this->api($invoice)->completeDocument($user, $this->belegId($invoice));
        // Nicht jede Antwort traegt den ganzen Beleg - dann den Stand nachladen.
        if (empty($doc['id'])) {
            $doc = $this->api($invoice)->getDocument($user, $this->belegId($invoice));
        }
        $this->anwenden($invoice, $doc);
    }

    /**
     * Entwurf loeschen - in easybill und hier. Geht nur, solange der Beleg
     * dort wirklich noch Entwurf ist: vor dem Loeschen wird der Stand frisch
     * geholt, denn der Beleg kann in easybill inzwischen abgeschlossen sein.
     * Ein abgeschlossener Beleg laesst sich nicht loeschen, nur stornieren.
     */
    public function entwurfLoeschen(Invoice $invoice, $user): void
    {
        if ($invoice->easybill_state !== 'draft') {
            throw new \RuntimeException('Nur ein Entwurf kann gelöscht werden. Ein abgeschlossener Beleg lässt sich nur stornieren.');
        }
        $id = $this->belegId($invoice);
        $api = $this->api($invoice);

        $doc = $this->entwurfPruefen($api, $id, $user); // null: in easybill schon weg, dann nur hier aufraeumen

        if ($doc !== null) {
            if (!($doc['is_draft'] ?? false)) {
                $invoice->update(['easybill_dirty_at' => null]);
                $this->anwenden($invoice, $doc);
                throw new \RuntimeException('Der Beleg ist in easybill inzwischen abgeschlossen'
                    . (!empty($doc['number']) ? ' (Nr. ' . $doc['number'] . ')' : '')
                    . ' und kann nicht mehr gelöscht werden. Der Stand wurde aktualisiert.');
            }
            $api->deleteDocument($user, $id);
        }

        $invoice->delete();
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
    public function pdf(Invoice|Quote $invoice, $user): array
    {
        $pdf = $this->api($invoice)->getDocumentPdf($user, $this->belegId($invoice));

        $name = $invoice instanceof Quote
            ? 'Angebot-' . ($invoice->easybill_number ?: 'Entwurf-' . $invoice->id)
            : ($invoice->type === 'gutschrift' ? 'Gutschrift-' : 'Rechnung-') . ($invoice->invoice_number ?: 'Entwurf-' . $invoice->id);

        return [
            'inhalt' => base64_decode((string) ($pdf['data_base64'] ?? '')),
            'name'   => $name . '.pdf',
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
    // Angebote (nur fuer die Buchhaltung - der Kunde bekommt das Angebot von hier)
    // ------------------------------------------------------------------

    /**
     * Legt die Angebots-Version als Beleg vom Typ Angebot in easybill an.
     * Inhalt ist der aktuelle Angebotsstand des Events (die Positionen
     * haengen an den Tagen, nicht an der Version).
     */
    public function angebotUebergeben(Quote $quote, $user, bool $abschliessen = false): void
    {
        if ($quote->easybill_document_id) {
            throw new \RuntimeException('Das Angebot liegt bereits in easybill.');
        }

        $this->angebotAnlegen($quote, $user);

        if ($abschliessen) {
            $this->angebotAbschliessen($quote, $user);
        }
    }

    /**
     * Angebotsstand erneut nach easybill bringen. Geht nur, solange der Beleg
     * dort noch Entwurf ist - danach braucht es eine neue Version. Wie bei der
     * Rechnung wird der Entwurf ersetzt: neuen anlegen, alten loeschen.
     */
    public function angebotAktualisieren(Quote $quote, $user): void
    {
        if ($quote->easybill_state !== 'draft') {
            throw new \RuntimeException('Der Beleg ist in easybill abgeschlossen und lässt sich nicht mehr ändern. Für einen neuen Stand bitte eine neue Angebots-Version anlegen und übergeben.');
        }
        $altId = $this->belegId($quote);
        $altApi = $this->api($quote);

        $alt = $this->entwurfPruefen($altApi, $altId, $user);
        if ($alt !== null && !($alt['is_draft'] ?? false)) {
            $this->angebotAnwenden($quote, $alt);
            throw new \RuntimeException('Das Angebot ist in easybill inzwischen abgeschlossen und lässt sich nicht mehr ändern. Der Stand wurde aktualisiert. Für einen neuen Stand bitte eine neue Angebots-Version anlegen und übergeben.');
        }

        $this->angebotAnlegen($quote, $user);

        if ($alt !== null) {
            try {
                $altApi->deleteDocument($user, $altId);
            } catch (\Throwable $e) {
                throw new \RuntimeException('Der neue Stand liegt in easybill. Der alte Entwurf (ID ' . $altId
                    . ') konnte dort aber nicht gelöscht werden – bitte in easybill von Hand löschen. (' . $e->getMessage() . ')');
            }
        }
    }

    /** Angebot in easybill anlegen und an der Angebots-Version vermerken. */
    private function angebotAnlegen(Quote $quote, $user): void
    {
        $quote->load('event');
        $items = $this->angebotsPositionen($quote);
        if (!array_filter($items, fn ($i) => $i['type'] === 'POSITION')) {
            throw new \RuntimeException('Das Angebot hat keine Positionen mit Preis.');
        }

        $connection = app(self::INTEGRATION_CLASS)->getConnectionForUser($user);
        if (!$connection) {
            throw new \RuntimeException('Keine easybill-Verbindung vorhanden.');
        }
        $api = app(self::API_CLASS)->forConnection((int) $connection->id);

        $customerId = $this->kunde((int) $quote->team_id, $this->empfaenger($quote->event), $user, $api, (int) $connection->id);

        $doc = $api->createDocument($user, $this->angebotsDaten($quote, $customerId, $items));
        if (empty($doc['id'])) {
            throw new \RuntimeException('easybill hat keinen Beleg zurückgegeben.');
        }

        $quote->update([
            'easybill_document_id'   => (int) $doc['id'],
            'easybill_customer_id'   => $customerId,
            'easybill_connection_id' => (int) $connection->id,
        ]);
        $this->angebotAnwenden($quote, $doc);
    }

    /** Angebot drueben festschreiben: easybill vergibt die Angebotsnummer. */
    public function angebotAbschliessen(Quote $quote, $user): void
    {
        $doc = $this->api($quote)->completeDocument($user, $this->belegId($quote));
        if (empty($doc['id'])) {
            $doc = $this->api($quote)->getDocument($user, $this->belegId($quote));
        }
        $this->angebotAnwenden($quote, $doc);
    }

    public function angebotStandHolen(Quote $quote, $user): void
    {
        $this->angebotAnwenden($quote, $this->api($quote)->getDocument($user, $this->belegId($quote)));
    }

    /**
     * Rueckmeldung aus easybill am Angebot festhalten. Der Status des Angebots
     * selbst (Entwurf, versendet, angenommen) gehoert dem Kundenweg hier und
     * bleibt unberuehrt.
     */
    public function angebotAnwenden(Quote $quote, array $doc): void
    {
        $entwurf = (bool) ($doc['is_draft'] ?? false);
        $storniert = strtoupper((string) ($doc['status'] ?? '')) === 'CANCEL' || !empty($doc['cancel_id']);

        $daten = [
            'easybill_state'     => $entwurf ? 'draft' : ($storniert ? 'cancelled' : 'done'),
            'easybill_synced_at' => now(),
        ];
        if (!$entwurf && !empty($doc['number'])) {
            $daten['easybill_number'] = (string) $doc['number'];
        }

        $quote->update($daten);
    }

    /** @return array<string, mixed> Beleg-Daten fuer ein Angebot */
    public function angebotsDaten(Quote $quote, int $customerId, ?array $items = null): array
    {
        $event = $quote->event;
        $text = $quote->valid_until ? 'Gültig bis ' . $quote->valid_until->format('d.m.Y') . '.' : null;

        return array_filter([
            'type'          => 'OFFER',
            'customer_id'   => $customerId,
            'document_date' => now()->format('Y-m-d'),
            'title'         => trim('Angebot ' . ($event?->name ?? '') . ' (v' . (int) $quote->version . ')'),
            'external_id'   => (string) $quote->uuid,
            'order_number'  => $event?->event_number ?: null,
            'service_date'  => $this->leistungszeitraum($event),
            'text'          => $text,
            'items'         => $items ?? $this->angebotsPositionen($quote),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Aktueller Angebotsstand des Events als items[]: je Tag und Vorgang eine
     * Textzeile als Ueberschrift, darunter die Positionen mit Preis.
     * Text-Bausteine (Headline, Trenntext, Speisentexte) bleiben weg - der
     * Beleg in easybill ist fuer die Buchhaltung, nicht fuer den Kunden.
     *
     * Betraege gehen immer netto hinueber. Steht das Angebot im Brutto-Modus,
     * wird zurueckgerechnet; dabei kann je Zeile ein Cent Rundung entstehen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function angebotsPositionen(Quote $quote): array
    {
        $event = $quote->event;
        if (!$event) {
            return [];
        }

        $days = $event->days()->orderBy('sort_order')->get();
        $quoteItems = QuoteItem::whereIn('event_day_id', $days->pluck('id'))->with('posList')->orderBy('sort_order')->get()->groupBy('event_day_id');

        $bausteine = collect(SettingsService::bausteine($event->team_id))
            ->map(fn ($b) => mb_strtolower(trim((string) ($b['name'] ?? ''))))
            ->filter()
            ->all();
        $brutto = (string) ($event->quote_price_mode ?? 'netto') === 'brutto';

        $out = [];
        foreach ($days as $day) {
            foreach ($quoteItems->get($day->id, collect()) as $quoteItem) {
                $zeilen = [];
                foreach ($quoteItem->posList as $pos) {
                    if (in_array(mb_strtolower(trim((string) $pos->gruppe)), $bausteine, true)) {
                        continue;
                    }
                    $mwst = (int) preg_replace('/\D/', '', (string) $pos->mwst);
                    $teiler = $brutto && $mwst > 0 ? 1 + $mwst / 100 : 1;

                    $zeilen[] = $this->zeile(
                        name: (string) $pos->name,
                        beschreibung: (string) $pos->inhalt,
                        menge: (float) ($pos->anz ?: 1),
                        menge2: (float) ($pos->anz2 ?: 0),
                        einzel: self::cent((float) $pos->preis / $teiler),
                        gesamt: self::cent((float) $pos->gesamt / $teiler),
                        mwst: $mwst,
                        einheit: (string) $pos->gebinde,
                    );
                }
                if ($zeilen) {
                    $out[] = ['type' => 'TEXT', 'description' => $this->tagTitel($day) . ' · ' . ($quoteItem->typ ?: 'Positionen')];
                    array_push($out, ...$zeilen);
                }
            }
        }

        return $out;
    }

    private function tagTitel($day): string
    {
        $datum = $day->datum ?? $day->date ?? null;
        try {
            $datum = $datum ? Carbon::parse($datum)->format('d.m.Y') : null;
        } catch (\Throwable $e) {
            $datum = null;
        }

        return trim((string) ($day->label ?? $day->name ?? 'Tag') . ($datum ? ' ' . $datum : ''));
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
     * @return array<int, array<string, mixed>>
     */
    public function positionen(Invoice $invoice): array
    {
        $out = [];
        foreach ($invoice->items as $item) {
            $out[] = $this->zeile(
                name: (string) $item->name,
                beschreibung: (string) $item->description,
                menge: (float) $item->quantity,
                menge2: (float) $item->quantity2,
                einzel: self::cent($item->unit_price),
                gesamt: self::cent($item->total),
                mwst: (int) $item->mwst_rate,
                einheit: (string) $item->gebinde,
                rabatt: (float) $item->discount,
                rabattArt: (string) $item->discount_type,
            );
        }

        return $out;
    }

    /**
     * Eine Zeile als easybill-Position.
     *
     * easybill rechnet Menge x Einzelpreis (abzueglich Rabatt) selbst. Der
     * lokale Gesamtpreis kann davon abweichen (von Hand gesetzter Betrag,
     * Rabatt als fester Betrag, zweite Menge nur als Angabe). Damit der Beleg
     * drueben auf den Cent denselben Betrag traegt, gibt es drei Wege:
     *   - Zeile geht ohne Rabatt auf            -> Menge x Einzelpreis
     *   - Zeile geht mit Prozent-Rabatt auf     -> dazu discount/PERCENT
     *   - alles andere                          -> 1 x Gesamtbetrag, die
     *     Rechnung dahinter (Menge, Preis, Rabatt) steht im Text
     *
     * Betraege in Cent, netto.
     */
    private function zeile(string $name, string $beschreibung, float $menge, float $menge2, int $einzel, int $gesamt, int $mwst, string $einheit = '', float $rabatt = 0, string $rabattArt = 'percent'): array
    {
        $einheit = trim($einheit);
        $prozent = $rabatt > 0 && $rabattArt !== 'amount';

        $text = trim($name);
        if (trim($beschreibung) !== '') {
            $text .= "\n" . trim($beschreibung);
        }

        // Mengen, die in Frage kommen: mit zweiter Menge multipliziert, sonst die erste allein.
        $mengen = $menge2 > 0 ? [$menge * $menge2, $menge] : [$menge];
        $position = ['type' => 'POSITION', 'vat_percent' => $mwst];
        $passt = null;

        foreach ($mengen as $m) {
            $basis = (int) round($m * $einzel);
            if ($m > 0 && $rabatt <= 0 && $basis === $gesamt) {
                $passt = ['quantity' => $m, 'single_price_net' => $einzel];
                break;
            }
            if ($m > 0 && $prozent && (int) round($basis * (1 - $rabatt / 100)) === $gesamt) {
                $passt = ['quantity' => $m, 'single_price_net' => $einzel, 'discount' => $rabatt, 'discount_type' => 'PERCENT'];
                break;
            }
        }

        if ($passt) {
            $position += $passt;
            if ($einheit !== '') {
                $position['unit'] = $einheit;
            }
        } else {
            $position += ['quantity' => 1, 'single_price_net' => $gesamt];
            $m = $mengen[0];
            if ($m > 0 && $einzel !== 0) {
                $basis = (int) round($m * $einzel);
                $text .= "\n" . self::zahl($m) . ($einheit !== '' ? ' ' . $einheit : '')
                    . ' à ' . number_format($einzel / 100, 2, ',', '.') . ' €';
                if ($rabatt > 0 && $basis - $gesamt === self::cent(InvoiceItem::rabattBetrag($basis / 100, $rabatt, $rabattArt))) {
                    $text .= ', abzüglich Rabatt ' . ($prozent
                        ? self::zahl($rabatt) . ' %'
                        : number_format($rabatt, 2, ',', '.') . ' €');
                }
            }
        }

        $position['description'] = $text !== '' ? $text : 'Position';

        return $position;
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
        // Solange lokale Aenderungen noch nicht in easybill stehen, gelten die
        // Betraege und Daten von hier - sonst wuerde "Stand aktualisieren" sie
        // mit dem alten Stand von drueben ueberschreiben.
        if (!$invoice->hatOffeneAenderungen()) {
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
    private function api(Invoice|Quote $invoice)
    {
        if (!$this->installiert()) {
            throw new \RuntimeException('Das Integrations-Modul ist nicht installiert.');
        }

        return app(self::API_CLASS)->forConnection($invoice->easybill_connection_id ?: null);
    }

    private function belegId(Invoice|Quote $invoice): int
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
     * Rechnungsanschrift eines Events, so wie sie an easybill geht - fuer die
     * Anzeige in der Kachel „Rechnungsanschrift". Braucht kein easybill, nur
     * (wenn vorhanden) das CRM.
     *
     * quelle: 'rechnung' = Rechnungsempfaenger am Event, 'kunde' = Rueckfall
     * auf den Kunden der Veranstaltung, 'leer' = niemand gewaehlt.
     *
     * @return array{company_name: string, street: ?string, zip_code: ?string, city: ?string, country: ?string, emails: array<int, string>, vat_identifier: ?string, crm_id: ?int, quelle: string, anschrift_art: string, email_herkunft: string}
     */
    public function rechnungsanschrift(Event $event): array
    {
        $empfaenger = $this->empfaenger($event);
        $eigener = $event->invoice_crm_company_id || trim((string) $event->invoice_to) !== '';
        [$daten, $herkunft] = $this->firmaDatenMitHerkunft($empfaenger);

        return $daten + [
            'crm_id'          => $empfaenger['crm_id'],
            'quelle'          => $empfaenger['name'] === '' && !$empfaenger['crm_id'] ? 'leer' : ($eigener ? 'rechnung' : 'kunde'),
            'anschrift_art'   => $herkunft['anschrift'],   // rechnung | haupt | ''
            'email_herkunft'  => $herkunft['email'],       // firma_rechnung | ansprechpartner | firma | ''
        ];
    }

    /**
     * Empfaenger eines Belegs: die CRM-Firma des Rechnungsempfaengers am
     * Event, sonst der Kunde des Events. Ein frei eingetragener
     * Rechnungsempfaenger ohne CRM-Firma gilt als eigener Name.
     *
     * contact_id ist der Rechnungs-Ansprechpartner des Events (fuer die E-Mail).
     *
     * @return array{crm_id: ?int, name: string, contact_id: ?int}
     */
    private function empfaenger(?Event $event, string $freitext = ''): array
    {
        if (!$event) {
            return ['crm_id' => null, 'name' => trim($freitext), 'contact_id' => null];
        }
        $kontakt = $event->invoice_crm_contact_id ? (int) $event->invoice_crm_contact_id : null;

        if ($event->invoice_crm_company_id) {
            return ['crm_id' => (int) $event->invoice_crm_company_id, 'name' => trim($freitext ?: (string) $event->invoice_to), 'contact_id' => $kontakt];
        }
        if (trim((string) $event->invoice_to) !== '') {
            return ['crm_id' => null, 'name' => trim($freitext ?: (string) $event->invoice_to), 'contact_id' => $kontakt];
        }

        return ['crm_id' => $event->crm_company_id ? (int) $event->crm_company_id : null, 'name' => trim($freitext ?: (string) $event->customer), 'contact_id' => $kontakt];
    }

    /**
     * Kunde in easybill bestimmen, in dieser Reihenfolge:
     *   1. derselbe Empfaenger (CRM-Firma) hat ueber diese Verbindung schon
     *      einen Beleg bekommen (Rechnung oder Angebot) -> dessen easybill-Kunde
     *   2. Kunde mit exakt diesem Firmennamen existiert in easybill
     *   3. neu anlegen
     * So legt ein zweiter Beleg fuer dieselbe Firma keinen zweiten Kunden an.
     *
     * @param array{crm_id: ?int, name: string} $empfaenger
     */
    private function kunde(int $teamId, array $empfaenger, $user, $api, int $connectionId): int
    {
        $firma = $this->firmaDaten($empfaenger);
        if ($firma['company_name'] === '') {
            throw new \RuntimeException('Der Empfänger fehlt: bitte am Event eine Firma als Rechnungsempfänger oder Kunden wählen.');
        }

        if ($empfaenger['crm_id']) {
            $crmId = $empfaenger['crm_id'];
            $gleicherEmpfaenger = fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_crm_company_id', $crmId)
                ->orWhere(fn ($o) => $o->whereNull('invoice_crm_company_id')
                    ->where(fn ($t) => $t->whereNull('invoice_to')->orWhere('invoice_to', ''))
                    ->where('crm_company_id', $crmId)));

            foreach ([Invoice::class, Quote::class] as $model) {
                $bekannt = $model::query()
                    ->where('team_id', $teamId)
                    ->where('easybill_connection_id', $connectionId)
                    ->whereNotNull('easybill_customer_id')
                    ->whereHas('event', $gleicherEmpfaenger)
                    ->latest('id')
                    ->value('easybill_customer_id');
                if ($bekannt) {
                    return (int) $bekannt;
                }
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
     * Empfaenger als easybill-Kundendaten: aus der CRM-Firma (Name,
     * Anschrift, E-Mail, USt-IdNr.), sonst nur der Name.
     *
     * @param array{crm_id: ?int, name: string, contact_id?: ?int} $empfaenger
     * @return array{company_name: string, street: ?string, zip_code: ?string, city: ?string, country: ?string, emails: array<int, string>, vat_identifier: ?string}
     */
    private function firmaDaten(array $empfaenger): array
    {
        return $this->firmaDatenMitHerkunft($empfaenger)[0];
    }

    /**
     * Wie firmaDaten(), dazu die Herkunft von Anschrift und E-Mail - fuer die
     * Anzeige in der Kachel. Die Herkunft geht nicht an easybill.
     *
     * Anschrift: die Rechnungsanschrift der Firma (CRM-Adressart „Rechnung"),
     * sonst die Hauptanschrift.
     *
     * @return array{0: array, 1: array{anschrift: string, email: string}}
     */
    private function firmaDatenMitHerkunft(array $empfaenger): array
    {
        $daten = [
            'company_name'   => $empfaenger['name'],
            'street'         => null,
            'zip_code'       => null,
            'city'           => null,
            'country'        => null,
            'emails'         => [],
            'vat_identifier' => null,
        ];
        $herkunft = ['anschrift' => '', 'email' => ''];

        [$mail, $herkunft['email']] = $this->mailMitHerkunft($empfaenger);
        if ($mail) {
            $daten['emails'] = [$mail];
        }

        $crm = $this->crmFirma($empfaenger['crm_id']);
        if (!$crm) {
            return [$daten, $herkunft];
        }

        $name = $crm->legal_name ?: ($crm->name ?: $crm->trading_name);
        if ($name) {
            $daten['company_name'] = trim((string) $name);
        }
        $daten['vat_identifier'] = $crm->vat_number ?: null;

        try {
            $adressen = $crm->postalAddresses()->where('is_active', true)->with(['addressType', 'country'])->get();
            $adresse = $adressen->first(fn ($a) => strtoupper((string) $a->addressType?->code) === 'BILLING')
                ?: $adressen->sortByDesc('is_primary')->first();
            if ($adresse) {
                $daten['street'] = trim($adresse->street . ' ' . $adresse->house_number) ?: null;
                $daten['zip_code'] = $adresse->postal_code ?: null;
                $daten['city'] = $adresse->city ?: null;
                $code = strtoupper((string) ($adresse->country?->code ?? ''));
                $daten['country'] = strlen($code) === 2 ? $code : null;
                $herkunft['anschrift'] = strtoupper((string) $adresse->addressType?->code) === 'BILLING' ? 'rechnung' : 'haupt';
            }
        } catch (\Throwable $e) {
            // Anschrift ist Beiwerk: fehlt sie im CRM, reicht der Firmenname.
        }

        return [$daten, $herkunft];
    }

    /**
     * E-Mail-Adresse fuer den Beleg, in dieser Reihenfolge:
     *   1. Rechnungs-E-Mail der Firma (CRM-E-Mail-Art „Rechnung") - viele
     *      Kunden nehmen Rechnungen nur ueber dieses Postfach an
     *   2. E-Mail des Rechnungs-Ansprechpartners am Event
     *   3. Haupt-E-Mail der Firma
     *
     * @return array{0: ?string, 1: string} Adresse und Herkunft (firma_rechnung|ansprechpartner|firma|'')
     */
    private function mailMitHerkunft(array $empfaenger): array
    {
        $crm = $this->crmFirma($empfaenger['crm_id'] ?? null);
        $firmenMails = collect();
        try {
            if ($crm) {
                $firmenMails = $crm->emailAddresses()->where('is_active', true)->with('emailType')->get()->sortByDesc('is_primary')->values();
                $rechnung = $firmenMails->first(fn ($m) => strtoupper((string) $m->emailType?->code) === 'BILLING');
                if ($rechnung && $rechnung->email_address) {
                    return [(string) $rechnung->email_address, 'firma_rechnung'];
                }
            }

            $kontaktId = $empfaenger['contact_id'] ?? null;
            $kontaktKlasse = '\\Platform\\Crm\\Models\\CrmContact';
            if ($kontaktId && class_exists($kontaktKlasse) && ($kontakt = $kontaktKlasse::find($kontaktId))) {
                $mail = $kontakt->emailAddresses()->where('is_active', true)->orderByDesc('is_primary')->value('email_address');
                if ($mail) {
                    return [(string) $mail, 'ansprechpartner'];
                }
            }

            if ($firmenMails->isNotEmpty() && $firmenMails->first()->email_address) {
                return [(string) $firmenMails->first()->email_address, 'firma'];
            }
        } catch (\Throwable $e) {
            // CRM nicht erreichbar oder anders aufgebaut: dann eben ohne Adresse.
        }

        return [null, ''];
    }

    private function rechnungsMail(Invoice $invoice): ?string
    {
        return $this->mailMitHerkunft($this->empfaenger($invoice->event))[0];
    }

    private function crmFirma(?int $id)
    {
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

    /**
     * Beleg in easybill, auf den sich dieser bezieht - sofern er ueber dieselbe
     * Verbindung dort liegt:
     *   - Gutschrift: die Rechnung, zu der sie gehoert
     *   - sonst: die Angebots-Version, aus der die Rechnung entstanden ist
     */
    private function angebotsBezug(Invoice $invoice, int $connectionId): ?int
    {
        if ($invoice->type === 'gutschrift' && $invoice->related_invoice_id) {
            $rechnung = Invoice::find($invoice->related_invoice_id);

            return $rechnung && $rechnung->easybill_document_id && (int) $rechnung->easybill_connection_id === $connectionId
                ? (int) $rechnung->easybill_document_id
                : null;
        }

        $quote = $invoice->quote_id ? Quote::find($invoice->quote_id) : null;

        return $quote && $quote->easybill_document_id && (int) $quote->easybill_connection_id === $connectionId
            ? (int) $quote->easybill_document_id
            : null;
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
