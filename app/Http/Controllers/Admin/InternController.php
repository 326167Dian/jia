<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Intern;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InternController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status');

        $interns = Intern::query()
            ->when(array_key_exists((string) $status, Intern::STATUSES), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('school', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%")
                    ->orWhere('certificate_number', 'like', "%{$search}%");
            }))
            ->orderByDesc('start_date')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('backend.interns.index', compact('interns', 'search', 'status'));
    }

    public function create()
    {
        return view('backend.interns.create', ['intern' => $this->newIntern()]);
    }

    public function store(Request $request)
    {
        $intern = Intern::create($this->validateData($request) + ['created_by' => auth('admin')->id()]);

        return $this->redirectAfterSave($intern, 'Data peserta PKL berhasil ditambahkan.');
    }

    /** Pratinjau & cetak sertifikat. */
    public function show(Intern $intern)
    {
        if (! $intern->isFinished()) {
            return redirect()->route('admin.interns.index')
                ->with('error', 'Sertifikat hanya untuk peserta berstatus Selesai. Ubah dulu status '.$intern->name.' lewat tombol Edit.');
        }

        return view('backend.interns.certificate', [
            'intern' => $intern,
            'company' => config('payroll.company'),
            'city' => config('payroll.internship.city'),
        ]);
    }

    public function edit(Intern $intern)
    {
        return view('backend.interns.edit', compact('intern'));
    }

    public function update(Request $request, Intern $intern)
    {
        $data = $this->validateData($request);

        // Sertifikat yang sudah terbit boleh dikoreksi: nomor & QR tetap, isinya ikut diperbarui.
        if ($intern->isPublished()) {
            if ($data['status'] !== 'selesai') {
                $intern->update($data + ['published_at' => null]);

                return redirect()->route('admin.interns.index')
                    ->with('success', 'Data diperbarui. Sertifikat '.$intern->certificate_number.' otomatis dibatalkan karena statusnya bukan Selesai.');
            }

            $data['certificate_date'] ??= $intern->certificate_date;
            $intern->update($data);

            return redirect()->route('admin.interns.show', $intern)
                ->with('success', 'Sertifikat '.$intern->certificate_number.' diperbarui. Cetak ulang dan tarik cetakan lama; nomor dan QR tidak berubah.');
        }

        $intern->update($data);

        return $this->redirectAfterSave($intern, 'Data peserta PKL berhasil diperbarui.');
    }

    public function destroy(Intern $intern)
    {
        if ($intern->isPublished()) {
            return back()->with('error', 'Sertifikat '.$intern->name.' sudah terbit. Batalkan terbitnya dulu sebelum menghapus data.');
        }

        $intern->delete();

        return back()->with('success', 'Data peserta PKL berhasil dihapus.');
    }

    /** Terbitkan sertifikat, atau batalkan bila sudah terbit. */
    public function publish(Intern $intern)
    {
        if ($intern->isPublished()) {
            $intern->update(['published_at' => null]);

            return back()->with('success', 'Sertifikat '.$intern->certificate_number.' dikembalikan ke draf. QR verifikasi tidak berlaku sampai diterbitkan ulang.');
        }

        if (! $intern->isFinished() || $intern->end_date->toDateString() > now(Intern::TIMEZONE)->toDateString()) {
            return redirect()->route('admin.interns.index')
                ->with('error', 'Sertifikat belum bisa diterbitkan karena PKL '.$intern->name.' belum selesai.');
        }

        DB::transaction(function () use ($intern) {
            $date = $intern->certificate_date ?? now(Intern::TIMEZONE);
            $intern->update([
                'certificate_date' => $date,
                'certificate_number' => $intern->certificate_number
                    ?? Intern::nextCertificateNumber((int) $date->format('Y'), (int) $date->format('n')),
                'published_at' => now(),
            ]);
        });

        return back()->with('success', 'Sertifikat '.$intern->certificate_number.' resmi diterbitkan.');
    }

    private function newIntern(): Intern
    {
        return new Intern([
            'status' => 'aktif',
            'signer_name' => config('payroll.internship.signer_name'),
            'signer_title' => config('payroll.internship.signer_title'),
        ]);
    }

    private function redirectAfterSave(Intern $intern, string $message)
    {
        return $intern->isFinished()
            ? redirect()->route('admin.interns.show', $intern)->with('success', $message.' Periksa sertifikatnya, lalu terbitkan.')
            : redirect()->route('admin.interns.index')->with('success', $message);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_number' => ['nullable', 'string', 'max:50'],
            'school' => ['required', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'field' => ['nullable', 'string', 'max:255'],
            'mentor_name' => ['nullable', 'string', 'max:255'],
            'mentor_title' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => array_merge(
                ['required', 'date', 'after_or_equal:start_date'],
                $request->input('status') === 'selesai' ? ['before_or_equal:'.now(Intern::TIMEZONE)->toDateString()] : [],
            ),
            'status' => ['required', Rule::in(array_keys(Intern::STATUSES))],
            'predicate' => ['nullable', Rule::in(Intern::PREDICATES)],
            'certificate_date' => ['nullable', 'date', 'after_or_equal:end_date'],
            'signer_name' => ['required', 'string', 'max:255'],
            'signer_title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'end_date.before_or_equal' => 'Status Selesai hanya bisa dipilih bila tanggal selesai PKL sudah lewat atau hari ini.',
            'certificate_date.after_or_equal' => 'Tanggal sertifikat tidak boleh sebelum tanggal selesai PKL.',
        ], [
            'name' => 'nama peserta',
            'school' => 'asal sekolah / kampus',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai',
            'signer_name' => 'nama pada Diketahui oleh',
            'signer_title' => 'jabatan pada Diketahui oleh',
        ]);
    }
}
