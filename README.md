Sistem Manajemen Qurban & Distribusi Daging Berbasis QR Code Scanner
PHP Bootstrap QR Code MySQL

Aplikasi web manajemen pelaksanaan ibadah kurban dan distribusi daging Idul Adha terintegrasi dengan teknologi QR Code Digital Coupon dan Kamera Scanner Real-Time. Sistem ini dirancang untuk mengatasi antrean panjang, duplikasi pengambilan jatah (kecurangan kupon ganda), serta transparansi tata kelola keuangan panitia.

📌 Latar Belakang & Fitur Utama
Pendistribusian daging kurban konvensional dengan kupon fisik kertas kerap mengalami kendala pemalsuan kupon, pengambilan ganda, dan pembukuan kas yang lambat. Aplikasi ini mengotomatiskan seluruh alur kerja sejak pendataan hewan kurban hingga daging diterima warga.

🌟 Fitur Unggulan
Digital QR Code Coupon Generator:

Pembuatan kupon digital berformat QR Code unik per warga secara otomatis menggunakan pustaka phpqrcode.
Kupon QR Code dapat diunduh oleh warga secara mandiri melalui panel akun masing-masing.
Real-Time Camera QR Scanner (Verifikasi Panitia):

Panitia di lapangan cukup membuka browser di smartphone atau laptop untuk memindai QR Code warga menggunakan modul html5-qrcode.
Verifikasi status pengambilan divalidasi seketika (real-time asynchronous) menggunakan Fetch API ke endpoint verifikasi database.
Pencegahan Double-Claim: Sistem otomatis menolak verifikasi jika kupon telah berstatus "Sudah Diambil", dilengkapi detail waktu pengambilan pertama.
Multi-Role Access Control (3 Aktor):

Admin: Mengelola data hewan kurban, kalkulasi pembagian berat daging (Kg), manajemen akun panitia/warga, pembukuan kas keuangan, dan cetak rekap laporan.
Panitia: Melakukan pemindaian kupon QR Code warga di pos distribusi serta konfirmasi klaim mandiri jatah daging panitia.
Warga / Shohibul Qurban: Memantau informasi hewan kurban, alokasi bobot daging yang diperoleh, serta menampilkan kartu QR Code digital.
Modul Manajemen Keuangan & Arus Kas:

Pencatatan transaksi pemasukan (iuran shohibul kurban) dan pengeluaran operasional panitia.
Otomatisasi format mata uang Rupiah dan rekapitulasi saldo kas secara transparan.
🏗️ Alur Kerja Sistem Verifikasi QR Code

⚙️ Panduan Menjalankan Aplikasi Secara Lokal
Prasyarat
Web Server (Apache via XAMPP / Laragon)
PHP >= 7.4 atau PHP 8.x
MySQL Server
Perangkat berkamera (webcam laptop atau browser kamera HP) untuk mencoba scanner
Langkah Setup
Pindahkan Direktori ke Web Server:
Salin folder idul-adha ke folder htdocs/ (XAMPP) atau www/ (Laragon).
Setup Basis Data:
Buka phpMyAdmin (http://localhost/phpmyadmin).
Buat database baru dengan nama db_qurban.
Import file skema SQL database kurban.
Konfigurasi Koneksi Database:
Buka file include/config.php dan sesuaikan kredensial server MySQL Anda:
$host = "localhost";
$user = "root";
$pass = ""; // sesuaikan jika ada password
$db   = "db_qurban";
Jalankan Aplikasi:
Akses via browser: http://localhost/idul-adha/
Login Panitia / Admin untuk mencoba menu scanner di verifikasi_panitia.php.
👨‍💻 Pengembang
Nama: Rafly Al-A'Raaf (@Rafly222)
Institusi: UIN Maulana Malik Ibrahim Malang
