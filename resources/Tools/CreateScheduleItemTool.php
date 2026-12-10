<?php

namespace Platform\Events\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Events\Models\Booking;
use Platform\Events\Models\EventDay;
use Platform\Events\Models\ScheduleItem;
use Platform\Events\Tools\Concerns\NormalizesTimeFields;
use Platform\Events\Tools\Concerns\ResolvesEvent;

class CreateScheduleItemTool implements ToolContract, ToolMetadataContract
{
    use ResolvesEvent;
    use NormalizesTimeFields;

    public function getName(): string
    {
        return 'events.schedule-items.POST';
    }

    public function getDescription(): string
    {
        return 'POST /events/{event}/schedule - Legt einen Ablaufplan-Eintrag an. '
            . 'Pflicht: event-Selector + beschreibung (z.B. "Empfang", "Vortrag"; siehe Settings → Ablaufplan-Beschreibungen). '
            . 'Felder: '
            . 'datum (YYYY-MM-DD; sonst freitext), '
            . 'von (HH:MM, Beginn), bis (HH:MM, Ende), '
            . 'raum (string, freitext), '
            . 'bemerkung (Freitext-Notiz). '
            . 'Convenience: event_day_id|day_id (FK events_event_days.id) – wenn gesetzt, wird datum aus dem Tag uebernommen, '
            . 'falls datum nicht explizit mitgegeben wurde. ScheduleItems haben keinen FK auf den Tag; die '
            . 'Verknuepfung erfolgt logisch ueber identische datum-Werte. '
            . 'WICHTIG: linked (boolean, default false) ist KEIN Tag-Link, sondern eine manuelle '
            . 'Block-Verbindung mit dem direkt darueber liegenden Eintrag (UI-Feature fuer optisch zusammengehoerige '
            . 'Bloecke). Tag-Zuordnung steht im Response als matched_event_day_id (logischer Match per datum) und '
            . 'is_day_linked (true wenn matched_event_day_id != null).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => array_merge($this->eventSelectorSchema(), [
                'beschreibung'  => ['type' => 'string'],
                'datum'         => ['type' => 'string',  'description' => 'YYYY-MM-DD oder Freitext.'],
                'start_time'           => ['type' => 'string'],
                'end_time'           => ['type' => 'string'],
                'raum'          => ['type' => 'string'],
                'bemerkung'     => ['type' => 'string'],
                'linked'        => ['type' => 'boolean', 'description' => 'Manuelle Block-Verbindung zum vorherigen Eintrag (KEIN Tag-Link).'],
                'event_day_id'  => ['type' => 'integer', 'description' => 'Convenience: zieht datum aus events_event_days.id, wenn datum nicht gesetzt.'],
                'day_id'        => ['type' => 'integer', 'description' => 'Alias fuer event_day_id.'],
            ]),
            'required' => ['beschreibung'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            $event = $this->resolveEvent($arguments, $context);
            if ($event instanceof ToolResult) {
                return $event;
            }
            if (empty($arguments['beschreibung'])) {
                return ToolResult::error('VALIDATION_ERROR', 'beschreibung ist erforderlich.');
            }

            // Aliases zwischen Tag/Buchung/Englisch normalisieren.
            $aliasesApplied = $this->normalizeTimeFields($arguments, ['start' => 'start_time', 'end' => 'end_time']);

            // Convenience: event_day_id|day_id → datum aus Tag uebernehmen, wenn datum leer.
            $dayIdInput = $arguments['event_day_id'] ?? ($arguments['day_id'] ?? null);
            if ($dayIdInput && empty($arguments['datum'])) {
                $linkedDay = EventDay::where('event_id', $event->id)->find((int) $dayIdInput);
                if ($linkedDay && $linkedDay->datum) {
                    $arguments['datum'] = $linkedDay->datum->format('Y-m-d');
                    $aliasesApplied[] = 'event_day_id→datum';
                }
            }

            $known = array_merge(
                [
                    'event_id', 'event_uuid', 'event_number',
                    'beschreibung', 'datum', 'raum', 'bemerkung', 'linked',
                    'event_day_id', 'day_id',
                ],
                // Zeit-Aliase (von/bis/uhrzeit/beginn/ende/start/end/...)
                $this->timeFieldAliases(),
            );
            $ignored = array_values(array_diff(array_keys($arguments), $known));

            $maxSort = (int) ScheduleItem::where('event_id', $event->id)->max('sort_order');

            // Auto-Default fuer raum: wenn der Tag genau EINE Buchung mit Raum hat,
            // diesen als Default uebernehmen – analog zu day_defaults bei Bookings.
            // Greift nur, wenn raum im POST nicht explizit gesetzt ist.
            $raumValue = $arguments['raum'] ?? null;
            $raumSource = ($raumValue === null || $raumValue === '') ? 'none' : 'request';
            if (($raumValue === null || $raumValue === '') && !empty($arguments['datum'])) {
                $bookingsForDay = Booking::where('event_id', $event->id)
                    ->where('datum', $arguments['datum'])
                    ->with('location')
                    ->get();
                $candidates = $bookingsForDay->map(function ($b) {
                    if (!empty($b->raum)) return $b->raum;
                    if ($b->location?->kuerzel) return $b->location->kuerzel;
                    if ($b->location?->name) return $b->location->name;
                    return null;
                })->filter()->unique()->values();
                if ($candidates->count() === 1) {
                    $raumValue = $candidates->first();
                    $raumSource = 'day_booking_default';
                    $aliasesApplied[] = 'booking.raum→raum';
                }
            }

            $item = ScheduleItem::create([
                'event_id'     => $event->id,
                'team_id'      => $event->team_id,
                'user_id'      => $context->user->id,
                'datum'        => $arguments['datum'] ?? null,
                'start_time'          => $arguments['start_time'] ?? null,
                'end_time'          => $arguments['end_time'] ?? null,
                'beschreibung' => $arguments['beschreibung'],
                'raum'         => $raumValue,
                'bemerkung'    => $arguments['bemerkung'] ?? null,
                'linked'       => (bool) ($arguments['linked'] ?? false),
                'sort_order'   => $maxSort + 1,
            ]);

            // Tag-Match (logisch, kein FK): finde EventDay mit gleichem datum.
            $matchedDayId = null;
            if ($item->datum) {
                $datumStr = is_string($item->datum) ? $item->datum : $item->datum->format('Y-m-d');
                $matchedDayId = EventDay::where('event_id', $event->id)
                    ->whereDate('datum', $datumStr)
                    ->value('id');
            }

            return ToolResult::success([
                'id'                    => $item->id,
                'uuid'                  => $item->uuid,
                'event_id'              => $event->id,
                'datum'                 => $item->datum,
                'start_time'                   => $item->start_time,
                'end_time'                   => $item->end_time,
                'beschreibung'          => $item->beschreibung,
                'raum'                  => $item->raum,
                'bemerkung'             => $item->bemerkung,
                // linked = manuelles UI-Block-Flag (mit dem Eintrag DARUEBER verbunden).
                // Hat NICHTS mit Tag-Zuordnung zu tun – dafuer is_day_linked / matched_event_day_id.
                'linked'                => (bool) $item->linked,
                'sort_order'            => $item->sort_order,
                'matched_event_day_id'  => $matchedDayId,
                'is_day_linked'         => $matchedDayId !== null,
                'raum_source'           => $raumSource,
                'aliases_applied'       => $aliasesApplied,
                'ignored_fields'        => $ignored,
                '_field_hints'          => [
                    'linked'               => 'UI-Block-Flag: optisch verbunden mit dem Eintrag DARUEBER (zwei Halb-Bloecke werden als ein Block dargestellt). NICHT die Tag-Zuordnung.',
                    'is_day_linked'        => 'Abgeleitet: true wenn datum mit einem EventDay matcht. Nutze stattdessen matched_event_day_id, um den konkreten Tag zu identifizieren.',
                    'matched_event_day_id' => 'EventDay-ID, dessen datum mit dem ScheduleItem-datum uebereinstimmt (logisch, kein FK).',
                    'raum'                 => 'Freitext-Raumkuerzel. Sollte einem in den Buchungen des Events vorhandenen Raum entsprechen, sonst nicht im UI-Dropdown auswaehlbar.',
                    'raum_source'          => '"request" (vom Aufrufer), "day_booking_default" (autom. uebernommen aus der einzigen Buchung des Tages) oder "none".',
                ],
                'message'               => "Ablauf-Eintrag zu Event #{$event->event_number} hinzugefügt.",
            ]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Anlegen: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category'      => 'action',
            'tags'          => ['events', 'schedule', 'create'],
            'read_only'     => false,
            'requires_auth' => true,
            'requires_team' => false,
            'risk_level'    => 'write',
            'idempotent'    => false,
            'side_effects'  => ['creates'],
        ];
    }
}
