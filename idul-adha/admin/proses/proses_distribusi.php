<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Sesuaikan path ini dengan struktur Anda
require_once '../../include/config.php';
// Menggunakan __DIR__ untuk path yang lebih pasti
require_once __DIR__ . '/../../include/phpqrcode/phpqrcode.php';

if (isset($_POST['generate_all'])) {
    $qrcodes_dir = '../../qrcodes/'; 
    if (!is_dir($qrcodes_dir)) {
        mkdir($qrcodes_dir, 0777, true);
    }

    // 1. Ambil semua warga dari tabel USERS yang BELUM punya kartu distribusi (kecuali admin)
    $sql = "SELECT u.nik, u.nama, u.panitia, u.berkurban 
            FROM users u
            LEFT JOIN pembagian_daging p ON u.nik = p.nik
            WHERE p.id_bagian IS NULL AND (u.admin = '0' OR u.admin IS NULL)";
    
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO pembagian_daging (nik, berat_daging, qrcode_path, status_ambil) VALUES (?, ?, ?, 'belum')");

        while ($user = $result->fetch_assoc()) {
            $nik = $user['nik'];
            $is_panitia = ($user['panitia'] == '1');
            $is_berqurban = ($user['berkurban'] == '1');

            // ATURAN PERHITUNGAN BERAT DAGING
            $berat_daging = 2.0; // Default jatah warga
            if ($is_panitia) { $berat_daging += 0.5; } // Tambahan panitia (+0.5 Kg)
            if ($is_berqurban) { $berat_daging += 2.0; } // Tambahan berqurban (+2 Kg)
            
            // GENERATE QR CODE berdasarkan NIK warga
            $token = $nik;
            $qr_code_file = $qrcodes_dir . $token . '.png';
            
            if (!file_exists($qr_code_file)) {
                QRcode::png($token, $qr_code_file, QR_ECLEVEL_L, 5, 2);
            }

            // Path yang disimpan ke kolom qrcode_path di database
            $qrcode_path = 'qrcodes/' . $token . '.png';

            // SIMPAN KE DATABASE (s = string nik, d = float berat, s = string path)
            $stmt->bind_param("sds", $nik, $berat_daging, $qrcode_path);
            $stmt->execute();
        }
        $stmt->close();
    }

    // 2. Pastikan semua file QR code yang tercatat di database fisiknya ada di folder qrcodes
    $existing = $conn->query("SELECT nik, qrcode_path FROM pembagian_daging");
    if ($existing) {
        while ($row = $existing->fetch_assoc()) {
            $rel_path = $row['qrcode_path'];
            if (!empty($rel_path)) {
                $file_on_disk = __DIR__ . '/../../' . $rel_path;
                if (!file_exists($file_on_disk)) {
                    QRcode::png($row['nik'], $file_on_disk, QR_ECLEVEL_L, 5, 2);
                }
            }
        }
    }

    // Arahkan kembali ke halaman distribusi
    header("Location: ../distribusi_daging.php");
    exit();

} else {
    // Jika diakses langsung, kembalikan ke dashboard
    header("Location: ../dashboard.php");
    exit();
}
