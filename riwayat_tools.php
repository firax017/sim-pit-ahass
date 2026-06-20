<?php
require_once 'includes/header.php';

// Get filter parameters
$filter_pit = $_GET['filter_pit'] ?? '';
$search = $_GET['search'] ?? '';

// Untuk Mekanik, hanya tampilkan tools di Pit mereka
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$user_pit = $_SESSION['pit'];

$sql = "
    SELECT t.*, 
           MAX(sc.tanggal) as terakhir_cek,
           COUNT(sc.id) as total_cek,
           ra.jenis_masalah,
           ra.rekomendasi
    FROM tools t
    LEFT JOIN self_check sc ON t.id = sc.id_tools
    LEFT JOIN rule_analysis ra ON sc.id = ra.id_self_check
    WHERE 1=1
";

// Jika Mekanik, filter hanya tools di Pit mereka (tidak bisa diubah)
if ($role == 'Mekanik') {
    $sql .= " AND t.pit = '" . $conn->real_escape_string($user_pit) . "'";
} else {
    // Kepala Mekanik & Admin bisa filter pit
    if (!empty($filter_pit)) {
        $sql .= " AND t.pit = '" . $conn->real_escape_string($filter_pit) . "'";
    }
}

// Filter pencarian
if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $sql .= " AND (t.kode_tools LIKE '%$search%' OR t.nama_tools LIKE '%$search%')";
}

$sql .= " GROUP BY t.id ORDER BY t.kode_tools";
$tools = $conn->query($sql);
?>

<style>
.riwayat-header {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(255, 85, 85, 0.1);
}
.filter-section {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(255, 85, 85, 0.1);
}
.input-group-text {
    background-color: white !important;
    border: 2px solid #ffe0e0;
}
.input-group .form-control {
    border: 2px solid #ffe0e0;
    border-left: none !important;
}
.input-group .form-control:focus {
    border-color: #ff5555;
    box-shadow: 0 0 0 0.2rem rgba(255, 85, 85, 0.25);
}
.input-group:focus-within .input-group-text {
    border-color: #ff5555;
}
.card-riwayat {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    margin-bottom: 20px;
    overflow: hidden;
}
.card-riwayat .card-header {
    background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%);
    color: white;
    font-weight: 700;
    padding: 15px 20px;
}
.timeline {
    position: relative;
    padding: 20px;
}
.timeline-item {
    position: relative;
    padding-left: 40px;
    padding-bottom: 30px;
    border-left: 3px solid #ffe0e0;
}
.timeline-item:last-child {
    border-left: none;
}
.timeline-icon {
    position: absolute;
    left: -10px;
    top: 0;
    width: 20px;
    height: 20px;
    background: #ff5555;
    border-radius: 50%;
    border: 3px solid white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}
.timeline-date {
    font-size: 12px;
    color: #718096;
    font-family: monospace;
}
.timeline-content {
    background: #fff5f5;
    border-radius: 8px;
    padding: 15px;
    margin-top: 8px;
}
.empty-state {
    background: white;
    border-radius: 12px;
    padding: 60px 20px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
</style>

<div class="riwayat-header">
    <h4><i class="bi bi-clock-history me-2"></i>Riwayat Tools</h4>
    <p class="mb-0 text-muted">
        <?php if ($role == 'Mekanik'): ?>
            Lacak riwayat pemeriksaan tools di <?= htmlspecialchars($user_pit) ?>
        <?php else: ?>
            Lacak riwayat pemeriksaan dan perbaikan semua tools
        <?php endif; ?>
    </p>
</div>

<!-- FILTER SECTION -->
<div class="filter-section">
    <form method="GET" class="row g-3 align-items-end">
        <?php if ($role != 'Mekanik'): ?>
        <div class="col-md-3">
            <label class="form-label fw-bold">Filter Pit</label>
            <select name="filter_pit" class="form-select" onchange="this.form.submit()">
                <option value="">Semua Pit</option>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <option value="Pit <?= $i ?>" <?= $filter_pit == "Pit $i" ? 'selected' : '' ?>>
                        Pit <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <?php else: ?>
        <div class="col-md-3">
            <label class="form-label fw-bold">Pit</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user_pit) ?>" readonly style="background: #fff5f5; color: #e53e3e; font-weight: 600;">
        </div>
        <?php endif; ?>
        
        <div class="col-md-7">
            <label class="form-label fw-bold">Cari Tools</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" 
                       name="search" 
                       class="form-control" 
                       placeholder="Cari kode / nama tools..."
                       value="<?= htmlspecialchars($search) ?>"
                       onkeyup="if(event.key === 'Enter') this.form.submit()">
            </div>
        </div>
        
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-funnel me-2"></i>Filter
            </button>
        </div>
    </form>
</div>

<!-- DAFTAR RIWAYAT TOOLS -->
<?php if ($tools->num_rows > 0): ?>
    <?php while ($tool = $tools->fetch_assoc()): ?>
    <div class="card-riwayat">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <strong><?= htmlspecialchars($tool['kode_tools']) ?></strong> — <?= htmlspecialchars($tool['nama_tools']) ?>
                <br><small><?= htmlspecialchars($tool['kategori']) ?> | <?= htmlspecialchars($tool['pit']) ?></small>
            </div>
            <div>
                <span class="badge bg-<?= $tool['status_akhir'] == 'V' ? 'success' : ($tool['status_akhir'] == 'X' ? 'warning' : 'danger') ?>">
                    Status: <?= $tool['status_akhir'] ?>
                </span>
                <span class="badge bg-secondary ms-2">
                    Total Cek: <?= $tool['total_cek'] ?>
                </span>
            </div>
        </div>
        <div class="timeline">
            <?php
            $history = $conn->query("
                SELECT sc.*, ra.jenis_masalah, ra.rekomendasi, ra.prioritas, u.nama as mekanik
                FROM self_check sc
                LEFT JOIN rule_analysis ra ON sc.id = ra.id_self_check
                LEFT JOIN users u ON sc.id_user = u.id
                WHERE sc.id_tools = {$tool['id']}
                ORDER BY sc.tanggal DESC, sc.waktu DESC
                LIMIT 10
            ");
            
            if ($history->num_rows > 0):
                while ($h = $history->fetch_assoc()):
            ?>
            <div class="timeline-item">
                <div class="timeline-icon"></div>
                <div class="timeline-date">
                    <?= date('d M Y, H:i', strtotime($h['tanggal'].' '.$h['waktu'])) ?> WIB
                </div>
                <div class="timeline-content">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Mekanik:</strong><br>
                            <?= htmlspecialchars($h['mekanik']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Status:</strong><br>
                            <span class="badge bg-<?= $h['status_tools'] == 'V' ? 'success' : ($h['status_tools'] == 'X' ? 'warning' : 'danger') ?>">
                                <?= $h['status_tools'] ?>
                            </span>
                        </div>
                        <div class="col-md-3">
                            <strong>Kondisi:</strong><br>
                            <?= htmlspecialchars($h['kondisi_fisik']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Bisa Dipakai:</strong><br>
                            <?= htmlspecialchars($h['bisa_dipakai']) ?>
                        </div>
                    </div>
                    <?php if ($h['jenis_masalah']): ?>
                    <hr class="my-2">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Jenis Masalah:</strong><br>
                            <span class="badge bg-<?= $h['prioritas'] == 'Tinggi' ? 'danger' : ($h['prioritas'] == 'Sedang' ? 'warning' : 'secondary') ?>">
                                <?= htmlspecialchars($h['jenis_masalah']) ?>
                            </span>
                        </div>
                        <div class="col-md-8">
                            <strong>Rekomendasi Tindakan:</strong><br>
                            <?= htmlspecialchars($h['rekomendasi']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($h['keterangan']): ?>
                    <hr class="my-2">
                    <div>
                        <strong>Keterangan:</strong><br>
                        <?= htmlspecialchars($h['keterangan']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php 
                endwhile; 
            else: 
            ?>
            <div class="text-center text-muted py-3">
                <i class="bi bi-inbox" style="font-size: 32px; opacity: 0.3;"></i>
                <p class="mt-2 mb-0">Belum ada riwayat self-check untuk tools ini</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <!-- EMPTY STATE -->
    <div class="empty-state">
        <i class="bi bi-inbox" style="font-size: 64px; color: #cbd5e0;"></i>
        <h5 class="mt-3 text-muted">Tidak Ada Data</h5>
        <p class="text-muted">
            <?php if (!empty($search) || !empty($filter_pit)): ?>
                Tidak ditemukan tools dengan kriteria pencarian Anda. 
                <a href="riwayat_tools.php" class="text-danger">Reset Filter</a>
            <?php else: ?>
                Belum ada data tools yang tersedia.
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>