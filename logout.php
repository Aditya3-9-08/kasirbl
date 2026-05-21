<?php
session_start();

// Kosongkan semua data variabel sesi
session_unset(); 

// Hancurkan sesi sepenuhnya
session_destroy(); 

// Paksa browser melupakan cache saat logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

header("Location: login.php");
exit();
?>