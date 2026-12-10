<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Was beim Rechnungsschreiben ueblich ist: Rabatt je Position und auf den
     * Beleg, Skonto, Einleitungstext. Alles wird beim Uebergeben an easybill
     * mitgegeben (siehe EasybillBridge).
     */
    public function up(): void
    {
        Schema::table('events_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('events_invoice_items', 'discount')) {
                $table->decimal('discount', 12, 2)->default(0)->after('unit_price');
                $table->string('discount_type', 10)->default('percent')->after('discount'); // percent|amount
            }
        });

        Schema::table('events_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('events_invoices', 'discount')) {
                $table->decimal('discount', 12, 2)->default(0)->after('brutto');
                $table->string('discount_type', 10)->default('percent')->after('discount'); // percent|amount
                $table->decimal('cash_allowance', 5, 2)->nullable()->after('discount_type'); // Skonto in %
                $table->unsignedSmallInteger('cash_allowance_days')->nullable()->after('cash_allowance');
                $table->text('text_prefix')->nullable()->after('notes'); // Einleitungstext; notes = Schlusstext
            }
        });
    }

    public function down(): void
    {
        Schema::table('events_invoice_items', function (Blueprint $table) {
            $table->dropColumn(['discount', 'discount_type']);
        });
        Schema::table('events_invoices', function (Blueprint $table) {
            $table->dropColumn(['discount', 'discount_type', 'cash_allowance', 'cash_allowance_days', 'text_prefix']);
        });
    }
};
