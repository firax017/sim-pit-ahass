<?php
require_once 'includes/header.php';

// Filter
$status_filter = $_GET['status'] ?? 'Semua';
$kategori_filter = $_GET['kategori'] ?? 'Semua';
$search = $_GET['search'] ?? '';

$sql = "SELECT t.*, 
        ra.jenis_masalah,
        MAX(sc.tanggal) as terakhir_cek
        FROM tools t
        LEFT JOIN self_check sc ON t.id = sc.id_tools
        LEFT JOIN rule_analysis ra ON sc.id = ra.id_self_check
        WHERE 1=1";

if ($status_filter != 'Semua') {
    $sql .= " AND t.status_akhir = '$status_filter'";
}
if ($kategori_filter != 'Semua') {
    $sql .= " AND t.kategori = '$kategori_filter'";
}
if (!empty($search)) {
    $sql .= " AND (t.kode_tools LIKE '%$search%' OR t.nama_tools LIKE '%$search%')";
}

$sql .= " GROUP BY t.id ORDER BY t.kode_tools";
$tools = $conn->query($sql);
?>

<style>
.filter-section {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(255, 85, 85, 0.1);
}
.table-tools {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.table-tools thead {
    background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%);
    color: white;
}
.table-tools th {
    font-weight: 600;
    border: none;
    padding: 15px;
    font-size: 13px;
    text-transform: uppercase;
}
.table-tools td {
    padding: 12px 15px;
    vertical-align: middle;
    font-size: 14px;
}
.table-tools tbody tr:hover {
    background: #fff5f5 !important;
}
.badge-status-v { background: #c6f6d5; color: #22543d; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
.badge-status-x { background: #feebc8; color: #744210; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
.badge-status-hilang { background: #fed7d7; color: #742a2a; padding: 6px 12px; border-radius: 20px; font-weight: 600; }
.btn-tambah {
    background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%);
    border: none;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 600;
}
.btn-tambah:hover {
    background: linear-gradient(135deg, #ff7777 0%, #ff5555 100%);
    color: white;
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="bi bi-box-seam me-2"></i>Data Master Tools</h4>
    <button class="btn btn-tambah" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-circle me-2"></i>Tambah
    </button>
</div>

<div class="filter-section">
    <form method="GET" class="row g-3">
        <div class="col-md-3">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="Semua" <?= $status_filter == 'Semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="V" <?= $status_filter == 'V' ? 'selected' : '' ?>>Normal (V)</option>
                <option value="X" <?= $status_filter == 'X' ? 'selected' : '' ?>>Rusak (X)</option>
                <option value="--" <?= $status_filter == '--' ? 'selected' : '' ?>>Hilang (--)</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="kategori" class="form-select" onchange="this.form.submit()">
                <option value="Semua" <?= $kategori_filter == 'Semua' ? 'selected' : '' ?>>Semua Kategori</option>
                <option value="Mechanic Truster Tools Set" <?= $kategori_filter == 'Mechanic Truster Tools Set' ? 'selected' : '' ?>>Mechanic Truster Tools Set</option>
                <option value="Measurement & Diagnostic Tools" <?= $kategori_filter == 'Measurement & Diagnostic Tools' ? 'selected' : '' ?>>Measurement & Diagnostic Tools</option>
                <option value="Special Tools" <?= $kategori_filter == 'Special Tools' ? 'selected' : '' ?>>Special Tools</option>
            </select>
        </div>
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Cari tools..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-2"></i>Cari
            </button>
        </div>
    </form>
</div>

<div class="table-tools">
    <table class="table table-hover mb-0">
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="12%">KODE</th>
                <th>NAMA TOOLS</th>
                <th width="15%">KATEGORI</th>
                <th width="8%">PIT</th>
                <th width="12%">STATUS V/X/--</th>
                <th width="15%">KONDISI RBR</th>
                <th width="12%">TERAKHIR CEK</th>
                <th width="10%">AKSI</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            while ($t = $tools->fetch_assoc()): 
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><strong><?= htmlspecialchars($t['kode_tools']) ?></strong></td>
                <td><?= htmlspecialchars($t['nama_tools']) ?></td>
                <td><small><?= htmlspecialchars($t['kategori']) ?></small></td>
                <td><?= htmlspecialchars($t['pit']) ?></td>
                <td>
                    <?php if ($t['status_akhir'] == 'V'): ?>
                        <span class="badge-status-v">V</span>
                    <?php elseif ($t['status_akhir'] == 'X'): ?>
                        <span class="badge-status-x">X</span>
                    <?php else: ?>
                        <span class="badge-status-hilang">--</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($t['jenis_masalah']): ?>
                        <span class="badge bg-<?= $t['jenis_masalah'] == 'Normal' ? 'success' : ($t['jenis_masalah'] == 'Rusak Ringan' ? 'warning' : 'danger') ?>">
                            <?= htmlspecialchars($t['jenis_masalah']) ?>
                        </span>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td><?= $t['terakhir_cek'] ? date('d M Y', strtotime($t['terakhir_cek'])) : '-' ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" 
                            onclick="lihatDetail(<?= $t['id'] ?>, '<?= htmlspecialchars($t['kode_tools'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['nama_tools'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['kategori'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['pit'], ENT_QUOTES) ?>', '<?= $t['status_akhir'] ?>')" 
                            title="Lihat Detail">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning" 
                            onclick="editTools(<?= $t['id'] ?>, '<?= htmlspecialchars($t['kode_tools'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['nama_tools'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['kategori'], ENT_QUOTES) ?>', '<?= htmlspecialchars($t['pit'], ENT_QUOTES) ?>')" 
                            title="Edit">
                        <i class="bi bi-pencil"></i>
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Modal Tambah Tools (SUDAH DIPERBAIKI - ada ?action=add) -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="proses/tools_proses.php?action=add">
                <div class="modal-header" style="background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%); color: white;">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Data Tools</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode Tools</label>
                        <input type="text" name="kode" class="form-control" required placeholder="Contoh: TL-MT-001">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Tools</label>
                        <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap tools">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <option value="">Pilih Kategori</option>
                            <option value="Mechanic Truster Tools Set">Mechanic Truster Tools Set</option>
                            <option value="Measurement & Diagnostic Tools">Measurement & Diagnostic Tools</option>
                            <option value="Special Tools">Special Tools</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pit</label>
                        <select name="pit" class="form-select" required>
                            <option value="">Pilih Pit</option>
                            <?php for ($i=1; $i<=5; $i++): ?>
                            <option value="Pit <?= $i ?>">Pit <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Spesifikasi</label>
                        <textarea name="spesifikasi" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-tambah">Simpan Tools</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Tools -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%); color: white;">
                <h5 class="modal-title"><i class="bi bi-box-seam me-2"></i>Detail Tools</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">Kode Tools</th>
                        <td id="detail_kode">-</td>
                    </tr>
                    <tr>
                        <th>Nama Tools</th>
                        <td id="detail_nama">-</td>
                    </tr>
                    <tr>
                        <th>Kategori</th>
                        <td id="detail_kategori">-</td>
                    </tr>
                    <tr>
                        <th>Pit</th>
                        <td id="detail_pit">-</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td id="detail_status">-</td>
                    </tr>
                    <tr>
                        <th>Terakhir Cek</th>
                        <td id="detail_cek">-</td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Tools -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="proses/tools_proses.php?action=edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header" style="background: linear-gradient(135deg, #ff7777 0%, #ff5555 100%); color: white;">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Data Tools</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode Tools</label>
                        <input type="text" name="kode" id="edit_kode" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Tools</label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" id="edit_kategori" class="form-select" required>
                            <option value="Mechanic Truster Tools Set">Mechanic Truster Tools Set</option>
                            <option value="Measurement & Diagnostic Tools">Measurement & Diagnostic Tools</option>
                            <option value="Special Tools">Special Tools</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pit</label>
                        <select name="pit" id="edit_pit" class="form-select" required>
                            <option value="Pit 1">Pit 1</option>
                            <option value="Pit 2">Pit 2</option>
                            <option value="Pit 3">Pit 3</option>
                            <option value="Pit 4">Pit 4</option>
                            <option value="Pit 5">Pit 5</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn" style="background: #ff5555; color: white;">Update Tools</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function lihatDetail(id, kode, nama, kategori, pit, status) {
    document.getElementById('detail_kode').textContent = kode;
    document.getElementById('detail_nama').textContent = nama;
    document.getElementById('detail_kategori').textContent = kategori;
    document.getElementById('detail_pit').textContent = pit;
    
    let statusText = '';
    let statusClass = '';
    if (status === 'V') {
        statusText = 'Normal (V)';
        statusClass = 'text-success';
    } else if (status === 'X') {
        statusText = 'Rusak (X)';
        statusClass = 'text-warning';
    } else {
        statusText = 'Hilang (--)';
        statusClass = 'text-danger';
    }
    
    const statusEl = document.getElementById('detail_status');
    statusEl.textContent = statusText;
    statusEl.className = statusClass;
    statusEl.style.fontWeight = 'bold';
    
    var modal = new bootstrap.Modal(document.getElementById('modalDetail'));
    modal.show();
}

function editTools(id, kode, nama, kategori, pit) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_kode').value = kode;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_kategori').value = kategori;
    document.getElementById('edit_pit').value = pit;
    
    var modal = new bootstrap.Modal(document.getElementById('modalEdit'));
    modal.show();
}
</script>

<?php require_once 'includes/footer.php'; ?>