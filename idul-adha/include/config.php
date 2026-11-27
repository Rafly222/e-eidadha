<?php
$host = "localhost";
$user = "root";
$pass = "070778rafx_$1000";
$db = "db_qurban";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Set karakter set ke utf8mb4 untuk mendukung berbagai karakter
$conn->set_charset('utf8mb4');

/**
 * Fungsi helper untuk memformat angka menjadi format Rupiah.
 * @param int $angka Angka yang akan diformat.
 * @return string String dalam format Rupiah.
 */
if (!function_exists('format_rupiah')) {
    function format_rupiah($angka){
        return "Rp " . number_format($angka ?? 0, 0, ',', '.');
    }
}

?>