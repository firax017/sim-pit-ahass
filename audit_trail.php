<?php
require_once 'includes/header.php';

// Filter
$filter_tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$filter_aktivitas = $_GET['aktivitas'] ?? 'Semua';
$filter_search = $_GET['search'] ?? '';

// Query
$sql = "
    SELECT a.*, u.nama, u.role
    FROM audit_trail a
    LEFT JOIN users u ON a.id_user = u.id
    WHERE DATE(a.timestamp_log) = ?
";

$params = [$filter_tanggal];
$types = 's';

if ($filter_aktivitas != 'Semua') {
    $sql .= " AND a.aktivitas = ?";
    $params[] = $filter_aktivitas;
    $types .= 's';
}

if (!empty($filter_search)) {
    $sql .= " AND (u.nama LIKE ? OR a.kode_tools LIKE ? OR a.detail_aktivitas LIKE ?)";
    $search_term = "%$filter_search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

$sql .= " ORDER BY a.timestamp_log DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$logs = $stmt->get_result();

// Hitung statistik
$stat = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN aktivitas = 'Self-check' THEN 1 ELSE 0 END) as selfcheck,
        SUM(CASE WHEN aktivitas LIKE '%Alert%' THEN 1 ELSE 0 END) as alert,
        SUM(CASE WHEN aktivitas = 'Tindak Lanjut' THEN 1 ELSE 0 END) as tindak_lanjut
    FROM audit_trail 
    WHERE DATE(timestamp_log) = '$filter_tanggal'
")->fetch_assoc();
?>

<style>
    .audit-header {
        background: linear-gradient(135deg, #fff5f5 0%, #ffe0e0 100%);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        border-left: 4px solid #ff5555;
    }
    .stat-card {
        background: white;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border-top: 3px solid #ff5555;
    }
    .stat-card h3 {
        color: #e53e3e;
        font-size: 28px;
        font-weight: 800;
        margin: 0;
    }
    .stat-card small {
        color: #666;
        font-size: 12px;
    }
    .filter-section {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(255, 85, 85, 0.1);
    }
    .table-audit {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .table-audit thead {
        background: linear-gradient(135deg, #ff5555 0%, #ff7777 100%);
        color: white;
    }
    .table-audit th {
        font-weight: 600;
        border: none;
        padding: 15px;
    }
    .table-audit td {
        padding: 12px 15px;
        vertical-align: middle;
    }
    .table-audit tbody tr:hover {
        background: #fff5f5 !important;
    }
    .badge-aktivitas {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-selfcheck { background: #c6f6d5; color: #22543d; }
    .badge-alert { background: #fed7d7; color: #742a2a; }
    .badge-tindak { background: #feebc8; color: #744210; }
    .badge-login { background: #e6fffa; color: #234e52; }
    .badge-other { background: #e2e8f0; color: #2d3748; }
    .detail-text {
        font-size: 13px;
        color: #4a5568;
        line-height: 1.5;
    }
    .timestamp-text {
        font-size: 12px;
        color: #718096;
        font-family: monospace;
    }
</style>

<div class="audit-header">
    <div class="row">
        <div class="col-md-3">
            <div class="stat-card">
                <h3><?= $stat['total'] ?></h3>
                <small>Total Aktivitas Hari Ini</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <h3><?= $stat['selfcheck'] ?></h3>
                <small>Self-check Tools</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <h3><?= $stat['alert'] ?></h3>
                <small>Alert Generated</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <h3><?= $stat['tindak_lanjut'] ?></h3>
                <small>Tindak Lanjut</small>
            </div>
        </div>
    </div>
</div>

<div class="filter-section">
    <form method="GET" action="" class="row g-3">
        <div class="col-md-3">
            <label class="form-label fw-bold">Tanggal</label>
            <input type="date" name="tanggal" class="form-control" value="<?= $filter_tanggal ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold">Jenis Aktivitas</label>
            <select name="aktivitas" class="form-select">
                <option value="Semua" <?= $filter_aktivitas == 'Semua' ? 'selected' : '' ?>>Semua Aktivitas</option>
                <option value="Self-check" <?= $filter_aktivitas == 'Self-check' ? 'selected' : '' ?>>Self-check</option>
                <option value="Alert" <?= $filter_aktivitas == 'Alert' ? 'selected' : '' ?>>Alert</option>
                <option value="Tindak Lanjut" <?= $filter_aktivitas == 'Tindak Lanjut' ? 'selected' : '' ?>>Tindak Lanjut</option>
                <option value="Login" <?= $filter_aktivitas == 'Login' ? 'selected' : '' ?>>Login/Logout</option>
                <option value="Tambah User" <?= $filter_aktivitas == 'Tambah User' ? 'selected' : '' ?>>Manajemen User</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold">Cari</label>
            <input type="text" name="search" class="form-control" placeholder="Cari user / tools / aktivitas..." value="<?= htmlspecialchars($filter_search) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">&nbsp;</label>
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-2"></i>Filter
            </button>
        </div>
    </form>
</div>

<div class="table-audit">
    <table class="table table-hover mb-0">
        <thead>
            <tr>
                <th width="15%">Timestamp</th>
                <th width="15%">Aktivitas</th>
                <th width="15%">User (Role)</th>
                <th width="12%">Kode Tools</th>
                <th>Detail Aktivitas</th>
                <th width="15%">IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($log = $logs->fetch_assoc()): ?>
            <tr>
                <td>
                    <div class="timestamp-text">
                        <?= date('d/m/Y', strtotime($log['timestamp_log'])) ?><br>
                        <?= date('H:i:s', strtotime($log['timestamp_log'])) ?>
                    </div>
                </td>
                <td>
                    <?php
                    $badge_class = 'badge-other';
                    if ($log['aktivitas'] == 'Self-check') $badge_class = 'badge-selfcheck';
                    elseif ($log['aktivitas'] == 'Alert' || strpos($log['aktivitas'], 'Alert') !== false) $badge_class = 'badge-alert';
                    elseif ($log['aktivitas'] == 'Tindak Lanjut') $badge_class = 'badge-tindak';
                    elseif ($log['aktivitas'] == 'Login' || $log['aktivitas'] == 'Logout') $badge_class = 'badge-login';
                    ?>
                    <span class="badge badge-aktivitas <?= $badge_class ?>">
                        <?= htmlspecialchars($log['aktivitas']) ?>
                    </span>
                </td>
                <td>
                    <strong><?= htmlspecialchars($log['nama'] ?? 'System') ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($log['role'] ?? '-') ?></small>
                </td>
                <td>
                    <?= $log['kode_tools'] ? '<span class="badge bg-secondary">'.$log['kode_tools'].'</span>' : '<span class="text-muted">-</span>' ?>
                </td>
                <td>
                    <div class="detail-text">
                        <?= htmlspecialchars($log['detail_aktivitas']) ?>
                    </div>
                </td>
                <td>
                    <small class="text-muted"><?= htmlspecialchars($log['ip_address']) ?></small>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($logs->num_rows == 0): ?>
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    <i class="bi bi-inbox" style="font-size: 48px; opacity: 0.3;"></i><br>
                    Tidak ada data audit trail untuk tanggal yang dipilih
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>