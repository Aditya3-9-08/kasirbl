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
$active_page = 'transaksi';

// --- LOGIKA HAPUS ITEM F&B DARI STRUK ---
if (isset($_GET['hapus_item'])) {
    $id_item = mysqli_real_escape_string($conn, $_GET['hapus_item']);
    $trx_id_kembali = mysqli_real_escape_string($conn, $_GET['id']);
    
    mysqli_query($conn, "DELETE FROM transaksi_detail WHERE id='$id_item'");
    header("Location: detail_transaksi.php?id=$trx_id_kembali");
    exit();
}

$trx_id = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data transaksi utama termasuk kolom durasi_jam yang dipilih saat awal booking
$query = mysqli_query($conn, "
    SELECT t.*, m.nomor_meja, m.harga as harga_meja, 
    TIMESTAMPDIFF(SECOND, t.waktu_mulai, NOW()) as durasi_detik 
    FROM transaksi t 
    JOIN meja m ON t.meja_id = m.id 
    WHERE t.id='$trx_id'
");
$data = mysqli_fetch_assoc($query);

// 1. Hitung durasi waktu nyata (real-time) saat kasir klik checkout
$durasi_detik = ($data['durasi_detik'] < 0) ? 0 : $data['durasi_detik'];
$durasi_jam_desimal = $durasi_detik / 3600;
$durasi_jam_realtime = ceil($durasi_jam_desimal);

// 2. Ambil durasi minimal dari pilihan booking di awal (1, 2, atau 3)
$durasi_booking_awal = (int)$data['durasi_jam'];

// 3. --- LOGIKA PERBANDINGAN CERDAS ---
// Jika waktu nyata lebih kecil dari booking awal, pakai booking awal (misal: baru main 1 menit tapi booking 3 jam -> tetap dihitung 3 jam)
// Jika waktu nyata melampaui booking awal, pakai waktu nyata (misal: booking 3 jam tapi main 3 jam 5 menit -> dihitung 4 jam)
if ($durasi_jam_realtime < $durasi_booking_awal) {
    $durasi_final_ditagih = $durasi_booking_awal;
} else {
    $durasi_final_ditagih = $durasi_jam_realtime;
}

// 4. Hitung biaya final meja
$biaya_meja = $durasi_final_ditagih * $data['harga_meja'];

// Ambil data F&B
$query_fb = mysqli_query($conn, "SELECT * FROM transaksi_detail WHERE transaksi_id='$trx_id'");
$total_fb = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Billing / Struk</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="top-bar">
                <h1>
                    <a href="transaksi.php" style="color: #111827; text-decoration: none; margin-right: 15px;">
                        <i class="fas fa-arrow-left"></i>
                    </a> 
                    Detail Billing #TRX-<?= $trx_id ?>
                </h1>
            </header>
            
            <section class="card" style="max-width: 800px;">
                <div style="background: #f9fafb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <h3 style="margin-bottom: 10px; color: #374151;"><i class="fas fa-bullseye"></i> Sewa Meja: <?= $data['nomor_meja'] ?></h3>
                    <p>Waktu Mulai: <strong><?= $data['waktu_mulai'] ?></strong></p>
                    <p>Pilihan Paket Awal: <strong><?= $durasi_booking_awal ?> Jam</strong></p>
                    <p>Total Durasi Ditagih: <span class="badge badge-play" style="background:#111827; color:#fff; padding:3px 8px; border-radius:4px;"><strong><?= $durasi_final_ditagih ?> Jam</strong></span></p>
                    <p style="font-size: 18px; margin-top: 10px;">Biaya Meja: <strong>Rp <?= number_format($biaya_meja, 0, ',', '.') ?></strong></p>
                </div>
                
                <hr style="margin: 20px 0; border: 1px dashed #d1d5db;">
                
                <h3 style="margin-bottom: 15px;"><i class="fas fa-hamburger"></i> Pesanan F&B:</h3>
                
                <?php if(mysqli_num_rows($query_fb) > 0): ?>
                    <table class="data-table" style="margin-bottom: 20px;">
                        <thead>
                            <tr>
                                <th>Item Menu</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($f = mysqli_fetch_assoc($query_fb)) : 
                                $total_fb += $f['subtotal'];
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($f['nama_item']) ?></td>
                                <td>x<?= $f['jumlah'] ?></td>
                                <td>Rp <?= number_format($f['subtotal'], 0, ',', '.') ?></td>
                                <td style="text-align: right;">
                                    <a href="?id=<?= $trx_id ?>&hapus_item=<?= $f['id'] ?>" class="btn-action btn-delete" style="text-decoration: none; padding: 5px 10px;" onclick="return confirm('Hapus makanan ini dari struk?')">
                                        <i class="fas fa-times"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #6b7280; font-style: italic; margin-bottom: 20px;">Belum ada pesanan makanan/minuman.</p>
                <?php endif; ?>
                
                <hr style="margin: 20px 0; border: 1px dashed #d1d5db;">
                
                <div style="background: #eff6ff; padding: 20px; border-radius: 8px; text-align: right;">
                    <p style="font-size: 16px; color: #3b82f6;">Subtotal Meja: Rp <?= number_format($biaya_meja, 0, ',', '.') ?></p>
                    <p style="font-size: 16px; color: #3b82f6;">Subtotal F&B: Rp <?= number_format($total_fb, 0, ',', '.') ?></p>
                    <h2 style="font-size: 28px; color: #1d4ed8; margin-top: 10px;">Total Bayar: Rp <?= number_format($biaya_meja + $total_fb, 0, ',', '.') ?></h2>
                </div>
                
                <form action="transaksi.php" method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="transaksi_id" value="<?= $trx_id ?>">
                    <input type="hidden" name="total_final" value="<?= round($biaya_meja + $total_fb) ?>">
                    <button type="submit" name="checkout" class="open-btn" style="width: 100%; padding: 15px; font-size: 18px;">
                        <i class="fas fa-check-circle"></i> Selesaikan Pembayaran
                    </button>
                </form>
            </section>
        </main>
    </div>
</body>
</html>