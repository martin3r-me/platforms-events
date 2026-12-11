<?php

namespace Platform\Events\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Platform\Events\Models\Event;
use Platform\Events\Models\Quote;
use Platform\Events\Models\QuoteItem;
use Platform\Events\Services\AngebotsDaten;
use Platform\Events\Services\AngebotsDesign;
use Platform\Events\Services\PdfService;

class QuotePdfController extends Controller
{
    public function download(Request $request, string $event, int $quoteId)
    {
        $user = Auth::user();
        $team = $user->currentTeam;

        $eventModel = Event::resolveFromSlug($event, $team?->id);
        if (!$eventModel) {
            abort(404);
        }

        // Tage einmal (sortiert) laden — wird fuer die Items-Query und die View genutzt.
        $eventModel->load(['days' => fn ($q) => $q->orderBy('sort_order')]);

        $quote = Quote::where('event_id', $eventModel->id)->findOrFail($quoteId);
        // Event-Relation setzen, damit floorPlanLocations() das bereits geladene
        // Event nutzt (keine zusaetzliche Event-Query).
        $quote->setRelation('event', $eventModel);

        $items = QuoteItem::whereIn('event_day_id', $eventModel->days->pluck('id'))
            ->with('posList')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('event_day_id');

        // Grundriss-Locations nur einmal ermitteln (Blade nutzt dieselbe Variable).
        $floorPlanLocations = $quote->shouldAttachFloorPlans()
            ? $quote->floorPlanLocations()
            : collect();

        $filename = 'Angebot-' . $eventModel->slug . '-v' . $quote->version . '.pdf';
        $data = [
            'event' => $eventModel,
            'quote' => $quote,
            'items' => $items,
            'days'  => $eventModel->days,
            'floorPlanLocations' => $floorPlanLocations,
        ];

        // Daten und Aussehen sind getrennt: der Datenvertrag ist fuer jedes
        // Design derselbe, das Design des Teams bestimmt Vorlage und Format.
        $design = AngebotsDesign::fuerDruck($eventModel->team_id);
        $data['angebot'] = AngebotsDaten::fuer($eventModel, $quote, $eventModel->days, $items);
        $data['design'] = $design;
        $optionen = [
            'ausrichtung' => $design['ausrichtung'],
            'schriften'   => $design['schrift'] ? [
                ['familie' => $design['familie'], 'fett' => false, 'datei' => $design['schrift']],
                ['familie' => $design['familie'], 'fett' => true, 'datei' => $design['schrift_fett']],
            ] : [],
        ];

        // Grundriss-Anhang: PDF-Grundrisse als echte Seiten anhaengen (Bilder werden
        // direkt in der Blade eingebettet; PDFs koennen wir nicht inline rendern).
        $appendPdfs = [];
        foreach ($floorPlanLocations as $loc) {
            if (!$loc->floorPlanIsPdf()) {
                continue;
            }
            $content = $loc->floorPlanContents();
            if (is_string($content) && $content !== '') {
                $appendPdfs[] = $content;
            }
        }

        $response = !empty($appendPdfs)
            ? PdfService::renderWithAppendedPdfs($design['view'], $data, $filename, $appendPdfs, $optionen)
            : PdfService::render($design['view'], $data, $filename, $optionen);

        // ?preview=1: im Browser anzeigen statt herunterladen (Vorschau auf der Seite „Angebote versenden")
        if ($request->boolean('preview')) {
            $response->headers->set('Content-Disposition', 'inline; filename="' . $filename . '"');
        }

        return $response;
    }

    /**
     * PDF des Angebots, wie es fuer die Buchhaltung in easybill liegt - zur
     * Ansicht im Browser. Wird bei jedem Aufruf frisch aus easybill geholt.
     */
    public function beleg(Request $request, string $event, int $quoteId, \Platform\Events\Services\EasybillBridge $bridge)
    {
        $user = Auth::user();
        $eventModel = Event::resolveFromSlug($event, $user->currentTeam?->id);
        if (!$eventModel) {
            abort(404);
        }

        $quote = Quote::where('event_id', $eventModel->id)->findOrFail($quoteId);
        if (!$quote->easybill_document_id) {
            abort(404);
        }

        try {
            $pdf = $bridge->pdf($quote, $user);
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
