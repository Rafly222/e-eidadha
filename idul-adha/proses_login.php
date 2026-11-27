<?php
session_start();
require_once "include/config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Ambil input dan amankan dari SQL Injection
    $nik = $_POST["nik"]; 
    $password = $_POST["password"];

    // Cek apakah NIK ada di database menggunakan Prepared Statements
    $sql = "SELECT * FROM users WHERE nik = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $nik);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Gunakan password_verify() untuk mencocokkan password plaintext dari form dengan password hash
        if (password_verify($password, $user["password"])) {
            // Tentukan role berdasarkan kolom enum ('1' / '0') dari tabel users asli
            $role = 'warga';
            if ($user['admin'] == '1') {
                $role = 'admin';
            } elseif ($user['panitia'] == '1') {
                $role = 'panitia';
            } elseif ($user['berkurban'] == '1') {
                $role = 'berqurban';
            }

            // Simpan data ke session
            $_SESSION["nik"] = $user["nik"];
            $_SESSION["user_id"] = $user["nik"]; // Kompatibilitas dengan kode yang merujuk session user_id
            $_SESSION["role"] = $role;
            $_SESSION['user'] = [
                'nama' => $user['nama'],
                'nik' => $user['nik']
            ];

            $_SESSION["login_message"] = "Login berhasil!";

            // Redirect sesuai role
            switch ($role) {
                case "admin":
                    header("Location: admin/dashboard.php");
                    break;
                case "panitia":
                    header("Location: verifikasi_panitia.php");
                    break;
                case "berqurban":
                    header("Location: dashboard_warga.php");
                    break;
                default:
                    header("Location: dashboard_warga.php");
                    break;
            }
            exit;
        } else {
            // Password salah
            $_SESSION["login_error"] = "Password salah!";
            header("Location: login.php");
            exit;
        }
    } else {
        // NIK tidak ditemukan
        $_SESSION["login_error"] = "NIK salah!";
        header("Location: login.php");
        exit;
    }
}
?>
