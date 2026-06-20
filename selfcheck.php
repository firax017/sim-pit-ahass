<?php
require_once 'includes/header.php';
if ($_SESSION['role']!='Mekanik') { echo "<div class='alert alert-danger'>Akses ditolak</div>"; require_once 'includes/footer.php'; exit; }

$tools = $conn->query("SELECT * FROM tools WHERE pit='".$_SESSION['pit']."' ORDER BY kode_tools");
?>

<h4 class="mb-4"><i class="bi bi-clipboard-check"></i> Self-check Tools — <?= $_SESSION['pit'] ?></h4>
<p class="text-muted">Tanggal: <?= date('d M Y') ?> | Shift: Pagi (07:00–15:00)</p>

<form method="POST" action="proses/selfcheck_proses.php">
  <div class="card">
    <div class="card-header bg-primary text-white">Form Self-check — Input Status V / X / --</div>
    <div class="card-body">
      <div class="alert alert-info">
        <b>V</b> = Ada & Normal &nbsp;|&nbsp; <b>X</b> = Rusak &nbsp;|&nbsp; <b>--</b> = Hilang/Tidak Ada
      </div>

      <?php while ($t = $tools->fetch_assoc()): ?>
      <div class="border rounded p-3 mb-3">
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label class="form-label"><b><?= $t['kode_tools'] ?></b></label>
            <div class="small text-muted"><?= $t['nama_tools'] ?></div>
            <input type="hidden" name="tools[<?= $t['id'] ?>][id]" value="<?= $t['id'] ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="tools[<?= $t['id'] ?>][status]" class="form-select status-select" data-id="<?= $t['id'] ?>" required>
              <option value="">Pilih</option>
              <option value="V">V - Ada & Normal</option>
              <option value="X">X - Rusak</option>
              <option value="--">-- - Hilang</option>
            </select>
          </div>
          <div class="col-md-3 kondisi-box" id="kondisi-<?= $t['id'] ?>" style="display:none;">
            <label class="form-label">Kondisi Fisik</label>
            <select name="tools[<?= $t['id'] ?>][kondisi]" class="form-select">
              <option value="Longgar">Longgar</option>
              <option value="Aus">Aus</option>
              <option value="Retak">Retak</option>
              <option value="Patah">Patah</option>
              <option value="Rusak Parah">Rusak Parah</option>
            </select>
          </div>
          <div class="col-md-2 bisa-box" id="bisa-<?= $t['id'] ?>" style="display:none;">
            <label class="form-label">Bisa Dipakai?</label>
            <select name="tools[<?= $t['id'] ?>][bisa]" class="form-select">
              <option value="Ya">Ya</option>
              <option value="Tidak">Tidak</option>
            </select>
          </div>
          <div class="col-md-2">
            <input type="text" name="tools[<?= $t['id'] ?>][ket]" class="form-control" placeholder="Keterangan">
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <div class="card-footer">
      <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Kirim & Analisis Rule-Based Reasoning</button>
      <button type="reset" class="btn btn-secondary">Reset</button>
    </div>
  </div>
</form>

<script>
document.querySelectorAll('.status-select').forEach(sel => {
  sel.addEventListener('change', function() {
    const id = this.dataset.id;
    const kondisi = document.getElementById('kondisi-'+id);
    const bisa = document.getElementById('bisa-'+id);
    if (this.value == 'X') {
      kondisi.style.display = 'block';
      bisa.style.display = 'block';
    } else {
      kondisi.style.display = 'none';
      bisa.style.display = 'none';
    }
  });
});
</script>

<?php require_once 'includes/footer.php'; ?>