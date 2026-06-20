<?php
require_once 'includes/header.php';
$id = $_GET['id'] ?? 0;
$data = ['id_tools'=>0,'jenis_tindakan'=>'','status_tl'=>'Pending','keterangan'=>'','biaya'=>0,'tanggal_mulai'=>'','tanggal_selesai'=>''];

if ($id) {
    $res = $conn->query("SELECT * FROM tindak_lanjut WHERE id=$id");
    if ($res->num_rows) $data = $res->fetch_assoc();
}
$tools_list = $conn->query("SELECT id, kode_tools, nama_tools FROM tools ORDER BY kode_tools");
?>

<h4 class="mb-4">Form Tindak Lanjut</h4>
<form method="POST" action="proses/tindak_lanjut_proses.php">
  <input type="hidden" name="id" value="<?= $id ?>">
  <div class="card">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label>Tools</label>
          <select name="id_tools" class="form-select" required>
            <option value="">Pilih Tools</option>
            <?php while ($t = $tools_list->fetch_assoc()): ?>
              <option value="<?= $t['id'] ?>" <?= $data['id_tools']==$t['id']?'selected':'' ?>><?= $t['kode_tools'] ?> - <?= $t['nama_tools'] ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label>Jenis Tindakan</label>
          <select name="jenis_tindakan" class="form-select" required>
            <?php foreach (['Perbaikan Internal','Kirim ke Bengkel Luar','Pengadaan Pengganti','Laporan ke Manager','Audit Fisik'] as $j): ?>
              <option <?= $data['jenis_tindakan']==$j?'selected':'' ?>><?= $j ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label>Status</label>
          <select name="status_tl" class="form-select">
            <?php foreach (['Pending','Dalam Proses','Selesai'] as $s): ?>
              <option <?= $data['status_tl']==$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label>Biaya (Rp)</label>
          <input type="number" name="biaya" class="form-control" value="<?= $data['biaya'] ?>">
        </div>
        <div class="col-md-4">
          <label>Tanggal Penyelesaian</label>
          <input type="date" name="tanggal_selesai" class="form-control" value="<?= $data['tanggal_selesai'] ?>">
        </div>
        <div class="col-12">
          <label>Keterangan / Hasil Tindakan</label>
          <textarea name="keterangan" class="form-control" rows="3"><?= $data['keterangan'] ?></textarea>
        </div>
      </div>
    </div>
    <div class="card-footer">
      <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan & Catat ke Audit Trail</button>
      <a href="tindak_lanjut.php" class="btn btn-secondary">Batal</a>
    </div>
  </div>
</form>
<?php require_once 'includes/footer.php'; ?>