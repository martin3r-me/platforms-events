<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rechnungen werden ueber easybill gestellt (siehe docs-intern/PLAN-rechnungen-easybill.md).
     * Der lokale Beleg haelt nur noch den Verweis auf den Beleg drueben und dessen Stand.
     * Die Belegnummer entsteht erst beim Abschliessen in easybill - deshalb nullable.
     */
    public function up(): void
    {
        Schema::table('events_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('events_invoices', 'easybill_document_id')) {
                $table->unsignedBigInteger('easybill_document_id')->nullable()->after('related_invoice_id')->index();
                $table->unsignedBigInteger('easybill_customer_id')->nullable()->after('easybill_document_id');
                $table->unsignedBigInteger('easybill_connection_id')->nullable()->after('easybill_customer_id');
                $table->string('easybill_state', 20)->nullable()->after('easybill_connection_id'); // draft|done|cancelled
                $table->timestamp('easybill_synced_at')->nullable()->after('easybill_state');
            }
        });

        Schema::table('events_invoices', function (Blueprint $table) {
            $table->string('invoice_number', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('events_invoices', function (Blueprint $table) {
            $table->dropIndex(['easybill_document_id']);
            $table->dropColumn([
                'easybill_document_id', 'easybill_customer_id', 'easybill_connection_id',
                'easybill_state', 'easybill_synced_at',
            ]);
        });
        // invoice_number bleibt nullable: Entwuerfe ohne Nummer liessen sich sonst nicht zuruecksetzen.
    }
};
