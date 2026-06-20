<?php
require_once 'includes/header.php';

// Filter Periode
$periode = $_GET['periode'] ?? 'Bulanan';
$bulan   = $_GET['bulan']   ?? date('Y-m');

// Jika periode Custom, ambil rentang tanggal
$custom_range = $_GET['custom_range'] ?? null;
$start_date   = null;
$end_date     = null;
if ($periode === 'Custom' && $custom_range) {
    [$start_date, $end_date] = explode(',', $custom_range);
    $start_date = trim($start_date);
    $end_date   = trim($end_date);
}

// ============================================================
// Kondisi WHERE berdasarkan periode yang dipilih
// ============================================================
if ($periode === 'Bulanan') {
    $where_sc = "DATE_FORMAT(sc.tanggal, '%Y-%m') = '$bulan'";
} elseif ($periode === 'Mingguan') {
    $where_sc = "YEARWEEK(sc.tanggal, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($periode === 'Harian') {
    $where_sc = "DATE(sc.tanggal) = CURDATE()";
} elseif ($periode === 'Custom' && $start_date && $end_date) {
    $where_sc = "DATE(sc.tanggal) BETWEEN '$start_date' AND '$end_date'";
} else {
    $where_sc = "DATE_FORMAT(sc.tanggal, '%Y-%m') = '$bulan'";
}

// ============================================================
// Query Statistik
// ============================================================
$stat = $conn->query("
    SELECT 
        COUNT(DISTINCT sc.id) AS total_selfcheck,
        ROUND(SUM(CASE WHEN ra.jenis_masalah = 'Normal' THEN 1 ELSE 0 END)
              / NULLIF(COUNT(*), 0) * 100, 0) AS readiness,
        COUNT(DISTINCT tl.id) AS total_tl,
        SUM(CASE WHEN tl.status_tl = 'Selesai' THEN 1 ELSE 0 END) AS tl_selesai
    FROM self_check sc
    LEFT JOIN rule_analysis  ra ON sc.id = ra.id_self_check
    LEFT JOIN tindak_lanjut  tl ON sc.id_tools = tl.id_tools
    WHERE $where_sc
")->fetch_assoc();

// ============================================================
// Query Rekap RBR
// ============================================================
$rekap_rbr = $conn->query("
    SELECT ra.rule_dipakai,
           CASE
               WHEN ra.rule_dipakai = 'Rule 1' THEN 'Status = V'
               WHEN ra.rule_dipakai = 'Rule 2' THEN 'Status = X, Kondisi Ringan, Bisa Pakai = Ya'
               WHEN ra.rule_dipakai = 'Rule 3' THEN 'Status = X, Kondisi Parah, Bisa Pakai = Tidak'
               WHEN ra.rule_dipakai = 'Rule 4' THEN 'Status = --'
           END AS kondisi_input,
           ra.jenis_masalah,
           COUNT(*)       AS jumlah,
           ra.prioritas,
           ra.rekomendasi
    FROM rule_analysis ra
    JOIN self_check sc ON ra.id_self_check = sc.id
    WHERE $where_sc
    GROUP BY ra.rule_dipakai, ra.jenis_masalah
    ORDER BY ra.rule_dipakai
");

// ============================================================
// Query Rekap Per Mekanik
// ============================================================
$rekap_mekanik = $conn->query("
    SELECT u.nama, u.pit,
           COUNT(DISTINCT sc.id) AS sesi,
           SUM(CASE WHEN ra.jenis_masalah = 'Normal'      THEN 1 ELSE 0 END) AS normal,
           SUM(CASE WHEN ra.jenis_masalah = 'Rusak Ringan' THEN 1 ELSE 0 END) AS rusak_ringan,
           SUM(CASE WHEN ra.jenis_masalah = 'Rusak Berat'  THEN 1 ELSE 0 END) AS rusak_berat,
           SUM(CASE WHEN ra.jenis_masalah = 'Kehilangan'   THEN 1 ELSE 0 END) AS hilang,
           ROUND(SUM(CASE WHEN ra.jenis_masalah = 'Normal' THEN 1 ELSE 0 END)
                 / NULLIF(COUNT(*), 0) * 100, 0) AS kepatuhan
    FROM users u
    LEFT JOIN self_check sc
           ON u.id = sc.id_user AND $where_sc
    LEFT JOIN rule_analysis ra ON sc.id = ra.id_self_check
    WHERE u.role = 'Mekanik'
    GROUP BY u.id
    ORDER BY kepatuhan DESC
");

// Label periode untuk header & nama file PDF
$label_periode = match($periode) {
    'Harian'  => 'Harian — ' . date('d F Y'),
    'Mingguan'=> 'Mingguan — Pekan ' . date('W Y'),
    'Custom'  => 'Custom: ' . ($start_date ?? '') . ' s/d ' . ($end_date ?? ''),
    default   => 'Bulanan — ' . date('F Y', strtotime($bulan . '-01')),
};
?>

<!-- ============================================================
     LIBRARY: Flatpickr (Date Range Picker) + html2pdf.js
     ============================================================ -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
/* ---- Stat Cards ---- */
.stat-card {
    background: white; border-radius: 12px; padding: 25px;
    text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-top: 4px solid #ff5555; transition: transform 0.3s;
}
.stat-card:hover { transform: translateY(-5px); }
.stat-card h3 { font-size: 36px; font-weight: 800; margin: 10px 0; color: #e53e3e; }
.stat-card small { color: #718096; font-size: 13px; }

/* ---- Tabel Laporan ---- */
.table-laporan {
    background: white; border-radius: 12px; overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 20px;
}
.table-laporan thead {
    background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%);
    color: white;
}
.table-laporan th { font-weight: 600; border: none; padding: 15px; font-size: 13px; }
.table-laporan td { padding: 12px 15px; vertical-align: middle; }

/* ---- Tombol Export ---- */
.btn-export {
    background: #48bb78; border: none; color: white;
    padding: 10px 20px; border-radius: 8px; font-weight: 600;
    cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
    transition: background 0.2s;
}
.btn-export:hover    { background: #38a169; color: white; }
.btn-export:disabled { background: #a0aec0; cursor: not-allowed; }

/* ---- Sembunyikan elemen saat PDF ---- */
.no-print { /* dipakai via JS, bukan @media print */ }

/* ---- Header & Footer khusus PDF (tersembunyi di layar) ---- */
#pdf-header, #pdf-footer { display: none; }
</style>

<!-- ============================================================
     HEADER HALAMAN
     ============================================================ -->
<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4><i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Kinerja Inventaris (LKI)</h4>
        <small class="text-muted">AHASS 98 MOTOR (18831) — Jl. Siliwangi No.398, Bandung</small>
    </div>

    <div class="d-flex gap-2 align-items-center">

        <!-- Pilih Periode -->
        <select class="form-select" style="width:auto;" id="periodeSelect" onchange="changePeriode()">
            <option value="Harian"  <?= $periode === 'Harian'  ? 'selected' : '' ?>>Harian</option>
            <option value="Mingguan"<?= $periode === 'Mingguan'? 'selected' : '' ?>>Mingguan</option>
            <option value="Bulanan" <?= $periode === 'Bulanan' ? 'selected' : '' ?>>Bulanan</option>
            <option value="Custom"  <?= $periode === 'Custom'  ? 'selected' : '' ?>>Rentang Tanggal</option>
        </select>

        <!-- Input Bulan (tampil hanya saat Bulanan) -->
        <input type="month" id="bulanInput" class="form-control" value="<?= $bulan ?>"
               style="width:auto; <?= $periode !== 'Bulanan' ? 'display:none;' : '' ?>"
               onchange="changeBulan()">

        <!-- Input Rentang Tanggal / Flatpickr (tampil hanya saat Custom) -->
        <input type="text" id="dateRangeInput" class="form-control"
               placeholder="Pilih rentang tanggal"
               style="width:220px; <?= $periode !== 'Custom' ? 'display:none;' : '' ?>"
               readonly>

        <!-- Tombol Export PDF -->
        <button class="btn-export" id="btnExportPDF" onclick="exportToPDF()">
            <i class="bi bi-file-earmark-pdf"></i> Export PDF
        </button>
    </div>
</div>

<!-- ============================================================
     KONTEN LAPORAN — dibungkus id="laporan-content" untuk di-PDF
     ============================================================ -->
<div id="laporan-content">

    <!-- Header muncul HANYA saat di-PDF (disembunyikan lewat JS sebelum/setelah export) -->
    <div id="pdf-header" style="text-align:center; margin-bottom:20px;
         padding-bottom:15px; border-bottom:2px solid #ff5555;">
        <h4 style="color:#e53e3e; font-weight:800; margin:0;">
            LAPORAN KINERJA INVENTARIS (LKI)
        </h4>
        <p style="margin:4px 0 0; color:#555; font-size:13px;">
            AHASS 98 MOTOR (18831) — Jl. Siliwangi No.398, Bandung<br>
            Periode: <?= htmlspecialchars($label_periode) ?>
        </p>
        <p style="margin:4px 0 0; color:#888; font-size:12px;">
            Dicetak pada: <?= date('d F Y, H:i') ?> WIB
        </p>
    </div>

    <!-- ---- Stat Cards ---- -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <small>Total Self-check</small>
                <h3><?= $stat['total_selfcheck'] ?? 0 ?></h3>
                <small>sesi self-check periode ini</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small>Rata-rata Tool Readiness</small>
                <h3 style="color:#48bb78;"><?= $stat['readiness'] ?? 0 ?>%</h3>
                <small>tools kondisi normal</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small>Kasus Ditindaklanjuti</small>
                <h3 style="color:#dd6b20;">
                    <?= $stat['tl_selesai'] ?? 0 ?>/<?= $stat['total_tl'] ?? 0 ?>
                </h3>
                <small>
                    efektivitas
                    <?= round(($stat['tl_selesai'] ?? 0) / max(($stat['total_tl'] ?? 1), 1) * 100) ?>%
                </small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small>Nilai Risiko Aset</small>
                <h3 style="color:#e53e3e;">Rp2,4M</h3>
                <small>total tools bermasalah</small>
            </div>
        </div>
    </div>

    <!-- ---- Tabel Rekap RBR ---- -->
    <div class="table-laporan">
        <div class="p-3 border-bottom">
            <h5 class="mb-0"><strong>Rekap Jenis Masalah Berdasarkan Rule RBR</strong></h5>
        </div>
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>RULE RBR</th>
                    <th>KONDISI INPUT</th>
                    <th>JENIS MASALAH</th>
                    <th>JUMLAH KASUS</th>
                    <th>PRIORITAS</th>
                    <th>REKOMENDASI TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($r = $rekap_rbr->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['rule_dipakai']) ?></strong></td>
                    <td><?= htmlspecialchars($r['kondisi_input']) ?></td>
                    <td>
                        <span class="badge bg-<?=
                            $r['jenis_masalah'] === 'Normal'      ? 'success' :
                           ($r['jenis_masalah'] === 'Rusak Ringan'? 'warning' : 'danger')
                        ?>">
                            <?= htmlspecialchars($r['jenis_masalah']) ?>
                        </span>
                    </td>
                    <td><strong><?= $r['jumlah'] ?></strong></td>
                    <td>
                        <span class="badge bg-<?=
                            $r['prioritas'] === 'Rendah' ? 'secondary' :
                           ($r['prioritas'] === 'Sedang' ? 'warning'   : 'danger')
                        ?>">
                            <?= htmlspecialchars($r['prioritas']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($r['rekomendasi']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- ---- Tabel Rekap Mekanik ---- -->
    <div class="table-laporan">
        <div class="p-3 border-bottom">
            <h5 class="mb-0"><strong>Rekap Kepatuhan Self-check Per Mekanik</strong></h5>
        </div>
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>MEKANIK</th>
                    <th>PIT</th>
                    <th>SESI SELF-CHECK</th>
                    <th>NORMAL (V)</th>
                    <th>RUSAK RINGAN</th>
                    <th>RUSAK BERAT</th>
                    <th>HILANG (--)</th>
                    <th>% KEPATUHAN</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($m = $rekap_mekanik->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($m['nama']) ?></strong></td>
                    <td><?= htmlspecialchars($m['pit']) ?></td>
                    <td><?= $m['sesi']        ?? 0 ?></td>
                    <td><?= $m['normal']      ?? 0 ?></td>
                    <td><?= $m['rusak_ringan']?? 0 ?></td>
                    <td><?= $m['rusak_berat'] ?? 0 ?></td>
                    <td><?= $m['hilang']      ?? 0 ?></td>
                    <td>
                        <strong style="color:<?=
                            $m['kepatuhan'] >= 80 ? '#48bb78' :
                           ($m['kepatuhan'] >= 50 ? '#dd6b20' : '#e53e3e')
                        ?>">
                            <?= $m['kepatuhan'] ?? 0 ?>%
                        </strong>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Footer muncul HANYA saat di-PDF -->
    <div id="pdf-footer" style="margin-top:30px; padding-top:15px;
         border-top:1px solid #ddd; font-size:12px; color:#888; text-align:center;">
        <p style="margin:0;">
            Laporan ini digenerate otomatis oleh Sistem SIM-PIT — AHASS 98 MOTOR (18831)
        </p>
        <p style="margin:2px 0 0;">Jl. Siliwangi No.398, Bandung | Kode Bengkel: 18831</p>
    </div>

</div><!-- #laporan-content -->


<!-- ============================================================
     JAVASCRIPT
     ============================================================ -->
<script>
// ------------------------------------------------------------------
// 1. Flatpickr — Date Range Picker
// ------------------------------------------------------------------
const dateRangePicker = flatpickr('#dateRangeInput', {
    mode:       'range',
    dateFormat: 'Y-m-d',
    locale:     'id',
    defaultDate: <?= ($periode === 'Custom' && $custom_range)
                     ? json_encode(explode(',', $custom_range))
                     : 'null' ?>,
    onChange: function (selectedDates) {
        if (selectedDates.length === 2) {
            const start = selectedDates[0].toISOString().slice(0, 10);
            const end   = selectedDates[1].toISOString().slice(0, 10);
            window.location.href = `?periode=Custom&custom_range=${start},${end}`;
        }
    }
});

// ------------------------------------------------------------------
// 2. Ganti Periode
// ------------------------------------------------------------------
function changePeriode() {
    const periode       = document.getElementById('periodeSelect').value;
    const bulanInput    = document.getElementById('bulanInput');
    const dateRangeEl   = document.getElementById('dateRangeInput');

    // Tampil/sembunyikan input yang sesuai
    bulanInput.style.display  = (periode === 'Bulanan') ? 'block' : 'none';
    dateRangeEl.style.display = (periode === 'Custom')  ? 'block' : 'none';

    if (periode === 'Custom') {
        dateRangePicker.open();          // langsung buka kalender
    } else if (periode === 'Bulanan') {
        window.location.href = `?periode=Bulanan&bulan=${bulanInput.value}`;
    } else {
        window.location.href = `?periode=${periode}`;
    }
}

// ------------------------------------------------------------------
// 3. Ganti Bulan (hanya aktif saat Bulanan)
// ------------------------------------------------------------------
function changeBulan() {
    const bulan  = document.getElementById('bulanInput').value;
    const periode = document.getElementById('periodeSelect').value;
    window.location.href = `?periode=${periode}&bulan=${bulan}`;
}

// ------------------------------------------------------------------
// 4. Export PDF menggunakan html2pdf.js
// ------------------------------------------------------------------
function exportToPDF() {
    const btn     = document.getElementById('btnExportPDF');
    const header  = document.getElementById('pdf-header');
    const footer  = document.getElementById('pdf-footer');
    const element = document.getElementById('laporan-content');

    // Tampilkan header & footer PDF
    header.style.display = 'block';
    footer.style.display = 'block';

    // Nonaktifkan tombol selama proses
    btn.disabled    = true;
    btn.innerHTML   = '<i class="bi bi-hourglass-split"></i> Memproses...';

    // Buat nama file dari periode yang aktif
    const periode = document.getElementById('periodeSelect').value;
    const bulan   = document.getElementById('bulanInput').value;
    const drVal   = dateRangePicker.selectedDates;
    let   suffix  = bulan;
    if (periode === 'Custom' && drVal.length === 2) {
        suffix = drVal[0].toISOString().slice(0,10) + '_sd_' + drVal[1].toISOString().slice(0,10);
    } else if (periode !== 'Bulanan') {
        suffix = new Date().toISOString().slice(0,10);
    }

    const opt = {
        margin:      [10, 10, 10, 10],
        filename:    `LKI_AHASS_${suffix}.pdf`,
        image:       { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, logging: false },
        jsPDF:       { unit: 'mm', format: 'a4', orientation: 'landscape' },
        pagebreak:   { mode: ['avoid-all', 'css'] }
    };

    html2pdf()
        .set(opt)
        .from(element)
        .save()
        .then(() => {
            // Sembunyikan kembali setelah selesai
            header.style.display = 'none';
            footer.style.display = 'none';
            btn.disabled   = false;
            btn.innerHTML  = '<i class="bi bi-file-earmark-pdf"></i> Export PDF';
        })
        .catch(err => {
            console.error('Export PDF gagal:', err);
            header.style.display = 'none';
            footer.style.display = 'none';
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-file-earmark-pdf"></i> Export PDF';
            alert('Gagal mengekspor PDF. Silakan coba lagi.');
        });
}
</script>

<?php require_once 'includes/footer.php'; ?>
