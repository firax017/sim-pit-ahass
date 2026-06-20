<?php
require_once 'includes/header.php';
if ($_SESSION['role']!='Admin') { 
    echo "<div class='alert alert-danger'>Akses ditolak - Hanya Admin yang dapat mengakses halaman ini</div>"; 
    require_once 'includes/footer.php'; 
    exit; 
}

$users = $conn->query("SELECT * FROM users ORDER BY role, nama");
$pits = $conn->query("SELECT nama_pit FROM pits UNION SELECT 'Semua' ORDER BY nama_pit");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4><i class="bi bi-people"></i> Manajemen Pengguna</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
        <i class="bi bi-plus-circle"></i> Tambah User Baru
    </button>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="5%">#</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Pit</th>
                        <th>Status</th>
                        <th width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $i = 1;
                while ($u = $users->fetch_assoc()): 
                ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= htmlspecialchars($u['nama']) ?></strong></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td>
                            <span class="badge bg-<?= $u['role']=='Admin'?'danger':($u['role']=='Kepala Mekanik'?'primary':'success') ?>">
                                <?= $u['role'] ?>
                            </span>
                        </td>
                        <td><?= $u['pit'] ?? '-' ?></td>
                        <td>
                            <span class="badge bg-<?= $u['status']=='Aktif'?'success':'secondary' ?>">
                                <?= $u['status'] ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editUser(<?= $u['id'] ?>, '<?= htmlspecialchars($u['nama'], ENT_QUOTES) ?>', '<?= $u['username'] ?>', '<?= $u['role'] ?>', '<?= $u['pit'] ?? '' ?>', '<?= $u['status'] ?>')">
                                <i class="bi bi-pencil"></i> Edit
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="proses/user_proses.php?action=add">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus"></i> Tambah User Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required placeholder="Contoh: Budi Santoso">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" required placeholder="Contoh: mekanik6">
                        <small class="text-muted">Username harus unik (tidak boleh sama)</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter">
                        <small class="text-muted">Password default: pass123</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="">Pilih Role</option>
                            <option value="Mekanik">Mekanik</option>
                            <option value="Kepala Mekanik">Kepala Mekanik</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pit</label>
                        <select name="pit" class="form-select">
                            <option value="">Pilih Pit</option>
                            <?php 
                            $pits->data_seek(0);
                            while ($p = $pits->fetch_assoc()): 
                            ?>
                                <option value="<?= $p['nama_pit'] ?>"><?= $p['nama_pit'] ?></option>
                            <?php endwhile; ?>
                        </select>
                        <small class="text-muted">Kosongkan jika Admin</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="proses/user_proses.php?action=edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                        <small class="text-muted">Kosongkan jika password tidak diubah</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="Mekanik">Mekanik</option>
                            <option value="Kepala Mekanik">Kepala Mekanik</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pit</label>
                        <select name="pit" id="edit_pit" class="form-select">
                            <option value="">Pilih Pit</option>
                            <?php 
                            $pits->data_seek(0);
                            while ($p = $pits->fetch_assoc()): 
                            ?>
                                <option value="<?= $p['nama_pit'] ?>"><?= $p['nama_pit'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-save"></i> Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editUser(id, nama, username, role, pit, status) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_pit').value = pit;
    document.getElementById('edit_status').value = status;
    
    var modal = new bootstrap.Modal(document.getElementById('modalEdit'));
    modal.show();
}
</script>

<?php require_once 'includes/footer.php'; ?>