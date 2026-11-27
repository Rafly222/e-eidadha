<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

// Pastikan koneksi database berhasil
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// 1. Periksa izin akses (Admin)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Akses ditolak. Anda harus login sebagai admin.'];
    header("Location: keuangan.php");
    exit();
}

// 2. Ambil aksi dari URL
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';

switch ($aksi) {
    // ############ CREATE ############
    case 'tambah':
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $jenis = $_POST['jenis'] ?? '';
        $jumlah = intval($_POST['jumlah'] ?? 0);
        $keterangan = trim($_POST['keterangan'] ?? '');
        $nik = !empty($_POST['nik']) ? trim($_POST['nik']) : (!empty($_POST['warga_id']) ? trim($_POST['warga_id']) : NULL);
        $sumber = !empty($_POST['sumber']) ? trim($_POST['sumber']) : 'Warga';

        if (empty($tanggal) || empty($jenis) || empty($jumlah) || empty($keterangan)) {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Semua kolom wajib diisi.'];
        } else {
            $stmt = $conn->prepare("INSERT INTO keuangan (tanggal, keterangan, jenis, jumlah, sumber, nik) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiss", $tanggal, $keterangan, $jenis, $jumlah, $sumber, $nik);

            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Transaksi baru berhasil ditambahkan.'];
            } else {
                $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal menyimpan data: ' . $stmt->error];
            }
            $stmt->close();
        }
        break;

    // ############ UPDATE ############
    case 'edit':
        $id_keuangan = intval($_POST['id_keuangan'] ?? $_POST['transaksi_id'] ?? 0);
        $tanggal = $_POST['tanggal'] ?? '';
        $jenis = $_POST['jenis'] ?? '';
        $jumlah = intval($_POST['jumlah'] ?? 0);
        $keterangan = trim($_POST['keterangan'] ?? '');
        $nik = !empty($_POST['nik']) ? trim($_POST['nik']) : (!empty($_POST['warga_id']) ? trim($_POST['warga_id']) : NULL);

        if ($id_keuangan <= 0 || empty($tanggal) || empty($jenis) || empty($jumlah) || empty($keterangan)) {
            $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Data untuk proses edit tidak lengkap.'];
        } else {
            $stmt = $conn->prepare("UPDATE keuangan SET tanggal = ?, jenis = ?, jumlah = ?, keterangan = ?, nik = ? WHERE id_keuangan = ?");
            $stmt->bind_param("ssissi", $tanggal, $jenis, $jumlah, $keterangan, $nik, $id_keuangan);

            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Data transaksi berhasil diperbarui.'];
            } else {
                $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal memperbarui data: ' . $stmt->error];
            }
            $stmt->close();
        }
        break;

    // ############ DELETE ############
    case 'hapus':
        $id_keuangan = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id_keuangan > 0) {
            $stmt = $conn->prepare("DELETE FROM keuangan WHERE id_keuangan = ?");
            $stmt->bind_param("i", $id_keuangan);
            if ($stmt->execute()) {
                $_SESSION['pesan'] = ['jenis' => 'success', 'teks' => 'Transaksi telah berhasil dihapus.'];
            } else {
                $_SESSION['pesan'] = ['jenis' => 'danger', 'teks' => 'Gagal menghapus data: ' . $stmt->error];
            }
            $stmt->close();
        } else {
            $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'ID transaksi tidak valid untuk dihapus.'];
        }
        break;

    default:
        $_SESSION['pesan'] = ['jenis' => 'warning', 'teks' => 'Aksi yang diminta tidak valid.'];
        break;
}

// 3. Arahkan kembali pengguna ke halaman utama
header("Location: keuangan.php");
exit();
?>
