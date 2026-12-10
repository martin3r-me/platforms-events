<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ein Entwurf bleibt nach der Uebergabe an easybill aenderbar. Dieser
     * Zeitstempel merkt, dass es lokale Aenderungen gibt, die noch nicht in
     * easybill stehen (gesetzt beim Aendern, geleert beim Aktualisieren).
     */
    public function up(): void
    {
        Schema::table('events_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('events_invoices', 'easybill_dirty_at')) {
                $table->timestamp('easybill_dirty_at')->nullable()->after('easybill_synced_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events_invoices', function (Blueprint $table) {
            $table->dropColumn('easybill_dirty_at');
        });
    }
};
