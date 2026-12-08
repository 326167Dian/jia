<script>
    // Format input nominal menjadi 1.500.000 saat diketik
    window.rupiahToInt = function (value) {
        return parseInt(String(value || '').replace(/\D/g, ''), 10) || 0;
    };
    window.formatRupiah = function (value) {
        return new Intl.NumberFormat('id-ID').format(value || 0);
    };
    // Klik kolom nominal yang masih 0 langsung dikosongkan agar mudah diketik
    document.addEventListener('focusin', function (e) {
        if (e.target.classList.contains('rupiah') && ! e.target.readOnly && window.rupiahToInt(e.target.value) === 0) {
            e.target.value = '';
        }
    });
    document.addEventListener('input', function (e) {
        if (! e.target.classList.contains('rupiah')) return;
        const el = e.target;
        const digitsBefore = el.value.slice(0, el.selectionStart).replace(/\D/g, '').length;
        el.value = window.formatRupiah(window.rupiahToInt(el.value));
        let pos = 0, seen = 0;
        while (pos < el.value.length && seen < digitsBefore) {
            if (/\d/.test(el.value[pos])) seen++;
            pos++;
        }
        el.setSelectionRange(pos, pos);
    });
</script>
