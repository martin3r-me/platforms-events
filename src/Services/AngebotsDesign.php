<?php

namespace Platform\Events\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Platform\Events\Models\Setting;

/**
 * Design des Angebots-PDF je Team.
 *
 * Ein Design ist eine Blade-Vorlage aus dem Modul (DESIGNS) plus die
 * Einstellungen und Dateien des Teams dazu (Bilder, Logo, Unterschrift,
 * Schrift). Die Daten liefert immer AngebotsDaten – ein Design bestimmt nur
 * das Aussehen. Ohne Auswahl gilt „standard" (A4 hoch, wie bisher).
 *
 * Ein neues Kundendesign: Vorlage unter resources/views/pdf anlegen und hier
 * in DESIGNS eintragen.
 */
class AngebotsDesign
{
    public const STANDARD = 'standard';

    public const DESIGNS = [
        'standard' => [
            'label'        => 'Standard (A4 hoch)',
            'beschreibung' => 'Schlichte Liste je Tag mit Summenblock.',
            'view'         => 'events::pdf.quote',
            'ausrichtung'  => 'portrait',
            'dateien'      => false,
        ],
        'quer-bild' => [
            'label'        => 'Querformat mit Bildspalte',
            'beschreibung' => 'A4 quer: Titelbild, Eckdaten und Ablauf, je Bereich eine Seite mit Bild links, Kostenübersicht mit Unterschrift.',
            'view'         => 'events::pdf.quote-quer',
            'ausrichtung'  => 'landscape',
            'dateien'      => true,
        ],
    ];

    /**
     * Bild-Plaetze: Zielgroesse in Pixeln. „schnitt" schneidet das Bild auf
     * genau dieses Seitenverhaeltnis zu (DomPDF kann Bilder nicht beschneiden),
     * sonst wird es nur verkleinert und behaelt seine Transparenz.
     */
    private const PLAETZE = [
        'titel'        => ['b' => 2480, 'h' => 1754, 'schnitt' => true],
        'spalte'       => ['b' => 1016, 'h' => 2480, 'schnitt' => true],
        'logo'         => ['b' => 1400, 'h' => 1400, 'schnitt' => false],
        'unterschrift' => ['b' => 900,  'h' => 600,  'schnitt' => false],
    ];

    private const KEY_DESIGN = 'quote_design';
    private const KEY_OPTIONEN = 'quote_design_options';

    public static function aktiv(?int $teamId): string
    {
        $key = (string) Setting::getFor($teamId, self::KEY_DESIGN, self::STANDARD);

        return isset(self::DESIGNS[$key]) ? $key : self::STANDARD;
    }

    public static function setAktiv(?int $teamId, string $key): void
    {
        Setting::setFor($teamId, self::KEY_DESIGN, isset(self::DESIGNS[$key]) ? $key : self::STANDARD);
    }

    /**
     * Einstellungen des Teams zum Design.
     *
     * @return array{disk: string, titel: ?string, spalte: ?string, logo: ?string, unterschrift: ?string,
     *     bereiche: array<int, array{name: string, bild: string}>, schrift: ?string, schrift_fett: ?string,
     *     unterzeichner: string, funktion: string}
     */
    public static function optionen(?int $teamId): array
    {
        $raw = json_decode((string) Setting::getFor($teamId, self::KEY_OPTIONEN, ''), true);
        $raw = is_array($raw) ? $raw : [];

        $bereiche = [];
        foreach ((array) ($raw['bereiche'] ?? []) as $b) {
            if (is_array($b) && trim((string) ($b['name'] ?? '')) !== '' && !empty($b['bild'])) {
                $bereiche[] = ['name' => trim((string) $b['name']), 'bild' => (string) $b['bild']];
            }
        }

        return [
            'disk'          => (string) ($raw['disk'] ?? self::disk()),
            'titel'         => $raw['titel'] ?? null,
            'spalte'        => $raw['spalte'] ?? null,
            'logo'          => $raw['logo'] ?? null,
            'unterschrift'  => $raw['unterschrift'] ?? null,
            'bereiche'      => $bereiche,
            'schrift'       => $raw['schrift'] ?? null,
            'schrift_fett'  => $raw['schrift_fett'] ?? null,
            'unterzeichner' => (string) ($raw['unterzeichner'] ?? ''),
            'funktion'      => (string) ($raw['funktion'] ?? ''),
        ];
    }

    public static function setOptionen(?int $teamId, array $optionen): void
    {
        Setting::setFor($teamId, self::KEY_OPTIONEN, json_encode($optionen, JSON_UNESCAPED_UNICODE));
    }

    /** Einzelnen Wert setzen (Text oder Dateipfad). */
    public static function setze(?int $teamId, string $feld, mixed $wert): void
    {
        $o = self::optionen($teamId);
        $o[$feld] = $wert;
        self::setOptionen($teamId, $o);
    }

    /**
     * Bild fuer einen Platz ablegen (titel, spalte, logo, unterschrift) und den
     * Pfad zurueckgeben. Titel- und Spaltenbild werden auf das Seitenformat
     * zugeschnitten.
     */
    public static function speichereBild(?int $teamId, string $platz, UploadedFile $datei): string
    {
        $ziel = self::PLAETZE[$platz] ?? self::PLAETZE['spalte'];
        $inhalt = (string) file_get_contents($datei->getRealPath());
        $endung = strtolower($datei->getClientOriginalExtension() ?: 'jpg');

        $fertig = self::zuschneiden($inhalt, $ziel['b'], $ziel['h'], $ziel['schnitt']);
        if ($fertig !== null) {
            [$inhalt, $endung] = $fertig;
        } elseif (!in_array($endung, ['jpg', 'jpeg', 'png'], true)) {
            throw new \RuntimeException('Bitte ein JPG oder PNG hochladen.');
        }

        $pfad = self::ordner($teamId) . '/' . $platz . '-' . Str::random(10) . '.' . $endung;
        Storage::disk(self::disk())->put($pfad, $inhalt);

        return $pfad;
    }

    /** Schriftdatei (TTF) ablegen. */
    public static function speichereSchrift(?int $teamId, UploadedFile $datei): string
    {
        if (strtolower($datei->getClientOriginalExtension()) !== 'ttf') {
            throw new \RuntimeException('Bitte eine Schrift im Format TTF hochladen.');
        }
        $pfad = self::ordner($teamId) . '/schrift-' . Str::random(10) . '.ttf';
        Storage::disk(self::disk())->put($pfad, (string) file_get_contents($datei->getRealPath()));

        return $pfad;
    }

    public static function loesche(?int $teamId, ?string $pfad): void
    {
        if ($pfad && str_starts_with($pfad, self::ordner($teamId) . '/')) {
            try {
                Storage::disk(self::optionen($teamId)['disk'])->delete($pfad);
            } catch (\Throwable $e) {
                // Eine liegengebliebene Datei stoert nicht.
            }
        }
    }

    /**
     * Alles, was die Vorlage und der PDF-Dienst zum Drucken brauchen: die
     * Vorlage, die Ausrichtung, lokale Dateipfade der Bilder und die Schrift.
     * DomPDF liest Bilder und Schriften nur von der lokalen Platte, deshalb
     * werden sie aus dem Speicher (ggf. S3) in einen Zwischenordner gelegt.
     *
     * @return array{key: string, view: string, ausrichtung: string, titel: ?string, spalte: ?string, logo: ?string,
     *     unterschrift: ?string, bereiche: array<string, string>, schrift: ?string, schrift_fett: ?string,
     *     familie: string, unterzeichner: string, funktion: string}
     */
    public static function fuerDruck(?int $teamId): array
    {
        $key = self::aktiv($teamId);
        $design = self::DESIGNS[$key];
        $basis = [
            'key' => $key, 'view' => $design['view'], 'ausrichtung' => $design['ausrichtung'],
            'titel' => null, 'spalte' => null, 'logo' => null, 'unterschrift' => null, 'bereiche' => [],
            'schrift' => null, 'schrift_fett' => null, 'familie' => 'Helvetica',
            'unterzeichner' => '', 'funktion' => '',
        ];
        if (!$design['dateien']) {
            return $basis;
        }

        $o = self::optionen($teamId);
        $lokal = fn (?string $pfad) => self::lokal($o['disk'], $pfad);

        $bereiche = [];
        foreach ($o['bereiche'] as $b) {
            if ($datei = $lokal($b['bild'])) {
                $bereiche[mb_strtolower($b['name'])] = $datei;
            }
        }

        $schrift = $lokal($o['schrift']);

        return [
            'titel'         => $lokal($o['titel']),
            'spalte'        => $lokal($o['spalte']),
            'logo'          => $lokal($o['logo']),
            'unterschrift'  => $lokal($o['unterschrift']),
            'bereiche'      => $bereiche,
            'schrift'       => $schrift,
            'schrift_fett'  => $schrift ? ($lokal($o['schrift_fett']) ?: $schrift) : null,
            'familie'       => $schrift ? 'angebotsschrift' : 'Helvetica',
            'unterzeichner' => $o['unterzeichner'],
            'funktion'      => $o['funktion'],
        ] + $basis;
    }

    /** Adresse eines abgelegten Bildes fuer die Vorschau in den Einstellungen. */
    public static function vorschau(?int $teamId, ?string $pfad): ?string
    {
        if (!$pfad) {
            return null;
        }
        try {
            $disk = Storage::disk(self::optionen($teamId)['disk']);
            if (!$disk->exists($pfad)) {
                return null;
            }
            $mime = str_ends_with($pfad, '.png') ? 'image/png' : 'image/jpeg';

            return 'data:' . $mime . ';base64,' . base64_encode((string) $disk->get($pfad));
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function disk(): string
    {
        return config('filesystems.disks.s3.bucket') ? 's3' : 'public';
    }

    private static function ordner(?int $teamId): string
    {
        return 'events/design/team-' . (int) $teamId;
    }

    /** Lokale Kopie einer abgelegten Datei (einmal je Datei, danach aus dem Zwischenordner). */
    private static function lokal(string $disk, ?string $pfad): ?string
    {
        if (!$pfad) {
            return null;
        }
        try {
            $ordner = storage_path('app/events-design');
            $ziel = $ordner . '/' . md5($disk . '|' . $pfad) . '.' . pathinfo($pfad, PATHINFO_EXTENSION);
            if (!is_file($ziel)) {
                $inhalt = Storage::disk($disk)->get($pfad);
                if ($inhalt === null || $inhalt === '') {
                    return null;
                }
                if (!is_dir($ordner)) {
                    @mkdir($ordner, 0775, true);
                }
                file_put_contents($ziel, $inhalt);
            }

            return $ziel;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Bild verkleinern und bei Bedarf mittig auf das Zielformat zuschneiden.
     * Liefert [Inhalt, Endung] oder null, wenn GD fehlt oder das Bild nicht
     * lesbar ist (dann wird die Datei unveraendert abgelegt).
     *
     * @return array{0: string, 1: string}|null
     */
    private static function zuschneiden(string $inhalt, int $b, int $h, bool $schnitt): ?array
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $bild = @imagecreatefromstring($inhalt);
        if (!$bild) {
            return null;
        }
        $qb = imagesx($bild);
        $qh = imagesy($bild);

        if ($schnitt) {
            // Mittig den groessten Ausschnitt im Zielverhaeltnis nehmen.
            $faktor = max($b / $qb, $h / $qh);
            $ab = (int) round($b / $faktor);
            $ah = (int) round($h / $faktor);
            // Nicht groesser rechnen als das Original hergibt.
            if ($faktor > 1) {
                $b = $ab;
                $h = $ah;
            }
            $neu = imagecreatetruecolor($b, $h);
            imagecopyresampled($neu, $bild, 0, 0, (int) (($qb - $ab) / 2), (int) (($qh - $ah) / 2), $b, $h, $ab, $ah);
            ob_start();
            imagejpeg($neu, null, 86);

            return [(string) ob_get_clean(), 'jpg'];
        }

        $faktor = min(1, $b / $qb, $h / $qh);
        $nb = max(1, (int) round($qb * $faktor));
        $nh = max(1, (int) round($qh * $faktor));
        $neu = imagecreatetruecolor($nb, $nh);
        imagealphablending($neu, false);
        imagesavealpha($neu, true);
        imagefill($neu, 0, 0, imagecolorallocatealpha($neu, 255, 255, 255, 127));
        imagecopyresampled($neu, $bild, 0, 0, 0, 0, $nb, $nh, $qb, $qh);
        ob_start();
        imagepng($neu);

        return [(string) ob_get_clean(), 'png'];
    }
}
