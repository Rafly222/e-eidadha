<?php
// proses/proses_edit_user.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../include/config.php';

header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Terjadi kesalahan yang tidak diketahui.'];

// Cek hak akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $response['message'] = 'Anda tidak memiliki hak akses untuk melakukan tindakan ini.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_nik = trim($_POST['old_nik'] ?? $_POST['user_id'] ?? $_POST['nik'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $nik = trim($_POST['nik'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $role = $_POST['role'] ?? 'warga';
    $password = $_POST['password'] ?? '';

    if (empty($old_nik) || empty($nama) || empty($nik) || empty($alamat) || empty($role)) {
        $response['message'] = 'Semua field (kecuali password) harus diisi.';
        echo json_encode($response);
        exit();
    }

    $is_warga = '1';
    $is_panitia = ($role === 'panitia') ? '1' : '0';
    $is_berqurban = ($role === 'berqurban') ? '1' : '0';
    $is_admin = ($role === 'admin') ? '1' : '0';

    $conn->begin_transaction();
    try {
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sql_users = "UPDATE users SET nama = ?, nik = ?, alamat = ?, password = ?, warga = ?, panitia = ?, berkurban = ?, admin = ? WHERE nik = ?";
            $stmt_users = $conn->prepare($sql_users);
            $stmt_users->bind_param("sssssssss", $nama, $nik, $alamat, $hashed_password, $is_warga, $is_panitia, $is_berqurban, $is_admin, $old_nik);
        } else {
            $sql_users = "UPDATE users SET nama = ?, nik = ?, alamat = ?, warga = ?, panitia = ?, berkurban = ?, admin = ? WHERE nik = ?";
            $stmt_users = $conn->prepare($sql_users);
            $stmt_users->bind_param("ssssssss", $nama, $nik, $alamat, $is_warga, $is_panitia, $is_berqurban, $is_admin, $old_nik);
        }
        $stmt_users->execute();
        $stmt_users->close();

        $conn->commit();

        if (isset($_SESSION['nik']) && $old_nik === $_SESSION['nik']) {
            $_SESSION['nik'] = $nik;
            $_SESSION['user_id'] = $nik;
            $_SESSION['role'] = $role;
            $_SESSION['user']['nama'] = $nama;
        }
        
        $role_label = 'Warga';
        if ($is_admin === '1') $role_label = 'Admin';
        elseif ($is_panitia === '1') $role_label = 'Panitia';
        elseif ($is_berqurban === '1') $role_label = 'Peserta Qurban';

        $response['status'] = 'success';
        $response['message'] = 'Data user berhasil diperbarui.';
        $response['updated_data'] = [
            'user_id' => $nik,
            'nama' => $nama,
            'nik' => $nik,
            'alamat' => $alamat,
            'role' => $role_label,
            'role_key' => $role,
            'is_panitia' => ($is_panitia === '1'),
            'is_berqurban' => ($is_berqurban === '1'),
            'is_admin' => ($is_admin === '1')
        ];

    } catch (Exception $e) {
        $conn->rollback();
        $response['message'] = 'Gagal memperbarui data: ' . $e->getMessage();
    }

    echo json_encode($response);
    exit();
}
?>
