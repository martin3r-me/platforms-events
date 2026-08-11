<?php

namespace Platform\Events\Services;

use Illuminate\Support\Str;
use Platform\Events\Models\EmailLog;
use Platform\Events\Models\Event;
use Platform\Events\Models\OrderItem;

/**
 * Versendet den Bestellschein (AUFTRAG) als PDF-Anhang per E-Mail an den
 * externen Dienstleister/Lieferanten.
 *
 * Architektur — analog zu EventInitialInfoMailer (Loose Coupling zum CRM-Modul):
 *   - Echter Versand ueber Platform\Crm\Services\Comms\PostmarkEmailService,
 *     nur defensiv per class_exists referenziert (events bleibt ohne CRM lauffaehig).
 *   - PDF-Binary via PdfService::output(), als temporaere Datei angehaengt.
 *   - Empfaenger-Mail via OrderItem::recipientEmail() (Freitext-Override oder CRM-Kontakt).
 *   - Protokollierung in events_email_log (type='order_form').
 */
class OrderFormMailer
{
    /**
     * @return array{ok:bool,status:string,message:string,email_log_id:?int,to:?string}
     */
    public static function send(OrderItem $item, Event $event, ?string $toOverride = null): array
    {
        $to = trim((string) ($toOverride ?: $item->recipientEmail() ?: ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 'no_recipient', 'message' => 'Keine gültige Empfänger-E-Mail (CRM-Kontakt oder Freitext) hinterlegt.', 'email_log_id' => null, 'to' => null];
        }

        $teamId = (int) $event->team_id;
        $item->loadMissing(['posList', 'eventDay']);

        $subject   = OrderFormRenderer::renderPlaceholders(SettingsService::orderFormMailSubject($teamId), $item, $event);
        $safeName  = 'Bestellschein-' . $event->slug . '-' . Str::slug($item->recipientName() ?: (string) $item->typ) . '.pdf';

        // 1) EmailLog vorab (queued) — der tracking_token wird beim Anlegen erzeugt.
        $log = EmailLog::create([
            'team_id'         => $teamId,
            'user_id'         => $item->user_id,
            'event_id'        => $event->id,
            'type'            => 'order_form',
            'to'              => $to,
            'subject'         => $subject,
            'attachment_name' => $safeName,
            'status'          => 'queued',
        ]);

        // 2) Begleit-HTML rendern (+ Tracking-Pixel).
        $htmlBody = OrderFormRenderer::renderPlaceholders(self::defaultBody(), $item, $event);
        try {
            $htmlBody .= '<img src="' . e(route('events.public.email.track', $log->tracking_token)) . '" width="1" height="1" alt="" style="display:none">';
        } catch (\Throwable $e) {
            // Route ggf. nicht verfuegbar -> ohne Pixel senden
        }
        $log->update(['body' => $htmlBody]);

        // 3) Versand-Channel ermitteln (defensiv — CRM/Comms kann fehlen).
        if (!class_exists(\Platform\Crm\Models\CommsChannel::class)
            || !class_exists(\Platform\Crm\Services\Comms\PostmarkEmailService::class)
        ) {
            $log->update(['status' => 'failed']);
            ActivityLogger::log($event, 'order', 'Bestellschein-Versand übersprungen: CRM-/Comms-Modul nicht verfügbar.');
            return ['ok' => false, 'status' => 'no_comms_module', 'message' => 'CRM/Comms-Modul nicht installiert — Mail nicht versendet.', 'email_log_id' => $log->id, 'to' => $to];
        }

        $channelId = SettingsService::initialInfoCommsChannelId($teamId);
        $channelQuery = \Platform\Crm\Models\CommsChannel::query()
            ->where('team_id', $teamId)
            ->where('type', 'email')
            ->where('is_active', true);
        $channel = $channelId ? $channelQuery->find($channelId) : $channelQuery->orderBy('id')->first();

        if (!$channel) {
            $log->update(['status' => 'failed']);
            ActivityLogger::log($event, 'order', 'Bestellschein-Versand fehlgeschlagen: kein Email-Channel im CRM gefunden.');
            return ['ok' => false, 'status' => 'no_channel', 'message' => 'Kein aktiver Email-Channel im CRM gefunden.', 'email_log_id' => $log->id, 'to' => $to];
        }

        // 4) PDF erzeugen und als temporaere Datei (mit sprechendem Namen) anhaengen.
        $dir = rtrim(sys_get_temp_dir(), '/\\') . '/events-order-forms/' . uniqid('ordf_', true);
        @mkdir($dir, 0775, true);
        $tmpPath = $dir . '/' . $safeName;

        try {
            file_put_contents($tmpPath, PdfService::output('events::pdf.order-form', ['event' => $event, 'item' => $item]));

            /** @var \Platform\Crm\Services\Comms\PostmarkEmailService $svc */
            $svc = app(\Platform\Crm\Services\Comms\PostmarkEmailService::class);
            $svc->send(
                $channel,
                $to,
                $subject,
                $htmlBody,
                null,
                [$tmpPath],
                [
                    'context_model'    => OrderItem::class,
                    'context_model_id' => $item->id,
                ],
            );

            $log->update(['status' => 'sent']);
            ActivityLogger::log($event, 'order', 'Bestellschein "' . ($item->recipientName() ?: $item->typ) . '" an ' . $to . ' versendet.');

            return ['ok' => true, 'status' => 'sent', 'message' => 'Bestellschein an ' . $to . ' versendet.', 'email_log_id' => $log->id, 'to' => $to];
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed']);
            \Log::warning('[Events\\OrderFormMailer] Versand fehlgeschlagen', [
                'order_item_id' => $item->id,
                'to'            => $to,
                'error'         => $e->getMessage(),
            ]);
            ActivityLogger::log($event, 'order', 'Bestellschein-Versand fehlgeschlagen: ' . $e->getMessage());
            return ['ok' => false, 'status' => 'failed', 'message' => 'Versand fehlgeschlagen: ' . $e->getMessage(), 'email_log_id' => $log->id, 'to' => $to];
        } finally {
            @unlink($tmpPath);
            @rmdir($dir);
        }
    }

    protected static function defaultBody(): string
    {
        return '<p>Sehr geehrte Damen und Herren,</p>'
            . '<p>anbei erhalten Sie unseren Auftrag <strong>{ORDER_NR}</strong> zur Veranstaltung '
            . '&bdquo;{EVENT_NAME}&ldquo; (VA-Datum {VA_DATUM}).</p>'
            . '<p>Um kurze Auftragsbestätigung per E-Mail an {BESTAETIGUNG_EMAIL} wird gebeten.</p>'
            . '<p>Mit freundlichen Grüßen</p>';
    }
}
