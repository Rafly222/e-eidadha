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
    // ############ CREATE: Logika untuk menambah data hewan ############
    case 'tambah':
        $jenis = ucfirst(strtolower($_POST['jenis']));
        $jumlah = (int)$_POST['jumlah'];
        $harga_per_ekor = (int)$_POST['harga_per_ekor'];
        $biaya_admin = (int)$_POST['biaya_admin'];
        $tanggal_beli = date('Y-m-d');

        if (empty($jenis) || empty($jumlah) || empty($harga_per_ekor)) {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Kolom Jenis, Jumlah, dan Harga wajib diisi.'];
            header("Location: data_qurban.php");
            exit();
        }

        $total_harga = ($harga_per_ekor * $jumlah) + $biaya_admin;

        $stmt = $conn->prepare(
            "INSERT INTO hewan_qurban (jenis, jumlah, harga_per_ekor, biaya_admin, total_harga, tanggal_beli) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('siiiis', $jenis, $jumlah, $harga_per_ekor, $biaya_admin, $total_harga, $tanggal_beli);

        if ($stmt->execute()) {
            $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Data hewan qurban berhasil ditambahkan.'];
        } else {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal menyimpan data: ' . $stmt->error];
        }
        $stmt->close();
        break;

    // ############ UPDATE: Logika untuk mengubah data hewan ############
    case 'edit':
        $id_hewan = (int)($_POST['id_hewan'] ?? $_POST['hewan_id'] ?? 0);
        $jenis = ucfirst(strtolower($_POST['jenis']));
        $jumlah = (int)$_POST['jumlah'];
        $harga_per_ekor = (int)$_POST['harga_per_ekor'];
        $biaya_admin = (int)$_POST['biaya_admin'];

        if ($id_hewan === 0 || empty($jenis) || empty($jumlah) || empty($harga_per_ekor)) {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Data tidak lengkap untuk proses edit.'];
            header("Location: data_qurban.php");
            exit();
        }

        $total_harga = ($harga_per_ekor * $jumlah) + $biaya_admin;

        $stmt = $conn->prepare(
            "UPDATE hewan_qurban SET jenis=?, jumlah=?, harga_per_ekor=?, biaya_admin=?, total_harga=? WHERE id_hewan=?"
        );
        $stmt->bind_param('siiiii', $jenis, $jumlah, $harga_per_ekor, $biaya_admin, $total_harga, $id_hewan);

        if ($stmt->execute()) {
            $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Data hewan qurban berhasil diperbarui.'];
        } else {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal memperbarui data: ' . $stmt->error];
        }
        $stmt->close();
        break;

    // ############ DELETE: Logika untuk menghapus data hewan ############
    case 'hapus':
        $id_hewan = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id_hewan > 0) {
            $stmt2 = $conn->prepare("DELETE FROM hewan_qurban WHERE id_hewan = ?");
            $stmt2->bind_param('i', $id_hewan);
            if ($stmt2->execute()) {
                $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Data hewan qurban berhasil dihapus.'];
            } else {
                $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal menghapus data: ' . $stmt2->error];
            }
            $stmt2->close();
        } else {
            $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'ID hewan tidak valid.'];
        }
        break;

    default:
        $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'Aksi tidak valid.'];
        break;
}

// Arahkan pengguna kembali ke halaman daftar qurban
header("Location: data_qurban.php");
exit();
?>
