<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Entfernt die Artikel-Paket-Tabellen. Die „Artikel-Pakete"-Funktion wird aus
 * dem Events-Modul ausgebaut — Artikel/Zusammenstellungen sind Domaene des
 * Commerce-Moduls. Analog zum frueheren Drop der articles/groups-Tabellen.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Erst die Items (FK/Abhaengigkeit), dann die Pakete.
        Schema::dropIfExists('events_article_package_items');
        Schema::dropIfExists('events_article_packages');
    }

    public function down(): void
    {
        // Bewusst nicht wiederherstellbar — die Funktion ist ausgebaut.
        // Bei Bedarf ueber die urspruengliche create-Migration reaktivieren.
    }
};
