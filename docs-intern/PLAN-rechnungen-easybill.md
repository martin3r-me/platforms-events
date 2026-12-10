# Rechnungen über easybill

Stand 10.12.2026 · Modul `platforms-events`

> Dieser Ordner ist **nicht** die Kundenhilfe. `docs/` zeigt das Core als
> Hilfeseiten an, `docs-intern/` nicht — Planungsdateien gehören hierher.

## Entscheidung

Rechnungen werden nicht mehr aus diesem Modul heraus gestellt und versendet.
Die Belegführung liegt bei **easybill**, angebunden über den vorhandenen
Connector in `platform-integrations`. Hier bleibt: Positionen vorbereiten,
Beleg anzeigen, PDF zeigen, Versand anstoßen.

```
platforms-events                        easybill (über platform-integrations)
┌───────────────────────┐               ┌──────────────────────────────┐
│ Beleg vorbereiten     │ ──übergeben→  │ Entwurf                      │
│ · Typ, Positionen     │               │ · Belegnummer                │
│ · aus Angebot ziehen  │               │ · PDF                        │
│ · Anschrift aus CRM   │ ←─ Nummer,    │ · Versand (E-Mail/Post)      │
│                       │    Status,    │ · Mahnwesen                  │
│ Anzeige + Knöpfe      │    PDF ───────│ · Zahlungseingänge           │
└───────────────────────┘               └──────────────────────────────┘
```

Der lokale Weg fällt **ersatzlos** weg (Entscheidung vom 10.12.2026). Es gibt
danach keine zweite Stelle mehr, an der eine Rechnungsnummer entsteht.

## Was wegfällt

| Weg | Heute | Danach |
|---|---|---|
| Belegnummer | `Invoices::createInvoice()` vergibt `RE-JJJJ-NNNN` | kommt von easybill |
| PDF | `ReportPdfController::invoice()` + `views/pdf/rechnung.blade.php` | `GET /documents/{id}/pdf` |
| Versand | `setStatus('sent')` setzt nur ein Feld | `POST /documents/{id}/send/email` |
| Mahnung | `markReminded()`, `reminder_level` | Mahnwesen in easybill |
| Gutschrift/Storno | `createGutschrift()` | `POST /documents/{id}/cancel` bzw. Beleg vom Typ CREDIT |
| Zahlung | `setStatus('paid')` von Hand | Zahlungseingänge aus easybill |
| Öffentlicher Link | `events.public.invoice` + `token` | entfällt (easybill verschickt) |

Mit den Routen fallen auch `token`, `view_count`, `last_viewed_at`,
`reminded_at`, `reminder_level`, `pdf_snapshot` als Felder weg. Die Spalten
bleiben zunächst in der Tabelle stehen (keine Daten löschen), werden aber
nicht mehr geschrieben.

## Was bleibt

* Der Beleg als lokaler **Entwurf** mit Positionen, solange er nicht übergeben ist.
* „Positionen aus Angebot übernehmen" (`createInvoiceFromQuote`).
* Rechnungsanschrift und Rechnungsdatum am Event (seit heute im Tab Rechnungen).
* Die Kacheln Offen / Bezahlt / Überfällig — gespeist aus dem von easybill
  zurückgemeldeten Status.

## Datenmodell

Neue Spalten auf `events_invoices` (eine Migration):

| Spalte | Typ | Zweck |
|---|---|---|
| `easybill_document_id` | `unsignedBigInteger` nullable, Index | Beleg drüben |
| `easybill_customer_id` | `unsignedBigInteger` nullable | Kunde drüben |
| `easybill_connection_id` | `unsignedBigInteger` nullable | mit welcher Verbindung übergeben wurde |
| `easybill_state` | `string(20)` nullable | `draft` / `done` / `cancelled` |
| `easybill_synced_at` | `timestamp` nullable | Stand der letzten Rückmeldung |

`invoice_number` bleibt, wird aber erst beim Abschließen aus easybill gefüllt.
`status` bleibt das Feld, auf dem die Oberfläche arbeitet — gesetzt wird es
künftig nur noch aus der Rückmeldung.

### Zustände

```
lokal_entwurf ──übergeben──→ easybill_entwurf ──abschließen──→ offen ──Zahlung──→ bezahlt
      │                            │                             │
   löschbar                  löschbar (dort)                storniert
```

## Die Brücke

Neu: `src/Services/EasybillBridge.php` in diesem Modul.

* Kapselt **alle** Aufrufe. Der Rest des Moduls kennt easybill nicht.
* Lose gekoppelt wie CRM und Comms: `class_exists(EasybillApiService::class)`.
  Fehlt `platform-integrations`, meldet die Brücke „nicht verfügbar", und die
  Oberfläche zeigt statt der Knöpfe einen Hinweis.
* Verbindung: `EasybillApiService` löst sie über den angemeldeten Benutzer auf
  (eigene Verbindung, sonst eine im Team geteilte). Die benutzte
  `connection_id` wird am Beleg gemerkt, damit eine spätere Rückmeldung
  dieselbe Verbindung nimmt (`forConnection($id)`).

Methoden: `verfuegbar()`, `kundeFinden/Anlegen()`, `belegAnlegen()`,
`belegAktualisieren()`, `abschliessen()`, `versenden()`, `pdf()`,
`stornieren()`, `standHolen()`.

### Umrechnung

* **Beträge sind Cent als Ganzzahl.** `single_price_net` = `round(preis * 100)`.
  Hier liegen Euro als Dezimalzahl — eine Stelle für die Umrechnung, in der
  Brücke, nirgends sonst.
* Position → `items[]`: `type: POSITION`, `description` (Name), `quantity`
  (`anz`), `single_price_net`, `vat_percent` (`mwst_rate`), `unit` (`gebinde`).
* Typ: `rechnung`/`teilrechnung` → `INVOICE`, `schlussrechnung` → `INVOICE`,
  `gutschrift` → `CREDIT`.
* Kunde: Firma aus der Rechnungsanschrift. Erst `listCustomers` mit
  `company_name` suchen, sonst `createCustomer`. Die gefundene Id landet am
  Beleg; ein zweiter Beleg für dieselbe Firma legt keinen zweiten Kunden an.
* Jeder Beleg entsteht drüben als Entwurf — `is_draft` ist dort nur lesbar.
  Abschließen ist ein eigener Schritt (`/done`), passend zur Einstellung
  `easybill_mode` (`draft` oder `complete`), die es schon gibt.

## Oberfläche

Knöpfe je Zustand, alles andere verschwindet:

| Zustand | Knöpfe |
|---|---|
| lokaler Entwurf | Positionen bearbeiten · **An easybill übergeben** · Löschen |
| Entwurf drüben | PDF · **Abschließen** · Stand aktualisieren |
| abgeschlossen | PDF · **Versenden** · Stand aktualisieren · Stornieren |
| versendet/bezahlt | PDF · Stand aktualisieren · Stornieren |

Ist keine easybill-Verbindung da: ein Hinweis statt der Knöpfe, mit Verweis
auf das Integrations-Modul. Keine stillen Fehlschläge.

## Schritte

1. **Migration** für die fünf Spalten.
2. **Brücke** `EasybillBridge` mit Umrechnung und Fehlerbildern, ohne UI.
3. **Komponente** `Detail/Invoices`: alte Methoden raus, neue rein
   (`uebergeben`, `abschliessen`, `versenden`, `standHolen`, `stornieren`).
4. **Ansicht**: Knöpfe je Zustand, Herkunft des Belegs sichtbar machen.
5. **Aufräumen**: PDF-Route, öffentliche Beleg-Route, `rechnung.blade.php`,
   Mahn- und Gutschrift-Pfade.
6. **Probelauf** auf demo gegen eine echte easybill-Verbindung.

## Offene Punkte

* **Bestehende Rechnungen** haben keine easybill-Id. Sie bleiben sichtbar, aber
  ohne PDF und ohne Versand. Alternative wäre ein Nachtrag von Hand — zu klären.
* **Zahlungen** kommen nur beim Aktualisieren herüber. Automatisch ginge es
  über die Webhooks, die der Connector schon kann (`CreateWebhookTool`) — als
  zweite Etappe.
* **Rate Limit** bei easybill: 10 Anfragen/Minute im PLUS-Tarif. Beim Übergeben
  sind es zwei bis drei; beim Aktualisieren einer langen Liste wäre ein
  Sammelabruf besser (`listDocuments` mit Filter statt Beleg für Beleg).
* **Hintergrundlauf** braucht eine Verbindung ohne angemeldeten Benutzer —
  deshalb die gemerkte `connection_id`.
