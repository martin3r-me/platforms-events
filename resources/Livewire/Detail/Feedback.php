<?php

namespace Platform\Events\Livewire\Detail;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Events\Models\Event;
use Platform\Events\Services\ActivityLogger;
use Platform\Events\Services\FormsBridge;

/**
 * Feedback-Tab: Feedback laeuft ueber das Formulare-Modul (siehe FormsBridge).
 * Hier werden Erhebungen zum Event gestartet und deren Kennzahlen angezeigt.
 */
class Feedback extends Component
{
    public int $eventId;

    public bool $showNew = false;
    public string $newName = '';
    public ?int $newTemplateId = null;

    public function mount(int $eventId): void
    {
        $this->eventId = $eventId;
    }

    protected function event(): Event
    {
        $event = Event::findOrFail($this->eventId);
        $team = Auth::user()->currentTeam;
        if ($event->team_id !== $team?->id) abort(403);
        return $event;
    }

    public function toggleNew(): void
    {
        $this->showNew = !$this->showNew;
        $this->resetErrorBag();
        $this->newTemplateId = null;
        $this->newName = $this->showNew ? 'Feedback ' . $this->event()->name : '';
    }

    public function start(): void
    {
        $forms = app(FormsBridge::class);
        $event = $this->event();
        $name = trim($this->newName);
        if ($name === '') {
            $this->addError('newName', 'Bitte eine Bezeichnung eintragen.');
            return;
        }
        if (!$this->newTemplateId) {
            $this->addError('newTemplateId', 'Bitte ein Formular auswählen.');
            return;
        }

        if (!$forms->start($event, (int) $this->newTemplateId, $name, Auth::id())) {
            $this->addError('newTemplateId', 'Das Formular wurde nicht gefunden.');
            return;
        }

        ActivityLogger::log($event, 'feedback', "Feedback-Erhebung '{$name}' gestartet");
        $this->showNew = false;
        $this->newName = '';
        $this->newTemplateId = null;
    }

    public function toggleStatus(int $intakeId): void
    {
        $forms = app(FormsBridge::class);
        $event = $this->event();
        $result = $forms->toggle($event, $intakeId);
        if ($result) {
            [$name, $status] = $result;
            $state = $status === 'published' ? 'geöffnet' : 'geschlossen';
            ActivityLogger::log($event, 'feedback', "Feedback-Erhebung '{$name}' {$state}");
        }
    }

    public function render()
    {
        $forms = app(FormsBridge::class);
        $event = $this->event();

        return view('events::livewire.detail.feedback', [
            'event'     => $event,
            'available' => $forms->available(),
            'templates' => $forms->templates((int) $event->team_id),
            'intakes'   => $forms->forEvent($event),
        ]);
    }
}
