<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_components', function (Blueprint $table) {
            // NULL = ikut tarif di menu Pengaturan
            $table->decimal('meal_rate_custom', 12, 2)->nullable();
            $table->decimal('transport_rate_custom', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_components', function (Blueprint $table) {
            $table->dropColumn(['meal_rate_custom', 'transport_rate_custom']);
        });
    }
};