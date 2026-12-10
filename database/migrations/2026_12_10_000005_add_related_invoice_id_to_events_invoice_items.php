<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Abzugsposition auf der Schlussrechnung: verweist auf die Teilrechnung,
     * die sie abzieht. So lassen sich die Abzuege neu aufbauen, ohne von Hand
     * eingetragene Positionen anzufassen.
     */
    public function up(): void
    {
        Schema::table('events_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('events_invoice_items', 'related_invoice_id')) {
                $table->unsignedBigInteger('related_invoice_id')->nullable()->after('article_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('events_invoice_items', function (Blueprint $table) {
            $table->dropIndex(['related_invoice_id']);
            $table->dropColumn('related_invoice_id');
        });
    }
};
