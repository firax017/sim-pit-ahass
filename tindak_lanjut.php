<?php
require_once 'includes/header.php';
if ($_SESSION['role']=='Mekanik') { echo "<div class='alert alert-danger'>Akses ditolak</div>"; require_once 'includes/footer.php'; exit; }

$tl = $conn->query("
    SELECT tl.*, t.kode_tools, t.nama_tools, ra.jenis_masalah, ra.rekomendasi, ra.prioritas, ra.rule_dipakai
    FROM tindak_lanjut tl
    JOIN tools t ON tl.id_tools = t.id
    JOIN rule_analysis ra ON ra.id_self_check = (SELECT id FROM self_check WHERE id_tools=t.id ORDER BY id DESC LIMIT 1)
    ORDER BY FIELD(tl.status_tl,'Pending','Dalam Proses','Selesai'), ra.prioritas DESC
");
?>

<h4 class="mb-4"><i class="bi bi-check2-circle"></i> Daftar Tindak Lanjut Tools Bermasalah</h4>

<a href="tindak_lanjut_form.php" class="btn btn-primary mb-3"><i class="bi bi-plus"></i> Tambah Tindak Lanjut</a>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover mb-0">
      <thead class="table-light">
        <tr><th>Kode</th><th>Nama Tools</th><th>Jenis Masalah</th><th>Rule RBR</th><th>Rekomendasi</th><th>Prioritas</th><th>Status</th><th>Aksi</th></tr>
      </thead>
      <tbody>
      <?php while ($r = $tl->fetch_assoc()): ?>
        <tr>
          <td><b><?= $r['kode_tools'] ?></b></td>
          <td><?= $r['nama_tools'] ?></td>
          <td><span class="badge bg-<?= $r['jenis_masalah']=='Kehilangan'?'dark':($r['prioritas']=='Tinggi'?'danger':'warning') ?>"><?= $r['jenis_masalah'] ?></span></td>
          <td><?= $r['rule_dipakai'] ?></td>
          <td><small><?= $r['rekomendasi'] ?></small></td>
          <td><span class="badge bg-dark"><?= $r['prioritas'] ?></span></td>
          <td><span class="badge bg-<?= $r['status_tl']=='Selesai'?'success':($r['status_tl']=='Dalam Proses'?'primary':'secondary') ?>"><?= $r['status_tl'] ?></span></td>
          <td><a href="tindak_lanjut_form.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($tl->num_rows==0): ?><tr><td colspan="8" class="text-center text-muted">Belum ada tindak lanjut</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>