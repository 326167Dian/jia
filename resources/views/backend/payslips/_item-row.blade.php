@php
    $amountClass = $type === 'deduction' ? 'deduction' : ($type === 'earning' ? 'earning' : '__AMOUNTCLASS__');
@endphp
<div class="manual-row d-flex gap-1 mb-1">
    <input type="text" name="items[{{ $type }}][{{ $index }}][name]" value="{{ $item['name'] ?? '' }}" class="form-control form-control-sm" placeholder="Nama komponen" maxlength="100" style="flex:1 1 55%">
    <div class="input-group input-group-sm" style="flex:1 1 45%">
        <span class="input-group-text">Rp</span>
        <input type="text" inputmode="numeric" name="items[{{ $type }}][{{ $index }}][amount]" value="{{ ($item['amount'] ?? '') === '' ? '' : number_format((int) preg_replace('/\D/', '', (string) $item['amount']), 0, ',', '.') }}" placeholder="0" class="form-control rupiah text-end {{ $amountClass }}">
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary btn-remove-item" title="Hapus"><i class="feather icon-x"></i></button>
</div>
