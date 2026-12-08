<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->string('name');
            $table->string('position');                    // jabatan
            $table->string('phone', 30)->nullable();
            $table->string('bank_name', 50)->nullable();
            $table->string('bank_account_number', 50)->nullable();

            // Nilai bawaan komponen tetap — otomatis terisi saat membuat slip
            $table->unsignedBigInteger('gaji_pokok')->default(0);
            $table->unsignedBigInteger('tunjangan_jabatan')->default(0);
            $table->unsignedBigInteger('tunjangan_transportasi')->default(0);
            $table->unsignedBigInteger('tunjangan_tempat_tinggal')->default(0);
            $table->unsignedBigInteger('tunjangan_makan')->default(0);
            $table->unsignedBigInteger('tunjangan_komunikasi')->default(0);
            $table->boolean('ikut_bpjs')->default(true);

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
