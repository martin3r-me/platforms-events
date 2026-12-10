<?php

namespace Platform\Events\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Platform\Events\Models\Contract;
use Platform\Events\Models\DocumentTemplate;
use Platform\Events\Models\EmailLog;
use Platform\Events\Models\Event;

/**
 * Versendet einen Vertrag (Nutzungsvertrag, Optionsbestaetigung, …) per E-Mail
 * an den Kunden: PDF im Anhang, im Text der Link zur Kundenansicht, in der der
 * Kunde bestaetigen oder ablehnen kann.
 *
 * Aufbau wie OrderFormMailer: Versand ueber den E-Mail-Kanal des CRM-Moduls
 * (nur per class_exists referenziert), Protokoll in events_email_log
 * (type='contract').
 */
class ContractMailer
{
    private const LEGACY_LABELS = [
        'nutzungsvertrag'     => 'Nutzungsvertrag',
        'optionsbestaetigung' => 'Optionsbestätigung',
    ];

    /** Bezeichnung des Dokuments: Label der Vorlage, sonst der Typ. */
    public static function titel(Contract $contract): string
    {
        $label = DocumentTemplate::where('team_id', $contract->team_id)->where('slug', $contract->type)->value('label');

        return (string) ($label ?: (self::LEGACY_LABELS[$contract->type] ?? $contract->type));
    }

    /** Betreff aus der Vorlage in den Einstellungen, Platzhalter ersetzt. */
    public static function betreff(Contract $contract, Event $event): string
    {
        $betreff = self::fuellen(SettingsService::contractMailSubject((int) $event->team_id), $contract, $event);

        return trim(preg_replace('/\s+/', ' ', $betreff), " –-");
    }

    /**
     * Ersetzt {DOKUMENT} und die Platzhalter der Dokumentvorlagen. Das Ergebnis
     * ist reiner Text – Platzhalter, die HTML liefern, werden entkernt.
     */
    private static function fuellen(string $vorlage, Contract $contract, Event $event): string
    {
        // {LINK} bleibt stehen: der Link wird erst beim Senden eingesetzt (siehe body()).
        $text = str_replace(
            ['{{DOKUMENT}}', '{DOKUMENT}', '{{ABSENDER}}', '{ABSENDER}'],
            [self::titel($contract), self::titel($contract), self::absender(), self::absender()],
            $vorlage
        );
        try {
            $text = ContractRenderer::renderPlaceholders($text, $event, $contract);
        } catch (\Throwable $e) {
            // Platzhalter nicht aufloesbar -> Vorlage bleibt stehen, der Text ist im Versandfeld aenderbar
        }

        return trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Adressen aus dem Event, die als Empfaenger in Frage kommen – in der
     * Reihenfolge Besteller, Veranstalter, Firma. Jede Adresse nur einmal.
     *
     * @return array<int, array{email: string, label: string}>
     */
    public static function empfaengerVorschlaege(Event $event): array
    {
        $quellen = [
            ['kontakt', $event->orderer_crm_contact_id, 'Besteller' . ($event->orderer_contact ? ' · ' . $event->orderer_contact : '')],
            ['kontakt', $event->organizer_crm_contact_id, 'Veranstalter' . ($event->organizer_contact ? ' · ' . $event->organizer_contact : '')],
            ['firma', $event->orderer_crm_company_id, 'Firma Besteller' . ($event->orderer_company ? ' · ' . $event->orderer_company : '')],
            ['firma', $event->crm_company_id, 'Firma' . ($event->customer ? ' · ' . $event->customer : '')],
        ];

        $out = [];
        foreach ($quellen as [$art, $id, $label]) {
            $mail = self::crmMail($art, $id ? (int) $id : null);
            if ($mail && !isset($out[strtolower($mail)])) {
                $out[strtolower($mail)] = ['email' => $mail, 'label' => $label];
            }
        }

        return array_values($out);
    }

    /**
     * @return array{ok:bool,status:string,message:string,email_log_id:?int,to:?string}
     */
    public static function send(Contract $contract, Event $event, string $to, ?string $betreff = null, ?string $text = null): array
    {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 'no_recipient', 'message' => 'Bitte eine gültige E-Mail-Adresse angeben.', 'email_log_id' => null, 'to' => null];
        }

        $teamId   = (int) $event->team_id;
        $titel    = self::titel($contract);
        $subject  = trim((string) $betreff) !== '' ? trim((string) $betreff) : self::betreff($contract, $event);
        $safeName = (Str::slug($titel) ?: 'vertrag') . '-' . $event->slug . '-v' . ($contract->version ?? 1) . '.pdf';

        $log = EmailLog::create([
            'team_id'         => $teamId,
            'user_id'         => Auth::id() ?: $contract->user_id,
            'event_id'        => $event->id,
            'type'            => 'contract',
            'to'              => $to,
            'subject'         => $subject,
            'attachment_name' => $safeName,
            'status'          => 'queued',
        ]);

        $htmlBody = self::body($contract, $event, $text);
        try {
            $htmlBody .= '<img src="' . e(route('events.public.email.track', $log->tracking_token)) . '" width="1" height="1" alt="" style="display:none">';
        } catch (\Throwable $e) {
            // Route ggf. nicht verfuegbar -> ohne Pixel senden
        }
        $log->update(['body' => $htmlBody]);

        if (!class_exists(\Platform\Crm\Models\CommsChannel::class)
            || !class_exists(\Platform\Crm\Services\Comms\PostmarkEmailService::class)
        ) {
            $log->update(['status' => 'failed']);

            return ['ok' => false, 'status' => 'no_comms_module', 'message' => 'CRM/Comms-Modul nicht installiert – Mail nicht versendet.', 'email_log_id' => $log->id, 'to' => $to];
        }

        $channelId = SettingsService::initialInfoCommsChannelId($teamId);
        $channel = MailKanal::finden($teamId, $channelId);

        if (!$channel) {
            $log->update(['status' => 'failed']);

            return ['ok' => false, 'status' => 'no_channel', 'message' => 'Kein aktiver E-Mail-Kanal gefunden. Im CRM muss für dieses Team (oder das Hauptteam) ein aktiver E-Mail-Kanal angelegt sein; ist in den Events-Einstellungen ein Kanal gewählt, muss dieser aktiv sein.', 'email_log_id' => $log->id, 'to' => $to];
        }

        $dir = rtrim(sys_get_temp_dir(), '/\\') . '/events-contracts/' . uniqid('ctr_', true);
        @mkdir($dir, 0775, true);
        $tmpPath = $dir . '/' . $safeName;

        try {
            file_put_contents($tmpPath, PdfService::output('events::pdf.contract', ['event' => $event, 'contract' => $contract]));

            app(\Platform\Crm\Services\Comms\PostmarkEmailService::class)->send(
                $channel,
                $to,
                $subject,
                $htmlBody,
                null,
                [$tmpPath],
                [
                    'context_model'    => Contract::class,
                    'context_model_id' => $contract->id,
                ],
            );

            $log->update(['status' => 'sent']);
            ActivityLogger::log($event, 'contract', $titel . ' (v' . ($contract->version ?? 1) . ') an ' . $to . ' versendet.');

            return ['ok' => true, 'status' => 'sent', 'message' => $titel . ' an ' . $to . ' versendet.', 'email_log_id' => $log->id, 'to' => $to];
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed']);
            \Log::warning('[Events\\ContractMailer] Versand fehlgeschlagen', [
                'contract_id' => $contract->id,
                'to'          => $to,
                'error'       => $e->getMessage(),
            ]);
            ActivityLogger::log($event, 'contract', $titel . ': Versand fehlgeschlagen: ' . $e->getMessage());

            return ['ok' => false, 'status' => 'failed', 'message' => 'Versand fehlgeschlagen: ' . $e->getMessage(), 'email_log_id' => $log->id, 'to' => $to];
        } finally {
            @unlink($tmpPath);
            @rmdir($dir);
        }
    }

    /** Vorschlag fuer den Mailtext aus den Einstellungen – reiner Text, im Versandfeld aenderbar. */
    public static function standardText(Contract $contract, Event $event): string
    {
        return self::fuellen(SettingsService::contractMailText((int) $event->team_id), $contract, $event);
    }

    /** Name des angemeldeten Benutzers – der, der die Mail abschickt. */
    public static function absender(): string
    {
        return trim((string) (Auth::user()?->name ?? ''));
    }

    /**
     * Mail als HTML: der Text (Absaetze an Leerzeilen, Zeilenumbrueche bleiben).
     * {LINK} wird zum Link auf die Kundenansicht mit Bestaetigen/Ablehnen; steht
     * der Platzhalter nicht im Text, haengt der Link als eigener Absatz darunter.
     */
    public static function body(Contract $contract, Event $event, ?string $text = null): string
    {
        $text = trim((string) $text) !== '' ? trim((string) $text) : self::standardText($contract, $event);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $html = '';
        foreach (preg_split('/\n{2,}/', $text) as $absatz) {
            $html .= '<p>' . nl2br(e(trim($absatz)), false) . '</p>';
        }

        $anker = '';
        try {
            $url = route('events.public.contract', ['token' => $contract->token]);
            $anker = '<a href="' . e($url) . '">' . e($url) . '</a>';
        } catch (\Throwable $e) {
            // Route nicht verfuegbar -> nur der Anhang
        }

        if (str_contains($html, '{LINK}')) {
            return str_replace('{LINK}', $anker, $html);
        }

        return $anker !== '' ? $html . '<p>Online ansehen und bestätigen: ' . $anker . '</p>' : $html;
    }

    private static function crmMail(string $art, ?int $id): ?string
    {
        $class = $art === 'kontakt' ? '\\Platform\\Crm\\Models\\CrmContact' : '\\Platform\\Crm\\Models\\CrmCompany';
        if (!$id || !class_exists($class)) {
            return null;
        }

        try {
            $mail = $class::find($id)?->emailAddresses()->where('is_active', true)->orderByDesc('is_primary')->value('email_address');

            return $mail ? trim((string) $mail) : null;
        } catch (\Throwable $e) {
            return null; // CRM anders aufgebaut oder nicht erreichbar
        }
    }
}
