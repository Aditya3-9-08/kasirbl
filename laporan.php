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
// ... (Sisa kode halaman Anda ada di bawah sini) ...
$active_page = 'laporan'; // Pastikan Anda menambahkan menu Laporan di sidebar.php jika ingin

// MENGAMBIL DATA TRANSAKSI YANG SUDAH LUNAS
$query = mysqli_query($conn, "
    SELECT t.*, m.nomor_meja 
    FROM transaksi t 
    JOIN meja m ON t.meja_id = m.id 
    WHERE t.status = 'Lunas' 
    ORDER BY t.waktu_selesai DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="top-bar">
                <h1>Laporan Transaksi Lunas</h1>
            </header>
            
            <section class="table-section card">
                <div class="table-header">
                    <h3>Riwayat Pendapatan</h3>
                    <button class="btn-action detail-btn" onclick="window.print()"><i class="fas fa-print"></i> Cetak Laporan</button>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID Trx</th>
                            <th>Tanggal Selesai</th>
                            <th>Meja</th>
                            <th>Total Pendapatan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grand_total = 0;
                        while($t = mysqli_fetch_assoc($query)) : 
                            $grand_total += $t['total_biaya'];
                        ?>
                        <tr>
                            <td><strong>#TRX-<?= $t['id'] ?></strong></td>
                            <td><?= $t['waktu_selesai'] ?></td>
                            <td><?= $t['nomor_meja'] ?></td>
                            <td><strong>Rp <?= number_format($t['total_biaya']) ?></strong></td>
                            <td><span class="badge badge-avail"><i class="fas fa-check-circle"></i> Lunas</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f9fafb;">
                            <td colspan="3" style="text-align: right; font-weight: bold;">TOTAL KESELURUHAN</td>
                            <td colspan="2" style="font-weight: bold; color: #111827;">Rp <?= number_format($grand_total) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </section>
        </main>
    </div>
</body>
</html>