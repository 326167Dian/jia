<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Payslip;

/**
 * Kalkulator PPh Pasal 21 pegawai tetap (PP 58/2023 & PMK 168/2023).
 *
 * - Januari–November : penghasilan bruto sebulan × TER bulanan (kategori A/B/C dari status PTKP).
 * - Desember         : dihitung ulang setahun dengan tarif Pasal 17 UU PPh,
 *                      dikurangi PPh 21 yang sudah dipotong di slip Januari–November.
 *
 * Bruto = seluruh pendapatan di slip + premi BPJS yang dibayar perusahaan
 * (BPJS Kesehatan, JKK, JKM) bila pegawai ikut BPJS. JHT & JP bagian perusahaan tidak termasuk.
 */
class Pph21Calculator
{
    public const PTKP = [
        'TK/0' => 54000000, 'TK/1' => 58500000, 'TK/2' => 63000000, 'TK/3' => 67500000,
        'K/0' => 58500000, 'K/1' => 63000000, 'K/2' => 67500000, 'K/3' => 72000000,
    ];

    public const CATEGORY = [
        'TK/0' => 'A', 'TK/1' => 'A', 'K/0' => 'A',
        'TK/2' => 'B', 'TK/3' => 'B', 'K/1' => 'B', 'K/2' => 'B',
        'K/3' => 'C',
    ];

    /** TER bulanan: [batas atas bruto, tarif %]. Baris terakhir (null) = di atasnya. */
    public const TER = [
        'A' => [
            [5400000, 0], [5650000, 0.25], [5950000, 0.5], [6300000, 0.75], [6750000, 1], [7500000, 1.25],
            [8550000, 1.5], [9650000, 1.75], [10050000, 2], [10350000, 2.25], [10700000, 2.5], [11050000, 3],
            [11600000, 3.5], [12500000, 4], [13750000, 5], [15100000, 6], [16950000, 7], [19750000, 8],
            [24150000, 9], [26450000, 10], [28000000, 11], [30050000, 12], [32400000, 13], [35400000, 14],
            [39100000, 15], [43850000, 16], [47800000, 17], [51400000, 18], [56300000, 19], [62200000, 20],
            [68600000, 21], [77500000, 22], [89000000, 23], [103000000, 24], [125000000, 25], [157000000, 26],
            [206000000, 27], [337000000, 28], [454000000, 29], [550000000, 30], [695000000, 31], [910000000, 32],
            [1400000000, 33], [null, 34],
        ],
        'B' => [
            [6200000, 0], [6500000, 0.25], [6850000, 0.5], [7300000, 0.75], [9200000, 1], [10750000, 1.5],
            [11250000, 2], [11600000, 2.5], [12600000, 3], [13600000, 4], [14950000, 5], [16400000, 6],
            [18450000, 7], [21850000, 8], [26000000, 9], [27700000, 10], [29350000, 11], [31450000, 12],
            [33950000, 13], [37100000, 14], [41100000, 15], [45800000, 16], [49500000, 17], [53800000, 18],
            [58500000, 19], [64000000, 20], [71000000, 21], [80000000, 22], [93000000, 23], [109000000, 24],
            [129000000, 25], [163000000, 26], [211000000, 27], [374000000, 28], [459000000, 29], [555000000, 30],
            [704000000, 31], [957000000, 32], [1405000000, 33], [null, 34],
        ],
        'C' => [
            [6600000, 0], [6950000, 0.25], [7350000, 0.5], [7800000, 0.75], [8850000, 1], [9800000, 1.25],
            [10950000, 1.5], [11200000, 1.75], [12050000, 2], [12950000, 3], [14150000, 4], [15550000, 5],
            [17050000, 6], [19500000, 7], [22700000, 8], [26600000, 9], [28100000, 10], [30100000, 11],
            [32600000, 12], [35400000, 13], [38900000, 14], [43000000, 15], [47400000, 16], [51200000, 17],
            [55800000, 18], [60400000, 19], [66700000, 20], [74500000, 21], [83200000, 22], [95600000, 23],
            [110000000, 24], [134000000, 25], [169000000, 26], [221000000, 27], [390000000, 28], [463000000, 29],
            [561000000, 30], [709000000, 31], [965000000, 32], [1419000000, 33], [null, 34],
        ],
    ];

    /** Tarif Pasal 17 ayat (1) huruf a UU PPh (UU HPP): [batas atas PKP, tarif %]. */
    public const PASAL_17 = [
        [60000000, 5], [250000000, 15], [500000000, 25], [5000000000, 30], [null, 35],
    ];

    public static function terRate(string $category, int $bruto): float
    {
        foreach (self::TER[$category] as [$limit, $rate]) {
            if ($limit === null || $bruto <= $limit) {
                return $rate;
            }
        }

        return 34;
    }

    public static function pasal17(int $pkp): int
    {
        $tax = 0;
        $lower = 0;
        foreach (self::PASAL_17 as [$limit, $rate]) {
            $upper = $limit ?? PHP_INT_MAX;
            if ($pkp > $lower) {
                $tax += (min($pkp, $upper) - $lower) * $rate / 100;
            }
            $lower = $upper;
        }

        return (int) floor($tax);
    }

    /** Premi BPJS yang dibayar perusahaan & menambah bruto (BPJS Kesehatan, JKK, JKM). */
    public static function employerPremiums(array $values, bool $ikutBpjs): int
    {
        if (! $ikutBpjs) {
            return 0;
        }

        $cfg = config('payroll.bpjs');
        $base = (int) ($values['gaji_pokok'] ?? 0) + (int) ($values['tunjangan_jabatan'] ?? 0) + (int) ($values['tunjangan_tempat_tinggal'] ?? 0);

        return (int) round(
            min($base, $cfg['kesehatan_cap']) * ($cfg['employer_kesehatan_rate'] ?? 4) / 100
            + $base * ($cfg['employer_jkk_rate'] ?? 0.24) / 100
            + $base * ($cfg['employer_jkm_rate'] ?? 0.3) / 100
        );
    }

    /** Total pendapatan slip (komponen tetap + komponen manual). */
    public static function earnings(array $values, array $manualEarnings = []): int
    {
        $total = 0;
        foreach (array_keys(Payslip::EARNINGS) as $field) {
            $total += (int) ($values[$field] ?? 0);
        }
        foreach ($manualEarnings as $item) {
            $total += (int) ($item['amount'] ?? 0);
        }

        return $total;
    }

    /**
     * Hitung PPh 21 untuk satu slip.
     *
     * @param  array  $values  nilai komponen slip (gaji_pokok, ..., bpjs_jht, bpjs_jp)
     * @param  array  $manualEarnings  komponen pendapatan manual [['name'=>..,'amount'=>..], ...]
     * @param  int|null  $ignorePayslipId  slip yang sedang diedit (tidak dihitung sebagai bulan sebelumnya)
     * @return array{pph21:int, refund:int, method:string, category:?string, ptkp_status:string, explanation:string, details:array}
     */
    public static function calculate(Employee $employee, int $year, int $month, array $values, array $manualEarnings = [], ?int $ignorePayslipId = null): array
    {
        $ptkpStatus = array_key_exists((string) $employee->ptkp_status, self::PTKP) ? $employee->ptkp_status : 'TK/0';
        $category = self::CATEGORY[$ptkpStatus];
        $premiums = self::employerPremiums($values, (bool) $employee->ikut_bpjs);
        $bruto = self::earnings($values, $manualEarnings) + $premiums;

        if ($month < 12) {
            $rate = self::terRate($category, $bruto);
            $pph = (int) floor($bruto * $rate / 100);

            return [
                'pph21' => $pph,
                'refund' => 0,
                'method' => 'ter',
                'category' => $category,
                'ptkp_status' => $ptkpStatus,
                'explanation' => sprintf('TER %s (%s) %s%% × bruto Rp %s%s', $category, $ptkpStatus,
                    self::pct($rate), self::rp($bruto),
                    $premiums > 0 ? ' (termasuk BPJS dibayar perusahaan Rp '.self::rp($premiums).')' : ''),
                'details' => compact('bruto', 'premiums', 'rate'),
            ];
        }

        // ===== Desember: hitung ulang setahun (Pasal 17) =====
        $previous = Payslip::with('items')
            ->where('employee_id', $employee->id)
            ->where('period_year', $year)
            ->where('period_month', '<', 12)
            ->when($ignorePayslipId, fn ($q) => $q->where('id', '!=', $ignorePayslipId))
            ->get();

        $brutoYear = $bruto;
        $iuranYear = (int) ($values['bpjs_jht'] ?? 0) + (int) ($values['bpjs_jp'] ?? 0);
        $pphPaid = 0;
        foreach ($previous as $slip) {
            $slipValues = $slip->only(array_merge(array_keys(Payslip::EARNINGS), ['bpjs_jht', 'bpjs_jp']));
            $brutoYear += self::earnings($slipValues, $slip->earningItems()->map(fn ($i) => ['amount' => $i->amount])->all())
                + self::employerPremiums($slipValues, (bool) $employee->ikut_bpjs);
            $iuranYear += (int) $slip->bpjs_jht + (int) $slip->bpjs_jp;
            $pphPaid += (int) $slip->pph21;
        }

        $months = $previous->count() + 1;
        $biayaJabatan = (int) min(floor($brutoYear * 5 / 100), 500000 * $months);
        $neto = $brutoYear - $biayaJabatan - $iuranYear;
        $ptkp = self::PTKP[$ptkpStatus];
        $pkp = max(0, (int) (floor(($neto - $ptkp) / 1000) * 1000));
        $pphYear = self::pasal17($pkp);
        $diff = $pphYear - $pphPaid;

        return [
            'pph21' => max(0, $diff),
            'refund' => max(0, -$diff),
            'method' => 'annual',
            'category' => null,
            'ptkp_status' => $ptkpStatus,
            'explanation' => sprintf('Hitung ulang setahun (%d bln, %s): PPh setahun Rp %s − sudah dipotong Jan–Nov Rp %s%s',
                $months, $ptkpStatus, self::rp($pphYear), self::rp($pphPaid),
                $months < 12 ? '. Slip bulan sebelumnya hanya '.($months - 1).' dari 11 — pastikan slip Jan–Nov sudah diinput' : ''),
            'details' => [
                'bruto_bulan_ini' => $bruto,
                'bruto_setahun' => $brutoYear,
                'biaya_jabatan' => $biayaJabatan,
                'iuran_pegawai' => $iuranYear,
                'neto' => $neto,
                'ptkp' => $ptkp,
                'pkp' => $pkp,
                'pph_setahun' => $pphYear,
                'pph_sudah_dipotong' => $pphPaid,
                'jumlah_bulan' => $months,
            ],
        ];
    }

    private static function rp(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    private static function pct(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ',');
    }
}
