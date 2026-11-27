<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

// Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Akses ditolak.'];
    header("Location: data_qurban.php");
    exit();
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';

switch ($aksi) {
    // ############ Logika untuk MENAMBAH PESERTA ke grup ############
    case 'tambah':
        $nik = trim($_POST['nik'] ?? $_POST['warga_id'] ?? '');

        if (!empty($nik)) {
            $stmt = $conn->prepare("UPDATE users SET berkurban = '1' WHERE nik = ?");
            $stmt->bind_param('s', $nik);
            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Peserta berhasil ditambahkan sebagai peserta qurban.'];
            } else {
                $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal menambahkan peserta: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'Data NIK tidak valid.'];
        }
        break;

    // ############ Logika untuk MENGHAPUS PESERTA dari grup ############
    case 'hapus':
        $nik = trim($_GET['nik'] ?? $_GET['warga_id'] ?? '');

        if (!empty($nik)) {
            $stmt = $conn->prepare("UPDATE users SET berkurban = '0' WHERE nik = ?");
            $stmt->bind_param('s', $nik);
            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Peserta berhasil dilepas dari status peserta qurban.'];
            } else {
                $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal mengubah status peserta: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'NIK Peserta tidak valid.'];
        }
        break;

    default:
        $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'Aksi tidak dikenal.'];
        break;
}

// Arahkan pengguna kembali ke halaman daftar qurban
header("Location: data_qurban.php");
exit();
?>
