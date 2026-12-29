<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Peserta PKL (praktek kerja lapangan) beserta data sertifikatnya
        Schema::create('interns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('student_number', 50)->nullable(); // NIM / NIS / NISN
            $table->string('school');
            $table->string('major')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('field')->nullable();              // bidang / divisi penempatan
            $table->string('mentor_name')->nullable();
            $table->string('mentor_title')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('aktif');   // aktif | selesai | berhenti
            $table->string('predicate', 50)->nullable();      // predikat yang tercetak di sertifikat
            $table->text('notes')->nullable();                // catatan internal, tidak dicetak

            // Sertifikat (terisi saat diterbitkan; nomor dipertahankan bila terbitnya dibatalkan)
            $table->string('certificate_number')->nullable()->unique();
            $table->string('verification_token', 64)->unique();
            $table->date('certificate_date')->nullable();
            $table->string('signer_name')->nullable();
            $table->string('signer_title')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interns');
    }
};
