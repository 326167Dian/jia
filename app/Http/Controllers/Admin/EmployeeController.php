<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::withCount('payslips')->orderByDesc('is_active')->orderBy('name')->get();

        return view('backend.employees.index', compact('employees'));
    }

    public function create()
    {
        return view('backend.employees.create', ['nextCode' => Employee::nextCode()]);
    }

    public function store(Request $request)
    {
        Employee::create($this->validateData($request));

        return redirect()->route('admin.employees.index')->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    public function edit(Employee $employee)
    {
        return view('backend.employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validateData($request, $employee));

        return redirect()->route('admin.employees.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        if ($employee->payslips()->exists()) {
            $employee->update(['is_active' => false]);

            return back()->with('success', 'Pegawai sudah punya riwayat slip gaji, jadi hanya dinonaktifkan (riwayat slip tetap tersimpan).');
        }

        $employee->delete();

        return back()->with('success', 'Data pegawai berhasil dihapus.');
    }

    private function validateData(Request $request, ?Employee $employee = null): array
    {
        // Input nominal memakai format ribuan (1.500.000) — bersihkan dulu
        foreach (Employee::DEFAULT_COMPONENTS as $field) {
            $request->merge([$field => (int) preg_replace('/\D/', '', (string) $request->input($field, '0'))]);
        }

        $rules = [
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employee?->id)],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'ptkp_status' => ['required', Rule::in(array_keys(Employee::PTKP_LABELS))],
            'phone' => ['nullable', 'string', 'max:30'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
        ];

        foreach (Employee::DEFAULT_COMPONENTS as $field) {
            $rules[$field] = ['required', 'integer', 'min:0'];
        }

        $data = $request->validate($rules);
        $data['employee_code'] = strtoupper($data['employee_code']);
        $data['ikut_bpjs'] = $request->boolean('ikut_bpjs');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
