<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../include/config.php'; // Sesuaikan path ke config.php

// Pastikan hanya bisa diakses via metode POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Ambil data dari formulir dan bersihkan
    $nama = trim($_POST['nama']);
    $nik = trim($_POST['nik']);
    $alamat = trim($_POST['alamat']);
    $role = trim($_POST['role']);
    $password = $_POST['password'];

    // Validasi sederhana, pastikan data tidak kosong
    if (empty($nama) || empty($nik) || empty($alamat) || empty($role) || empty($password)) {
        $_SESSION['error'] = "Semua field harus diisi!";
        header("location: ../manajemen_user.php");
        exit();
    }

    // 2. Hash password untuk keamanan
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 3. Gunakan Transaksi Database
    $conn->begin_transaction();

    try {
        //konversi nilai dropdown $role ke kolom enum ('1' atau '0')
        $warga = '1';
        $panitia = ($role == 'panitia') ? '1' : '0';
        $berkurban = ($role == 'berqurban') ? '1' : '0';
        $admin = ($role == 'admin') ? '1' : '0';

        // Query 1: Masukkan data ke tabel 'users'
        $sql_users = "INSERT INTO users (nik, nama, alamat, password, warga, panitia, berkurban, admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_users = $conn->prepare($sql_users);
        $stmt_users->bind_param("ssssssss", $nik, $nama, $alamat,  $hashed_password, $warga, $panitia, $berkurban, $admin);
        $stmt_users->execute();

        // commit transaksi database 
        $conn->commit();
        $_SESSION['sukses'] = "User baru berhasil ditambahkan";
        $stmt_users->close();
    } catch (Exception $e) {
        // Jika ada error, batalkan semua perubahan
        $conn->rollback();
        // Simpan pesan error untuk ditampilkan
        $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
        
        // =======================================================
        // SOLUSI: Pastikan juga untuk menutup statement jika terjadi error,
        // tapi cek dulu apakah variabelnya sudah dibuat.
        // =======================================================
        if (isset($stmt_users)) {
            $stmt_users->close();
        }
    }

    // Tutup koneksi database
    $conn->close();

    // 4. Arahkan kembali ke halaman manajemen user
    header("location: ../manajemen_user.php");
    exit();

} else {
    // Jika file diakses langsung, arahkan ke halaman utama
    header("location: ../../index.php");
    exit();
}
?>