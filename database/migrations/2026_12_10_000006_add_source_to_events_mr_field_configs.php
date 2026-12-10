<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Projektstatus-Felder (frueher "Management Report") koennen ihren Status
     * automatisch aus dem Event ableiten. source = Quelle, z. B.
     * "bestellung:Personal", "rechnung:schlussrechnung", "angebot". Leer = von Hand.
     */
    public function up(): void
    {
        Schema::table('events_mr_field_configs', function (Blueprint $table) {
            if (!Schema::hasColumn('events_mr_field_configs', 'source')) {
                $table->string('source', 80)->nullable()->after('options');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events_mr_field_configs', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
