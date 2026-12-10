<?php

namespace Platform\Events\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Services\EasybillBridge;
use Platform\Events\Services\PdfService;

class InvoicePdfController extends Controller
{
    public function download(Request $request, string $event, int $invoiceId)
    {
        $user = Auth::user();
        $team = $user->currentTeam;
        $eventModel = Event::resolveFromSlug($event, $team?->id);
        if (!$eventModel) abort(404);

        $invoice = Invoice::with('items')->where('event_id', $eventModel->id)->findOrFail($invoiceId);

        // Nur noch fuer Altbelege: Rechnungen, die vor der Umstellung auf
        // easybill lokal gestellt wurden, bleiben abrufbar. Alles andere
        // bekommt sein PDF aus easybill (Detail\Invoices::pdf()).
        if (!$invoice->istAltbeleg()) abort(404);

        return PdfService::render('events::pdf.invoice', [
            'event'   => $eventModel,
            'invoice' => $invoice,
        ], 'Rechnung-' . $invoice->invoice_number . '.pdf');
    }

    /**
     * PDF eines an easybill uebergebenen Belegs zur Ansicht im Browser
     * (Content-Disposition: inline) - fuer die Vorschau in der Rechnungsliste.
     * Der Beleg wird bei jedem Aufruf frisch aus easybill geholt: ein Entwurf
     * kann sich dort noch aendern.
     */
    public function beleg(Request $request, string $event, int $invoiceId, EasybillBridge $bridge)
    {
        $user = Auth::user();
        $eventModel = Event::resolveFromSlug($event, $user->currentTeam?->id);
        if (!$eventModel) abort(404);

        $invoice = Invoice::where('event_id', $eventModel->id)->findOrFail($invoiceId);
        if (!$invoice->easybill_document_id) abort(404);

        try {
            $pdf = $bridge->pdf($invoice, $user);
        } catch (\Throwable $e) {
            // Die Antwort landet im Vorschau-Rahmen: eine lesbare Meldung statt einer Fehlerseite.
            return response(
                '<!doctype html><meta charset="utf-8"><body style="font:14px system-ui,sans-serif;color:#555;padding:24px">'
                . e($bridge->fehlertext($e)) . '</body>',
                502,
                ['Content-Type' => 'text/html; charset=utf-8']
            );
        }

        return response($pdf['inhalt'], 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $pdf['name']) . '"',
            'Cache-Control'       => 'private, no-store',
        ]);
    }
}
