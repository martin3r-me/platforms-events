<?php

namespace Platform\Events\Services;

use Illuminate\Support\Collection;
use Platform\Events\Models\Event;
use Platform\Events\Models\Invoice;
use Platform\Events\Models\OrderItem;
use Platform\Events\Models\PickList;
use Platform\Events\Models\Quote;
use Platform\Events\Models\ScheduleItem;

/**
 * Projektstatus (frueher "Management Report"): Felder mit einer Quelle leiten
 * ihren Status aus dem Event ab, statt von Hand gesetzt zu werden.
 *
 * Quelle (events_mr_field_configs.source):
 *   bestellung            alle Bestell-Vorgaenge des Events
 *   bestellung:<Typ>      nur Vorgaenge dieses Typs (Personal, Speisen, …)
 *   rechnung:teilrechnung | rechnung:schlussrechnung | rechnung:rechnung
 *   angebot               aktuelle Angebots-Version
 *   ablauf                Ablaufplan
 *   packliste             Packlisten
 *
 * Der abgeleitete Status wird als Text in event.mr_data geschrieben
 * (abgleichen()), damit Liste, Schlussbericht und Tools denselben Wert sehen,
 * ohne die Quellen selbst zu befragen.
 */
class ProjektStatus
{
    /** Farbe je abgeleitetem Status. Rot = offen, Gelb = laeuft, Gruen = erledigt, Grau = nicht relevant. */
    private const FARBEN = [
        'kein Vorgang'        => 'gray',
        'offen'               => 'red',
        'bestellt'            => 'yellow',
        'geliefert'           => 'green',
        'storniert'           => 'gray',
        'noch nicht erstellt' => 'red',
        'Entwurf'             => 'yellow',
        'gestellt'            => 'yellow',
        'überfällig'          => 'red',
        'bezahlt'             => 'green',
        'kein Angebot'        => 'red',
        'versendet'           => 'yellow',
        'angenommen'          => 'green',
        'abgelehnt'           => 'red',
        'fehlt'               => 'red',
        'vorhanden'           => 'green',
        'keine Packliste'     => 'gray',
        'in Arbeit'           => 'yellow',
        'verladen'            => 'green',
    ];

    /** Auswahl fuer die Einstellungen: [Quelle => Bezeichnung]. Bestellungen nehmen optional einen Typ. */
    public static function quellen(): array
    {
        return [
            'bestellung'               => 'Bestellungen',
            'rechnung:teilrechnung'    => 'Rechnungen · Teilrechnung / Abschlag',
            'rechnung:schlussrechnung' => 'Rechnungen · Schlussrechnung',
            'rechnung:rechnung'        => 'Rechnungen · Rechnung',
            'angebot'                  => 'Angebot',
            'ablauf'                   => 'Ablaufplan',
            'packliste'                => 'Packliste',
        ];
    }

    /** Lesbare Bezeichnung einer gespeicherten Quelle, z. B. "Bestellungen · Personal". */
    public static function bezeichnung(?string $source): ?string
    {
        if (!$source) {
            return null;
        }
        if (str_starts_with($source, 'bestellung:')) {
            return 'Bestellungen · ' . substr($source, strlen('bestellung:'));
        }

        return self::quellen()[$source] ?? null;
    }

    public static function farbe(?string $status): string
    {
        return self::FARBEN[(string) $status] ?? 'gray';
    }

    /** Alle Status, die eine Quelle liefern kann - fuer Farben und Hinweise in der Oberflaeche. */
    public static function farben(): array
    {
        return self::FARBEN;
    }

    /**
     * Vorschlag einer Quelle aus dem Feldnamen (fuer "Quellen vorschlagen" in
     * den Einstellungen). Bewusst zurueckhaltend: nur wo der Name eindeutig
     * auf eine Quelle zeigt. Felder wie "Speisenform", "Ort Küchenproduktion"
     * oder "Küchenpersonal" beschreiben etwas, das sich aus keiner Quelle
     * ergibt, und bleiben von Hand. null = kein Vorschlag.
     */
    public static function vorschlag(string $label): ?string
    {
        $l = mb_strtolower(trim($label));

        return match (true) {
            str_contains($l, 'a-conto'), str_contains($l, 'a conto'), str_contains($l, 'abschlag'), str_contains($l, 'teilrechnung') => 'rechnung:teilrechnung',
            str_contains($l, 'abschlussrechnung'), str_contains($l, 'schlussrechnung') => 'rechnung:schlussrechnung',
            $l === 'rechnung' => 'rechnung:rechnung',
            str_starts_with($l, 'angebot') => 'angebot',
            str_starts_with($l, 'ablaufplan') => 'ablauf',
            str_starts_with($l, 'packliste') => 'packliste',
            str_starts_with($l, 'personaldienstleister') => 'bestellung:Personal',
            str_starts_with($l, 'getränke lieferant'), str_starts_with($l, 'getränkelieferant') => 'bestellung:Getränke',
            str_starts_with($l, 'küchenproduktion') => 'bestellung:Speisen',
            default => null,
        };
    }

    /**
     * Abgeleiteten Status aller Felder mit Quelle in event.mr_data schreiben.
     * Liefert true, wenn sich etwas geaendert hat.
     *
     * @param iterable $configs MrFieldConfig-Zeilen des Teams
     */
    public function abgleichen(Event $event, iterable $configs): bool
    {
        $daten = is_array($event->mr_data) ? $event->mr_data : [];
        $neu = $daten;

        foreach ($configs as $cfg) {
            if (!$cfg->source) {
                continue;
            }
            $status = $this->status($event, (string) $cfg->source);
            if ($status !== null) {
                $neu['mrf_' . $cfg->id] = $status;
            }
        }

        if ($neu === $daten) {
            return false;
        }
        // Direkt in die Tabelle, ohne Ereignisse und ohne updated_at: der Abgleich
        // ist keine Bearbeitung des Events.
        $event->getConnection()->table($event->getTable())->where('id', $event->id)
            ->update(['mr_data' => json_encode($neu, JSON_UNESCAPED_UNICODE)]);
        $event->setAttribute('mr_data', $neu);
        $event->syncOriginalAttribute('mr_data');

        return true;
    }

    /** Status einer Quelle fuer ein Event, oder null bei unbekannter Quelle. */
    public function status(Event $event, string $source): ?string
    {
        [$art, $zusatz] = array_pad(explode(':', $source, 2), 2, null);

        return match ($art) {
            'bestellung' => $this->bestellung($event, $zusatz),
            'rechnung'   => $this->rechnung($event, (string) $zusatz),
            'angebot'    => $this->angebot($event),
            'ablauf'     => ScheduleItem::where('event_id', $event->id)->exists() ? 'vorhanden' : 'fehlt',
            'packliste'  => $this->packliste($event),
            default      => null,
        };
    }

    private array $cache = [];

    /** @return Collection<int, OrderItem> */
    private function bestellungen(Event $event): Collection
    {
        return $this->cache['b' . $event->id] ??= OrderItem::whereHas('eventDay', fn ($q) => $q->where('event_id', $event->id))->get(['id', 'typ', 'status']);
    }

    private function bestellung(Event $event, ?string $typ): string
    {
        $items = $this->bestellungen($event);
        if ($typ !== null && trim($typ) !== '') {
            $t = mb_strtolower(trim($typ));
            $items = $items->filter(fn ($i) => mb_strtolower(trim((string) $i->typ)) === $t);
        }
        if ($items->isEmpty()) {
            return 'kein Vorgang';
        }

        $aktiv = $items->reject(fn ($i) => $i->status === 'Storno');
        if ($aktiv->isEmpty()) {
            return 'storniert';
        }
        if ($aktiv->contains(fn ($i) => !in_array($i->status, ['Bestellt', 'Geliefert'], true))) {
            return 'offen';
        }

        return $aktiv->every(fn ($i) => $i->status === 'Geliefert') ? 'geliefert' : 'bestellt';
    }

    private function rechnung(Event $event, string $type): string
    {
        $alle = $this->cache['r' . $event->id] ??= Invoice::where('event_id', $event->id)->get();
        // Stornierte Belege und Stornobelege zaehlen nicht als Rechnung
        $belege = $alle->where('type', $type)->reject(fn (Invoice $i) => $i->status === 'cancelled');

        if ($belege->isEmpty()) {
            return 'noch nicht erstellt';
        }
        if ($belege->contains(fn (Invoice $i) => $i->status === 'overdue')) {
            return 'überfällig';
        }
        if ($belege->contains(fn (Invoice $i) => $i->status === 'draft')) {
            return 'Entwurf';
        }

        return $belege->every(fn (Invoice $i) => $i->status === 'paid') ? 'bezahlt' : 'gestellt';
    }

    private function angebot(Event $event): string
    {
        $quote = Quote::where('event_id', $event->id)->orderByDesc('is_current')->orderByDesc('version')->first();

        return match ($quote?->status) {
            null       => 'kein Angebot',
            'sent'     => 'versendet',
            'accepted' => 'angenommen',
            'rejected' => 'abgelehnt',
            default    => 'Entwurf',
        };
    }

    private function packliste(Event $event): string
    {
        $listen = PickList::where('event_id', $event->id)->get(['id', 'status']);
        if ($listen->isEmpty()) {
            return 'keine Packliste';
        }
        if ($listen->every(fn ($l) => $l->status === 'loaded')) {
            return 'verladen';
        }

        return $listen->contains(fn ($l) => in_array($l->status, ['in_progress', 'packed', 'loaded'], true)) ? 'in Arbeit' : 'offen';
    }
}
