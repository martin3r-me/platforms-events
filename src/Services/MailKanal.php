<?php

namespace Platform\Events\Services;

use Illuminate\Support\Collection;

/**
 * Sucht den E-Mail-Kanal des CRM-Moduls fuer den Versand aus Events
 * (Bestellscheine, Vertraege, Erstinfo).
 *
 * Das CRM fuehrt seine Kanaele am Hauptteam (Team::getRootTeam()). Ein Event
 * kann aber in einem Unterteam liegen – deshalb wird im Team des Events UND
 * in dessen Hauptteam gesucht, das eigene Team zuerst.
 *
 * Nur per class_exists an das CRM gekoppelt: ohne CRM gibt es keinen Kanal.
 */
class MailKanal
{
    private const CHANNEL_CLASS = '\\Platform\\Crm\\Models\\CommsChannel';
    private const TEAM_CLASS = '\\Platform\\Core\\Models\\Team';

    /** Team des Events und – falls ein anderes – dessen Hauptteam. */
    public static function teamIds(?int $teamId): array
    {
        if (!$teamId) {
            return [];
        }

        $ids = [$teamId];
        try {
            $class = self::TEAM_CLASS;
            $team = class_exists($class) ? $class::find($teamId) : null;
            if ($team && method_exists($team, 'getRootTeam') && ($root = $team->getRootTeam()) && (int) $root->id !== $teamId) {
                $ids[] = (int) $root->id;
            }
        } catch (\Throwable $e) {
            // Team-Hierarchie nicht ermittelbar -> nur das eigene Team
        }

        return $ids;
    }

    /** Aktive E-Mail-Kanaele, eigenes Team zuerst. */
    public static function alle(?int $teamId): Collection
    {
        $class = self::CHANNEL_CLASS;
        $ids = self::teamIds($teamId);
        if (!$ids || !class_exists($class)) {
            return collect();
        }

        try {
            return $class::query()
                ->whereIn('team_id', $ids)
                ->where('type', 'email')
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->sortBy(fn ($c) => array_search((int) $c->team_id, $ids, true))
                ->values();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Der Kanal fuer den Versand: der in den Einstellungen gewaehlte, sonst der
     * erste aktive. Ist der gewaehlte nicht (mehr) aktiv, gibt es keinen –
     * es wird nicht still ueber einen anderen Absender verschickt.
     */
    public static function finden(?int $teamId, ?int $channelId = null)
    {
        $alle = self::alle($teamId);

        return $channelId ? $alle->firstWhere('id', $channelId) : $alle->first();
    }
}
