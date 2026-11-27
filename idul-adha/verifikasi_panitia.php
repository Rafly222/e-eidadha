<?php
// 1. Memulai session untuk manajemen login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Mengimpor file koneksi database
require_once 'include/config.php';

// 3. Cek apakah user sudah login dan ROLENYA PANITIA
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'panitia') {
    header("Location: login.php"); // Arahkan ke halaman login jika bukan panitia
    exit();
}

$nik_panitia = $_SESSION['user']['nik'] ?? $_SESSION['nik'] ?? $_SESSION['user_id'] ?? '';

// Ambil data nama dan nik panitia dari tabel users jika belum lengkap di session
$panitia = ['nama' => $_SESSION['user']['nama'] ?? 'Panitia'];
if (empty($panitia['nama']) || empty($nik_panitia)) {
    $sql_panitia = "SELECT nik, nama FROM users WHERE nik = ?";
    $stmt = $conn->prepare($sql_panitia);
    $stmt->bind_param('s', $nik_panitia);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row_p = $result->fetch_assoc()) {
        $panitia['nama'] = $row_p['nama'];
        $nik_panitia = $row_p['nik'];
    }
    $stmt->close();
}

// 4. Handle Konfirmasi / Klaim Jatah Daging Mandiri oleh Panitia (Solusi B)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['klaim_mandiri'])) {
    $id_bagian = (int)($_POST['id_bagian'] ?? 0);
    if ($id_bagian > 0 && !empty($nik_panitia)) {
        $update_claim = $conn->prepare("UPDATE pembagian_daging 
                                       SET status_ambil = 'sudah'
                                       WHERE id_bagian = ? AND nik = ?");
        $update_claim->bind_param("is", $id_bagian, $nik_panitia);
        if ($update_claim->execute() && $update_claim->affected_rows > 0) {
            $_SESSION['flash_msg'] = [
                'type' => 'success',
                'text' => 'Alhamdulillah, jatah daging Anda berhasil dikonfirmasi sebagai SUDAH DIAMBIL.'
            ];
        } else {
            $_SESSION['flash_msg'] = [
                'type' => 'info',
                'text' => 'Jatah daging Anda sudah berstatus diambil sebelumnya.'
            ];
        }
        $update_claim->close();
    }
    header("Location: verifikasi_panitia.php");
    exit();
}

// 5. Ambil data jatah daging panitia yang sedang login langsung dari tabel pembagian_daging
$jatah_panitia = null;
if (!empty($nik_panitia)) {
    $stmt_jatah = $conn->prepare("SELECT id_bagian, berat_daging, status_ambil, qrcode_path
                                  FROM pembagian_daging
                                  WHERE nik = ?");
    $stmt_jatah->bind_param("s", $nik_panitia);
    $stmt_jatah->execute();
    $res_jatah = $stmt_jatah->get_result();
    if ($res_jatah && $res_jatah->num_rows > 0) {
        $jatah_panitia = $res_jatah->fetch_assoc();
    }
    $stmt_jatah->close();
}

// Pastikan file QR Code ada jika panitia punya alokasi
$qr_file = '';
if ($jatah_panitia && !empty($jatah_panitia['qrcode_path'])) {
    $qr_file = $jatah_panitia['qrcode_path'];
    $full_qr_path = __DIR__ . '/' . $qr_file;
    if (!file_exists($full_qr_path)) {
        if (file_exists(__DIR__ . '/include/phpqrcode/phpqrcode.php')) {
            require_once __DIR__ . '/include/phpqrcode/phpqrcode.php';
            if (!is_dir(__DIR__ . '/qrcodes')) {
                mkdir(__DIR__ . '/qrcodes', 0777, true);
            }
            QRcode::png($nik_panitia, $full_qr_path, QR_ECLEVEL_L, 5, 2);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pengambilan - Panel Panitia</title>
    
    <!-- Bootstrap CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body { background-color: #f8f9fa; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,.1); }
        .card { border: none; border-radius: 0.75rem; box-shadow: 0 4px 12px rgba(0,0,0,.08); }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-check text-primary"></i> Panel Panitia</a>
            <div class="d-flex align-items-center">
                <span class="navbar-text me-3">Selamat Bertugas, <strong><?php echo htmlspecialchars($panitia['nama']); ?></strong></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="container mt-4">
        <!-- Notifikasi Flash Message -->
        <?php if (!empty($_SESSION['flash_msg'])): ?>
            <div class="alert alert-<?php echo htmlspecialchars($_SESSION['flash_msg']['type']); ?> alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($_SESSION['flash_msg']['text']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['flash_msg']); ?>
        <?php endif; ?>

        <!-- Judul Halaman -->
        <div class="row mb-4">
            <div class="col">
                <h2 class="fw-light">Verifikasi Pengambilan Daging</h2>
                <p class="text-muted">Pindai QR Code kartu warga untuk verifikasi, atau konfirmasi jatah daging Anda sendiri di bawah.</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Kolom Kiri: Jatah Panitia Sendiri (Solusi B) -->
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header bg-success text-white d-flex align-items-center">
                        <i class="bi bi-person-badge fs-5 me-2"></i>
                        <h5 class="mb-0">Jatah Daging Panitia Anda</h5>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <p class="text-muted small mb-3">
                                Sebagai panitia yang bertugas sekaligus warga penerima daging kurban, Anda dapat mengonfirmasi pengambilan jatah Anda langsung di sini tanpa perlu scan QR.
                            </p>
                            
                            <?php if ($jatah_panitia): ?>
                                <?php 
                                    $is_sudah = ($jatah_panitia['status_ambil'] === 'sudah');
                                ?>
                                <div class="p-3 bg-light rounded-3 mb-3 border">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted small">Penerima:</span>
                                        <strong class="text-dark"><?php echo htmlspecialchars($panitia['nama']); ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted small">Alokasi Daging:</span>
                                        <span class="badge bg-primary fs-6"><?php echo number_format($jatah_panitia['berat_daging'], 2, ',', '.'); ?> Kg</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted small">Status Pengambilan:</span>
                                        <?php if ($is_sudah): ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Sudah Diambil</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i> Belum Diambil</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-secondary py-2 small">
                                    Tidak ada catatan jatah daging untuk akun ini.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <?php if ($jatah_panitia): ?>
                                <?php if ($is_sudah): ?>
                                    <div class="alert alert-success d-flex align-items-center py-2 mb-0">
                                        <i class="bi bi-check2-circle fs-4 me-2"></i>
                                        <div class="small">Jatah daging Anda telah tercatat <strong>Sudah Diambil</strong> di sistem laporan.</div>
                                    </div>
                                <?php else: ?>
                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengonfirmasi pengambilan jatah daging Anda sebesar <?php echo number_format($jatah_panitia['berat_daging'], 2, ',', '.'); ?> Kg?');">
                                        <input type="hidden" name="id_bagian" value="<?php echo (int)$jatah_panitia['id_bagian']; ?>">
                                        <button type="submit" name="klaim_mandiri" class="btn btn-success w-100 py-2 fw-semibold shadow-sm">
                                            <i class="bi bi-bag-check-fill me-2"></i>Klaim Jatah Daging Saya
                                        </button>
                                    </form>
                                    <small class="text-muted d-block text-center mt-2">Tekan tombol di atas saat Anda mengambil bagian daging Anda.</small>
                                <?php endif; ?>

                                <?php if (!empty($qr_file) && file_exists(__DIR__ . '/' . $qr_file)): ?>
                                    <div class="text-center mt-3 pt-2 border-top">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#qrSayaCollapse">
                                            <i class="bi bi-qr-code me-1"></i> Tampilkan QR Code Saya
                                        </button>
                                        <div class="collapse mt-2" id="qrSayaCollapse">
                                            <img src="<?php echo htmlspecialchars($qr_file); ?>" alt="QR Code" class="img-fluid border p-2 bg-white rounded shadow-sm" style="max-width: 140px;">
                                            <p class="small text-muted mt-1 mb-0">Atau minta sesama panitia memindai kode ini.</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Scanner QR Code Warga -->
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white d-flex align-items-center">
                        <i class="bi bi-qr-code-scan fs-5 me-2"></i>
                        <h5 class="mb-0">Pemindai QR Code Warga</h5>
                    </div>
                    <div class="card-body text-center p-4">
                        <!-- 1. Tempat untuk menampilkan video kamera -->
                        <div id="qr-reader" style="width: 100%; max-width: 500px; margin: auto;"></div>
                        
                        <!-- 2. Tempat untuk menampilkan hasil scan -->
                        <div id="scan-result" class="mt-4">
                            <p class="text-muted">Arahkan kamera ke QR Code kartu warga...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <footer class="text-center py-4 mt-5 bg-white"><div class="container"><p class="text-muted mb-0">© 2025 Panitia Qurban RT 001 Desa AAAA.</p></div></footer>

    <!-- Bootstrap JS dari CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Library dan Logika Scanner -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script>
        function onScanSuccess(decodedText, decodedResult) {
            console.log(`Code matched = ${decodedText}`, decodedResult);
            let scanner = html5QrcodeScanner;
            scanner.clear().catch(error => console.error("Gagal membersihkan scanner.", error));
            
            document.getElementById('scan-result').innerHTML = `
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Memproses token...</p>
            `;
            
            fetch('proses/proses_verifikasi.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'token=' + encodeURIComponent(decodedText)
            })
            .then(response => response.json())
            .then(data => {
                let resultHtml = '';
                if (data.status === 'success') {
                    resultHtml = `
                        <div class="alert alert-success">
                            <h4 class="alert-heading"><i class="bi bi-check-circle-fill"></i> Verifikasi Berhasil!</h4>
                            <p><strong>Nama:</strong> ${data.nama}</p>
                            <p><strong>Jatah:</strong> ${data.berat_kg} kg</p>
                            <hr>
                            <p class="mb-0">Status telah diperbarui menjadi SUDAH DIAMBIL.</p>
                        </div>
                        <button onclick="window.location.reload()" class="btn btn-primary mt-3">Scan Berikutnya</button>
                    `;
                } else {
                    resultHtml = `
                        <div class="alert alert-danger">
                            <h4 class="alert-heading"><i class="bi bi-x-circle-fill"></i> Gagal!</h4>
                            <p>${data.message}</p>
                        </div>
                        <button onclick="window.location.reload()" class="btn btn-danger mt-3">Coba Lagi</button>
                    `;
                }
                document.getElementById('scan-result').innerHTML = resultHtml;
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('scan-result').innerHTML = `
                    <div class="alert alert-danger">Terjadi kesalahan saat menghubungi server.</div>
                    <button onclick="window.location.reload()" class="btn btn-secondary mt-3">Ulangi</button>
                `;
            });
        }

        function onScanFailure(error) { /* Biarkan kosong */ }

        let html5QrcodeScanner = new Html5QrcodeScanner(
            "qr-reader", { fps: 10, qrbox: { width: 250, height: 250 } }, false
        );
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    </script>

</body>
</html>
