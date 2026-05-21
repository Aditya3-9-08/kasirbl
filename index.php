<?php
session_start();

// --- 1. KODE ANTI-CACHE BROWSER ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// --- 2. PROTEKSI LOGIN ---
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';
$active_page = 'dashboard'; 

// Menghitung total pendapatan hari ini (Status Lunas)
$q_income = mysqli_query($conn, "SELECT SUM(total_biaya) as total FROM transaksi WHERE status = 'Lunas' AND DATE(waktu_selesai) = CURDATE()");
$income = mysqli_fetch_assoc($q_income)['total'] ?? 0;

// Menghitung meja aktif (Sedang Main)
$q_active = mysqli_query($conn, "
    SELECT COUNT(t.id) as jml 
    FROM transaksi t 
    JOIN meja m ON t.meja_id = m.id 
    WHERE t.status = 'Berjalan' AND m.kondisi = 'Aktif'
");
$active = mysqli_fetch_assoc($q_active)['jml'] ?? 0;

// Menghitung meja tersedia
$q_tersedia = mysqli_query($conn, "
    SELECT COUNT(*) as jml 
    FROM meja 
    WHERE kondisi = 'Aktif' AND id NOT IN (SELECT meja_id FROM transaksi WHERE status='Berjalan')
");
$tersedia = mysqli_fetch_assoc($q_tersedia)['jml'] ?? 0;

// Total meja operasional
$q_total_meja = mysqli_query($conn, "SELECT COUNT(*) as total FROM meja WHERE kondisi != 'Non-Aktif'");
$total_meja = mysqli_fetch_assoc($q_total_meja)['total'] ?? 0;

// Mengambil data status meja terkini
$query_status = mysqli_query($conn, "
    SELECT m.nomor_meja, m.kondisi, t.id as trx_id, t.status 
    FROM meja m 
    LEFT JOIN transaksi t ON m.id = t.meja_id AND t.status = 'Berjalan'
    WHERE m.kondisi != 'Non-Aktif'
    ORDER BY m.nomor_meja ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Billiard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Dashboard Kasir (Aktif: <?= htmlspecialchars($_SESSION['nama']) ?>)</h1>
            </header>

            <section class="summary-cards">
                <div class="card dark-card">
                    <p>Pendapatan Hari Ini</p>
                    <h3>Rp <?= number_format($income, 0, ',', '.') ?></h3>
                </div>
                <div class="card">
                    <p>Meja Tersedia</p>
                    <h3><?= $tersedia ?></h3>
                </div>
                <div class="card">
                    <p>Total Meja (Operasional)</p>
                    <h3><?= $total_meja ?></h3>
                </div>
            </section>

            <section class="table-section card">
                <div class="table-header"><h3>Status Meja Real-time</h3></div>
                <table class="data-table">
                    <thead><tr><th>No. Meja</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php while($m = mysqli_fetch_assoc($query_status)) : ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($m['nomor_meja']) ?></strong></td>
                            <td>
                                <?php if($m['kondisi'] == 'Perbaikan'): ?>
                                    <span class="badge badge-repair" style="background: #f59e0b; color: white; padding: 5px 10px; border-radius: 4px;"><i class="fas fa-tools"></i> Perbaikan</span>
                                <?php elseif($m['status'] == 'Berjalan'): ?>
                                    <span class="badge badge-play"><i class="fas fa-clock"></i> Sedang Main</span>
                                <?php else: ?>
                                    <span class="badge badge-avail"><i class="fas fa-check-circle"></i> Tersedia</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($m['kondisi'] == 'Perbaikan'): ?>
                                    <button class="btn-action" style="background: #9ca3af; cursor: not-allowed; color: white;" disabled>Rusak</button>
                                <?php elseif($m['status'] == 'Berjalan'): ?>
                                    <a href="transaksi.php" class="btn-action detail-btn">Lihat Bill</a>
                                <?php else: ?>
                                    <a href="transaksi.php" class="btn-action open-btn">Buka Meja</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</body>
</html>