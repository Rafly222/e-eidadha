# Sistem Manajemen Qurban & Distribusi Daging Berbasis QR Code Scanner

[![PHP](https://img.shields.io/badge/PHP-MYSQLI_PREPARED_STATEMENT-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Scanner](https://img.shields.io/badge/Scanner-HTML5_QR_CODE-brightgreen?style=for-the-badge)](#)
[![MySQL](https://img.shields.io/badge/MySQL-RELATIONAL_DB-005C84?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)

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
