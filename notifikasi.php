<?php
require_once 'includes/header.php';

// Update status baca jika ada parameter
if (isset($_GET['mark_read'])) {
    $id_notif = $_GET['mark_read'];
    $conn->query("UPDATE notifications SET status_baca='Sudah Dibaca' WHERE id=$id_notif");
    echo "<script>window.location='notifikasi.php';</script>";
}

// Tandai semua dibaca
if (isset($_GET['mark_all'])) {
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    if ($role == 'Mekanik') {
        $conn->query("
            UPDATE notifications n
            JOIN rule_analysis ra ON n.id_rule_analysis = ra.id
            JOIN self_check sc ON ra.id_self_check = sc.id
            SET n.status_baca='Sudah Dibaca'
            WHERE sc.id_user = $user_id AND n.status_baca = 'Belum Dibaca'
        ");
    } else {
        $conn->query("UPDATE notifications SET status_baca='Sudah Dibaca' WHERE status_baca = 'Belum Dibaca'");
    }
    echo "<script>window.location='notifikasi.php';</script>";
}

// Ambil notifikasi untuk user ini
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role == 'Mekanik') {
    // Mekanik hanya lihat notifikasi hasil self-check mereka
    $notifikasi = $conn->query("
        SELECT n.*, ra.jenis_masalah, ra.rekomendasi, ra.prioritas, ra.rule_dipakai,
               sc.id_tools, sc.pit, sc.kondisi_fisik, sc.bisa_dipakai,
               t.kode_tools, t.nama_tools,
               u.nama as mekanik
        FROM notifications n
        JOIN rule_analysis ra ON n.id_rule_analysis = ra.id
        JOIN self_check sc ON ra.id_self_check = sc.id
        JOIN tools t ON sc.id_tools = t.id
        JOIN users u ON sc.id_user = u.id
        WHERE sc.id_user = $user_id
        ORDER BY n.created_at DESC
    ");
} else {
    // Kepala Mekanik & Admin lihat semua notifikasi
    $notifikasi = $conn->query("
        SELECT n.*, ra.jenis_masalah, ra.rekomendasi, ra.prioritas, ra.rule_dipakai,
               sc.id_tools, sc.pit, sc.kondisi_fisik, sc.bisa_dipakai,
               t.kode_tools, t.nama_tools,
               u.nama as mekanik
        FROM notifications n
        JOIN rule_analysis ra ON n.id_rule_analysis = ra.id
        JOIN self_check sc ON ra.id_self_check = sc.id
        JOIN tools t ON sc.id_tools = t.id
        JOIN users u ON sc.id_user = u.id
        ORDER BY n.created_at DESC
    ");
}

// Hitung jumlah belum dibaca
$belum_dibaca = $conn->query("
    SELECT COUNT(*) as jml FROM notifications n
    JOIN rule_analysis ra ON n.id_rule_analysis = ra.id
    JOIN self_check sc ON ra.id_self_check = sc.id
    WHERE sc.id_user = $user_id AND n.status_baca = 'Belum Dibaca'
")->fetch_assoc()['jml'];
?>

<style>
.notif-header {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(255, 85, 85, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.notif-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-left: 5px solid;
    transition: all 0.3s;
}
.notif-card:hover {
    transform: translateX(5px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
}
.notif-kritis {
    border-left-color: #e53e3e;
    background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);
}
.notif-peringatan {
    border-left-color: #dd6b20;
    background: linear-gradient(135deg, #fffaf0 0%, #ffffff 100%);
}
.notif-info {
    border-left-color: #3182ce;
    background: linear-gradient(135deg, #ebf8ff 0%, #ffffff 100%);
}
.badge-priority-tinggi {
    background: #fc8181;
    color: #742a2a;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}
.badge-priority-sedang {
    background: #f6ad55;
    color: #744210;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}
.badge-unread {
    background: #e53e3e;
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}
.badge-read {
    background: #cbd5e0;
    color: #4a5568;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}
.notif-title {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 10px;
    color: #2d3748;
}
.notif-detail {
    font-size: 14px;
    color: #4a5568;
    line-height: 1.6;
    margin-bottom: 5px;
}
.notif-detail strong {
    color: #2d3748;
}
.notif-footer {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #e2e8f0;
    font-size: 12px;
    color: #718096;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.btn-tandai-dibaca {
    background: #fff5f5;
    border: 1px solid #ffe0e0;
    color: #e53e3e;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s;
}
.btn-tandai-dibaca:hover {
    background: #ffe0e0;
    color: #c53030;
}
.badge-count {
    background: #e53e3e;
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 700;
}
</style>

<!-- ============================================================
     REVISI: notif-header dengan badge belum/sudah dibaca dinamis
     ============================================================ -->
<div class="notif-header">
    <div>
        <h4><i class="bi bi-bell me-2"></i>Notification Center</h4>
        <small class="text-muted">
            <?php if ($role == 'Mekanik'): ?>
                Notifikasi hasil self-check Anda
            <?php else: ?>
                Notifikasi dari seluruh Pit
            <?php endif; ?>
        </small>
    </div>
    <div class="d-flex align-items-center gap-3">
        <?php if ($belum_dibaca > 0): ?>
        <span style="background: #e53e3e; color: white; padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: 700;">
            <i class="bi bi-bell-fill me-1"></i><?= $belum_dibaca ?> Belum Dibaca
        </span>
        <?php else: ?>
        <span style="background: #48bb78; color: white; padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: 700;">
            <i class="bi bi-check-circle me-1"></i>Semua Sudah Dibaca
        </span>
        <?php endif; ?>
        <button class="btn btn-tandai-dibaca" onclick="window.location='?mark_all=read'">
            <i class="bi bi-check-all me-1"></i>Tandai Semua Dibaca
        </button>
    </div>
</div>

<?php 
if ($notifikasi->num_rows == 0): 
?>
<div class="text-center py-5">
    <i class="bi bi-bell-slash" style="font-size: 64px; color: #cbd5e0;"></i>
    <p class="mt-3 text-muted">Belum ada notifikasi</p>
</div>
<?php 
else:
    while ($n = $notifikasi->fetch_assoc()): 
        $badge_class = '';
        $notif_class = '';
        
        if ($n['prioritas'] == 'Tinggi' || $n['jenis_masalah'] == 'Kehilangan' || $n['jenis_masalah'] == 'Rusak Berat') {
            $badge_class = 'badge-priority-tinggi';
            $notif_class = 'notif-kritis';
            $priority_text = 'KRITIS — PRIORITAS TINGGI';
        } elseif ($n['prioritas'] == 'Sedang' || $n['jenis_masalah'] == 'Rusak Ringan') {
            $badge_class = 'badge-priority-sedang';
            $notif_class = 'notif-peringatan';
            $priority_text = 'PERINGATAN — PRIORITAS SEDANG';
        } else {
            $notif_class = 'notif-info';
            $priority_text = 'INFO';
        }
    ?>
    <div class="notif-card <?= $notif_class ?>">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div class="notif-title">
                <span class="<?= $badge_class ?>"><?= $priority_text ?></span>
                <?php if ($n['jenis_masalah'] == 'Kehilangan'): ?>
                    Tools Hilang: <?= htmlspecialchars($n['nama_tools']) ?>
                <?php elseif ($n['jenis_masalah'] == 'Rusak Berat'): ?>
                    Tools Rusak Berat: <?= htmlspecialchars($n['nama_tools']) ?>
                <?php elseif ($n['jenis_masalah'] == 'Rusak Ringan'): ?>
                    Tools Rusak Ringan: <?= htmlspecialchars($n['nama_tools']) ?>
                <?php else: ?>
                    Self-check Selesai: <?= htmlspecialchars($n['nama_tools']) ?>
                <?php endif; ?>
            </div>
            <span class="<?= $n['status_baca'] == 'Belum Dibaca' ? 'badge-unread' : 'badge-read' ?>">
                <?= $n['status_baca'] ?>
            </span>
        </div>
        
        <div class="notif-detail">
            <strong>Lokasi:</strong> <?= htmlspecialchars($n['pit']) ?> | 
            <strong>Mekanik:</strong> <?= htmlspecialchars($n['mekanik']) ?> | 
            <strong>Kode:</strong> <?= htmlspecialchars($n['kode_tools']) ?>
        </div>
        
        <div class="notif-detail">
            <strong>Jenis Masalah:</strong> <?= htmlspecialchars($n['jenis_masalah']) ?> 
            (<?= htmlspecialchars($n['rule_dipakai']) ?> 
            <?php if ($n['kondisi_fisik']): ?>
                — Status: <?= $n['bisa_dipakai'] == 'Tidak' ? 'X, Kondisi: '.$n['kondisi_fisik'].', Bisa Dipakai: '.$n['bisa_dipakai'] : '--' ?>)
            <?php else: ?>
                )
            <?php endif; ?>
        </div>
        
        <div class="notif-detail">
            <strong>Rekomendasi Tindakan:</strong> <?= htmlspecialchars($n['rekomendasi']) ?>
        </div>
        
        <div class="notif-footer">
            <div>
                <i class="bi bi-clock me-1"></i>
                <?= date('d M Y, H:i:s', strtotime($n['created_at'])) ?> WIB
                <?php if ($n['status_baca'] == 'Belum Dibaca'): ?>
                    <a href="?mark_read=<?= $n['id'] ?>" class="ms-3" style="color: #e53e3e; text-decoration: none;">
                        <i class="bi bi-eye me-1"></i>Tandai Sudah Dibaca
                    </a>
                <?php endif; ?>
            </div>
            <div class="text-muted">
                <?php
                // Cek status tindak lanjut
                $tl = $conn->query("SELECT status_tl FROM tindak_lanjut WHERE id_tools = {$n['id_tools']} ORDER BY created_at DESC LIMIT 1");
                if ($tl->num_rows > 0) {
                    $status_tl = $tl->fetch_assoc()['status_tl'];
                    if ($status_tl == 'Selesai')       echo '<span class="text-success">✓ Selesai ditindaklanjuti</span>';
                    elseif ($status_tl == 'Dalam Proses') echo '<span class="text-warning">⚙ Sedang diproses</span>';
                    else echo '<span class="text-muted">— Belum ditindaklanjuti</span>';
                } else {
                    echo '<span class="text-muted">— Belum ditindaklanjuti</span>';
                }
                ?>
            </div>
        </div>
    </div>
    <?php 
    endwhile; 
endif; 
?>

<?php require_once 'includes/footer.php'; ?>