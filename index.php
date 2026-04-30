<?php
session_start();
require_once 'config/db.php'; // Path disesuaikan karena ada di root

if (isset($_SESSION['user_id'])) {
    header("Location: tickets/index.php");
    exit();
}

$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status_akun'] === 'aktif') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                header("Location: tickets/index.php");
                exit();
            } else {
                $message = "<div class='alert alert-warning text-center'>Akun berstatus: <strong>" . htmlspecialchars(ucfirst($user['status_akun'])) . "</strong>.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger text-center'>Email atau password salah!</div>";
        }
    } catch(PDOException $e) {
        $message = "<div class='alert alert-danger text-center'>Terjadi kesalahan sistem.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Bioskop Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            /* Tema Cinematic Premium */
            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            color: white;
        }
        .form-control {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.15);
            border-color: #f39c12;
            color: white;
            box-shadow: none;
        }
        .form-control::placeholder { color: #aaa; }
        .btn-gold {
            background: linear-gradient(135deg, #f1c40f, #f39c12);
            border: none;
            color: #000;
            font-weight: bold;
            transition: transform 0.2s;
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            color: #000;
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }
        .text-gold { color: #f39c12; text-decoration: none; }
        .text-gold:hover { text-decoration: underline; color: #f1c40f; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card p-4">
                <div class="text-center mb-4">
                    <h2 class="fw-bold" style="color: #f39c12;">CINEMA<span class="text-white">TIX</span></h2>
                    <p class="text-light small">Masuk untuk memesan tiket Anda</p>
                </div>
                <?= $message ?>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small text-uppercase text-light">Email</label>
                        <input type="email" name="email" class="form-control rounded-pill px-4" placeholder="nama@email.com" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-uppercase text-light">Password</label>
                        <input type="password" name="password" class="form-control rounded-pill px-4" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-gold w-100 rounded-pill py-2 mb-3">MASUK</button>
                </form>
                <div class="text-center mt-3">
                    <span class="text-light small">Don't have an account? <a href="register.php" class="text-gold">Register here</a></span>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>