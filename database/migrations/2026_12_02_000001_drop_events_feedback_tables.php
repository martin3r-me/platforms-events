<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Feedback laeuft ueber das Modul Formulare (platform-hatch): Erhebungen
     * haengen ueber hatch_project_intakes.event_id am Event. Die eigenen
     * Feedback-Tabellen des Events-Moduls entfallen.
     */
    public function up(): void
    {
        Schema::dropIfExists('events_feedback_entries');
        Schema::dropIfExists('events_feedback_links');
    }

    public function down(): void
    {
        // Kein Rueckweg: die Tabellen werden nicht mehr verwendet.
    }
};
