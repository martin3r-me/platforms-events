<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('events_order_items', 'empfaenger_email')) {
            return;
        }

        Schema::table('events_order_items', function (Blueprint $table) {
            // Freitext-E-Mail des Bestellschein-Empfaengers (Override/Fallback,
            // wenn kein CRM-Kontakt mit Mail verknuepft ist).
            $table->string('empfaenger_email')->nullable()->after('empfaenger_tel');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('events_order_items', 'empfaenger_email')) {
            return;
        }

        Schema::table('events_order_items', function (Blueprint $table) {
            $table->dropColumn('empfaenger_email');
        });
    }
};
