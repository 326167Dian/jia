<?php

namespace App\Models;

use App\Support\Terbilang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payslip extends Model
{
    /** Komponen pendapatan => label yang tercetak di slip. */
    public const EARNINGS = [
        'gaji_pokok' => 'Gaji Pokok',
        'tunjangan_jabatan' => 'Tunjangan Jabatan',
        'tunjangan_transportasi' => 'Tunjangan Transportasi',
        'tunjangan_tempat_tinggal' => 'Tunjangan Tempat Tinggal',
        'tunjangan_makan' => 'Tunjangan Makan',
        'tunjangan_komunikasi' => 'Tunjangan Komunikasi',
        'lembur' => 'Upah Lembur',
        'bonus_pencapaian' => 'Bonus Pencapaian',
    ];

    /** Komponen potongan => label yang tercetak di slip. */
    public const DEDUCTIONS = [
        'bpjs_kesehatan' => 'BPJS Kesehatan',
        'bpjs_jht' => 'BPJS TK - Jaminan Hari Tua',
        'bpjs_jp' => 'BPJS TK - Jaminan Pensiun',
        'pph21' => 'PPh Pasal 21',
        'potongan_absensi' => 'Potongan Ketidakhadiran',
        'kasbon' => 'Kasbon / Pinjaman',
    ];

    public const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    protected $fillable = [
        'employee_id',
        'slip_number',
        'verification_token',
        'period_year',
        'period_month',
        'pay_date',
        'employee_name',
        'employee_code',
        'position',
        'working_days',
        'present_days',
        'overtime_hours',
        'gaji_pokok',
        'tunjangan_jabatan',
        'tunjangan_transportasi',
        'tunjangan_tempat_tinggal',
        'tunjangan_makan',
        'tunjangan_komunikasi',
        'lembur',
        'bonus_pencapaian',
        'pendapatan_lain',
        'pendapatan_lain_keterangan',
        'bpjs_kesehatan',
        'bpjs_jht',
        'bpjs_jp',
        'pph21',
        'potongan_absensi',
        'kasbon',
        'potongan_lain',
        'potongan_lain_keterangan',
        'notes',
        'status',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'pay_date' => 'date',
            'published_at' => 'datetime',
            'overtime_hours' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payslip $slip) {
            $slip->verification_token ??= Str::random(40);
            $slip->slip_number ??= static::nextSlipNumber((int) $slip->period_year, (int) $slip->period_month);
        });

        // Total selalu dihitung ulang di server, tidak bergantung pada input form
        static::saving(function (Payslip $slip) {
            $items = $slip->exists ? $slip->items()->get() : collect();

            $slip->total_earnings = collect(array_keys(self::EARNINGS))->sum(fn ($f) => (int) $slip->{$f})
                + $items->where('type', 'earning')->sum('amount');
            $slip->total_deductions = collect(array_keys(self::DEDUCTIONS))->sum(fn ($f) => (int) $slip->{$f})
                + $items->where('type', 'deduction')->sum('amount');
            $slip->net_pay = $slip->total_earnings - $slip->total_deductions;
        });
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function items()
    {
        return $this->hasMany(PayslipItem::class)->orderBy('sort_order');
    }

    public function earningItems()
    {
        return $this->items->where('type', 'earning')->values();
    }

    public function deductionItems()
    {
        return $this->items->where('type', 'deduction')->values();
    }

    /**
     * Ganti seluruh komponen manual dengan input form, lalu hitung ulang total.
     *
     * @param  array{earning?:array,deduction?:array}  $items
     */
    public function syncItems(array $items): void
    {
        $this->items()->delete();

        foreach (['earning', 'deduction'] as $type) {
            foreach (array_values($items[$type] ?? []) as $i => $row) {
                $this->items()->create([
                    'type' => $type,
                    'name' => $row['name'],
                    'amount' => $row['amount'],
                    'sort_order' => $i,
                ]);
            }
        }

        $this->unsetRelation('items');
        $this->save();
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public static function nextSlipNumber(int $year, int $month): string
    {
        $prefix = config('payroll.slip_prefix', 'SG/MSF').'/'.$year.'/'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'/';
        $count = static::where('slip_number', 'like', $prefix.'%')->count() + 1;

        do {
            $number = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (static::where('slip_number', $number)->exists());

        return $number;
    }

    /**
     * Hitung iuran BPJS bagian karyawan dari komponen upah tetap.
     *
     * @return array{bpjs_kesehatan:int,bpjs_jht:int,bpjs_jp:int}
     */
    public static function calculateBpjs(int $gajiPokok, int $tunjanganJabatan = 0, int $tunjanganTempatTinggal = 0): array
    {
        $cfg = config('payroll.bpjs');
        $base = $gajiPokok + $tunjanganJabatan + $tunjanganTempatTinggal;

        return [
            'bpjs_kesehatan' => (int) round(min($base, $cfg['kesehatan_cap']) * $cfg['kesehatan_rate'] / 100),
            'bpjs_jht' => (int) round($base * $cfg['jht_rate'] / 100),
            'bpjs_jp' => (int) round(min($base, $cfg['jp_cap']) * $cfg['jp_rate'] / 100),
        ];
    }

    public function periodLabel(): string
    {
        return (self::MONTHS[$this->period_month] ?? $this->period_month).' '.$this->period_year;
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function earningLabel(string $field): string
    {
        if ($field === 'pendapatan_lain' && $this->pendapatan_lain_keterangan) {
            return $this->pendapatan_lain_keterangan;
        }

        return self::EARNINGS[$field];
    }

    public function deductionLabel(string $field): string
    {
        if ($field === 'potongan_lain' && $this->potongan_lain_keterangan) {
            return $this->potongan_lain_keterangan;
        }

        return self::DEDUCTIONS[$field];
    }

    public function netPayInWords(): string
    {
        return Terbilang::rupiah((int) $this->net_pay);
    }

    public static function formatDateId($date): string
    {
        if (! $date) {
            return '-';
        }

        return $date->format('j').' '.self::MONTHS[(int) $date->format('n')].' '.$date->format('Y');
    }
}
