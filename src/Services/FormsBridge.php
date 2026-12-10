<?php

namespace Platform\Events\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Platform\Events\Models\Event;

/**
 * Bruecke zum optionalen Modul Formulare (platform-hatch).
 *
 * Feedback zu einem Event ist eine Erhebung im Formulare-Modul, die ueber
 * hatch_project_intakes.event_id am Event haengt. Formular, oeffentlicher Link,
 * Antworten und Auswertung liegen komplett dort – das Events-Modul startet
 * Erhebungen nur und zeigt deren Kennzahlen an.
 *
 * Gegenstueck zu Platform\Hatch\Support\EventBridge. Strikt per class_exists
 * gegatet: ohne Formulare-Modul liefert available() false und alles andere
 * leere Ergebnisse.
 */
class FormsBridge
{
    private const INTAKE_CLASS = '\\Platform\\Hatch\\Models\\HatchProjectIntake';
    private const TEMPLATE_CLASS = '\\Platform\\Hatch\\Models\\HatchProjectTemplate';
    private const SESSION_CLASS = '\\Platform\\Hatch\\Models\\HatchIntakeSession';
    private const ANALYTICS_CLASS = '\\Platform\\Hatch\\Support\\IntakeAnalytics';

    private ?bool $available = null;

    public function available(): bool
    {
        return $this->available ??= class_exists(self::INTAKE_CLASS)
            && class_exists(self::ANALYTICS_CLASS)
            && Schema::hasTable('hatch_project_intakes')
            && Schema::hasColumn('hatch_project_intakes', 'event_id');
    }

    /** Aktive Formular-Vorlagen des Teams: [id => name]. */
    public function templates(int $teamId): array
    {
        if (!$this->available()) {
            return [];
        }

        $class = self::TEMPLATE_CLASS;

        return $class::query()
            ->where('team_id', $teamId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /** Anzahl Teilnahmen (mit mindestens einer Antwort) ueber alle Erhebungen des Events. */
    public function responseCount(Event $event): int
    {
        if (!$this->available()) {
            return 0;
        }

        $intakeIds = $this->query($event)->pluck('id');
        if ($intakeIds->isEmpty()) {
            return 0;
        }

        $class = self::SESSION_CLASS;

        return $class::query()->whereIn('project_intake_id', $intakeIds)->withAnswers()->count();
    }

    /**
     * Erhebungen des Events mit Kennzahlen, neueste zuerst.
     *
     * @return Collection<int, array{id:int, name:string, template:?string, status:string, status_label:string,
     *     public_url:?string, url:?string, total:int, completed:int, completion_rate:int, last_at:mixed,
     *     ratings: array<int, array{label:string, avg:float, max:?int, nps:?int}>}>
     */
    public function forEvent(Event $event): Collection
    {
        if (!$this->available()) {
            return collect();
        }

        $analytics = app(self::ANALYTICS_CLASS);
        $statuses = constant(self::INTAKE_CLASS . '::STATUSES');

        return $this->query($event)
            ->with('projectTemplate')
            ->orderByDesc('id')
            ->get()
            ->map(function ($intake) use ($analytics, $statuses) {
                $intake->closeIfDue();
                $result = $analytics->build($intake);

                return [
                    'id'              => (int) $intake->id,
                    'name'            => (string) $intake->name,
                    'template'        => $intake->projectTemplate?->name,
                    'status'          => (string) $intake->status,
                    'status_label'    => $statuses[$intake->status] ?? (string) $intake->status,
                    'public_url'      => $intake->getPublicUrl(),
                    'url'             => Route::has('hatch.project-intakes.show')
                        ? route('hatch.project-intakes.show', ['projectIntake' => $intake])
                        : null,
                    'total'           => (int) $result['total'],
                    'completed'       => (int) $result['completed'],
                    'completion_rate' => (int) $result['completion_rate'],
                    'last_at'         => $result['last_at'],
                    'ratings'         => $this->ratings($result['groups']),
                ];
            });
    }

    /**
     * Kundenzufriedenheit aus dem Feedback: je Erhebung mit Teilnahmen die
     * erste Bewertungsfrage (das ist die Kennzahl, die auch das
     * Formulare-Modul oben anzeigt, z. B. „Gesamtbewertung").
     *
     * @return array{teilnahmen: int, werte: array<int, array{erhebung: string, label: string, avg: float, max: ?int, nps: ?int, teilnahmen: int}>}
     */
    public function zufriedenheit(Event $event): array
    {
        $werte = [];
        $teilnahmen = 0;
        foreach ($this->forEvent($event) as $intake) {
            $teilnahmen += $intake['total'];
            if ($intake['total'] > 0 && !empty($intake['ratings'])) {
                $werte[] = ['erhebung' => $intake['name'], 'teilnahmen' => $intake['total']] + $intake['ratings'][0];
            }
        }

        return ['teilnahmen' => $teilnahmen, 'werte' => $werte];
    }

    /**
     * Legt eine Erhebung zum Event an, erzeugt den oeffentlichen Link und
     * veroeffentlicht sie. Liefert die ID oder null (Modul fehlt / Vorlage
     * gehoert nicht zum Team).
     */
    public function start(Event $event, int $templateId, string $name, ?int $userId): ?int
    {
        if (!$this->available() || !array_key_exists($templateId, $this->templates((int) $event->team_id))) {
            return null;
        }

        $class = self::INTAKE_CLASS;
        $intake = $class::create([
            'project_template_id' => $templateId,
            'name'                => $name,
            'event_id'            => $event->id,
            'event_reference'     => $event->event_number,
            'status'              => 'draft',
            'is_active'           => false,
            'team_id'             => $event->team_id,
            'created_by_user_id'  => $userId,
            'owned_by_user_id'    => $userId,
        ]);
        $intake->generatePublicToken();
        $intake->publish();

        return (int) $intake->id;
    }

    /** Schliesst bzw. oeffnet eine Erhebung des Events. Liefert [name, neuer Status] oder null. */
    public function toggle(Event $event, int $intakeId): ?array
    {
        if (!$this->available()) {
            return null;
        }

        $intake = $this->query($event)->find($intakeId);
        if (!$intake) {
            return null;
        }

        if ($intake->isPublished()) {
            $intake->close();
        } else {
            if (!$intake->public_token) {
                $intake->generatePublicToken();
            }
            $intake->publish();
        }

        return [(string) $intake->name, (string) $intake->status];
    }

    private function query(Event $event)
    {
        $class = self::INTAKE_CLASS;

        return $class::query()->where('team_id', $event->team_id)->where('event_id', $event->id);
    }

    /** Bewertungsfragen (Sterne, Skala, NPS, Matrix-Aspekte) als flache Kennzahlenliste. */
    private function ratings(array $groups): array
    {
        $out = [];
        foreach ($groups as $group) {
            foreach ($group['fields'] as $field) {
                $s = $field['stats'];
                $label = $field['label'] ?: $group['title'];
                $kind = $s['kind'] ?? null;

                if ($kind === 'numeric' && in_array($s['type'], ['rating', 'scale', 'nps'], true) && $s['avg'] !== null) {
                    $out[] = ['label' => $label, 'avg' => (float) $s['avg'], 'max' => $s['scale_max'], 'nps' => $s['nps'] ?? null];
                } elseif ($kind === 'matrix') {
                    foreach ($s['items'] as $item) {
                        if ($item['avg'] !== null) {
                            $out[] = ['label' => (string) $item['label'], 'avg' => (float) $item['avg'], 'max' => $s['scale_max'], 'nps' => null];
                        }
                    }
                }
            }
        }

        return $out;
    }
}
