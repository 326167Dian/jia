<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Payslip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PayslipController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('tahun', now()->year);
        $month = (int) $request->input('bulan', now()->month);

        $payslips = Payslip::where('period_year', $year)
            ->where('period_month', $month)
            ->orderBy('employee_name')
            ->get();

        $summary = [
            'count' => $payslips->count(),
            'published' => $payslips->where('status', 'published')->count(),
            'earnings' => $payslips->sum('total_earnings'),
            'deductions' => $payslips->sum('total_deductions'),
            'net' => $payslips->sum('net_pay'),
        ];

        $activeEmployees = Employee::where('is_active', true)->count();

        return view('backend.payslips.index', compact('payslips', 'summary', 'year', 'month', 'activeEmployees'));
    }

    public function create(Request $request)
    {
        $employees = Employee::where('is_active', true)->orderBy('name')->get();

        if ($employees->isEmpty()) {
            return redirect()->route('admin.employees.create')->with('error', 'Tambahkan data pegawai dulu sebelum membuat slip gaji.');
        }

        $payslip = new Payslip([
            'period_year' => (int) $request->input('tahun', now()->year),
            'period_month' => (int) $request->input('bulan', now()->month),
            'pay_date' => now(),
            'working_days' => 22,
            'present_days' => 22,
        ]);

        return view('backend.payslips.create', compact('payslip', 'employees'));
    }

    public function store(Request $request)
    {
        [$data, $items] = $this->validateData($request);
        $employee = Employee::findOrFail($data['employee_id']);

        $payslip = DB::transaction(function () use ($data, $items, $employee, $request) {
            $payslip = Payslip::create(array_merge($data, $this->employeeSnapshot($employee), [
                'created_by' => auth('admin')->id(),
                'status' => $request->input('action') === 'publish' ? 'published' : 'draft',
                'published_at' => $request->input('action') === 'publish' ? now() : null,
            ]));
            $payslip->syncItems($items);

            return $payslip;
        });

        return redirect()->route('admin.payslips.show', $payslip)->with('success', 'Slip gaji '.$payslip->slip_number.' berhasil dibuat.');
    }

    public function show(Payslip $payslip)
    {
        $payslip->load('employee', 'items');

        return view('backend.payslips.show', [
            'slip' => $payslip,
            'employee' => $payslip->employee,
            'company' => config('payroll.company'),
            'signer' => config('payroll.signer'),
        ]);
    }

    public function edit(Payslip $payslip)
    {
        $employees = Employee::where('is_active', true)
            ->orWhere('id', $payslip->employee_id)
            ->orderBy('name')
            ->get();

        return view('backend.payslips.edit', compact('payslip', 'employees'));
    }

    public function update(Request $request, Payslip $payslip)
    {
        [$data, $items] = $this->validateData($request, $payslip);
        $employee = Employee::findOrFail($data['employee_id']);

        // Snapshot data karyawan hanya diperbarui selama slip masih draft
        if (! $payslip->isPublished() || $payslip->employee_id !== $employee->id) {
            $data = array_merge($data, $this->employeeSnapshot($employee));
        }

        DB::transaction(function () use ($payslip, $data, $items) {
            $payslip->update($data);
            $payslip->syncItems($items);
        });

        return redirect()->route('admin.payslips.show', $payslip)->with('success', 'Slip gaji berhasil diperbarui.');
    }

    public function destroy(Payslip $payslip)
    {
        $period = ['tahun' => $payslip->period_year, 'bulan' => $payslip->period_month];
        $payslip->delete();

        return redirect()->route('admin.payslips.index', $period)->with('success', 'Slip gaji berhasil dihapus.');
    }

    public function publish(Payslip $payslip)
    {
        if ($payslip->isPublished()) {
            $payslip->update(['status' => 'draft', 'published_at' => null]);

            return back()->with('success', 'Slip '.$payslip->slip_number.' dikembalikan ke draft. QR verifikasi tidak lagi valid sampai diterbitkan ulang.');
        }

        $payslip->update(['status' => 'published', 'published_at' => now()]);

        return back()->with('success', 'Slip '.$payslip->slip_number.' resmi diterbitkan.');
    }

    /** Buat slip draft untuk semua karyawan aktif yang belum punya slip di periode tsb. */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $existing = Payslip::where('period_year', $data['tahun'])
            ->where('period_month', $data['bulan'])
            ->pluck('employee_id');

        $employees = Employee::where('is_active', true)->whereNotIn('id', $existing)->get();

        foreach ($employees as $employee) {
            $components = $employee->defaultComponents();
            $bpjs = $employee->ikut_bpjs
                ? Payslip::calculateBpjs($components['gaji_pokok'], $components['tunjangan_jabatan'], $components['tunjangan_tempat_tinggal'])
                : [];

            Payslip::create(array_merge($components, $bpjs, $this->employeeSnapshot($employee), [
                'employee_id' => $employee->id,
                'period_year' => $data['tahun'],
                'period_month' => $data['bulan'],
                'pay_date' => now(),
                'working_days' => 22,
                'present_days' => 22,
                'status' => 'draft',
                'created_by' => auth('admin')->id(),
            ]));
        }

        $message = $employees->isEmpty()
            ? 'Semua pegawai aktif sudah punya slip di periode ini.'
            : $employees->count().' slip draft dibuat dari nilai bawaan pegawai. Lengkapi lembur, bonus, dan potongan sebelum diterbitkan.';

        return redirect()->route('admin.payslips.index', $data)->with('success', $message);
    }

    private function employeeSnapshot(Employee $employee): array
    {
        return [
            'employee_name' => $employee->name,
            'employee_code' => $employee->employee_code,
            'position' => $employee->position,
        ];
    }

    private function validateData(Request $request, ?Payslip $payslip = null): array
    {
        $money = array_merge(array_keys(Payslip::EARNINGS), array_keys(Payslip::DEDUCTIONS));

        foreach ($money as $field) {
            $request->merge([$field => (int) preg_replace('/\D/', '', (string) $request->input($field, '0'))]);
        }

        // Komponen manual: bersihkan format rupiah & buang baris kosong
        $items = [];
        foreach (['earning', 'deduction'] as $type) {
            foreach ((array) $request->input("items.$type", []) as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                $amount = (int) preg_replace('/\D/', '', (string) ($row['amount'] ?? '0'));
                if ($name === '' && $amount === 0) {
                    continue;
                }
                $items[$type][] = ['name' => $name, 'amount' => $amount];
            }
        }
        $request->merge(['items' => $items]);

        $rules = [
            'employee_id' => [
                'required',
                'exists:employees,id',
                Rule::unique('payslips')
                    ->where(fn ($q) => $q->where('period_year', $request->input('period_year'))->where('period_month', $request->input('period_month')))
                    ->ignore($payslip?->id),
            ],
            'period_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'pay_date' => ['nullable', 'date'],
            'working_days' => ['required', 'integer', 'min:0', 'max:31'],
            'present_days' => ['required', 'integer', 'min:0', 'max:31'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.earning' => ['nullable', 'array', 'max:20'],
            'items.deduction' => ['nullable', 'array', 'max:20'],
            'items.*.*.name' => ['required', 'string', 'max:100'],
            'items.*.*.amount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        foreach ($money as $field) {
            $rules[$field] = ['required', 'integer', 'min:0'];
        }

        $data = $request->validate($rules, [
            'employee_id.unique' => 'Pegawai ini sudah memiliki slip gaji pada periode tersebut.',
            'items.*.*.name.required' => 'Nama komponen manual wajib diisi.',
        ]);

        // BPJS otomatis: hitung ulang di server, abaikan angka yang dikirim form
        if ($request->boolean('bpjs_auto')) {
            $data = array_merge($data, Payslip::calculateBpjs(
                (int) $data['gaji_pokok'],
                (int) $data['tunjangan_jabatan'],
                (int) $data['tunjangan_tempat_tinggal'],
            ));
        }

        $items = $data['items'] ?? [];
        unset($data['items']);
        $data['overtime_hours'] = $data['overtime_hours'] ?? 0;

        return [$data, $items];
    }
}
