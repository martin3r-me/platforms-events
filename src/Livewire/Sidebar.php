<?php

namespace Platform\Events\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Platform\Events\Models\Event;

/**
 * Modul-Leiste (haengt in der Platform-Hauptsidebar).
 *
 * Die Plakette an "Veranstaltungen" zeigt, was noch kommt - laufende und
 * zukuenftige Termine. Dieselbe Stelle, dieselbe Form wie in PausePlus und
 * im Webshop: Wer zwischen den Modulen wechselt, soll nicht neu suchen
 * muessen, wo die Zahl steht.
 */
class Sidebar extends Component
{
    protected function teamId(): ?int
    {
        return Auth::user()?->current_team_id;
    }

    #[Computed]
    public function kommendeCount(): int
    {
        if (! $this->teamId()) {
            return 0;
        }

        $heute = now()->toDateString();

        return Event::where('team_id', $this->teamId())
            ->where(function ($q) use ($heute) {
                $q->where('end_date', '>=', $heute)->orWhereNull('end_date');
            })
            ->count();
    }

    /** Gekappte Zahl - dreistellig sprengt die schmale Leiste. */
    public function badge(int $zahl): string
    {
        return $zahl > 99 ? '99+' : (string) $zahl;
    }

    public function render()
    {
        return view('events::livewire.sidebar');
    }
}
