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
$active_page = 'meja'; 

// [LOGIKA CRUD UTAMA]
if (isset($_POST['tambah_meja'])) {
    $nomor = mysqli_real_escape_string($conn, $_POST['nomor_meja']);
    $tipe  = mysqli_real_escape_string($conn, $_POST['tipe']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $kond  = mysqli_real_escape_string($conn, $_POST['kondisi']);
    mysqli_query($conn, "INSERT INTO meja (nomor_meja, tipe, harga, kondisi) VALUES ('$nomor', '$tipe', '$harga', '$kond')");
    header("Location: meja.php"); exit();
}

if (isset($_POST['update_tarif_massal'])) {
    $tipe_t = mysqli_real_escape_string($conn, $_POST['tipe_target']);
    $harga_b = mysqli_real_escape_string($conn, $_POST['harga_baru']);
    mysqli_query($conn, "UPDATE pengaturan SET nilai = '$harga_b' WHERE nama_pengaturan = '" . ($tipe_t == 'Reguler' ? 'harga_reguler' : 'harga_vip') . "'");
    mysqli_query($conn, "UPDATE meja SET harga = '$harga_b' WHERE tipe = '$tipe_t'");
    header("Location: meja.php"); exit();
}

if (isset($_POST['edit_meja'])) {
    $id = $_POST['id_meja']; $nomor = $_POST['nomor_meja']; $tipe = $_POST['tipe']; 
    $harga = $_POST['harga']; $kond = $_POST['kondisi'];
    mysqli_query($conn, "UPDATE meja SET nomor_meja='$nomor', tipe='$tipe', harga='$harga', kondisi='$kond' WHERE id='$id'");
    header("Location: meja.php"); exit();
}

if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // 1. Cek apakah meja ini sedang dipakai main (Status: Berjalan)
    $cek_aktif = mysqli_query($conn, "SELECT id FROM transaksi WHERE meja_id='$id' AND status='Berjalan'");
    
    if (mysqli_num_rows($cek_aktif) > 0) {
        // 2. Jika meja sedang dipakai, MUNCULKAN ERROR dan blokir proses hapus
        echo "<script>
                alert('TIDAK BISA DIHAPUS! Meja ini sedang dipakai oleh pelanggan. Silakan Checkout / selesaikan transaksinya terlebih dahulu.');
                window.location.href='meja.php';
              </script>";
        exit();
    } else {
        // 3. Jika meja sedang kosong, baru izinkan untuk dihapus
        mysqli_query($conn, "DELETE FROM meja WHERE id='$id'");
        header("Location: meja.php"); 
        exit();
    }
}

$q_set = mysqli_query($conn, "SELECT * FROM pengaturan");
$setting = []; while($row = mysqli_fetch_assoc($q_set)) { $setting[$row['nama_pengaturan']] = $row['nilai']; }
$query = mysqli_query($conn, "SELECT * FROM meja ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Meja</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-layout">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="top-bar"><h1>Manajemen Meja</h1></header>
            <section class="table-section card">
                <div class="table-header" style="margin-bottom: 20px;">
                    <h3>Daftar Meja Billiard</h3>
                    <div>
                        <button class="btn-action detail-btn" onclick="bukaModalTarif('Reguler')"><i class="fas fa-cog"></i> Reguler</button>
                        <button class="btn-action detail-btn" onclick="bukaModalTarif('VIP')"><i class="fas fa-cog"></i> VIP</button>
                        <button class="btn-action open-btn" onclick="bukaModalTambah()"><i class="fas fa-plus"></i> Tambah Meja</button>
                    </div>
                </div>

                <table class="data-table">
                    <thead><tr><th>No</th><th>Nomor</th><th>Tipe</th><th>Tarif</th><th>Kondisi</th><th style="text-align: right;">Aksi</th></tr></thead>
                    <tbody>
                        <?php $no = 1; while($meja = mysqli_fetch_assoc($query)) : ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($meja['nomor_meja']) ?></strong></td>
                            <td><?= $meja['tipe'] ?></td>
                            <td>Rp <?= number_format($meja['harga'], 0, ',', '.') ?></td>
                            <td><?= $meja['kondisi'] ?></td>
                            <td style="text-align: right;">
                                <button type="button" class="btn-action btn-edit" onclick="bukaModalEdit('<?= $meja['id'] ?>', '<?= htmlspecialchars($meja['nomor_meja']) ?>', '<?= $meja['tipe'] ?>', '<?= $meja['harga'] ?>', '<?= $meja['kondisi'] ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?hapus=<?= $meja['id'] ?>" class="btn-action btn-delete" style="text-decoration: none;" onclick="return confirm('Yakin ingin menghapus <?= htmlspecialchars($meja['nomor_meja']) ?>?');">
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

    <div id="modalTambahMeja" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Tambah Meja Baru</h3><button class="close-btn-form" onclick="tutupModalTambah()">&times;</button></div>
            <form action="meja.php" method="POST">
                <div class="form-group"><label>Nomor Meja</label><input type="text" name="nomor_meja" required></div>
                <div class="form-group"><label>Tipe</label>
                    <select name="tipe" id="input_tipe" onchange="autoFillHarga()">
                        <option value="Reguler">Reguler</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>
                <div class="form-group"><label>Harga</label><input type="number" name="harga" id="input_harga" required></div>
                <div class="form-group"><label>Kondisi</label>
                    <select name="kondisi">
                        <option value="Aktif">Aktif</option>
                        <option value="Perbaikan">Perbaikan</option>
                        <option value="Non-Aktif">Non-Aktif</option> </select>
                </div>
                <button type="submit" name="tambah_meja" class="open-btn" style="width:100%; padding:12px;">Simpan</button>
            </form>
        </div>
    </div>

    <div id="modalEditMeja" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Edit Meja</h3><button class="close-btn-form" onclick="tutupModalEdit()">&times;</button></div>
            <form action="meja.php" method="POST">
                <input type="hidden" name="id_meja" id="edit_id">
                <div class="form-group"><label>Nomor Meja</label><input type="text" name="nomor_meja" id="edit_nomor" required></div>
                <div class="form-group"><label>Tipe</label>
                    <select name="tipe" id="edit_tipe" onchange="autoFillHargaEdit()">
                        <option value="Reguler">Reguler</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>
                <div class="form-group"><label>Harga</label><input type="number" name="harga" id="edit_harga" required></div>
                <div class="form-group"><label>Kondisi</label>
                    <select name="kondisi" id="edit_kondisi">
                        <option value="Aktif">Aktif</option>
                        <option value="Perbaikan">Perbaikan</option>
                        <option value="Non-Aktif">Non-Aktif</option> </select>
                </div>
                <button type="submit" name="edit_meja" class="open-btn" style="width:100%; padding:12px;">Update</button>
            </form>
        </div>
    </div>

    <div id="modalTarif" class="modal-overlay">
        <div class="modal-content-form">
            <div class="modal-header-form"><h3>Pengaturan Harga <span id="label_tipe"></span></h3></div>
            <form action="meja.php" method="POST">
                <input type="hidden" name="tipe_target" id="input_tipe_target">
                <div class="form-group"><label>Harga Baru</label><input type="number" name="harga_baru" id="input_harga_baru" required></div>
                <button type="submit" name="update_tarif_massal" class="open-btn" style="width:100%; padding:12px;">Simpan</button>
            </form>
        </div>
    </div>

    <script>
        const hargaReg = <?= $setting['harga_reguler'] ?>;
        const hargaVIP = <?= $setting['harga_vip'] ?>;
        function autoFillHarga() { document.getElementById('input_harga').value = (document.getElementById('input_tipe').value === 'VIP') ? hargaVIP : hargaReg; }
        function autoFillHargaEdit() { document.getElementById('edit_harga').value = (document.getElementById('edit_tipe').value === 'VIP') ? hargaVIP : hargaReg; }
        function bukaModalTarif(tipe) { document.getElementById('label_tipe').innerText = tipe; document.getElementById('input_tipe_target').value = tipe; document.getElementById('input_harga_baru').value = ''; document.getElementById('modalTarif').style.display = 'flex'; }
        function tutupModalTarif() { document.getElementById('modalTarif').style.display = 'none'; }
        function bukaModalTambah() { document.getElementById('modalTambahMeja').style.display = 'flex'; autoFillHarga(); }
        function tutupModalTambah() { document.getElementById('modalTambahMeja').style.display = 'none'; }
        function bukaModalEdit(id, nom, tip, har, kon) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nomor').value = nom;
            document.getElementById('edit_tipe').value = tip;
            document.getElementById('edit_harga').value = har;
            document.getElementById('edit_kondisi').value = kon;
            document.getElementById('modalEditMeja').style.display = 'flex';
        }
        function tutupModalEdit() { document.getElementById('modalEditMeja').style.display = 'none'; }
    </script>
</body>
</html>