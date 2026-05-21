<?php
// Menangkap halaman mana yang sedang aktif
$active = isset($active_page) ? $active_page : 'dashboard';
?>

<aside class="sidebar">
    <div class="logo">
        <h2>Billiard<span>Spot</span></h2>
    </div>
    
    <nav class="menu">
        <ul>
            <li class="<?= ($active == 'dashboard') ? 'active' : '' ?>">
                <a href="index.php"><i class="fas fa-home"></i> Dashboard</a>
            </li>
            <li class="<?= ($active == 'meja') ? 'active' : '' ?>">
                <a href="meja.php"><i class="fas fa-table"></i> Manajemen Meja</a>
            </li>
            <li class="<?= ($active == 'pesanan') ? 'active' : '' ?>">
                <a href="pesanan.php"><i class="fas fa-coffee"></i> Pesanan F&B</a>
            </li>
            <li class="<?= ($active == 'transaksi') ? 'active' : '' ?>">
                <a href="transaksi.php"><i class="fas fa-file-invoice-dollar"></i> Transaksi</a>
            </li>
            <li class="<?= ($active == 'laporan') ? 'active' : '' ?>">
    <a href="laporan.php"><i class="fas fa-chart-line"></i> Laporan</a>
</li>

<li>
    <a href="logout.php" style="color: #ef4444;">
        <i class="fas fa-sign-out-alt"></i> Keluar
    </a>
</li>
        </ul>
    </nav>
</aside>