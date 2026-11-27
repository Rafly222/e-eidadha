<?php
// Memulai session untuk manajemen login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengimpor file koneksi database
require_once 'include/config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // Arahkan ke halaman login jika belum
    exit();
}

$nik = $_SESSION['nik'] ?? $_SESSION['user_id'] ?? '';
// Ambil data warga langsung dari tabel users dan pembagian_daging berdasarkan NIK
$sql_warga = "SELECT u.nama, u.alamat, u.nik, pd.berat_daging, pd.qrcode_path, pd.id_bagian, pd.status_ambil 
              FROM users u 
              LEFT JOIN pembagian_daging pd ON u.nik = pd.nik 
              WHERE u.nik = ?";
$stmt = $conn->prepare($sql_warga);
$stmt->bind_param('s', $nik);
$stmt->execute();
$result = $stmt->get_result();
$warga = $result->fetch_assoc();

// Jika data warga tidak ditemukan, tampilkan pesan
if(!$warga) {
    die("Data warga tidak ditemukan di sistem.");
}

// Pastikan file QR Code ada di folder, jika belum ada otomatis generate
if (!empty($warga['qrcode_path'])) {
    $qr_file_disk = __DIR__ . '/' . $warga['qrcode_path'];
    if (!file_exists($qr_file_disk)) {
        require_once __DIR__ . '/include/phpqrcode/phpqrcode.php';
        $qr_dir = dirname($qr_file_disk);
        if (!is_dir($qr_dir)) {
            mkdir($qr_dir, 0777, true);
        }
        QRcode::png($warga['nik'], $qr_file_disk, QR_ECLEVEL_L, 5, 2);
    }
}

// --- Mengambil Info Umum Qurban dari Database ---
$sql_info = "SELECT jenis, jumlah FROM hewan_qurban";
$result_info = $conn->query($sql_info);
$info_qurban = ['sapi' => 0, 'kambing' => 0];
if ($result_info) {
    while($row = $result_info->fetch_assoc()) {
        $j = strtolower($row['jenis']);
        $info_qurban[$j] = ($info_qurban[$j] ?? 0) + $row['jumlah'];
    }
}
$sql_total_penerima = "SELECT COUNT(*) as total FROM pembagian_daging";
$info_qurban['total_penerima'] = $conn->query($sql_total_penerima)->fetch_assoc()['total'] ?? 0;

// Data pengumuman
$pengumuman = [
    'judul' => 'Pengambilan Daging Qurban Dimulai Pukul 10.00 WIB',
    'isi' => 'Diharapkan warga membawa Kartu Pengambilan Daging yang telah dicetak atau menunjukkan QR Code melalui handphone kepada panitia di lokasi pembagian.',
    'tanggal' => '17 Juni 2025'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Warga - Qurban 1446 H</title>
    
    <!-- Bootstrap CSS dari CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons dari CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <style>
        body { background-color: #f8f9fa; }
        .navbar-brand { font-weight: bold; }
        .card { border: none; border-radius: 0.75rem; box-shadow: 0 4px 12px rgba(0,0,0,.08); }
        .card-header { background-color: #fff; border-bottom: 1px solid #eee; }
        @media print {
            body * { visibility: hidden; }
            #kartu-qurban-wrapper, #kartu-qurban-wrapper * { visibility: visible; }
            #kartu-qurban-wrapper { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm no-print">
        <div class="container">
            <a class="navbar-brand text-success" href="#">
                <i class="bi bi-moon-stars-fill me-2"></i>Qurban RT 001
            </a>
            <div class="d-flex align-items-center">
                <span class="navbar-text me-3 d-none d-sm-inline">
                    Assalamu'alaikum, <strong><?php echo htmlspecialchars($warga['nama']); ?></strong>
                </span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="container my-4">
        <!-- Banner Selamat Datang -->
        <div class="p-4 mb-4 bg-white rounded-3 shadow-sm no-print">
            <div class="container-fluid py-2">
                <h2 class="display-6 fw-bold">Selamat Datang di Portal Qurban</h2>
                <p class="col-md-8 fs-5 text-muted">Halaman ini memuat informasi mengenai alokasi daging qurban dan kartu digital Anda.</p>
            </div>
        </div>

        <div class="row">
            <!-- Kolom Kiri: Kartu Pengambilan Daging -->
            <div class="col-lg-7 mb-4">
                <div class="card h-100" id="kartu-qurban-wrapper">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-ticket-perforated-fill"></i> Kartu Pengambilan Daging</h5>
                    </div>
                    <div class="card-body" id="kartu-qurban">
                        <?php if (!empty($warga['berat_daging'])): ?>
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h4 class="card-title"><?php echo htmlspecialchars($warga['nama']); ?></h4>
                                    <p class="card-text text-muted mb-2"><?php echo htmlspecialchars($warga['alamat']); ?></p>
                                    <hr>
                                    <p class="mb-0">Jatah Daging Anda:</p>
                                    <p class="fs-2 fw-bold text-success"><?php echo number_format($warga['berat_daging'], 1, ',', '.'); ?> kg</p>
                                    <p class="mb-0">Status Pengambilan: 
                                        <?php if ($warga['status_ambil'] === 'sudah'): ?>
                                            <span class="badge bg-success">Sudah Diambil</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Belum Diambil</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <img src="<?php echo htmlspecialchars($warga['qrcode_path']); ?>" alt="QR Code" class="img-fluid rounded">
                                    <small class="text-muted d-block mt-2">Tunjukkan kode ini ke panitia</small>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center p-5">
                                <i class="bi bi-info-circle display-4 text-warning"></i>
                                <h5 class="mt-3">Data Pembagian Belum Tersedia</h5>
                                <p class="text-muted">Data pembagian daging untuk Anda belum dibuat oleh panitia. Silakan cek kembali nanti.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($warga['berat_daging'])): ?>
                    <div class="card-footer bg-light text-center no-print">
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="bi bi-printer"></i> Cetak Kartu
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kolom Kanan: Pengumuman dan Info -->
            <div class="col-lg-5 no-print">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0"><i class="bi bi-megaphone-fill"></i> Pengumuman Panitia</h5></div>
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($pengumuman['judul']); ?></h6>
                        <p class="card-text"><?php echo htmlspecialchars($pengumuman['isi']); ?></p>
                        <small class="text-muted">Dipublikasikan pada: <?php echo htmlspecialchars($pengumuman['tanggal']); ?></small>
                    </div>
                </div>
                <div class="card">
                     <div class="card-header"><h5 class="mb-0"><i class="bi bi-info-circle-fill"></i> Informasi Umum Qurban</h5></div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">Total Hewan Sapi <span class="badge bg-primary rounded-pill fs-6"><?php echo $info_qurban['sapi']; ?> Ekor</span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Total Hewan Kambing <span class="badge bg-primary rounded-pill fs-6"><?php echo $info_qurban['kambing']; ?> Ekor</span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Total Penerima Daging <span class="badge bg-primary rounded-pill fs-6"><?php echo $info_qurban['total_penerima']; ?> Orang</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
    <footer class="text-center py-4 mt-5 bg-white no-print"><div class="container"><p class="text-muted mb-0">&copy; 2025 Panitia Qurban RT 001 Desa AAAA.</p></div></footer>

    <!-- Bootstrap JS dari CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
