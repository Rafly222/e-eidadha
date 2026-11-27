<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

// Atur header agar responsnya berupa JSON
header('Content-Type: application/json');

// Pastikan panitia yang mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'panitia') {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak.']);
    exit();
}

// Pastikan token dikirim
if (!isset($_POST['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'Token tidak ditemukan.']);
    exit();
}

$token = trim($_POST['token']);

// Cari data berdasarkan NIK langsung dari tabel users dan pembagian_daging
$token_like = '%' . $token . '%';
$sql = "SELECT pd.id_bagian, pd.nik, pd.berat_daging, pd.status_ambil, u.nama 
        FROM pembagian_daging pd
        JOIN users u ON pd.nik = u.nik
        WHERE pd.nik = ? OR pd.qrcode_path LIKE ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $token, $token_like);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    // Jika token tidak ditemukan di database
    echo json_encode(['status' => 'error', 'message' => 'QR Code tidak valid atau tidak terdaftar.']);
} elseif ($data['status_ambil'] === 'sudah') {
    // Jika sudah pernah diambil
    echo json_encode(['status' => 'error', 'message' => 'Daging untuk kartu ini SUDAH DIAMBIL sebelumnya.']);
} else {
    // Jika valid dan belum diambil, UPDATE statusnya
    $update_sql = "UPDATE pembagian_daging SET status_ambil = 'sudah' WHERE id_bagian = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param('i', $data['id_bagian']);
    
    if($update_stmt->execute()) {
        // Kirim respons sukses ke Javascript
        echo json_encode([
            'status' => 'success',
            'message' => 'Verifikasi Berhasil!',
            'nama' => $data['nama'],
            'berat_kg' => number_format($data['berat_daging'], 2, ',', '.')
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengupdate status pengambilan.']);
    }
    $update_stmt->close();
}

$stmt->close();
$conn->close();
?>
