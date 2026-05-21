<?php
// Pengaturan default database Laragon
$host = "localhost";
$user = "root";
$pass = ""; // Dikosongkan karena password default Laragon tidak ada
$db   = "db_billiard";

// Membuat koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>