<?php

/*
|--------------------------------------------------------------------------
| Pengaturan Slip Gaji (Payroll) MySIFA
|--------------------------------------------------------------------------
|
| Identitas perusahaan yang tercetak di slip gaji, penanda tangan, serta
| tarif BPJS yang dipakai tombol "Hitung BPJS Otomatis" dan fitur generate
| slip massal. Semua nilai bisa ditimpa lewat .env.
|
*/

return [

    'company' => [
        'name' => env('PAYROLL_COMPANY_NAME', 'PT MYSIFA DIGITAL NETWORK'),
        'tagline' => env('PAYROLL_COMPANY_TAGLINE', 'Smart Inventory For Apotek'),
        'address_line1' => env('PAYROLL_COMPANY_ADDRESS1', 'Jl. Pangrango III No. 6 RT 02 RW 18, Kayuringin Jaya'),
        'address_line2' => env('PAYROLL_COMPANY_ADDRESS2', 'Bekasi Selatan, Kota Bekasi - Jawa Barat'),
    ],

    // Pejabat yang menyetujui slip gaji (kolom tanda tangan kanan)
    'signer' => [
        'name' => env('PAYROLL_SIGNER_NAME', 'apt. Ahmad Nurdiansyah, S.Si'),
        'title' => env('PAYROLL_SIGNER_TITLE', 'Direktur'),
    ],

    // Format nomor slip: {prefix}/{tahun}/{bulan}/{urut 4 digit}
    'slip_prefix' => env('PAYROLL_SLIP_PREFIX', 'SG/MSF'),

    // Sertifikat PKL. Format nomor: {prefix}/{tahun}/{bulan}/{urut 4 digit}
    'internship' => [
        'certificate_prefix' => env('PKL_CERTIFICATE_PREFIX', 'PKL/MSF'),
        'city' => env('PKL_CERTIFICATE_CITY', 'Bekasi'),
        // Isian awal "Diketahui oleh" di form peserta PKL
        'signer_name' => env('PKL_SIGNER_NAME', ''),
        'signer_title' => env('PKL_SIGNER_TITLE', 'Kepala Divisi IT'),
    ],

    /*
    | Iuran BPJS bagian karyawan (dipotong dari gaji).
    | Dasar upah = gaji pokok + tunjangan tetap (jabatan & tempat tinggal).
    | Batas atas upah wajib dicek ulang tiap tahun sesuai ketentuan BPJS terbaru.
    */
    'bpjs' => [
        'kesehatan_rate' => (float) env('PAYROLL_BPJS_KES_RATE', 1),   // %
        'kesehatan_cap' => (int) env('PAYROLL_BPJS_KES_CAP', 12000000),
        'jht_rate' => (float) env('PAYROLL_BPJS_JHT_RATE', 2),         // %
        'jp_rate' => (float) env('PAYROLL_BPJS_JP_RATE', 1),           // %
        'jp_cap' => (int) env('PAYROLL_BPJS_JP_CAP', 10547400),

        // Iuran bagian perusahaan yang menambah penghasilan bruto PPh 21
        'employer_kesehatan_rate' => (float) env('PAYROLL_BPJS_KES_EMPLOYER_RATE', 4),  // %
        'employer_jkk_rate' => (float) env('PAYROLL_BPJS_JKK_RATE', 0.24),              // % (risiko sangat rendah)
        'employer_jkm_rate' => (float) env('PAYROLL_BPJS_JKM_RATE', 0.3),               // %
    ],
];
