<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Input bulanan Owner (dikosongkan lagi setelah slip terbit)
        Schema::table('payroll_components', function (Blueprint $table) {
            $table->text('catatan_slip')->nullable();
        });

        // Catatan yang tersimpan permanen di slip
        Schema::table('payslips', function (Blueprint $table) {
            $table->text('catatan_owner')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_components', function (Blueprint $table) {
            $table->dropColumn('catatan_slip');
        });

        Schema::table('payslips', function (Blueprint $table) {
            $table->dropColumn('catatan_owner');
        });
    }
};