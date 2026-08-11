<?php

namespace Platform\Events\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Events\Models\EventDay;
use Platform\Events\Services\SettingsService;
use Platform\Events\Tools\Concerns\NormalizesTimeFields;

class UpdateEventDayTool implements ToolContract, ToolMetadataContract
{
    use NormalizesTimeFields;

    protected const FIELDS = [
        'label', 'day_type', 'datum', 'day_of_week', 'start_time', 'end_time',
        'pers_von', 'pers_bis', 'day_status', 'color',
    ];

    public function getName(): string
    {
        return 'events.days.PATCH';
    }

    public function getDescription(): string
    {
        return 'PATCH /events/days/{id} - Aktualisiert einen Event-Tag. Identifikation: day_id ODER uuid. '
            . 'Felder (alle optional): '
            . 'label (string, z.B. "Tag 1"), '
            . 'day_type (STRICT gegen Settings → Tages-Typen; Tippfehler werden abgelehnt; Liste in '
            . 'empty_recommended_field_options.day_type.values), '
            . 'datum (YYYY-MM-DD), day_of_week (So..Sa, sonst aus datum), '
            . 'von (HH:MM, Beginn), bis (HH:MM, Ende), '
            . 'pers_von (Personenzahl ab), pers_bis (Personenzahl bis), '
            . 'day_status ("Option" | "Definitiv" | "Vertrag" ...), '
            . 'color (#RRGGBB), sort_order (int).';
    }

    public function getSchema(): array
    {
        $props = [
            'day_id'     => ['type' => 'integer'],
            'uuid'       => ['type' => 'string'],
            'sort_order' => ['type' => 'integer'],
        ];
        foreach (self::FIELDS as $f) {
            $props[$f] = ['type' => 'string'];
        }
        return ['type' => 'object', 'properties' => $props];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            if (!$context->user) {
                return ToolResult::error('AUTH_ERROR', 'Kein User im Kontext gefunden.');
            }

            $query = EventDay::query();
            if (!empty($arguments['day_id'])) {
                $query->where('id', (int) $arguments['day_id']);
            } elseif (!empty($arguments['uuid'])) {
                $query->where('uuid', $arguments['uuid']);
            } else {
                return ToolResult::error('VALIDATION_ERROR', 'day_id oder uuid ist erforderlich.');
            }

            $day = $query->first();
            if (!$day) {
                return ToolResult::error('DAY_NOT_FOUND', 'Der Event-Tag wurde nicht gefunden.');
            }

            $hasAccess = $context->user->teams()->where('teams.id', $day->team_id)->exists();
            if (!$hasAccess) {
                return ToolResult::error('ACCESS_DENIED', 'Du hast keinen Zugriff auf diesen Tag.');
            }

            // day_type STRIKT gegen Settings → Tages-Typen.
            $allowedDayTypes = SettingsService::dayTypes($day->team_id);
            if (array_key_exists('day_type', $arguments) && $arguments['day_type'] !== null && $arguments['day_type'] !== '') {
                if (!in_array($arguments['day_type'], $allowedDayTypes, true)) {
                    return ToolResult::error(
                        'VALIDATION_ERROR',
                        'day_type "' . $arguments['day_type'] . '" ist nicht erlaubt. Erlaubt: '
                        . implode(' | ', array_map(fn ($v) => '"' . $v . '"', $allowedDayTypes))
                        . '. Erweiterbar in Einstellungen → Tages-Typen.'
                    );
                }
            }

            // Aliases zwischen Tag/Buchung/Englisch normalisieren.
            $aliasesApplied = $this->normalizeTimeFields($arguments, ['start' => 'start_time', 'end' => 'end_time']);
            // pers/pax/persons → pers_von+pers_bis (gleicher Wert)
            foreach (['pers', 'pax', 'persons'] as $alias) {
                if (!empty($arguments[$alias])) {
                    if (!array_key_exists('pers_von', $arguments) || $arguments['pers_von'] === null || $arguments['pers_von'] === '') {
                        $arguments['pers_von'] = $arguments[$alias];
                        $aliasesApplied[] = "{$alias}→pers_von";
                    }
                    if (!array_key_exists('pers_bis', $arguments) || $arguments['pers_bis'] === null || $arguments['pers_bis'] === '') {
                        $arguments['pers_bis'] = $arguments[$alias];
                        $aliasesApplied[] = "{$alias}→pers_bis";
                    }
                    break;
                }
            }

            $update = [];
            foreach (self::FIELDS as $f) {
                if (array_key_exists($f, $arguments)) {
                    $update[$f] = $arguments[$f];
                }
            }
            if (array_key_exists('sort_order', $arguments)) {
                $update['sort_order'] = (int) $arguments['sort_order'];
            }

            if (empty($update)) {
                return ToolResult::error('VALIDATION_ERROR', 'Keine Felder zum Aktualisieren übergeben.');
            }

            $known = array_merge(['day_id', 'uuid', 'sort_order'], self::FIELDS, $this->timeFieldAliases());
            $ignored = array_values(array_diff(array_keys($arguments), $known));

            $day->update($update);

            return ToolResult::success([
                'id'             => $day->id,
                'uuid'           => $day->uuid,
                'event_id'       => $day->event_id,
                'label'          => $day->label,
                'day_type'       => $day->day_type,
                'datum'          => $day->datum?->toDateString(),
                'day_of_week'    => $day->day_of_week,
                'start_time'            => $day->start_time,
                'end_time'            => $day->end_time,
                'pers_von'       => $day->pers_von,
                'pers_bis'       => $day->pers_bis,
                'day_status'     => $day->day_status,
                'color'          => $day->color,
                'sort_order'     => $day->sort_order,
                'aliases_applied'=> $aliasesApplied,
                'ignored_fields' => $ignored,
                'empty_recommended_field_options' => [
                    'day_type' => [
                        'values' => $allowedDayTypes,
                        'strict' => true,
                        'note'   => 'Strict gegen Settings. Erweiterbar in Einstellungen → Tages-Typen. Tippfehler werden abgelehnt.',
                    ],
                ],
                '_field_hints' => [
                    'day_type' => 'Wird beim Apply von Location-Pricings als day_type_label gematcht (Pricing → Tag). Konsistente Werte sind hier wichtig fuer Auto-Suggest.',
                ],
                'message'        => "Tag '{$day->label}' aktualisiert.",
            ]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Aktualisieren des Tages: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category'      => 'action',
            'tags'          => ['events', 'day', 'update'],
            'read_only'     => false,
            'requires_auth' => true,
            'requires_team' => false,
            'risk_level'    => 'write',
            'idempotent'    => true,
            'side_effects'  => ['updates'],
        ];
    }
}
