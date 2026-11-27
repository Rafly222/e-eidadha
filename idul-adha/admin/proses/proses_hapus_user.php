<?php
// proses/proses_hapus_user.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../include/config.php';

header('Content-Type: application/json');
$response = ['status' => 'error', 'message' => 'Terjadi kesalahan.'];

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $response['message'] = 'Anda tidak memiliki hak akses.';
    echo json_encode($response);
    exit();
}

$nik = trim($_POST['nik'] ?? $_POST['user_id'] ?? '');

if (!empty($nik)) {
    if ($nik === ($_SESSION['nik'] ?? '')) {
        $response['message'] = 'Anda tidak dapat menghapus akun Anda sendiri.';
        echo json_encode($response);
        exit();
    }
    
    $conn->begin_transaction();
    try {
        // 1. Hapus data terkait di pembagian_daging
        $stmt_dist = $conn->prepare("DELETE FROM pembagian_daging WHERE nik = ?");
        $stmt_dist->bind_param("s", $nik);
        $stmt_dist->execute();
        $stmt_dist->close();

        // 2. Hapus data terkait di keuangan
        $stmt_keu = $conn->prepare("DELETE FROM keuangan WHERE nik = ?");
        $stmt_keu->bind_param("s", $nik);
        $stmt_keu->execute();
        $stmt_keu->close();

        // 3. Hapus data dari tabel users
        $stmt_users = $conn->prepare("DELETE FROM users WHERE nik = ?");
        $stmt_users->bind_param("s", $nik);
        $stmt_users->execute();
        $stmt_users->close();

        $conn->commit();
        $response['status'] = 'success';
        $response['message'] = 'User dan data terkait berhasil dihapus.';

    } catch (Exception $e) {
        $conn->rollback();
        $response['message'] = 'Gagal menghapus user: ' . $e->getMessage();
    }

    echo json_encode($response);
    exit();
} else {
    $response['message'] = 'NIK user tidak diberikan.';
    echo json_encode($response);
    exit();
}
?>
