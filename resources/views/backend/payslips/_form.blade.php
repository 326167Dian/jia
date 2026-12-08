@php
    use App\Models\Payslip;
    $rp = fn ($field) => number_format((int) old($field, $payslip->{$field} ?? 0), 0, ',', '.');
    $isNew = ! $payslip->exists;
    // Komponen manual: dari input sebelumnya (jika validasi gagal) atau dari database
    $manualItems = [];
    foreach (['earning', 'deduction'] as $type) {
        $manualItems[$type] = session()->hasOldInput()
            ? old("items.$type", [])
            : ($payslip->exists
                ? $payslip->items->where('type', $type)->map(fn ($i) => ['name' => $i->name, 'amount' => $i->amount])->values()->all()
                : []);
    }
    // BPJS otomatis: slip baru = aktif; slip lama = aktif jika nilainya sama dengan hasil hitungan
    $bpjsFields = ['bpjs_kesehatan', 'bpjs_jht', 'bpjs_jp'];
    if (session()->hasOldInput()) {
        $bpjsAuto = (bool) old('bpjs_auto');
    } elseif (! $payslip->exists) {
        $bpjsAuto = true;
    } else {
        $calc = Payslip::calculateBpjs((int) $payslip->gaji_pokok, (int) $payslip->tunjangan_jabatan, (int) $payslip->tunjangan_tempat_tinggal);
        $bpjsAuto = collect($bpjsFields)->every(fn ($f) => (int) $payslip->{$f} === $calc[$f]);
    }
    // PPh 21 otomatis: slip baru = aktif; slip lama = aktif jika nilainya sama dengan hasil hitungan
    if (session()->hasOldInput()) {
        $pphAuto = (bool) old('pph21_auto');
    } elseif (! $payslip->exists) {
        $pphAuto = true;
    } else {
        $pphCalc = \App\Support\Pph21Calculator::calculate(
            $payslip->employee, (int) $payslip->period_year, (int) $payslip->period_month,
            $payslip->only(array_merge(array_keys(Payslip::EARNINGS), $bpjsFields)),
            $payslip->items->where('type', 'earning')->map(fn ($i) => ['amount' => $i->amount])->all(),
            $payslip->id,
        );
        $pphAuto = (int) $payslip->pph21 === $pphCalc['pph21'];
    }
    $itemRowTemplate = view('backend.payslips._item-row', ['type' => '__TYPE__', 'index' => '__INDEX__', 'item' => ['name' => '', 'amount' => '']])->render();
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted text-uppercase mb-3" style="letter-spacing:.05em">Pegawai &amp; Periode</h6>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Pegawai</label>
                            <select name="employee_id" id="employee_id" class="form-control @error('employee_id') is-invalid @enderror" required>
                                <option value="">— Pilih pegawai —</option>
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}"
                                        data-defaults='@json($emp->defaultComponents())'
                                        data-bpjs="{{ $emp->ikut_bpjs ? 1 : 0 }}"
                                        {{ (string) old('employee_id', $payslip->employee_id) === (string) $emp->id ? 'selected' : '' }}>
                                        {{ $emp->employee_code }} — {{ $emp->name }}{{ $emp->position ? ' ('.$emp->position.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('employee_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label class="form-label">Bulan</label>
                            <select name="period_month" class="form-control" required>
                                @foreach (Payslip::MONTHS as $num => $name)
                                    <option value="{{ $num }}" {{ (int) old('period_month', $payslip->period_month) === $num ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label class="form-label">Tahun</label>
                            <input type="number" name="period_year" value="{{ old('period_year', $payslip->period_year) }}" class="form-control" min="2020" max="2100" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label class="form-label">Tanggal Bayar</label>
                            <input type="date" name="pay_date" value="{{ old('pay_date', optional($payslip->pay_date)->format('Y-m-d')) }}" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label class="form-label">Hari Kerja</label>
                            <input type="number" name="working_days" value="{{ old('working_days', $payslip->working_days) }}" class="form-control" min="0" max="31" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label class="form-label">Hari Hadir</label>
                            <input type="number" name="present_days" value="{{ old('present_days', $payslip->present_days) }}" class="form-control" min="0" max="31" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label class="form-label">Jam Lembur</label>
                            <input type="number" step="0.5" name="overtime_hours" value="{{ old('overtime_hours', $payslip->overtime_hours ?? 0) }}" class="form-control" min="0">
                        </div>
                    </div>
                </div>

                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-success text-uppercase mb-3" style="letter-spacing:.05em">Pendapatan</h6>
                        @foreach (Payslip::EARNINGS as $field => $label)
                            <div class="form-group mb-2">
                                <label class="form-label small mb-1">{{ $label }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" inputmode="numeric" name="{{ $field }}" id="{{ $field }}" value="{{ $rp($field) }}" class="form-control rupiah earning text-end @error($field) is-invalid @enderror">
                                </div>
                            </div>
                        @endforeach
                        <div class="manual-items mt-3" data-type="earning">
                            <div class="small fw-semibold text-muted mb-1">Komponen Pendapatan lainnya (input manual)</div>
                            <div class="manual-rows">
                                @foreach ($manualItems['earning'] as $i => $item)
                                    @include('backend.payslips._item-row', ['type' => 'earning', 'index' => $i, 'item' => $item])
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success btn-add-item mt-1"><i class="feather icon-plus"></i> Tambah Komponen Pendapatan</button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-danger text-uppercase mb-0" style="letter-spacing:.05em">Potongan</h6>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="bpjs_auto" id="bpjs_auto" value="1" {{ $bpjsAuto ? 'checked' : '' }}>
                                <label class="form-check-label small" for="bpjs_auto">BPJS otomatis</label>
                            </div>
                        </div>
                        <div class="small text-muted mb-2" id="bpjs-info">
                            Kesehatan {{ config('payroll.bpjs.kesehatan_rate') }}% · JHT {{ config('payroll.bpjs.jht_rate') }}% · JP {{ config('payroll.bpjs.jp_rate') }}% dari dasar upah
                            <b>Rp <span id="bpjs-base">0</span></b> (gaji pokok + tunj. jabatan + tunj. tempat tinggal)
                        </div>
                        @foreach (Payslip::DEDUCTIONS as $field => $label)
                            <div class="form-group mb-2">
                                @if ($field === 'pph21')
                                    <div class="d-flex justify-content-between align-items-center mt-3 mb-1">
                                        <label class="form-label small mb-0">{{ $label }}</label>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" name="pph21_auto" id="pph21_auto" value="1" {{ $pphAuto ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="pph21_auto">PPh 21 otomatis</label>
                                        </div>
                                    </div>
                                @else
                                    <label class="form-label small mb-1">{{ $label }}</label>
                                @endif
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" inputmode="numeric" name="{{ $field }}" id="{{ $field }}" value="{{ $rp($field) }}" class="form-control rupiah deduction text-end @error($field) is-invalid @enderror" @if ((in_array($field, $bpjsFields) && $bpjsAuto) || ($field === 'pph21' && $pphAuto)) readonly @endif>
                                </div>
                                @if ($field === 'pph21')
                                    <div class="small text-muted mt-1" id="pph21-info"></div>
                                    <div class="small text-danger mt-1 d-none" id="pph21-refund"></div>
                                @endif
                            </div>
                        @endforeach
                        <div class="manual-items mt-3" data-type="deduction">
                            <div class="small fw-semibold text-muted mb-1">Komponen Potongan lainnya (input manual)</div>
                            <div class="manual-rows">
                                @foreach ($manualItems['deduction'] as $i => $item)
                                    @include('backend.payslips._item-row', ['type' => 'deduction', 'index' => $i, 'item' => $item])
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-add-item mt-1"><i class="feather icon-plus"></i> Tambah Komponen Potongan</button>
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3">
                    <label class="form-label">Catatan (tercetak di slip)</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Opsional">{{ old('notes', $payslip->notes) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card" style="position:sticky;top:90px">
            <div class="card-body">
                <h6 class="text-muted text-uppercase mb-3" style="letter-spacing:.05em">Ringkasan</h6>
                <div class="d-flex justify-content-between mb-2"><span>Total Pendapatan</span><b class="text-success" id="sum-earnings">Rp 0</b></div>
                <div class="d-flex justify-content-between mb-2"><span>Total Potongan</span><b class="text-danger" id="sum-deductions">Rp 0</b></div>
                <hr>
                <div class="text-muted small">Take Home Pay</div>
                <div class="fs-4 fw-bold text-primary mb-3" id="sum-net">Rp 0</div>

                @if ($isNew)
                    <button type="submit" name="action" value="draft" class="btn btn-outline-primary w-100 mb-2">Simpan sebagai Draft</button>
                    <button type="submit" name="action" value="publish" class="btn btn-primary w-100 mb-2">Simpan &amp; Terbitkan</button>
                @else
                    <button type="submit" class="btn btn-primary w-100 mb-2">Simpan Perubahan</button>
                @endif
                <a href="{{ route('admin.payslips.index', ['tahun' => $payslip->period_year, 'bulan' => $payslip->period_month]) }}" class="btn btn-outline-secondary w-100">Batal</a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    @include('backend.payslips._rupiah-script')
    <script>
        (function () {
            const bpjsCfg = @json(config('payroll.bpjs'));
            const val = id => window.rupiahToInt(document.getElementById(id).value);
            const set = (id, v) => { document.getElementById(id).value = window.formatRupiah(Math.round(v)); };

            function recalc() {
                let earn = 0, ded = 0;
                document.querySelectorAll('.earning').forEach(el => earn += window.rupiahToInt(el.value));
                document.querySelectorAll('.deduction').forEach(el => ded += window.rupiahToInt(el.value));
                document.getElementById('sum-earnings').textContent = 'Rp ' + window.formatRupiah(earn);
                document.getElementById('sum-deductions').textContent = 'Rp ' + window.formatRupiah(ded);
                const net = document.getElementById('sum-net');
                net.textContent = (earn - ded < 0 ? '- ' : '') + 'Rp ' + window.formatRupiah(Math.abs(earn - ded));
                net.classList.toggle('text-danger', earn - ded < 0);
            }

            const bpjsAuto = document.getElementById('bpjs_auto');
            const bpjsFields = ['bpjs_kesehatan', 'bpjs_jht', 'bpjs_jp'];
            const bpjsBaseFields = ['gaji_pokok', 'tunjangan_jabatan', 'tunjangan_tempat_tinggal'];

            function calcBpjs() {
                const base = bpjsBaseFields.reduce((sum, id) => sum + val(id), 0);
                document.getElementById('bpjs-base').textContent = window.formatRupiah(base);
                if (! bpjsAuto.checked) return;
                set('bpjs_kesehatan', Math.min(base, bpjsCfg.kesehatan_cap) * bpjsCfg.kesehatan_rate / 100);
                set('bpjs_jht', base * bpjsCfg.jht_rate / 100);
                set('bpjs_jp', Math.min(base, bpjsCfg.jp_cap) * bpjsCfg.jp_rate / 100);
                recalc();
            }

            // Mode otomatis: kolom BPJS terkunci & ikut berubah saat dasar upah diubah
            function applyBpjsMode() {
                bpjsFields.forEach(id => {
                    const el = document.getElementById(id);
                    el.readOnly = bpjsAuto.checked;
                    el.classList.toggle('bg-light', bpjsAuto.checked);
                });
                calcBpjs();
            }
            bpjsAuto.addEventListener('change', applyBpjsMode);
            bpjsBaseFields.forEach(id => document.getElementById(id).addEventListener('input', calcBpjs));

            // Saat membuat slip baru, pilih pegawai = isi otomatis komponen tetapnya
            const select = document.getElementById('employee_id');
            select.addEventListener('change', function () {
                const opt = select.selectedOptions[0];
                if (! opt || ! opt.dataset.defaults) return;
                const defaults = JSON.parse(opt.dataset.defaults);
                Object.keys(defaults).forEach(k => set(k, defaults[k]));
                // Pegawai yang tidak ikut BPJS: matikan otomatis & kosongkan iurannya
                bpjsAuto.checked = opt.dataset.bpjs === '1';
                if (! bpjsAuto.checked) {
                    bpjsFields.forEach(k => set(k, 0));
                }
                applyBpjsMode();

                recalc();
            });

            applyBpjsMode();

            // ===== PPh 21 otomatis: hitungan diambil dari server (sumber angka yang sama saat disimpan) =====
            const form = select.closest('form');
            const pphAuto = document.getElementById('pph21_auto');
            const pphInput = document.getElementById('pph21');
            const pphInfo = document.getElementById('pph21-info');
            const pphRefund = document.getElementById('pph21-refund');
            const pphUrl = @json(route('admin.payslips.pph21'));
            const payslipId = @json($payslip->id);
            let pphTimer = null, pphSeq = 0;

            function schedulePph21() {
                if (! pphAuto.checked) return;
                clearTimeout(pphTimer);
                pphTimer = setTimeout(updatePph21, 350);
            }

            async function updatePph21() {
                if (! pphAuto.checked) return;
                if (! select.value) { pphInfo.textContent = 'Pilih pegawai untuk menghitung PPh 21.'; return; }
                const fd = new FormData(form);
                fd.delete('_method');
                if (payslipId) fd.append('payslip_id', payslipId);
                const seq = ++pphSeq;
                pphInfo.textContent = 'Menghitung PPh 21…';
                try {
                    const res = await fetch(pphUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
                    if (! res.ok) throw new Error(res.status);
                    const data = await res.json();
                    if (seq !== pphSeq || ! pphAuto.checked) return;
                    set('pph21', data.pph21);
                    pphInfo.textContent = data.explanation;
                    pphRefund.classList.toggle('d-none', ! data.refund);
                    pphRefund.textContent = data.refund ? 'Lebih potong Rp ' + window.formatRupiah(data.refund) + ' — wajib dikembalikan ke pegawai (tambahkan sebagai komponen pendapatan manual).' : '';
                    recalc();
                } catch (e) {
                    if (seq === pphSeq) pphInfo.textContent = 'Gagal menghitung PPh 21 otomatis. Coba lagi atau isi manual.';
                }
            }

            function applyPphMode() {
                pphInput.readOnly = pphAuto.checked;
                pphInput.classList.toggle('bg-light', pphAuto.checked);
                if (pphAuto.checked) {
                    updatePph21();
                } else {
                    pphInfo.textContent = 'Diisi manual.';
                    pphRefund.classList.add('d-none');
                }
            }

            pphAuto.addEventListener('change', applyPphMode);
            form.addEventListener('input', e => { if (e.target !== pphInput) schedulePph21(); });
            form.addEventListener('change', e => { if (e.target !== pphAuto && e.target !== pphInput) schedulePph21(); });
            form.addEventListener('click', e => { if (e.target.closest('.btn-remove-item')) setTimeout(schedulePph21, 0); });
            applyPphMode();

            // Tambah / hapus baris komponen manual
            const rowTemplate = @json($itemRowTemplate);
            document.querySelectorAll('.manual-items').forEach(function (box) {
                box.querySelector('.btn-add-item').addEventListener('click', function () {
                    const html = rowTemplate.replaceAll('__TYPE__', box.dataset.type).replaceAll('__INDEX__', Date.now())
                        .replaceAll('__AMOUNTCLASS__', box.dataset.type);
                    const rows = box.querySelector('.manual-rows');
                    rows.insertAdjacentHTML('beforeend', html);
                    rows.lastElementChild.querySelector('input').focus();
                });
            });
            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-remove-item');
                if (! btn) return;
                btn.closest('.manual-row').remove();
                recalc();
            });
            document.addEventListener('input', e => { if (e.target.classList.contains('rupiah')) recalc(); });
            recalc();
        })();
    </script>
@endpush
