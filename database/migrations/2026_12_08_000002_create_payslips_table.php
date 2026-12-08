<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('slip_number')->unique();
            $table->string('verification_token', 64)->unique();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->date('pay_date')->nullable();

            // Snapshot data karyawan saat slip diterbitkan
            $table->string('employee_name');
            $table->string('employee_code', 30);
            $table->string('position')->nullable();

            // Kehadiran
            $table->unsignedTinyInteger('working_days')->default(0);
            $table->unsignedTinyInteger('present_days')->default(0);
            $table->decimal('overtime_hours', 6, 2)->default(0);

            // Pendapatan
            $table->unsignedBigInteger('gaji_pokok')->default(0);
            $table->unsignedBigInteger('tunjangan_jabatan')->default(0);
            $table->unsignedBigInteger('tunjangan_transportasi')->default(0);
            $table->unsignedBigInteger('tunjangan_tempat_tinggal')->default(0);
            $table->unsignedBigInteger('tunjangan_makan')->default(0);
            $table->unsignedBigInteger('tunjangan_komunikasi')->default(0);
            $table->unsignedBigInteger('lembur')->default(0);
            $table->unsignedBigInteger('bonus_pencapaian')->default(0);
            $table->unsignedBigInteger('pendapatan_lain')->default(0);
            $table->string('pendapatan_lain_keterangan')->nullable();

            // Potongan
            $table->unsignedBigInteger('bpjs_kesehatan')->default(0);
            $table->unsignedBigInteger('bpjs_jht')->default(0);
            $table->unsignedBigInteger('bpjs_jp')->default(0);
            $table->unsignedBigInteger('pph21')->default(0);
            $table->unsignedBigInteger('potongan_absensi')->default(0);
            $table->unsignedBigInteger('kasbon')->default(0);
            $table->unsignedBigInteger('potongan_lain')->default(0);
            $table->string('potongan_lain_keterangan')->nullable();

            // Total (dihitung otomatis oleh model)
            $table->unsignedBigInteger('total_earnings')->default(0);
            $table->unsignedBigInteger('total_deductions')->default(0);
            $table->bigInteger('net_pay')->default(0);

            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft'); // draft | published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'period_year', 'period_month']);
            $table->index(['period_year', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
    }
};
