<?php
$page_title = "Dashboard";
require_once 'includes/header.php';

// Statistik
$stat = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM tools) as total_tools,
        (SELECT COUNT(*) FROM rule_analysis ra JOIN self_check sc ON ra.id_self_check=sc.id WHERE ra.jenis_masalah='Normal' AND sc.tanggal=CURDATE()) as normal,
        (SELECT COUNT(*) FROM rule_analysis ra JOIN self_check sc ON ra.id_self_check=sc.id WHERE ra.jenis_masalah='Rusak Ringan' AND sc.tanggal=CURDATE()) as rusak_ringan,
        (SELECT COUNT(*) FROM rule_analysis ra JOIN self_check sc ON ra.id_self_check=sc.id WHERE ra.jenis_masalah IN ('Rusak Berat','Kehilangan') AND sc.tanggal=CURDATE()) as kritis,
        (SELECT COUNT(DISTINCT id_user) FROM self_check WHERE tanggal=CURDATE()) as mekanik_aktif
")->fetch_assoc();

// Alert terbaru
$alerts = $conn->query("
    SELECT ra.*, sc.id_tools, t.kode_tools, t.nama_tools, sc.pit, u.nama as mekanik, ra.created_at
    FROM rule_analysis ra
    JOIN self_check sc ON ra.id_self_check = sc.id
    JOIN tools t ON sc.id_tools = t.id
    JOIN users u ON sc.id_user = u.id
    WHERE ra.alert_status = 'TRUE'
    ORDER BY ra.created_at DESC LIMIT 10
");
?>

<h4 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard Monitoring Real-time</h4>

<!-- Statistik Cards -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card card-stat bg-white p-3">
      <div class="text-muted small">Total Tools Aktif</div>
      <h3 class="text-primary mb-0"><?= $stat['total_tools'] ?></h3>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card card-stat bg-white p-3">
      <div class="text-muted small">Normal (V)</div>
      <h3 class="text-success mb-0"><?= $stat['normal'] ?></h3>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card card-stat bg-white p-3">
      <div class="text-muted small">Rusak Ringan</div>
      <h3 class="text-warning mb-0"><?= $stat['rusak_ringan'] ?></h3>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card card-stat bg-white p-3">
      <div class="text-muted small">Kritis (Berat/Hilang)</div>
      <h3 class="text-danger mb-0"><?= $stat['kritis'] ?></h3>
    </div>
  </div>
</div>

<!-- Alert Real-time -->
<div class="card mb-4">
  <div class="card-header bg-danger text-white"><i class="bi bi-bell-fill"></i> Alert Real-time</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Tools</th>
          <th>Pit</th>
          <th>Mekanik</th>
          <th>Jenis Masalah</th>
          <th>Rekomendasi Tindakan</th>
          <th>Prioritas</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($a = $alerts->fetch_assoc()): ?>
        <tr>
          <td><?= date('H:i', strtotime($a['created_at'])) ?></td>
          <td><b><?= $a['kode_tools'] ?></b><br><small><?= $a['nama_tools'] ?></small></td>
          <td><?= $a['pit'] ?></td>
          <td><?= $a['mekanik'] ?></td>
          <td><span class="badge bg-<?= $a['prioritas']=='Tinggi'?'danger':'warning' ?>"><?= $a['jenis_masalah'] ?></span></td>
          <td><?= $a['rekomendasi'] ?></td>
          <td><span class="badge bg-dark"><?= $a['prioritas'] ?></span></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($alerts->num_rows==0): ?><tr><td colspan="7" class="text-center text-muted">Tidak ada alert aktif</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Rekap Self-check Hari Ini -->
<div class="card">
  <div class="card-header bg-primary text-white"><i class="bi bi-clipboard-check"></i> Rekap Self-check Hari Ini</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th>Mekanik</th><th>Pit</th><th>Total Cek</th><th>Normal (V)</th><th>Masalah (X/--)</th><th>Status</th></tr></thead>
      <tbody>
      <?php
      $rekap = $conn->query("
        SELECT u.nama, u.pit, 
          COUNT(sc.id) as total,
          SUM(CASE WHEN sc.status_tools='V' THEN 1 ELSE 0 END) as normal,
          SUM(CASE WHEN sc.status_tools IN ('X','--') THEN 1 ELSE 0 END) as masalah
        FROM users u
        LEFT JOIN self_check sc ON u.id = sc.id_user AND sc.tanggal = CURDATE()
        WHERE u.role='Mekanik'
        GROUP BY u.id
      ");
      while ($r = $rekap->fetch_assoc()): ?>
        <tr>
          <td><?= $r['nama'] ?></td>
          <td><?= $r['pit'] ?></td>
          <td><?= $r['total'] ?></td>
          <td><?= $r['normal'] ?></td>
          <td><?= $r['masalah'] ?></td>
          <td>
            <?php if ($r['total']==0): ?>
              <span class="badge bg-secondary">Belum Self-check</span>
            <?php elseif ($r['masalah']>0): ?>
              <span class="badge bg-danger">Ada Masalah</span>
            <?php else: ?>
              <span class="badge bg-success">Semua Normal</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>