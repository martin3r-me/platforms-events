<?php

namespace Platform\Events\Services;

/**
 * Seitenumbruch fuer das Angebots-Design „Querformat mit Bildspalte".
 *
 * Jede Seite traegt links ein Bild, das zum Bereich gehoert. DomPDF kann ein
 * Bild nicht je Abschnitt auf Folgeseiten wiederholen, deshalb werden die
 * Seiten hier selbst zusammengestellt: jede Zeile hat eine geschaetzte Hoehe
 * in Millimetern, und was nicht mehr auf die Seite passt, beginnt eine neue.
 * Die Schaetzung ist bewusst vorsichtig (lieber eine Zeile zu frueh umbrechen).
 */
class AngebotsUmbruch
{
    /** Nutzbare Hoehe einer Seite in mm (A4 quer 210 mm abzueglich Rand oben und unten). */
    public const HOEHE = 160.0;

    private const H_TITEL = 20.0;
    private const H_TAG = 17.0;
    private const H_UEBERSCHRIFT = 13.6;   // inkl. Abstand davor
    private const H_ZEILE = 5.7;
    private const H_SUMME = 15.0;
    private const H_ABSTAND = 9.0;

    /** Zeichen je Zeile, ab denen umbrochen wird. */
    private const Z_TEXT = 74;
    private const Z_POSITION = 48;
    private const Z_POSITION_MIT_ZEIT = 38;

    /**
     * @param array $bereiche AngebotsDaten['bereiche']
     * @param array $design   AngebotsDesign::fuerDruck()
     * @return array<int, array{bild: ?string, bloecke: array<int, array>}>
     */
    public static function seiten(array $bereiche, array $design): array
    {
        $seiten = [];
        $seite = null;
        $rest = 0.0;

        $neueSeite = function (?string $bild) use (&$seiten, &$seite, &$rest) {
            if ($seite !== null) {
                $seiten[] = $seite;
            }
            $seite = ['bild' => $bild, 'bloecke' => []];
            $rest = self::HOEHE;
        };
        $setze = function (array $block, float $hoehe) use (&$seite, &$rest) {
            $seite['bloecke'][] = $block;
            $rest -= $hoehe;
        };

        foreach ($bereiche as $bereich) {
            $bild = $design['bereiche'][mb_strtolower(trim($bereich['typ']))] ?? $design['spalte'];
            $mehrereTage = count($bereich['teile']) > 1;

            // Gruppen: eine Ueberschrift bleibt mit den Zeilen darunter zusammen.
            $gruppen = [];
            foreach ($bereich['teile'] as $teil) {
                $zeilen = array_values(array_filter($teil['zeilen'], fn ($z) => trim($z['name']) !== '' || $z['art'] === 'position'));
                if (!$zeilen) {
                    continue;
                }
                $gruppe = [];
                if ($mehrereTage) {
                    $gruppe[] = [['art' => 'tag', 'text' => $teil['tag']], self::H_TAG];
                }
                $letzteWarKopf = $mehrereTage;
                foreach ($zeilen as $z) {
                    $block = self::block($z);
                    $istKopf = $block[0]['art'] === 'ueberschrift';
                    if ($istKopf && !$letzteWarKopf && $gruppe) {
                        $gruppen[] = $gruppe;
                        $gruppe = [];
                    }
                    $gruppe[] = $block;
                    $letzteWarKopf = $istKopf;
                }
                if ($gruppe) {
                    $gruppen[] = $gruppe;
                }
            }
            if (!$gruppen) {
                continue;
            }
            if ($bereich['summe'] > 0) {
                $gruppen[count($gruppen) - 1][] = [['art' => 'summe', 'wert' => $bereich['summe']], self::H_SUMME];
            }

            $hoehe = fn (array $g) => array_sum(array_column($g, 1));
            $gesamt = self::H_TITEL + array_sum(array_map($hoehe, $gruppen));

            // Ein Bereich beginnt auf einer neuen Seite – ausser er hat dasselbe
            // Bild wie die laufende Seite und passt noch ganz darunter.
            $passtDazu = $seite !== null && $seite['bild'] === $bild && $gesamt + self::H_ABSTAND <= $rest;
            if ($passtDazu) {
                $setze(['art' => 'abstand'], self::H_ABSTAND);
            } else {
                $neueSeite($bild);
            }
            $setze(['art' => 'titel', 'text' => $bereich['typ']], self::H_TITEL);

            foreach ($gruppen as $g) {
                $h = $hoehe($g);
                // Passt die Gruppe nicht mehr, aber auf eine eigene Seite: neue Seite.
                if ($h > $rest && $h <= self::HOEHE && count($seite['bloecke']) > 1) {
                    $neueSeite($bild);
                }
                foreach ($g as [$block, $bh]) {
                    if ($bh > $rest && $seite['bloecke']) {
                        $neueSeite($bild);
                    }
                    $setze($block, $bh);
                }
            }
        }

        if ($seite !== null) {
            $seiten[] = $seite;
        }

        return $seiten;
    }

    /**
     * Zeile des Datenvertrags als Block mit geschaetzter Hoehe.
     *
     * @return array{0: array, 1: float}
     */
    private static function block(array $z): array
    {
        if ($z['art'] === 'ueberschrift') {
            return [['art' => 'ueberschrift', 'text' => $z['name']], self::H_UEBERSCHRIFT + (self::zeilen($z['name'], self::Z_TEXT) - 1) * self::H_ZEILE];
        }
        if ($z['art'] === 'text') {
            return [['art' => 'text', 'text' => $z['name']], self::zeilen($z['name'], self::Z_TEXT) * self::H_ZEILE];
        }

        $grenze = $z['zeit'] !== '' ? self::Z_POSITION_MIT_ZEIT : self::Z_POSITION;

        return [['art' => 'position'] + $z, self::zeilen($z['name'], $grenze) * self::H_ZEILE];
    }

    private static function zeilen(string $text, int $zeichen): int
    {
        return max(1, (int) ceil(mb_strlen(trim($text)) / $zeichen));
    }
}
