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

// 1. PROSES BUKA MEJA
if (isset($_POST['buka_meja'])) {
    $meja_id = $_POST['meja_id'];
    $durasi = $_POST['durasi_main'];
    mysqli_query($conn, "INSERT INTO transaksi (meja_id, status, durasi_jam) VALUES ('$meja_id', 'Berjalan', '$durasi')");
    header("Location: transaksi.php"); exit();
}

// 2. PROSES TAMBAH PESANAN F&B
if (isset($_POST['tambah_pesanan'])) {
    $trx_id = $_POST['transaksi_id']; // Mengambil ID dari Dropdown Meja
    $menu_id = $_POST['menu_id'];
    $jumlah = $_POST['jumlah'];
    
    // Pastikan ada transaksi yang dipilih
    if($trx_id != '') {
        $menu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM menu_fb WHERE id='$menu_id'"));
        $subtotal = $menu['harga'] * $jumlah;
        
        mysqli_query($conn, "INSERT INTO transaksi_detail (transaksi_id, nama_item, jumlah, subtotal) VALUES ('$trx_id', '{$menu['nama_menu']}', '$jumlah', '$subtotal')");
    }
    header("Location: transaksi.php"); exit();
}

// 3. PROSES CHECKOUT (PEMBAYARAN LUNAS & KURANGI STOK)
if (isset($_POST['checkout'])) {
    $id = $_POST['transaksi_id'];
    $total_final = $_POST['total_final'];
    
    $query_detail = mysqli_query($conn, "SELECT nama_item, jumlah FROM transaksi_detail WHERE transaksi_id='$id'");
    while($detail = mysqli_fetch_assoc($query_detail)) {
        $nama_item = mysqli_real_escape_string($conn, $detail['nama_item']);
        $qty = (int)$detail['jumlah'];
        mysqli_query($conn, "UPDATE menu_fb SET stok = stok - $qty WHERE nama_menu = '$nama_item'");
    }
    
    mysqli_query($conn, "UPDATE transaksi SET status='Lunas', waktu_selesai=NOW(), total_biaya='$total_final' WHERE id='$id'");
    header("Location: transaksi.php"); exit();
}

// QUERIES
$query = mysqli_query($conn, "SELECT t.*, m.nomor_meja FROM transaksi t JOIN meja m ON t.meja_id = m.id WHERE t.status = 'Berjalan' ORDER BY t.waktu_mulai DESC");
$query_meja = mysqli_query($conn, "SELECT * FROM meja WHERE kondisi = 'Aktif' AND id NOT IN (SELECT meja_id FROM transaksi WHERE status='Berjalan')");
$query_menu = mysqli_query($conn, "SELECT * FROM menu_fb WHERE stok > 0");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transaksi Kasir</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="top-bar"><h1>Transaksi Aktif</h1></header>
            
            <section class="table-section card">
                <div class="table-header" style="margin-bottom: 20px;">
                    <h3>Daftar Meja Sedang Main</h3>
                    <div>
                        <button class="btn-action detail-btn" onclick="bukaModalPesanan('')" style="margin-right: 10px;">
                            <i class="fas fa-hamburger"></i> Tambah F&B
                        </button>
                        <button class="btn-action open-btn" onclick="bukaModalBukaMeja()">
                            <i class="fas fa-plus"></i> Buka Meja Baru
                        </button>
                    </div>
                </div>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Meja</th>
                            <th>Mulai</th>
                            <th>Pesanan F&B</th> <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($t = mysqli_fetch_assoc($query)) : ?>
                        <tr>
                            <td><strong><?= $t['nomor_meja'] ?></strong></td>
                            <td><?= $t['waktu_mulai'] ?></td>
                            <td>
                                <?php 
                                // Sub-query untuk mengambil pesanan makanan pada transaksi ini
                                $q_fnb = mysqli_query($conn, "SELECT nama_item, jumlah FROM transaksi_detail WHERE transaksi_id='{$t['id']}'");
                                $fnb_items = [];
                                while($f = mysqli_fetch_assoc($q_fnb)) {
                                    $fnb_items[] = "{$f['nama_item']} (x{$f['jumlah']})";
                                }
                                
                                // Tampilkan list makanan, jika kosong beri teks abu-abu
                                if(empty($fnb_items)) {
                                    echo "<span style='color: #9ca3af; font-style: italic;'>- Kosong -</span>";
                                } else {
                                    echo implode(", ", $fnb_items);
                                }
                                ?>
                            </td>
                            <td style="text-align: right;">
                                <button type="button" class="btn-action btn-edit" onclick="bukaModalPesanan('<?= $t['id'] ?>')">
                                    <i class="fas fa-plus"></i> F&B
                                </button>
                                <a href="detail_transaksi.php?id=<?= $t['id'] ?>" class="btn-action open-btn">
                                    <i class="fas fa-cash-register"></i> Checkout
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="modalBuka" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Buka Meja</h3><button class="close-btn-form" onclick="tutupModalBuka()">&times;</button></div>
            <form action="transaksi.php" method="POST">
                <div class="form-group"><label>Pilih Meja</label>
                    <select name="meja_id">
                        <?php while($m = mysqli_fetch_assoc($query_meja)) echo "<option value='{$m['id']}'>{$m['nomor_meja']}</option>"; ?>
                    </select>
                </div>
                <div class="form-group"><label>Durasi Main</label>
                    <select name="durasi_main">
                        <option value="1">1 Jam</option>
                        <option value="2">2 Jam</option>
                        <option value="3">3 Jam</option>
                    </select>
                </div>
                <button type="submit" name="buka_meja" class="open-btn" style="width:100%; padding:12px;">Mulai Main</button>
            </form>
        </div>
    </div>

    <div id="modalPesanan" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Tambah Pesanan F&B</h3><button class="close-btn-form" onclick="tutupModalPesanan()">&times;</button></div>
            <form action="transaksi.php" method="POST">
                
                <div class="form-group"><label>Pilih Meja Pemesan</label>
                    <select name="transaksi_id" id="select_trx_id" required>
                        <?php 
                        $q_act = mysqli_query($conn, "SELECT t.id, m.nomor_meja FROM transaksi t JOIN meja m ON t.meja_id = m.id WHERE t.status='Berjalan'");
                        if(mysqli_num_rows($q_act) > 0) {
                            while($act = mysqli_fetch_assoc($q_act)) {
                                echo "<option value='{$act['id']}'>Meja {$act['nomor_meja']}</option>";
                            }
                        } else {
                            echo "<option value=''>Belum ada meja yang main</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group"><label>Menu</label>
                    <select name="menu_id" required>
                        <?php 
                        mysqli_data_seek($query_menu, 0); // Reset pointer query
                        while($f = mysqli_fetch_assoc($query_menu)) {
                            echo "<option value='{$f['id']}'>{$f['nama_menu']} - Rp".number_format($f['harga'])." (Stok: {$f['stok']})</option>"; 
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group"><label>Jumlah</label>
                    <input type="number" name="jumlah" value="1" min="1" required>
                </div>
                <button type="submit" name="tambah_pesanan" class="open-btn" style="width:100%; padding:12px;">Tambah Item</button>
            </form>
        </div>
    </div>

    <script>
        function bukaModalBukaMeja() { document.getElementById('modalBuka').style.display = 'flex'; }
        function tutupModalBuka() { document.getElementById('modalBuka').style.display = 'none'; }
        
        // Logika Pintar: Jika diklik dari tombol baris, otomatis pilih mejanya. 
        // Jika diklik dari tombol atas, biarkan user memilih.
        function bukaModalPesanan(trx_id) { 
            if(trx_id !== '') {
                document.getElementById('select_trx_id').value = trx_id;
            }
            document.getElementById('modalPesanan').style.display = 'flex'; 
        }
        function tutupModalPesanan() { document.getElementById('modalPesanan').style.display = 'none'; }
    </script>
</body>
</html>