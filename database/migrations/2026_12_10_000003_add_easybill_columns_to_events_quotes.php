<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Angebote bleiben im Events-Modul (Darstellung, Versand an den Kunden).
     * Fuer die Buchhaltung wird eine Angebots-Version zusaetzlich als Beleg
     * in easybill angelegt - als Grundlage fuer die Rechnung dort.
     */
    public function up(): void
    {
        Schema::table('events_quotes', function (Blueprint $table) {
            if (!Schema::hasColumn('events_quotes', 'easybill_document_id')) {
                $table->unsignedBigInteger('easybill_document_id')->nullable()->index();
                $table->unsignedBigInteger('easybill_customer_id')->nullable();
                $table->unsignedBigInteger('easybill_connection_id')->nullable();
                $table->string('easybill_state', 20)->nullable(); // draft|done|cancelled
                $table->string('easybill_number', 50)->nullable(); // Angebotsnummer in easybill
                $table->timestamp('easybill_synced_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('events_quotes', function (Blueprint $table) {
            $table->dropIndex(['easybill_document_id']);
            $table->dropColumn([
                'easybill_document_id', 'easybill_customer_id', 'easybill_connection_id',
                'easybill_state', 'easybill_number', 'easybill_synced_at',
            ]);
        });
    }
};
