<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Status PTKP dipakai untuk menentukan kategori TER & PTKP pada perhitungan PPh 21
        Schema::table('employees', function (Blueprint $table) {
            $table->string('ptkp_status', 10)->default('TK/0')->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('ptkp_status');
        });
    }
};
