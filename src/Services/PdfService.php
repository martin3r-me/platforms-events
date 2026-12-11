<?php

namespace Platform\Events\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Zentraler PDF-Generator (DomPDF). Rendert eine Blade-View mit
 * Daten ins PDF und liefert eine Download-Response.
 *
 * Pragmatic: keine erweiterten Styling-Customizations; DomPDF mit
 * A4-Standard und deutscher Sprache.
 */
class PdfService
{
    /**
     * PDF aufbauen. $optionen (alle optional):
     *   ausrichtung  'portrait' (Standard) | 'landscape'
     *   schriften    eigene Schriften als TTF: [['familie' => …, 'fett' => bool, 'datei' => Pfad], …]
     */
    private static function pdf(string $view, array $data, array $optionen = [])
    {
        $pdf = Pdf::loadView($view, $data)
            ->setPaper('a4', ($optionen['ausrichtung'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait')
            ->setOption('defaultFont', 'sans-serif');

        $schriften = array_filter($optionen['schriften'] ?? [], fn ($s) => !empty($s['datei']) && is_file($s['datei']));
        if ($schriften) {
            // DomPDF legt zu jeder Schrift Messdaten ab – dafuer braucht es einen
            // beschreibbaren Ordner.
            $ordner = storage_path('app/events-design/fonts');
            if (!is_dir($ordner)) {
                @mkdir($ordner, 0775, true);
            }
            $pdf->setOption('fontDir', $ordner);
            $pdf->setOption('fontCache', $ordner);
            foreach ($schriften as $s) {
                try {
                    $pdf->getDomPDF()->getFontMetrics()->registerFont(
                        ['family' => $s['familie'], 'style' => 'normal', 'weight' => !empty($s['fett']) ? 'bold' : 'normal'],
                        $s['datei']
                    );
                } catch (\Throwable $e) {
                    // Unlesbare Schrift: das PDF entsteht dann in der Ersatzschrift.
                }
            }
        }

        return $pdf;
    }

    public static function render(string $view, array $data, string $filename, array $optionen = []): Response
    {
        return self::pdf($view, $data, $optionen)->download($filename);
    }

    /**
     * Rendert die View und liefert das PDF als Binary-String zurueck (z. B. zum
     * Anhaengen an eine E-Mail), ohne HTTP-Response.
     */
    public static function output(string $view, array $data, array $optionen = []): string
    {
        return self::pdf($view, $data, $optionen)->output();
    }

    public static function stream(string $view, array $data, string $filename, array $optionen = []): Response
    {
        return self::pdf($view, $data, $optionen)->stream($filename);
    }

    /**
     * Wie render(), haengt aber zusaetzliche PDF-Binaries (z. B. Raumgrundrisse)
     * per Ghostscript als Seiten ans Ende an. Wenn der Merge scheitert, wird
     * das Basis-PDF unveraendert ausgeliefert (siehe PdfFloorPlanMerger).
     *
     * @param list<string> $pdfAppendBinaries
     */
    public static function renderWithAppendedPdfs(string $view, array $data, string $filename, array $pdfAppendBinaries = [], array $optionen = []): Response
    {
        $binary = self::pdf($view, $data, $optionen)->output();
        if (!empty($pdfAppendBinaries)) {
            $binary = PdfFloorPlanMerger::append($binary, $pdfAppendBinaries);
        }

        return response($binary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => (string) strlen($binary),
        ]);
    }
}
