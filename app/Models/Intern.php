<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Peserta PKL (praktek kerja lapangan) dan sertifikatnya. */
class Intern extends Model
{
    public const STATUSES = [
        'aktif' => 'Sedang PKL',
        'selesai' => 'Selesai',
        'berhenti' => 'Berhenti / Tidak Selesai',
    ];

    /** Tanggal sertifikat mengikuti WIB, walaupun jam aplikasi memakai UTC. */
    public const TIMEZONE = 'Asia/Jakarta';

    public const PREDICATES = ['Sangat Baik', 'Baik', 'Cukup'];

    protected $fillable = [
        'name',
        'student_number',
        'school',
        'major',
        'phone',
        'field',
        'mentor_name',
        'mentor_title',
        'start_date',
        'end_date',
        'status',
        'predicate',
        'notes',
        'certificate_number',
        'certificate_date',
        'signer_name',
        'signer_title',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'certificate_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Intern $intern) {
            $intern->verification_token ??= Str::random(40);
        });
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function isFinished(): bool
    {
        return $this->status === 'selesai';
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /** Data dikoreksi setelah sertifikat terbit (ditampilkan di halaman verifikasi QR). */
    public function isRevised(): bool
    {
        return $this->isPublished() && $this->updated_at?->gt($this->published_at->copy()->addMinute());
    }

    /** "6 Oktober 2026 s.d. 24 Desember 2026" */
    public function periodLabel(): string
    {
        return Payslip::formatDateId($this->start_date).' s.d. '.Payslip::formatDateId($this->end_date);
    }

    /** Lama PKL termasuk hari pertama dan terakhir, mis. "2 bulan 19 hari". */
    public function durationLabel(): string
    {
        $diff = $this->start_date->copy()->startOfDay()->diff($this->end_date->copy()->startOfDay()->addDay());
        $parts = [];
        $months = $diff->y * 12 + $diff->m;
        if ($months > 0) {
            $parts[] = $months.' bulan';
        }
        if ($diff->d > 0) {
            $parts[] = $diff->d.' hari';
        }

        return implode(' ', $parts);
    }

    public static function nextCertificateNumber(int $year, int $month): string
    {
        $prefix = config('payroll.internship.certificate_prefix', 'PKL/MSF').'/'.$year.'/'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'/';
        $count = static::where('certificate_number', 'like', $prefix.'%')->count() + 1;

        do {
            $number = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (static::where('certificate_number', $number)->exists());

        return $number;
    }
}
