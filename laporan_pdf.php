<!-- Tambahkan di <head> sebelum </head> -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/rangePlugin.js">

<!-- Di dalam body, ganti bagian filter -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Kinerja Inventaris (LKI)</h4>
        <small class="text-muted">AHASS 98 MOTOR (18831) — Jl. Siliwangi No.398, Bandung</small>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <!-- Periode -->
        <select class="form-select" style="width: auto;" id="periodeSelect" onchange="changePeriode()">
            <option value="Harian" <?= $periode == 'Harian' ? 'selected' : '' ?>>Harian</option>
            <option value="Mingguan" <?= $periode == 'Mingguan' ? 'selected' : '' ?>>Mingguan</option>
            <option value="Bulanan" <?= $periode == 'Bulanan' ? 'selected' : '' ?>>Bulanan</option>
            <option value="Custom" <?= isset($_GET['custom_range']) ? 'selected' : '' ?>>Rentang Tanggal</option>
        </select>
        
        <!-- Input Bulan (untuk periode Bulanan) -->
        <input type="month" id="bulanInput" class="form-control" value="<?= $bulan ?>" style="width: auto; <?= $periode != 'Bulanan' && !isset($_GET['custom_range']) ? 'display:none;' : '' ?>" onchange="changeBulan()">
        
        <!-- Input Tanggal Custom (Date Range Picker) -->
        <input type="text" id="dateRangeInput" class="form-control" placeholder="Pilih Rentang Tanggal" style="width: auto; <?= isset($_GET['custom_range']) ? '' : 'display:none;' ?>" readonly>
        
        <!-- Tombol Export PDF -->
        <button class="btn btn-export" onclick="exportToPDF()">
            <i class="bi bi-file-earmark-pdf me-2"></i>Export PDF
        </button>
    </div>
</div>

<!-- Tambahkan script di bawah -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script>
// Inisialisasi Date Range Picker
let dateRangePicker = flatpickr("#dateRangeInput", {
    mode: "range",
    dateFormat: "Y-m-d",
    locale: "id",
    defaultDate: <?= isset($_GET['custom_range']) ? json_encode(explode(',', $_GET['custom_range'])) : 'null' ?>,
    onChange: function(selectedDates) {
        if (selectedDates.length === 2) {
            const startDate = selectedDates[0].toISOString().split('T')[0];
            const endDate = selectedDates[1].toISOString().split('T')[0];
            window.location.href = `?periode=Custom&custom_range=${startDate},${endDate}`;
        }
    }
});

function changePeriode() {
    const periode = document.getElementById('periodeSelect').value;
    const bulanInput = document.getElementById('bulanInput');
    const dateRangeInput = document.getElementById('dateRangeInput');
    
    if (periode === 'Bulanan') {
        bulanInput.style.display = 'block';
        dateRangeInput.style.display = 'none';
        window.location.href = `?periode=${periode}&bulan=${bulanInput.value}`;
    } else if (periode === 'Custom') {
        bulanInput.style.display = 'none';
        dateRangeInput.style.display = 'block';
        dateRangePicker.open();
    } else {
        bulanInput.style.display = 'none';
        dateRangeInput.style.display = 'none';
        window.location.href = `?periode=${periode}`;
    }
}

function changeBulan() {
    const bulan = document.getElementById('bulanInput').value;
    const periode = document.getElementById('periodeSelect').value;
    window.location.href = `?periode=${periode}&bulan=${bulan}`;
}

function exportToPDF() {
    const periode = document.getElementById('periodeSelect').value;
    const bulan = document.getElementById('bulanInput').value;
    const dateRangeValue = document.getElementById('dateRangeInput').value;
    
    let url = 'laporan_pdf.php?';
    
    if (periode === 'Custom' && dateRangePicker.selectedDates.length === 2) {
        const startDate = dateRangePicker.selectedDates[0].toISOString().split('T')[0];
        const endDate = dateRangePicker.selectedDates[1].toISOString().split('T')[0];
        url += `start_date=${startDate}&end_date=${endDate}&periode=Custom`;
    } else if (periode === 'Bulanan') {
        url += `bulan=${bulan}&periode=Bulanan`;
    } else {
        url += `periode=${periode}`;
        if (bulan) url += `&bulan=${bulan}`;
    }
    
    // Tampilkan loading
    const btn = document.querySelector('.btn-export');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Generating...';
    btn.disabled = true;
    
    // Buka PDF di tab baru
    window.open(url, '_blank');
    
    // Kembalikan tombol
    setTimeout(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }, 2000);
}
</script>