# Sistem Manajemen Qurban & Distribusi Daging Berbasis QR Code Scanner

[![PHP](https://img.shields.io/badge/PHP-MySQLi_Prepared_Statement-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![QR Code](https://img.shields.io/badge/Scanner-HTML5_QR_Code-brightgreen?style=for-the-badge)](https://github.com/mebjas/html5-qrcode)
[![MySQL](https://img.shields.io/badge/MySQL-Relational_DB-005C84?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)

Aplikasi web manajemen pelaksanaan ibadah kurban dan distribusi daging Idul Adha terintegrasi dengan teknologi **QR Code Digital Coupon** dan **Kamera Scanner Real-Time**. Sistem ini dirancang untuk mengatasi antrean panjang, duplikasi pengambilan jatah (kecurangan kupon ganda), serta transparansi tata kelola keuangan panitia.

---

## 📌 Latar Belakang & Fitur Utama

Pendistribusian daging kurban konvensional dengan kupon fisik kertas kerap mengalami kendala pemalsuan kupon, pengambilan ganda, dan pembukuan kas yang lambat. Aplikasi ini mengotomatiskan seluruh alur kerja sejak pendataan hewan kurban hingga daging diterima warga.

### 🌟 Fitur Unggulan
1. **Digital QR Code Coupon Generator:**
   - Pembuatan kupon digital berformat QR Code unik per warga secara otomatis menggunakan pustaka `phpqrcode`.
   - Kupon QR Code dapat diunduh oleh warga secara mandiri melalui panel akun masing-masing.

2. **Real-Time Camera QR Scanner (Verifikasi Panitia):**
   - Panitia di lapangan cukup membuka browser di smartphone atau laptop untuk memindai QR Code warga menggunakan modul `html5-qrcode`.
   - Verifikasi status pengambilan divalidasi seketika (*real-time asynchronous*) menggunakan **Fetch API** ke endpoint verifikasi database.
   - **Pencegahan Double-Claim:** Sistem otomatis menolak verifikasi jika kupon telah berstatus "Sudah Diambil", dilengkapi detail waktu pengambilan pertama.

3. **Multi-Role Access Control (3 Aktor):**
   - **Admin:** Mengelola data hewan kurban, kalkulasi pembagian berat daging (Kg), manajemen akun panitia/warga, pembukuan kas keuangan, dan cetak rekap laporan.
   - **Panitia:** Melakukan pemindaian kupon QR Code warga di pos distribusi serta konfirmasi klaim mandiri jatah daging panitia.
   - **Warga / Shohibul Qurban:** Memantau informasi hewan kurban, alokasi bobot daging yang diperoleh, serta menampilkan kartu QR Code digital.

4. **Modul Manajemen Keuangan & Arus Kas:**
   - Pencatatan transaksi pemasukan (iuran shohibul kurban) dan pengeluaran operasional panitia.
   - Otomatisasi format mata uang Rupiah dan rekapitulasi saldo kas secara transparan.

---

## 🏗️ Alur Kerja Sistem Verifikasi QR Code

```mermaid
sequenceDiagram
    autonumber
    actor Warga as Warga Penerima
    actor Panitia as Panitia Lapangan
    participant Scanner as html5-qrcode (Browser)
    participant Server as proses/proses_verifikasi.php
    participant DB as MySQL Database

    Warga->>Panitia: Menunjukkan QR Code Kartu Warga
    Panitia->>Scanner: Arahkan Kamera ke QR Code
    Scanner->>Server: POST token NIK (Fetch API)
    Server->>DB: Query Cek Status Kupon & NIK
    alt Belum Pernah Diambil
        DB-->>Server: Status VALID & Belum Diambil
        Server->>DB: UPDATE status_ambil = 'sudah'
        Server-->>Scanner: JSON {status: 'success', nama, berat_kg}
        Scanner-->>Panitia: Alert Hijau (Verifikasi Berhasil & Daging Diserahkan)
    else Sudah Diambil / Tidak Valid
        DB-->>Server: Status SUDAH DIAMBIL
        Server-->>Scanner: JSON {status: 'error', message: 'Kupon sudah diklaim!'}
        Scanner-->>Panitia: Alert Merah (Peringatan Kupon Ganda / Ditolak)
    end
```

---

## ⚙️ Panduan Menjalankan Aplikasi Secara Lokal

### Prasyarat
- Web Server (Apache via XAMPP / Laragon)
- PHP >= 7.4 atau PHP 8.x
- MySQL Server
- Perangkat berkamera (webcam laptop atau browser kamera HP) untuk mencoba scanner

### Langkah Setup
1. **Pindahkan Direktori ke Web Server:**
   - Salin folder `idul-adha` ke folder `htdocs/` (XAMPP) atau `www/` (Laragon).
2. **Setup Basis Data:**
   - Buka `phpMyAdmin` (`http://localhost/phpmyadmin`).
   - Buat database baru dengan nama `db_qurban`.
   - Import file skema SQL database kurban.
3. **Konfigurasi Koneksi Database:**
   - Buka file `include/config.php` dan sesuaikan kredensial server MySQL Anda:
     ```php
     $host = "localhost";
     $user = "root";
     $pass = ""; // sesuaikan jika ada password
     $db   = "db_qurban";
     ```
4. **Jalankan Aplikasi:**
   - Akses via browser: `http://localhost/idul-adha/`
   - Login Panitia / Admin untuk mencoba menu scanner di `verifikasi_panitia.php`.

---

## 👨‍💻 Pengembang
- **Nama:** Rafly Al-A'Raaf ([@Rafly222](https://github.com/Rafly222))
- **Institusi:** UIN Maulana Malik Ibrahim Malang
