<?php

namespace Platform\Events\Support;

/**
 * Die Farbe eines Veranstaltungs-Status - an einer Stelle.
 *
 * Vorher stand dieselbe Zuordnung in sechs Ansichten, jede mit eigenen
 * Werten: "Abgeschlossen" war in der Liste grau und im Kalender blau,
 * "Tendenz" mal violett, mal neutral. Wer eine Farbe aenderte, aenderte sie
 * an fuenf Stellen nicht - genau so faellt eine Oberflaeche auseinander.
 *
 * Die Werte sind nx-Tokens als CSS-Variablen, keine Tailwind-Klassen. Sie
 * kommen als style-Attribut ins Markup und wirken damit sofort, unabhaengig
 * davon, wann die Host-App ihr Stylesheet zuletzt gebaut hat.
 *
 * Kraeftig = Punkt, Balken, Schrift. Flaeche = getoenter Grund darunter.
 */
final class StatusFarbe
{
    /** @var array<string, array{0: string, 1: string}> Status => [kraeftig, flaeche] */
    private const KARTE = [
        'Vertrag'       => ['var(--nx-success)',     'rgba(47,158,68,.12)'],
        'Definitiv'     => ['var(--nx-success)',     'rgba(47,158,68,.12)'],
        'Option'        => ['var(--nx-warning)',     'rgba(232,89,12,.12)'],
        // Warteliste und Option sind beide "noch nicht sicher" und lagen
        // deshalb auf demselben Orange - nebeneinander waren sie dann nicht
        // zu unterscheiden. Warteliste nimmt den ruhigeren Ton der Palette.
        'Warteliste'    => ['var(--nx-tone-amber)',  'rgba(203,123,46,.12)'],
        'Tendenz'       => ['var(--nx-tone-violet)', 'rgba(139,111,192,.12)'],
        'Storno'        => ['var(--nx-danger)',      'rgba(224,49,49,.12)'],
        'Abgeschlossen' => ['var(--nx-tone-slate)',  'var(--nx-bg)'],
    ];

    private const UNBEKANNT = ['var(--nx-muted)', 'var(--nx-bg)'];

    /** Punkt, Balken, Schrift. */
    public static function kraeftig(?string $status): string
    {
        return (self::KARTE[$status] ?? self::UNBEKANNT)[0];
    }

    /** Getoenter Grund (Status-Pille, Kalender-Eintrag). */
    public static function flaeche(?string $status): string
    {
        return (self::KARTE[$status] ?? self::UNBEKANNT)[1];
    }

    /** Fertiges style-Attribut fuer eine Status-Pille. */
    public static function pille(?string $status): string
    {
        return 'background: ' . self::flaeche($status) . '; color: ' . self::kraeftig($status);
    }

    /**
     * Dieselbe Karte fuer den Kalender, der seine Eintraege in Alpine faerbt
     * und dafuer Werte statt Klassen braucht.
     *
     * @return array<string, array{bg: string, color: string, bar: string}>
     */
    public static function fuerJs(): array
    {
        $out = [];
        foreach (array_keys(self::KARTE) as $status) {
            $out[$status] = [
                'bg'    => self::flaeche($status),
                'color' => self::kraeftig($status),
                'bar'   => self::kraeftig($status),
            ];
        }

        return $out;
    }
}
