<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); // Kembali ke root
    exit();
}

$user_id = $_SESSION['user_id'];
$nama_user = $_SESSION['nama'];
$message = '';

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
        $stmt->execute([$booking_id, $user_id]);
        if ($stmt->rowCount() > 0) {
            $message = "<div class='alert alert-success alert-dismissible fade show'>Tiket dibatalkan. <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    } catch (PDOException $e) {
    }
}

$query = "SELECT b.id as booking_id, m.judul, m.harga, b.nomor_kursi, b.tanggal_pesan 
          FROM bookings b JOIN movies m ON b.movie_id = m.id 
          WHERE b.user_id = ? ORDER BY b.tanggal_pesan DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Dashboard Tiket | Bioskop Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
        }

        .navbar-custom {
            background: #0f2027;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .brand-text {
            color: #f39c12;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .card-glass {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .table thead {
            background: #2c3e50;
            color: white;
        }

        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.005);
            transition: 0.2s;
        }

        .btn-gold {
            background: #f39c12;
            color: #fff;
            font-weight: 500;
            border: none;
        }

        .btn-gold:hover {
            background: #e67e22;
            color: #fff;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-custom py-3 mb-5">
        <div class="container">
            <a class="navbar-brand brand-text" href="#">CINEMA<span class="text-white">TIX</span></a>
            <div class="d-flex align-items-center">
                <span class="text-light me-4">Welcome back, <strong><?= htmlspecialchars($nama_user) ?></strong></span>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#logoutModal">
                    Logout
                </button>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-dark">Tiket Saya</h3>
            <a href="create.php" class="btn btn-gold rounded-pill px-4 py-2 shadow-sm">+ Pesan Tiket</a>
        </div>

        <?= $message ?>

        <div class="card card-glass">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 text-center align-middle">
                        <thead>
                            <tr style="height: 50px;">
                                <th>No</th>
                                <th class="text-start ps-4">Judul Film</th>
                                <th>Kursi</th>
                                <th>Waktu Pemesanan</th>
                                <th>Total Pembayaran</th>
                                <th>Opsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($bookings) > 0): ?>
                                <?php $no = 1;
                                foreach ($bookings as $row): ?>
                                    <tr>
                                        <td class="text-muted"><?= $no++ ?></td>
                                        <td class="text-start ps-4 fw-bold text-dark"><?= htmlspecialchars($row['judul']) ?></td>
                                        <td><span class="badge bg-dark px-3 py-2 rounded-pill"><?= htmlspecialchars($row['nomor_kursi']) ?></span></td>
                                        <td class="text-muted small"><?= date('d M Y • H:i', strtotime($row['tanggal_pesan'])) ?></td>
                                        <td class="fw-semibold text-success">Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                                        <td>    
                                            <a href="?action=delete&id=<?= $row['booking_id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Batal pesanan?');">Batal</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-5 text-muted">
                                        <h5 class="mb-3">Belum ada tiket yang dipesan.</h5>
                                        <a href="create.php" class="btn btn-gold rounded-pill px-4">Cari Film Sekarang</a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #1e272e; border: 1px solid #f39c12; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.5);">
                <div class="modal-body text-center p-5">
                    <div class="mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="#f39c12" viewBox="0 0 16 16">
                            <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z" />
                            <path d="M7.002 11a1 1 0 1 1 2 0 1 1 0 0 1-2 0zM7.1 4.995a.905.905 0 1 1 1.8 0l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 4.995z" />
                        </svg>
                    </div>

                    <h4 class="fw-bold text-white mb-3">Konfirmasi Keluar</h4>
                    <p class="text-light mb-4" style="opacity: 0.8;">Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem CINEMATIX?</p>

                    <div class="d-flex justify-content-center gap-3">
                        <button type="button" class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold" data-bs-dismiss="modal">Batal</button>
                        <a href="../auth/logout.php" class="btn rounded-pill px-4 py-2 fw-bold" style="background: #f39c12; color: black; border: none;">Ya, Keluar</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>