<?php

namespace Platform\Events\Services;

use Platform\Events\Models\Setting;

/**
 * Team-scoped Key/Value-Settings mit JSON-Array-Helper.
 *
 * Jeder Wert liegt als JSON-kodierter String in events_settings.value.
 * Wenn fuer ein Team nichts konfiguriert ist, wird der Default zurueckgegeben.
 */
class SettingsService
{
    protected const KEY_COST_CENTERS    = 'cost_centers';
    protected const KEY_COST_CARRIERS   = 'cost_carriers';
    protected const KEY_QUOTE_STATUSES  = 'quote_statuses';
    protected const KEY_ORDER_STATUSES  = 'order_statuses';
    protected const KEY_EVENT_TYPES     = 'event_types';
    protected const KEY_BESTUHLUNG      = 'bestuhlung_options';
    protected const KEY_POSITION_BAUSTEINE = 'position_bausteine';
    protected const KEY_SCHEDULE_DESCRIPTIONS = 'schedule_descriptions';
    protected const KEY_DAY_TYPES       = 'day_types';
    protected const KEY_BEVERAGE_MODES  = 'beverage_modes';
    protected const KEY_ORDER_NUMBER_SCHEMA = 'order_number_schema';
    protected const KEY_ATTACH_FLOOR_PLANS_DEFAULT = 'attach_floor_plans_default';
    protected const KEY_QUOTE_DEFAULT_VALIDITY_DAYS = 'quote_default_validity_days';
    protected const KEY_INITIAL_INFO_ENABLED          = 'initial_info_enabled';
    protected const KEY_INITIAL_INFO_TEMPLATE_ID      = 'initial_info_template_id';
    protected const KEY_INITIAL_INFO_COMMS_CHANNEL_ID = 'initial_info_comms_channel_id';
    protected const KEY_INITIAL_INFO_SUBJECT          = 'initial_info_subject';
    protected const KEY_EASYBILL_ENABLED              = 'easybill_enabled';
    protected const KEY_EASYBILL_MODE                 = 'easybill_mode';
    protected const KEY_INVOICE_FINAL_DEDUCTION       = 'invoice_final_deduction';
    protected const KEY_INVOICE_CREDIT_MODE           = 'invoice_credit_mode';
    protected const KEY_ORDER_FORM_MAIL_SUBJECT       = 'order_form_mail_subject';

    protected const KEY_CONTRACT_MAIL_SUBJECT         = 'contract_mail_subject';
    protected const KEY_CONTRACT_MAIL_TEXT            = 'contract_mail_text';

    public const CONTRACT_MAIL_DEFAULT_SUBJECT = '{DOKUMENT} {EVENT_NUMBER} – {EVENT_NAME}';
    public const CONTRACT_MAIL_DEFAULT_TEXT = "Sehr geehrte Damen und Herren,\n\nanbei erhalten Sie das Dokument „{DOKUMENT}“ zur Veranstaltung „{EVENT_NAME}“ ({EVENT_NUMBER}).\n\nOnline ansehen und bestätigen: {LINK}\n\nMit freundlichen Grüßen\n{ABSENDER}";

    public const ORDER_FORM_MAIL_DEFAULT_SUBJECT = 'Auftrag {ORDER_NR} – {EVENT_NAME}';

    public const INITIAL_INFO_DEFAULT_SUBJECT = 'Ihre Anfrage: {EVENT_NAME}';

    /** Wie lange ein neu erstelltes Angebot per Default gueltig ist (in Tagen). */
    public const QUOTE_DEFAULT_VALIDITY_DAYS_FALLBACK = 14;

    public static function defaults(): array
    {
        return [
            self::KEY_COST_CENTERS    => [],
            self::KEY_COST_CARRIERS   => [],
            self::KEY_QUOTE_STATUSES  => ['Entwurf', 'Versandt', 'Rückfrage', 'Bestätigt', 'Abgelehnt'],
            self::KEY_ORDER_STATUSES  => ['Offen', 'In Arbeit', 'Fertig', 'Ausgeliefert', 'Abgerechnet'],
            self::KEY_EVENT_TYPES     => ['Tagung', 'Gala', 'Hochzeit', 'Empfang', 'Teamevent', 'Messe', 'Sonstiges'],
            self::KEY_BESTUHLUNG      => ['Reihen', 'Bankett', 'U-Form', 'Block', 'Stehtische', 'Parlamentarisch', 'Classroom'],
            self::KEY_SCHEDULE_DESCRIPTIONS => ['Aufbau', 'Anlieferung', 'Empfang', 'Begrüßung', 'Vortrag', 'Pause', 'Dinner', 'Abbau'],
            self::KEY_DAY_TYPES       => ['Veranstaltungstag', 'Aufbautag', 'Abbautag', 'Rüsttag'],
            self::KEY_BEVERAGE_MODES  => [
                ['name' => 'Verbrauch',   'hide_unit_price' => false, 'hide_total_price' => false],
                ['name' => 'Alternativ',  'hide_unit_price' => false, 'hide_total_price' => false],
                ['name' => 'Auf Anfrage', 'hide_unit_price' => true,  'hide_total_price' => true],
                ['name' => 'In Pauschale','hide_unit_price' => true,  'hide_total_price' => true],
            ],
            self::KEY_POSITION_BAUSTEINE => [
                ['name' => 'Headline',     'bg' => '#edf5f0', 'text' => '#4f9d69', 'show_in_quote' => true],
                ['name' => 'Trenntext',    'bg' => '#f4f3ee', 'text' => '#787774', 'show_in_quote' => true],
                ['name' => 'Speisentexte', 'bg' => '#faf2ea', 'text' => '#cb7b2e', 'show_in_quote' => true],
            ],
        ];
    }

    public static function getArray(?int $teamId, string $key, array $default = []): array
    {
        $raw = Setting::getFor($teamId, $key);
        if (!$raw) {
            return $default;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : $default;
    }

    public static function setArray(?int $teamId, string $key, array $items): void
    {
        Setting::setFor($teamId, $key, json_encode(array_values($items), JSON_UNESCAPED_UNICODE));
    }

    // Typed accessors
    public static function costCenters(?int $teamId): array      { return self::getArray($teamId, self::KEY_COST_CENTERS,    self::defaults()[self::KEY_COST_CENTERS]); }
    public static function costCarriers(?int $teamId): array     { return self::getArray($teamId, self::KEY_COST_CARRIERS,   self::defaults()[self::KEY_COST_CARRIERS]); }
    public static function quoteStatuses(?int $teamId): array    { return self::getArray($teamId, self::KEY_QUOTE_STATUSES,  self::defaults()[self::KEY_QUOTE_STATUSES]); }
    public static function orderStatuses(?int $teamId): array    { return self::getArray($teamId, self::KEY_ORDER_STATUSES,  self::defaults()[self::KEY_ORDER_STATUSES]); }
    public static function eventTypes(?int $teamId): array       { return self::getArray($teamId, self::KEY_EVENT_TYPES,     self::defaults()[self::KEY_EVENT_TYPES]); }
    public static function bestuhlungOptions(?int $teamId): array{ return self::getArray($teamId, self::KEY_BESTUHLUNG,      self::defaults()[self::KEY_BESTUHLUNG]); }
    public static function scheduleDescriptions(?int $teamId): array { return self::getArray($teamId, self::KEY_SCHEDULE_DESCRIPTIONS, self::defaults()[self::KEY_SCHEDULE_DESCRIPTIONS]); }
    public static function dayTypes(?int $teamId): array         { return self::getArray($teamId, self::KEY_DAY_TYPES,       self::defaults()[self::KEY_DAY_TYPES]); }
    /**
     * Liefert die Getraenke-Modi als reine Namen-Liste (String-Array).
     * Fuer abwaertskompatible Konsumenten wie die Modus-Dropdowns im Editor.
     */
    public static function beverageModes(?int $teamId): array
    {
        return array_map(
            static fn (array $m) => $m['name'],
            self::beverageModesFull($teamId)
        );
    }

    /**
     * Liefert die Getraenke-Modi als Vollobjekte
     *   [{ name, hide_unit_price, hide_total_price, exclude_from_totals }, ...].
     *
     * Alte String-Eintraege werden beim Lesen normalisiert. Modi, deren Name
     * 'anfrage' enthaelt, bekommen beide Hide-Flags implizit gesetzt (damit
     * vorhandene „Auf Anfrage"-Modi ohne Migration weiterhin korrekt blenden).
     */
    public static function beverageModesFull(?int $teamId): array
    {
        $raw = self::getArray($teamId, self::KEY_BEVERAGE_MODES, self::defaults()[self::KEY_BEVERAGE_MODES]);
        $out = [];
        foreach ($raw as $entry) {
            $normalized = self::normalizeBeverageMode($entry);
            if ($normalized !== null) {
                $out[] = $normalized;
            }
        }
        return $out;
    }

    /**
     * Wandelt einen Eintrag (String oder Teil-Objekt) in das volle Schema um.
     * Liefert null bei leerem Namen.
     */
    public static function normalizeBeverageMode(mixed $entry): ?array
    {
        if (is_string($entry)) {
            $name = trim($entry);
            if ($name === '') return null;
            $onRequest = self::isOnRequestBeverageMode($name);
            return [
                'name'                => $name,
                'hide_unit_price'     => $onRequest,
                'hide_total_price'    => $onRequest,
                'exclude_from_totals' => false,
            ];
        }
        if (is_array($entry)) {
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') return null;
            return [
                'name'                => $name,
                'hide_unit_price'     => (bool) ($entry['hide_unit_price']  ?? false),
                'hide_total_price'    => (bool) ($entry['hide_total_price'] ?? false),
                'exclude_from_totals' => (bool) ($entry['exclude_from_totals'] ?? false),
            ];
        }
        return null;
    }

    /**
     * Wirksame Flags eines Modus-Eintrags. Eine Position zaehlt nicht in die
     * Summen, wenn der Modus das ausdruecklich sagt (z. B. „Abrechnung nach
     * Verbrauch": Einzelpreis steht da, gezaehlt wird spaeter) oder wenn
     * Einzel- und Gesamtpreis beide ausgeblendet sind (Pauschale steht separat).
     *
     * @return array{hide_unit_price: bool, hide_total_price: bool, exclude_from_totals: bool}
     */
    public static function modeFlags(array $mode): array
    {
        $hideUnit = (bool) ($mode['hide_unit_price'] ?? false);
        $hideTotal = (bool) ($mode['hide_total_price'] ?? false);

        return [
            'hide_unit_price'     => $hideUnit,
            'hide_total_price'    => $hideTotal,
            'exclude_from_totals' => (bool) ($mode['exclude_from_totals'] ?? false) || ($hideUnit && $hideTotal),
        ];
    }

    /**
     * Liefert die Hide-Flags fuer einen konkreten Modus-Namen.
     *   hide_unit_price       → Einzelpreis-Spalte im Angebot leer lassen
     *   hide_total_price      → Gesamtpreis-Spalte im Angebot leer lassen
     *   exclude_from_totals   → Position fliesst nicht in die Summen ein
     *                           (siehe modeFlags()).
     */
    public static function beverageModeFlags(?int $teamId, ?string $mode): array
    {
        $off = ['hide_unit_price' => false, 'hide_total_price' => false, 'exclude_from_totals' => false];
        if ($mode === null || trim($mode) === '') {
            return $off;
        }
        $needle = mb_strtolower(trim($mode));
        foreach (self::beverageModesFull($teamId) as $m) {
            if (mb_strtolower($m['name']) === $needle) {
                return self::modeFlags($m);
            }
        }
        // Modus existiert nicht (mehr) in Settings → Fallback ueber den
        // 'anfrage'-Substring, damit Bestandsdaten weiterhin korrekt blenden.
        if (self::isOnRequestBeverageMode($mode)) {
            return ['hide_unit_price' => true, 'hide_total_price' => true, 'exclude_from_totals' => true];
        }
        return $off;
    }
    /**
     * Position-Bausteine (Text-Zeilen ohne Preis: Headlines, Trenntexte, …).
     * Schema pro Eintrag: { name, bg, text, show_in_quote }.
     * Bestandsdaten ohne `show_in_quote` werden als sichtbar (true) interpretiert.
     */
    public static function bausteine(?int $teamId): array
    {
        $raw = self::getArray($teamId, self::KEY_POSITION_BAUSTEINE, self::defaults()[self::KEY_POSITION_BAUSTEINE]);
        $out = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) continue;
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') continue;
            $out[] = [
                'name'          => $name,
                'bg'            => (string) ($entry['bg']   ?? '#f4f3ee'),
                'text'          => (string) ($entry['text'] ?? '#787774'),
                'show_in_quote' => array_key_exists('show_in_quote', $entry)
                    ? (bool) $entry['show_in_quote']
                    : true,
            ];
        }
        return $out;
    }

    /**
     * Lookup: ist `$gruppe` ein Baustein, der NICHT im Angebots-PDF / Public-View
     * gerendert werden soll? Case-insensitive. False, wenn die Gruppe gar kein
     * Baustein ist (regulaere Positionen werden immer gerendert).
     */
    public static function bausteinIsHiddenInQuote(?int $teamId, ?string $gruppe): bool
    {
        if ($gruppe === null || trim($gruppe) === '') return false;
        $needle = mb_strtolower(trim($gruppe));
        foreach (self::bausteine($teamId) as $b) {
            if (mb_strtolower($b['name']) === $needle) {
                return ! (bool) $b['show_in_quote'];
            }
        }
        return false;
    }

    public static function orderNumberSchema(?int $teamId): string
    {
        $raw = \Platform\Events\Models\Setting::getFor($teamId, self::KEY_ORDER_NUMBER_SCHEMA);
        return is_string($raw) && $raw !== '' ? $raw : \Platform\Events\Services\OrderNumberBuilder::DEFAULT_SCHEMA;
    }

    public static function setOrderNumberSchema(?int $teamId, string $schema): void
    {
        \Platform\Events\Models\Setting::setFor($teamId, self::KEY_ORDER_NUMBER_SCHEMA, trim($schema));
    }

    /**
     * Ob Raum-Grundrisse standardmaessig ans Angebot angehaengt werden sollen.
     * Default: false — der Projektleiter muss es bewusst aktivieren.
     */
    public static function attachFloorPlansDefault(?int $teamId): bool
    {
        $raw = Setting::getFor($teamId, self::KEY_ATTACH_FLOOR_PLANS_DEFAULT);
        if ($raw === null) {
            return false;
        }
        return in_array((string) $raw, ['1', 'true', 'on', 'yes'], true);
    }

    public static function setAttachFloorPlansDefault(?int $teamId, bool $value): void
    {
        Setting::setFor($teamId, self::KEY_ATTACH_FLOOR_PLANS_DEFAULT, $value ? '1' : '0');
    }

    /**
     * Standard-Gueltigkeitsdauer eines neu erstellten Angebots in Tagen.
     * Wird bei Quote-Create automatisch in valid_until eingetragen (now + days).
     */
    public static function quoteDefaultValidityDays(?int $teamId): int
    {
        $raw = Setting::getFor($teamId, self::KEY_QUOTE_DEFAULT_VALIDITY_DAYS);
        $value = is_string($raw) ? (int) $raw : 0;
        if ($value < 1) {
            return self::QUOTE_DEFAULT_VALIDITY_DAYS_FALLBACK;
        }
        // Sinnvolle Obergrenze gegen Tippfehler (Jahre statt Tage).
        return min($value, 3650);
    }

    public static function setQuoteDefaultValidityDays(?int $teamId, int $days): void
    {
        $days = max(1, min($days, 3650));
        Setting::setFor($teamId, self::KEY_QUOTE_DEFAULT_VALIDITY_DAYS, (string) $days);
    }

    // ---- Automatischer Erstinfo-Versand (Lastenheft 2.3.2) ----

    public static function initialInfoEnabled(?int $teamId): bool
    {
        $raw = Setting::getFor($teamId, self::KEY_INITIAL_INFO_ENABLED);
        return $raw !== null && in_array((string) $raw, ['1', 'true', 'on', 'yes'], true);
    }

    public static function setInitialInfoEnabled(?int $teamId, bool $value): void
    {
        Setting::setFor($teamId, self::KEY_INITIAL_INFO_ENABLED, $value ? '1' : '0');
    }

    public static function initialInfoTemplateId(?int $teamId): ?int
    {
        $raw = Setting::getFor($teamId, self::KEY_INITIAL_INFO_TEMPLATE_ID);
        $val = is_string($raw) ? (int) $raw : 0;
        return $val > 0 ? $val : null;
    }

    public static function setInitialInfoTemplateId(?int $teamId, ?int $id): void
    {
        Setting::setFor($teamId, self::KEY_INITIAL_INFO_TEMPLATE_ID, $id !== null && $id > 0 ? (string) $id : '');
    }

    public static function initialInfoCommsChannelId(?int $teamId): ?int
    {
        $raw = Setting::getFor($teamId, self::KEY_INITIAL_INFO_COMMS_CHANNEL_ID);
        $val = is_string($raw) ? (int) $raw : 0;
        return $val > 0 ? $val : null;
    }

    public static function setInitialInfoCommsChannelId(?int $teamId, ?int $id): void
    {
        Setting::setFor($teamId, self::KEY_INITIAL_INFO_COMMS_CHANNEL_ID, $id !== null && $id > 0 ? (string) $id : '');
    }

    public static function initialInfoSubject(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_INITIAL_INFO_SUBJECT);
        $s = is_string($raw) ? trim($raw) : '';
        return $s !== '' ? $s : self::INITIAL_INFO_DEFAULT_SUBJECT;
    }

    public static function setInitialInfoSubject(?int $teamId, string $subject): void
    {
        Setting::setFor($teamId, self::KEY_INITIAL_INFO_SUBJECT, trim($subject));
    }

    // ---- Rechnungsstellung ueber easybill (externer Beleg-Provider) ----

    /**
     * Ob Rechnungen ueber easybill gestellt werden. Default false -> bisheriger
     * lokaler PDF-Weg. Der eigentliche Versand laeuft spaeter ueber ein
     * Core-Interface (ExternalInvoiceProviderInterface), das die Integration
     * implementiert; dieses Flag steuert nur, ob der easybill-Weg genutzt wird.
     */
    public static function easybillEnabled(?int $teamId): bool
    {
        $raw = Setting::getFor($teamId, self::KEY_EASYBILL_ENABLED);
        return $raw !== null && in_array((string) $raw, ['1', 'true', 'on', 'yes'], true);
    }

    public static function setEasybillEnabled(?int $teamId, bool $value): void
    {
        Setting::setFor($teamId, self::KEY_EASYBILL_ENABLED, $value ? '1' : '0');
    }

    /** 'draft' = Beleg nur als Entwurf anlegen · 'complete' = abschliessen (Nummer + finales PDF). */
    public static function easybillMode(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_EASYBILL_MODE);
        $s = is_string($raw) ? $raw : '';
        return in_array($s, ['draft', 'complete'], true) ? $s : 'draft';
    }

    public static function setEasybillMode(?int $teamId, string $mode): void
    {
        Setting::setFor($teamId, self::KEY_EASYBILL_MODE, in_array($mode, ['draft', 'complete'], true) ? $mode : 'draft');
    }

    /**
     * Schlussrechnung und Teilrechnungen:
     * 'positions' = abgeschlossene Teilrechnungen stehen als Abzugspositionen
     *               (netto je Steuersatz) auf der Schlussrechnung
     * 'none'      = kein automatischer Abzug (wird von Hand bzw. in easybill gefuehrt)
     */
    public static function schlussrechnungAbzug(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_INVOICE_FINAL_DEDUCTION);

        return in_array($raw, ['positions', 'none'], true) ? $raw : 'positions';
    }

    public static function setSchlussrechnungAbzug(?int $teamId, string $modus): void
    {
        Setting::setFor($teamId, self::KEY_INVOICE_FINAL_DEDUCTION, in_array($modus, ['positions', 'none'], true) ? $modus : 'positions');
    }

    /**
     * Gutschriften:
     * 'related' = nur mit Bezug auf eine abgeschlossene Rechnung
     * 'free'    = zusaetzlich frei anlegbar (ohne Bezug)
     */
    public static function gutschriftModus(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_INVOICE_CREDIT_MODE);

        return in_array($raw, ['related', 'free'], true) ? $raw : 'related';
    }

    public static function setGutschriftModus(?int $teamId, string $modus): void
    {
        Setting::setFor($teamId, self::KEY_INVOICE_CREDIT_MODE, in_array($modus, ['related', 'free'], true) ? $modus : 'related');
    }

    // ---- Vertrags-Mailversand ----

    /** Betreff-Vorlage der Vertragsmail (Platzhalter wie {DOKUMENT}, {EVENT_NUMBER}, {EVENT_NAME}). */
    public static function contractMailSubject(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_CONTRACT_MAIL_SUBJECT);
        $s = is_string($raw) ? trim($raw) : '';
        return $s !== '' ? $s : self::CONTRACT_MAIL_DEFAULT_SUBJECT;
    }

    public static function setContractMailSubject(?int $teamId, string $subject): void
    {
        Setting::setFor($teamId, self::KEY_CONTRACT_MAIL_SUBJECT, trim($subject));
    }

    /** Standardtext der Vertragsmail (reiner Text mit Platzhaltern). Leer gespeichert = eingebauter Text. */
    public static function contractMailText(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_CONTRACT_MAIL_TEXT);
        $s = is_string($raw) ? trim($raw) : '';
        return $s !== '' ? $s : self::CONTRACT_MAIL_DEFAULT_TEXT;
    }

    public static function setContractMailText(?int $teamId, string $text): void
    {
        Setting::setFor($teamId, self::KEY_CONTRACT_MAIL_TEXT, trim($text));
    }

    // ---- Bestellschein-Mailversand ----

    /** Betreff-Vorlage der Bestellschein-Mail (Platzhalter wie {ORDER_NR}, {EVENT_NAME}). */
    public static function orderFormMailSubject(?int $teamId): string
    {
        $raw = Setting::getFor($teamId, self::KEY_ORDER_FORM_MAIL_SUBJECT);
        $s = is_string($raw) ? trim($raw) : '';
        return $s !== '' ? $s : self::ORDER_FORM_MAIL_DEFAULT_SUBJECT;
    }

    public static function setOrderFormMailSubject(?int $teamId, string $subject): void
    {
        Setting::setFor($teamId, self::KEY_ORDER_FORM_MAIL_SUBJECT, trim($subject));
    }

    public static function setCostCenters(?int $teamId, array $items): void       { self::setArray($teamId, self::KEY_COST_CENTERS, array_values(array_filter(array_map('trim', $items)))); }
    public static function setCostCarriers(?int $teamId, array $items): void      { self::setArray($teamId, self::KEY_COST_CARRIERS, array_values(array_filter(array_map('trim', $items)))); }
    public static function setQuoteStatuses(?int $teamId, array $items): void     { self::setArray($teamId, self::KEY_QUOTE_STATUSES, array_values(array_filter(array_map('trim', $items)))); }
    public static function setOrderStatuses(?int $teamId, array $items): void     { self::setArray($teamId, self::KEY_ORDER_STATUSES, array_values(array_filter(array_map('trim', $items)))); }
    public static function setEventTypes(?int $teamId, array $items): void        { self::setArray($teamId, self::KEY_EVENT_TYPES, array_values(array_filter(array_map('trim', $items)))); }
    public static function setBestuhlungOptions(?int $teamId, array $items): void { self::setArray($teamId, self::KEY_BESTUHLUNG, array_values(array_filter(array_map('trim', $items)))); }
    public static function setScheduleDescriptions(?int $teamId, array $items): void { self::setArray($teamId, self::KEY_SCHEDULE_DESCRIPTIONS, array_values(array_filter(array_map('trim', $items)))); }
    public static function setDayTypes(?int $teamId, array $items): void          { self::setArray($teamId, self::KEY_DAY_TYPES, array_values(array_filter(array_map('trim', $items)))); }
    /**
     * Akzeptiert sowohl Legacy-String-Arrays als auch Voll-Objekte
     *   [{ name, hide_unit_price, hide_total_price, exclude_from_totals }, ...].
     * Speichert intern immer im Voll-Format, damit die Flags persistent sind.
     */
    public static function setBeverageModes(?int $teamId, array $items): void
    {
        $normalized = [];
        foreach ($items as $entry) {
            $m = self::normalizeBeverageMode($entry);
            if ($m !== null) {
                $normalized[] = $m;
            }
        }
        self::setArray($teamId, self::KEY_BEVERAGE_MODES, $normalized);
    }
    public static function setBausteine(?int $teamId, array $items): void         { self::setArray($teamId, self::KEY_POSITION_BAUSTEINE, $items); }

    /**
     * Erkennt einen "auf Anfrage"-Modus an einem freitextlichen Modus-String.
     * Wir matchen tolerant (lowercase + 'anfrage'-Substring), damit auch
     * "Preis auf Anfrage", "auf_anfrage" o. ae. greifen.
     */
    public static function isOnRequestBeverageMode(?string $mode): bool
    {
        if ($mode === null || $mode === '') return false;
        return str_contains(mb_strtolower(trim($mode)), 'anfrage');
    }
}
