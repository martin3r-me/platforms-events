<?php

namespace Platform\Events\Services;

use Illuminate\Support\Collection;
use Platform\Events\Models\Event;
use Platform\Events\Models\Quote;
use Platform\Events\Models\ScheduleItem;

/**
 * Datenvertrag des Angebots: alles, was ein Angebots-Design zum Drucken
 * braucht, fertig gerechnet. Die Designs (resources/views/pdf/quote*.blade.php)
 * lesen nur hieraus und rechnen nichts selbst – so zeigen alle Designs
 * dieselben Positionen, Preise und Summen.
 *
 * Aufbau:
 *   tage[]      je Tag mit Vorgaengen: label, datum, bereiche[]
 *   bereiche[]  dieselben Vorgaenge nach Bereich (Speisen, Personal, …)
 *               ueber alle Tage zusammengefasst: typ, teile[] (je Tag), summe
 *   netto, mwst7, mwst19 (Steuerbetraege), brutto
 *   kopf, ablauf  Eckdaten und Ablaufplan
 *
 * Eine Zeile (in tage[].bereiche[].zeilen und bereiche[].teile[].zeilen):
 *   art         'position' | 'ueberschrift' | 'text'   (Bausteine sind Text)
 *   gruppe, name, anz, gebinde, zeit, modus
 *   preis       float oder null (im Getraenke-Modus ausgeblendet)
 *   gesamt      float oder null (ausgeblendet)
 *   auf_anfrage bool
 */
class AngebotsDaten
{
    /**
     * @param Collection $days  Tage des Events, sortiert
     * @param Collection $items QuoteItems mit posList, gruppiert nach event_day_id
     */
    public static function fuer(Event $event, Quote $quote, Collection $days, Collection $items): array
    {
        $teamId = $event->team_id ?? null;

        // Bausteine sind Textzeilen ohne Preis (Headline, Trenntext, …). Ein
        // Baustein mit show_in_quote=false (z. B. „Interne Bemerkung") wird
        // nicht gedruckt.
        $bausteine = [];
        foreach (SettingsService::bausteine($teamId) as $b) {
            $bausteine[mb_strtolower((string) $b['name'])] = (bool) ($b['show_in_quote'] ?? true);
        }

        // Getraenke-Modi einmal laden: ein Modus kann Einzel- und/oder Gesamtpreis
        // ausblenden. Unbekannte Modi laufen ueber SettingsService (Altdaten).
        $modi = [];
        foreach (SettingsService::beverageModesFull($teamId) as $m) {
            $hu = (bool) $m['hide_unit_price'];
            $ht = (bool) $m['hide_total_price'];
            $modi[mb_strtolower($m['name'])] = ['hide_unit_price' => $hu, 'hide_total_price' => $ht, 'exclude_from_totals' => $hu && $ht];
        }
        $aus = ['hide_unit_price' => false, 'hide_total_price' => false, 'exclude_from_totals' => false];
        $an = ['hide_unit_price' => true, 'hide_total_price' => true, 'exclude_from_totals' => true];
        $flags = function (?string $modus) use ($modi, $aus, $an) {
            if ($modus === null || trim($modus) === '') {
                return $aus;
            }
            return $modi[mb_strtolower(trim($modus))]
                ?? (SettingsService::isOnRequestBeverageMode($modus) ? $an : $aus);
        };

        $netto = 0.0;
        $basis7 = 0.0;
        $basis19 = 0.0;
        $tage = [];
        $bereiche = [];

        foreach ($days as $day) {
            $dayItems = $items->get($day->id, collect());
            if ($dayItems->isEmpty()) {
                continue;
            }

            $tagBereiche = [];
            foreach ($dayItems as $item) {
                // Getraenke-Modus: die Position kann den Modus des Vorgangs uebersteuern.
                $itemMode = $item->beverage_mode ?: null;
                $genutzt = $item->posList
                    ->map(fn ($p) => !empty($p->beverage_mode) ? $p->beverage_mode : $itemMode)
                    ->filter()->unique()->values();
                $alleGleich = $genutzt->count() === 1 && $itemMode !== null
                    && $item->posList->every(fn ($p) => empty($p->beverage_mode));
                $modusSpalte = $genutzt->count() > 1 || ($genutzt->count() === 1 && !$alleGleich);

                $zeilen = [];
                $summe = 0.0;
                foreach ($item->posList as $pos) {
                    $gruppe = trim((string) $pos->gruppe);
                    $key = mb_strtolower($gruppe);
                    $istBaustein = $gruppe !== '' && array_key_exists($key, $bausteine);
                    if ($istBaustein && !$bausteine[$key]) {
                        continue;
                    }

                    $modus = !empty($pos->beverage_mode) ? $pos->beverage_mode : $itemMode;
                    $f = $flags($modus);
                    $gesamt = (float) $pos->gesamt;

                    // Sind Einzel- und Gesamtpreis ausgeblendet, zaehlt die Position
                    // nicht in die Summen (sonst doppelt mit einer Pauschale).
                    if (!$f['exclude_from_totals']) {
                        if ((int) $pos->mwst === 7) {
                            $basis7 += $gesamt;
                        } else {
                            $basis19 += $gesamt;
                        }
                        $netto += $gesamt;
                        $summe += $gesamt;
                    }

                    $zeit = trim((string) $pos->start_time) !== ''
                        ? trim($pos->start_time . (trim((string) $pos->end_time) !== '' ? ' - ' . $pos->end_time : ''))
                        : '';

                    $zeilen[] = [
                        'art'         => !$istBaustein ? 'position' : ($key === 'headline' ? 'ueberschrift' : 'text'),
                        'gruppe'      => $gruppe,
                        'name'        => (string) $pos->name,
                        'anz'         => (string) $pos->anz,
                        'gebinde'     => (string) $pos->gebinde,
                        'zeit'        => $zeit,
                        'modus'       => $modus,
                        'preis'       => $f['hide_unit_price'] ? null : (float) $pos->preis,
                        'gesamt'      => $f['hide_total_price'] ? null : $gesamt,
                        'auf_anfrage' => $f['exclude_from_totals'] && SettingsService::isOnRequestBeverageMode($modus),
                    ];
                }

                $bereich = [
                    'typ'          => (string) $item->typ,
                    'modus'        => $itemMode && $alleGleich ? $itemMode : null,
                    'modus_spalte' => $modusSpalte,
                    'hat_zeilen'   => $item->posList->isNotEmpty(),
                    'zeilen'       => $zeilen,
                    'summe'        => $summe,
                ];
                $tagBereiche[] = $bereich;

                $bKey = mb_strtolower(trim($bereich['typ']));
                $bereiche[$bKey] ??= ['typ' => $bereich['typ'], 'teile' => [], 'summe' => 0.0];
                $bereiche[$bKey]['teile'][] = [
                    'tag'    => (string) $day->label,
                    'datum'  => $day->datum,
                    'zeilen' => $zeilen,
                ];
                $bereiche[$bKey]['summe'] += $summe;
            }

            $tage[] = ['label' => (string) $day->label, 'datum' => $day->datum, 'bereiche' => $tagBereiche];
        }

        // Reihenfolge der Bereiche: wie am Tag mit den meisten Bereichen (in der
        // Regel der Veranstaltungstag), danach die uebrigen in Tagesfolge. Sonst
        // stuende z. B. „Personal" vorn, nur weil der Aufbautag zuerst kommt.
        $haupt = [];
        foreach ($tage as $tag) {
            if (count($tag['bereiche']) > count($haupt)) {
                $haupt = $tag['bereiche'];
            }
        }
        $folge = [];
        foreach ($haupt as $b) {
            $k = mb_strtolower(trim($b['typ']));
            if (isset($bereiche[$k])) {
                $folge[$k] = $bereiche[$k];
            }
        }
        $bereiche = $folge + $bereiche;

        $mwst7 = $basis7 * 0.07;
        $mwst19 = $basis19 * 0.19;

        return [
            'tage'     => $tage,
            'bereiche' => array_values($bereiche),
            'netto'    => $netto,
            'basis7'   => $basis7,
            'basis19'  => $basis19,
            'mwst7'    => $mwst7,
            'mwst19'   => $mwst19,
            'brutto'   => $netto + $mwst7 + $mwst19,
            'kopf'     => self::kopf($event, $quote, $days),
            'ablauf'   => self::ablauf($event),
        ];
    }

    /** Eckdaten fuer Titel- und Uebersichtsseite. */
    private static function kopf(Event $event, Quote $quote, Collection $days): array
    {
        $kunde = self::firma((string) $event->customer, $event->crm_company_id ? (int) $event->crm_company_id : null);

        $eigeneRechnung = $event->invoice_crm_company_id || trim((string) $event->invoice_to) !== '';
        $rechnung = $eigeneRechnung
            ? self::firma((string) $event->invoice_to, $event->invoice_crm_company_id ? (int) $event->invoice_crm_company_id : null)
            : null;
        if ($rechnung && $rechnung['zeilen'] === $kunde['zeilen']) {
            $rechnung = null;
        }

        // Gaestezahl: die groesste Angabe ueber alle Tage.
        $gaeste = 0;
        foreach ($days as $day) {
            $gaeste = max($gaeste, (int) $day->pers_von, (int) $day->pers_bis);
        }

        return [
            'nummer'      => (string) $event->event_number,
            'name'        => (string) $event->name,
            'version'     => (int) $quote->version,
            'datum'       => now(),
            'start'       => $event->start_date,
            'ende'        => $event->end_date,
            'gueltig_bis' => $quote->valid_until,
            'kunde'       => $kunde['zeilen'],
            'kontakt'     => trim((string) $event->organizer_contact),
            'rechnung'    => $rechnung ? $rechnung['zeilen'] : null,
            'gaeste'      => $gaeste,
            'ort'         => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|,\s*/', (string) $event->location) ?: []))),
        ];
    }

    /**
     * Firma als Anschriftszeilen: Name, Strasse, PLZ Ort. Die Anschrift kommt
     * aus dem CRM (Hauptanschrift), ohne CRM bleibt es beim Namen.
     *
     * @return array{zeilen: array<int, string>}
     */
    private static function firma(string $name, ?int $crmId): array
    {
        $zeilen = [trim($name)];
        $class = '\\Platform\\Crm\\Models\\CrmCompany';

        if ($crmId && class_exists($class)) {
            try {
                $crm = $class::find($crmId);
                if ($crm) {
                    $crmName = $crm->legal_name ?: ($crm->name ?: $crm->trading_name);
                    if ($crmName) {
                        $zeilen[0] = trim((string) $crmName);
                    }
                    $adresse = $crm->postalAddresses()->where('is_active', true)->get()->sortByDesc('is_primary')->first();
                    if ($adresse) {
                        $zeilen[] = trim($adresse->street . ' ' . $adresse->house_number);
                        $zeilen[] = trim($adresse->postal_code . ' ' . $adresse->city);
                    }
                }
            } catch (\Throwable $e) {
                // Anschrift ist Beiwerk: fehlt sie im CRM, reicht der Firmenname.
            }
        }

        return ['zeilen' => array_values(array_filter($zeilen, fn ($z) => $z !== ''))];
    }

    /**
     * Ablaufplan je Datum.
     *
     * @return array<int, array{datum: mixed, punkte: array<int, array{zeit: string, text: string}>}>
     */
    private static function ablauf(Event $event): array
    {
        try {
            $punkte = ScheduleItem::where('event_id', $event->id)
                ->orderBy('datum')->orderBy('start_time')->orderBy('sort_order')
                ->get();
        } catch (\Throwable $e) {
            return [];
        }

        $out = [];
        foreach ($punkte as $p) {
            $text = trim((string) $p->beschreibung);
            if ($text === '') {
                continue;
            }
            $key = (string) $p->datum;
            $out[$key] ??= ['datum' => $p->datum, 'punkte' => []];
            $von = substr((string) $p->start_time, 0, 5);
            $bis = substr((string) $p->end_time, 0, 5);
            $out[$key]['punkte'][] = [
                'zeit' => trim($von . ($bis !== '' && $bis !== $von ? ' - ' . $bis : '')),
                'text' => $text,
            ];
        }

        return array_values($out);
    }
}
