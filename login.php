<?php
session_start();

// --- KODE ANTI-CACHE BROWSER ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
// -------------------------------

include 'koneksi.php';

// Jika pengguna sudah login, langsung pantulkan ke dashboard
if (isset($_SESSION['login'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Cek kecocokan data di database
    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    
    if (mysqli_num_rows($cek) > 0) {
        $data = mysqli_fetch_assoc($cek);
        
        // Simpan data ke dalam Session
        $_SESSION['login'] = true;
        $_SESSION['user_id'] = $data['id'];
        $_SESSION['nama'] = $data['nama'];
        $_SESSION['role'] = $data['role'];
        
        header("Location: index.php");
        exit();
    } else {
        $error = 'Username atau Password salah!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login | BilliardSpot</title>
    <style>
        /* Mengatur font dan background efek glow ungu */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background-color: #05000a; /* Hitam sangat pekat */
            background-image: radial-gradient(circle at 50% 40%, #581c87 0%, #05000a 60%); /* Glow ungu di tengah */
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
            color: #fff;
        }

        /* Desain Kotak Kaca (Glassmorphism) */
        .glass-card {
            background: rgba(255, 255, 255, 0.03); /* Transparan putih tipis */
            backdrop-filter: blur(15px); /* Efek blur kaca */
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.15); /* Border tipis bercahaya */
            border-radius: 20px;
            padding: 50px 40px;
            width: 100%;
            max-width: 350px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.5); /* Bayangan hitam */
            text-align: center;
        }

        /* Tipografi */
        .logo-title {
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 3px;
            margin-bottom: 15px;
            font-family: 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif;
            text-transform: uppercase;
        }

        .welcome-text {
            font-size: 18px;
            margin-bottom: 40px;
            font-weight: 300;
            color: #e5e7eb;
        }

        /* Desain Form Input */
        .form-group {
            text-align: left;
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            margin-bottom: 8px;
            color: #d1d5db;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(0, 0, 0, 0.3); /* Input semi-transparan hitam */
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 15px;
            box-sizing: border-box;
            transition: 0.3s;
        }

        .form-group input:focus {
            border-color: #a855f7; /* Ungu terang saat di-klik */
            outline: none;
            box-shadow: 0 0 10px rgba(168, 85, 247, 0.4);
        }

        /* Link Lupa Password */
        .forgot-link {
            display: block;
            text-align: left;
            font-size: 12px;
            color: #9ca3af;
            text-decoration: none;
            margin-top: -10px;
            margin-bottom: 30px;
            transition: 0.2s;
        }

        .forgot-link:hover {
            color: #fff;
        }

        /* Tombol Login Ungu */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #6d28d9; /* Ungu solid */
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s, transform 0.1s;
        }

        .btn-login:hover {
            background: #7e22ce;
        }

        .btn-login:active {
            transform: scale(0.98); /* Efek ditekan */
        }

        /* Teks Bawah */
        .footer-text {
            margin-top: 30px;
            font-size: 13px;
            color: #9ca3af;
        }

        .footer-text span {
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        /* Notifikasi Error */
        .alert {
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid rgba(220, 38, 38, 0.5);
            color: #fca5a5;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <div class="glass-card">
        <div class="logo-title">BILLIARD</div>
        <div class="welcome-text">KASIR</div>
        
        <?php if($error != '') echo "<div class='alert'>$error</div>"; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="admin" value="admin" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>         
            <button type="submit" name="login" class="btn-login">Login</button>
        </form>

</body>
</html>