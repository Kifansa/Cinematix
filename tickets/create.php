<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// 1. Ambil data film yang sedang tayang
try {
    $stmt_movies = $pdo->query("SELECT * FROM movies WHERE status = 'showing'");
    $movies = $stmt_movies->fetchAll();
} catch (PDOException $e) {
    die("Error memuat film.");
}

// 2. LOGIKA DATABASE DINAMIS: Ambil seluruh data kursi yang sudah dipesan
try {
    $stmt_bookings = $pdo->query("SELECT movie_id, nomor_kursi FROM bookings");
    $all_bookings = $stmt_bookings->fetchAll();

    // Kelompokkan kursi berdasarkan movie_id
    $booked_seats = [];
    foreach ($all_bookings as $booking) {
        $booked_seats[$booking['movie_id']][] = $booking['nomor_kursi'];
    }
    // Konversi ke format JSON agar bisa dibaca oleh JavaScript di frontend
    $booked_seats_json = json_encode($booked_seats);
} catch (PDOException $e) {
    die("Error memuat data kursi.");
}

// Proses penyimpanan saat form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $movie_id = intval($_POST['movie_id']);
    $nomor_kursi = htmlspecialchars($_POST['nomor_kursi']);

    if (!empty($movie_id) && !empty($nomor_kursi)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO bookings (user_id, movie_id, nomor_kursi) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $movie_id, $nomor_kursi]);
            header("Location: index.php");
            exit();
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>Gagal memesan: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Silakan pilih film dan kursi terlebih dahulu!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Pesan Tiket | CINEMATIX</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #0f2027;
            color: white;
            font-family: 'Segoe UI', sans-serif;
            padding-bottom: 50px;
        }

        .poster-container::-webkit-scrollbar {
            display: none;
        }

        .poster-container {
            /* Perintah Flexbox yang hilang saya kembalikan di sini */
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            gap: 20px;
            overflow-x: auto;
            padding: 20px 0;

            /* Perintah untuk menyembunyikan scrollbar bawaan */
            -ms-overflow-style: none;
            scrollbar-width: none;
            scroll-behavior: smooth;
            /* Tambahan agar efek slider tombol lebih mulus */
        }

        .carousel-wrapper {
            position: relative;
            padding: 0 40px;
        }

        .scroll-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f1c40f, #f39c12);
            color: #000;
            border: none;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.3s;
        }

        .scroll-btn:hover {
            background: #e67e22;
            transform: translateY(-50%) scale(1.1);
        }

        .left-btn {
            left: -10px;
        }

        .right-btn {
            right: -10px;
        }

        .movie-card {
            position: relative;
            width: 200px;
            min-width: 200px;
            max-width: 200px;
            height: 300px;
            flex: 0 0 auto;
            border-radius: 15px;
            overflow: hidden;
            cursor: pointer;
            border: 3px solid transparent;
            transition: 0.4s;
            background: #2c3e50;
        }

        /* Pastikan kode img di bawahnya tetap seperti ini: */
        .movie-card img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: 0.5s;
            opacity: 0.7;
            z-index: 1;
        }

        .movie-card .info {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 30px 15px 15px 15px;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0) 100%);
            transform: translateY(100%);
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 2;
        }

        .movie-card:hover {
            border-color: #f39c12;
            box-shadow: 0 0 20px rgba(243, 156, 18, 0.5);
        }

        .movie-card:hover img {
            transform: scale(1.1);
            opacity: 1;
        }

        .movie-card:hover .info {
            transform: translateY(0);
        }

        /* Teks muncul */
        .movie-card.selected {
            border-color: #f39c12;
            background: #f39c12;
        }

        .movie-card.selected img {
            opacity: 1;
        }

        .screen {
            width: 100%;
            height: 10px;
            background: #fff;
            margin: 40px 0;
            border-radius: 50%;
            box-shadow: 0 10px 20px rgba(255, 255, 255, 0.3);
            text-align: center;
            font-size: 12px;
            color: #555;
            line-height: 40px;
        }

        .seat-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 10px;
            justify-content: center;
            max-width: 400px;
            margin: 0 auto;
        }

        /* CSS BUG FIX: Struktur state kursi yang lebih solid */
        /* State Default (Tersedia) */
        .seat {
            width: 35px;
            height: 35px;
            background-color: #2ecc71;
            /* Warna hijau default */
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.2s, transform 0.2s, box-shadow 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: bold;
            color: white;
        }

        /* Efek Hover (Hanya jika tidak diduduki dan tidak sedang dipilih) */
        .seat:not(.occupied):not(.selected):hover {
            background-color: #27ae60;
            transform: scale(1.1);
        }

        /* State Pilihan (Harus menggunakan urutan selector yang kuat) */
        .seat-grid .seat.selected {
            background-color: #f39c12 !important;
            /* Wajib ada !important */
            box-shadow: 0 0 12px #f39c12 !important;
            transform: scale(1.1);
            color: black;
        }

        /* State Terisi (Occupied) */
        .seat-grid .seat.occupied {
            background-color: #e74c3c;
            /* Warna Merah */
            cursor: not-allowed;
            opacity: 0.8;
        }

        /* Ubah dari .seat-grid .seat.selected menjadi .seat.selected saja */
        .seat.selected {
            background-color: #f39c12 !important;
            box-shadow: 0 0 12px #f39c12;
            transform: scale(1.1);
            color: black;
        }

        /* Ubah dari .seat-grid .seat.occupied menjadi .seat.occupied saja */
        .seat.occupied {
            background-color: #e74c3c !important;
            cursor: not-allowed;
            opacity: 0.8;
        }

        .legend {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
            font-size: 13px;
            pointer-events: none;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>

<body>

    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold"><span style="color: #f39c12;">BOOKING</span> TICKET</h2>
            <a href="index.php" class="btn btn-outline-light rounded-pill px-4">Kembali</a>
        </div>

        <?= $message ?>

        <form method="POST" id="bookingForm">
            <h5 class="text-uppercase small mb-3" style="color: #f39c12; letter-spacing: 2px;">Step 1: Pilih Film</h5>

            <div class="carousel-wrapper mb-5">
                <button type="button" class="scroll-btn left-btn" onclick="scrollMovies('left')">&#10094;</button>

                <div class="poster-container" id="movieContainer">
                    <?php foreach ($movies as $movie): ?>
                        <div class="movie-card" onclick="selectMovie(<?= $movie['id'] ?>, this)">
                            <?php $posterFile = !empty($movie['poster']) ? htmlspecialchars($movie['poster']) : 'not_found'; ?>
                            <img src="../assets/images/posters/<?= $posterFile ?>"
                                alt="Poster <?= htmlspecialchars($movie['judul']) ?>"
                                onerror="this.src='https://via.placeholder.com/200x300/2c3e50/ffffff?text=Poster+Not+Found'">
                            <div class="info">
                                <div class="fw-bold"><?= htmlspecialchars($movie['judul']) ?></div>
                                <div class="small text-warning">Rp <?= number_format($movie['harga'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" class="scroll-btn right-btn" onclick="scrollMovies('right')">&#10095;</button>
            </div>

            <input type="hidden" name="movie_id" id="selected_movie_id" required>

            <div class="row justify-content-center">
                <div class="col-md-6 text-center">
                    <h5 class="text-uppercase small mb-1" style="color: #f39c12; letter-spacing: 2px;">Step 2: Pilih Kursi</h5>
                    <div class="screen">LAYAR BIOSKOP</div>

                    <div class="seat-grid">
                        <?php
                        $rows = ['A', 'B', 'C', 'D', 'E'];
                        foreach ($rows as $row) {
                            for ($i = 1; $i <= 8; $i++) {
                                $seatID = $row . $i;
                                echo "<div class='seat' id='seat-$seatID' onclick='selectSeat(\"$seatID\", this)'>$seatID</div>";
                            }
                        }
                        ?>
                    </div>

                    <div class="legend">
                        <div class="legend-item">
                            <div class="seat" style="width:20px; height:20px;"></div> Tersedia
                        </div>
                        <div class="legend-item">
                            <div class="seat selected" style="width:20px; height:20px;"></div> Pilihan
                        </div>
                        <div class="legend-item">
                            <div class="seat occupied" style="width:20px; height:20px;"></div> Terisi
                        </div>
                    </div>

                    <input type="hidden" name="nomor_kursi" id="selected_seat" required>

                    <div class="mt-5">
                        <div id="summary" class="mb-3 text-muted small">Belum ada film dan kursi yang dipilih</div>
                        <button type="submit" class="btn btn-lg w-100 rounded-pill fw-bold"
                            style="background: #f39c12; color: black;">KONFIRMASI PESANAN</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        const bookedSeatsData = <?= $booked_seats_json ?>;

        function selectMovie(movieID, element) {
            console.log("Data Kursi Terisi:", bookedSeatsData);
            document.querySelectorAll('.movie-card').forEach(card => card.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('selected_movie_id').value = movieID;

            document.querySelectorAll('.seat-grid .seat').forEach(seat => {
                seat.classList.remove('occupied', 'selected');
            });
            document.getElementById('selected_seat').value = '';

            if (bookedSeatsData[movieID]) {
                bookedSeatsData[movieID].forEach(seatID => {
                    const targetSeat = document.getElementById('seat-' + seatID);
                    if (targetSeat) {
                        targetSeat.classList.add('occupied');
                    }
                });
            }

            updateSummary();
        }

        function selectSeat(seatID, element) {
            if (element.classList.contains('occupied')) return;
            if (!document.getElementById('selected_movie_id').value) {
                alert("Silakan pilih film terlebih dahulu!");
                return;
            }

            document.querySelectorAll('.seat-grid .seat').forEach(s => s.classList.remove('selected'));
            element.classList.add('selected');
            document.getElementById('selected_seat').value = seatID;

            updateSummary();
        }

        function updateSummary() {
            const movieElement = document.querySelector('.movie-card.selected .fw-bold');
            const seat = document.getElementById('selected_seat').value;
            const summary = document.getElementById('summary');

            let movieName = movieElement ? movieElement.innerText : '-';
            let seatName = seat ? seat : '-';

            summary.innerHTML = `Film: <strong class='text-white'>${movieName}</strong> | Kursi: <strong class='text-white'>${seatName}</strong>`;
        }

        function scrollMovies(direction) {
            const container = document.getElementById('movieContainer');
            const scrollAmount = 220; // Sesuai lebar poster (200) + jarak gap (20)

            if (direction === 'left') {
                container.scrollBy({
                    left: -scrollAmount,
                    behavior: 'smooth'
                });
            } else {
                container.scrollBy({
                    left: scrollAmount,
                    behavior: 'smooth'
                });
            }
        }
    </script>
</body>

</html>