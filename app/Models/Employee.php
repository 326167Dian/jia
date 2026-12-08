<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    public const PTKP_LABELS = [
        'TK/0' => 'TK/0 — Lajang, tanpa tanggungan',
        'TK/1' => 'TK/1 — Lajang, 1 tanggungan',
        'TK/2' => 'TK/2 — Lajang, 2 tanggungan',
        'TK/3' => 'TK/3 — Lajang, 3 tanggungan',
        'K/0' => 'K/0 — Kawin, tanpa tanggungan',
        'K/1' => 'K/1 — Kawin, 1 tanggungan',
        'K/2' => 'K/2 — Kawin, 2 tanggungan',
        'K/3' => 'K/3 — Kawin, 3 tanggungan',
    ];

    // Komponen tetap yang tersimpan sebagai nilai bawaan karyawan
    public const DEFAULT_COMPONENTS = [
        'gaji_pokok',
        'tunjangan_jabatan',
        'tunjangan_transportasi',
        'tunjangan_tempat_tinggal',
        'tunjangan_makan',
        'tunjangan_komunikasi',
    ];

    protected $fillable = [
        'employee_code',
        'name',
        'position',
        'ptkp_status',
        'phone',
        'bank_name',
        'bank_account_number',
        'gaji_pokok',
        'tunjangan_jabatan',
        'tunjangan_transportasi',
        'tunjangan_tempat_tinggal',
        'tunjangan_makan',
        'tunjangan_komunikasi',
        'ikut_bpjs',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'ikut_bpjs' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }

    public static function nextCode(): string
    {
        $last = static::where('employee_code', 'like', 'MSF-%')
            ->orderByDesc('id')
            ->value('employee_code');

        $number = $last ? ((int) substr($last, 4)) + 1 : 1;

        do {
            $code = 'MSF-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $number++;
        } while (static::where('employee_code', $code)->exists());

        return $code;
    }

    /** Nilai bawaan untuk mengisi form/generate slip. */
    public function defaultComponents(): array
    {
        $values = [];
        foreach (self::DEFAULT_COMPONENTS as $field) {
            $values[$field] = (int) $this->{$field};
        }

        return $values;
    }
}
