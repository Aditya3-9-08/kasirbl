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
$active_page = 'pesanan';

// 1. TAMBAH MENU
if (isset($_POST['tambah_menu'])) {
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $kat   = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $stok  = mysqli_real_escape_string($conn, $_POST['stok']);
    mysqli_query($conn, "INSERT INTO menu_fb (nama_menu, kategori, harga, stok) VALUES ('$nama', '$kat', '$harga', '$stok')");
    header("Location: pesanan.php"); exit();
}

// 2. EDIT MENU
if (isset($_POST['edit_menu'])) {
    $id    = $_POST['id_menu'];
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $kat   = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $stok  = mysqli_real_escape_string($conn, $_POST['stok']);
    
    // Fitur Cerdas: Jika nama menu diubah, ubah juga namanya di semua struk yang sudah ada
    $q_lama = mysqli_query($conn, "SELECT nama_menu FROM menu_fb WHERE id='$id'");
    $nama_lama = mysqli_fetch_assoc($q_lama)['nama_menu'];
    mysqli_query($conn, "UPDATE transaksi_detail SET nama_item='$nama' WHERE nama_item='$nama_lama'");
    
    // Update data utamanya
    mysqli_query($conn, "UPDATE menu_fb SET nama_menu='$nama', kategori='$kat', harga='$harga', stok='$stok' WHERE id='$id'");
    header("Location: pesanan.php"); exit();
}

// 3. HAPUS PERMANEN (SAMPAI KE DALAM STRUK)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Langkah 1: Cari tau nama menu yang mau dihapus
    $q_nama = mysqli_query($conn, "SELECT nama_menu FROM menu_fb WHERE id='$id'");
    if ($data_menu = mysqli_fetch_assoc($q_nama)) {
        $nama_makanan = $data_menu['nama_menu'];
        
        // Langkah 2: Hapus makanan ini dari SELURUH STRUK (transaksi_detail)
        mysqli_query($conn, "DELETE FROM transaksi_detail WHERE nama_item='$nama_makanan'");
    }
    
    // Langkah 3: Hapus dari daftar menu F&B
    mysqli_query($conn, "DELETE FROM menu_fb WHERE id='$id'");
    header("Location: pesanan.php"); exit();
}

$query = mysqli_query($conn, "SELECT * FROM menu_fb ORDER BY kategori ASC, nama_menu ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Menu F&B</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="top-bar"><h1>Katalog Menu F&B</h1></header>
            
            <section class="table-section card">
                <div class="table-header" style="margin-bottom: 20px;">
                    <h3>Daftar Menu</h3>
                    <button class="btn-action open-btn" onclick="bukaModalTambah()"><i class="fas fa-plus"></i> Tambah Menu</button>
                </div>
                <table class="data-table">
                    <thead><tr><th>No</th><th>Nama Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th style="text-align: right;">Aksi</th></tr></thead>
                    <tbody>
                        <?php $no=1; while($m = mysqli_fetch_assoc($query)) : ?>
                        <tr>
                            <td><?= $no++ ?></td><td><strong><?= htmlspecialchars($m['nama_menu']) ?></strong></td>
                            <td><?= $m['kategori'] ?></td><td>Rp <?= number_format($m['harga']) ?></td>
                            <td><?= $m['stok'] ?></td>
                            <td style="text-align: right;">
                                <button class="btn-edit" onclick="bukaModalEdit('<?= $m['id'] ?>', '<?= htmlspecialchars($m['nama_menu']) ?>', '<?= $m['kategori'] ?>', '<?= $m['harga'] ?>', '<?= $m['stok'] ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?hapus=<?= $m['id'] ?>" class="btn-delete" onclick="return confirm('Hapus permanen menu ini beserta datanya di semua struk?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="modalTambah" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Tambah Menu Baru</h3><button class="close-btn-form" onclick="tutupModalTambah()">&times;</button></div>
            <form action="pesanan.php" method="POST">
                <div class="form-group"><label>Nama Menu</label><input type="text" name="nama_menu" required></div>
                <div class="form-group"><label>Kategori</label><select name="kategori"><option value="Makanan">Makanan</option><option value="Minuman">Minuman</option><option value="Cemilan">Cemilan</option></select></div>
                <div class="form-group"><label>Harga</label><input type="number" name="harga" required></div>
                <div class="form-group"><label>Stok</label><input type="number" name="stok" required></div>
                <button type="submit" name="tambah_menu" class="open-btn" style="width:100%; padding:12px;">Simpan Menu</button>
            </form>
        </div>
    </div>

    <div id="modalEdit" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Edit Menu</h3><button class="close-btn-form" onclick="tutupModalEdit()">&times;</button></div>
            <form action="pesanan.php" method="POST">
                <input type="hidden" name="id_menu" id="edit_id">
                <div class="form-group"><label>Nama Menu</label><input type="text" name="nama_menu" id="edit_nama" required></div>
                <div class="form-group"><label>Kategori</label><select name="kategori" id="edit_kategori"><option value="Makanan">Makanan</option><option value="Minuman">Minuman</option><option value="Cemilan">Cemilan</option></select></div>
                <div class="form-group"><label>Harga</label><input type="number" name="harga" id="edit_harga" required></div>
                <div class="form-group"><label>Stok</label><input type="number" name="stok" id="edit_stok" required></div>
                <button type="submit" name="edit_menu" class="open-btn" style="width:100%; padding:12px;">Update Menu</button>
            </form>
        </div>
    </div>

    <script>
        function bukaModalTambah() { document.getElementById('modalTambah').style.display = 'flex'; }
        function tutupModalTambah() { document.getElementById('modalTambah').style.display = 'none'; }
        function bukaModalEdit(id, nama, kat, har, stok) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_kategori').value = kat;
            document.getElementById('edit_harga').value = har;
            document.getElementById('edit_stok').value = stok;
            document.getElementById('modalEdit').style.display = 'flex';
        }
        function tutupModalEdit() { document.getElementById('modalEdit').style.display = 'none'; }
    </script>
</body>
</html>