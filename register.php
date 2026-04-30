<?php
require_once 'config/db.php';
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = htmlspecialchars($_POST['nama']);
    $email = htmlspecialchars($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$nama, $email, $password]);
        $message = "<div class='alert alert-success text-center'>Registrasi sukses! <a href='index.php' class='text-dark fw-bold'>Login di sini</a></div>";
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = "<div class='alert alert-danger text-center'>Email sudah terdaftar!</div>";
        } else {
            $message = "<div class='alert alert-danger text-center'>Error sistem.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register | Bioskop Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #0f2027, #203a43, #2c5364); min-height: 100vh; display: flex; align-items: center; }
        .login-card { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); color: white; }
        .form-control { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; }
        .form-control:focus { background: rgba(255,255,255,0.15); border-color: #f39c12; color: white; box-shadow: none; }
        .form-control::placeholder { color: #aaa; }
        .btn-gold { background: linear-gradient(135deg, #f1c40f, #f39c12); border: none; color: #000; font-weight: bold; transition: transform 0.2s; }
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4); color: #000;}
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
                    <h3 class="fw-bold text-white">Buat Akun</h3>
                    <p class="text-light small">Bergabunglah untuk pengalaman menonton terbaik</p>
                </div>
                <?= $message ?>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label small text-uppercase text-light">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control rounded-pill px-4" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-uppercase text-light">Email</label>
                        <input type="email" name="email" class="form-control rounded-pill px-4" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-uppercase text-light">Password</label>
                        <input type="password" name="password" class="form-control rounded-pill px-4" required>
                    </div>
                    <button type="submit" class="btn btn-gold w-100 rounded-pill py-2 mb-3">DAFTAR SEKARANG</button>
                </form>
                <div class="text-center mt-3">
                    <span class="text-light small">Already have an account? <a href="index.php" class="text-gold">Login here</a></span>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>