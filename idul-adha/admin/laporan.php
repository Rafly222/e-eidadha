<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

// Simulasi login jika belum ada session
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
}

// --- DATA FETCHING UNTUK SEMUA LAPORAN ---

// 1. Data Laporan Keuangan
$total_pemasukan = $conn->query("SELECT SUM(jumlah) as total FROM keuangan WHERE jenis = 'masuk'")->fetch_assoc()['total'] ?? 0;
$total_pengeluaran = $conn->query("SELECT SUM(jumlah) as total FROM keuangan WHERE jenis = 'keluar'")->fetch_assoc()['total'] ?? 0;
$saldo_akhir = $total_pemasukan - $total_pengeluaran;
$result_keuangan = $conn->query("SELECT tanggal, keterangan, jenis, jumlah FROM keuangan ORDER BY tanggal ASC, id_keuangan ASC");

// 2. Data Laporan Distribusi (Admin dikecualikan, langsung menggunakan tabel users dan nik)
$total_paket = $conn->query("SELECT COUNT(*) as total FROM pembagian_daging p JOIN users u ON p.nik = u.nik WHERE (u.admin = '0' OR u.admin IS NULL) AND p.berat_daging > 0")->fetch_assoc()['total'] ?? 0;
$sudah_diambil = $conn->query("SELECT COUNT(*) as total FROM pembagian_daging p JOIN users u ON p.nik = u.nik WHERE (u.admin = '0' OR u.admin IS NULL) AND p.berat_daging > 0 AND p.status_ambil = 'sudah'")->fetch_assoc()['total'] ?? 0;
$belum_diambil = $total_paket - $sudah_diambil;
$sql_distribusi = "SELECT u.nama, u.alamat, p.berat_daging, p.status_ambil 
                   FROM pembagian_daging p
                   JOIN users u ON p.nik = u.nik
                   WHERE (u.admin = '0' OR u.admin IS NULL) AND p.berat_daging > 0
                   ORDER BY u.nama ASC";
$result_distribusi = $conn->query($sql_distribusi);

// 3. Data Laporan Peserta Qurban (langsung dari tabel users)
$sql_peserta = "SELECT u.nama, 'Sapi' as jenis, 1 as id_hewan
                FROM users u
                WHERE u.berkurban = '1'
                ORDER BY u.nama ASC";
$result_peserta = $conn->query($sql_peserta);

// Masukkan header
include 'partials/header.php';
?>

<!-- Setel Judul Halaman -->
<title>Laporan Akhir - Admin Panel</title>

<!-- Header Halaman -->
<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <h1 class="m-0">Laporan Akhir Kegiatan</h1>
    <button type="button" class="btn btn-success" onclick="window.print()">
        <i class="bi bi-printer-fill me-2"></i>Cetak Semua Laporan
    </button>
</div>

<!-- LAPORAN KEUANGAN -->
<div class="card mb-4 printable-area">
    <div class="card-header">
        <h4 class="mb-0">Laporan Keuangan</h4>
        <p class="mb-0 text-muted">Ringkasan Pemasukan dan Pengeluaran Dana Qurban</p>
    </div>
    <div class="card-body">
        <!-- Ringkasan -->
        <div class="row text-center mb-4">
            <div class="col-md-4">
                <div class="p-3 border rounded bg-light">
                    <small class="text-muted">Total Pemasukan</small>
                    <h5 class="text-success mb-0"><?php echo format_rupiah($total_pemasukan); ?></h5>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded bg-light">
                    <small class="text-muted">Total Pengeluaran</small>
                    <h5 class="text-danger mb-0"><?php echo format_rupiah($total_pengeluaran); ?></h5>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded bg-light">
                    <small class="text-muted">Saldo Akhir</small>
                    <h5 class="text-primary mb-0"><?php echo format_rupiah($saldo_akhir); ?></h5>
                </div>
            </div>
        </div>

        <!-- Tabel Rincian -->
        <h6>Rincian Transaksi:</h6>
        <table class="table table-bordered table-sm">
            <thead class="table-light"><tr><th>Tanggal</th><th>Keterangan</th><th class="text-end">Pemasukan</th><th class="text-end">Pengeluaran</th></tr></thead>
            <tbody>
                <?php while($row = $result_keuangan->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                    <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                    <td class="text-end text-success"><?php echo ($row['jenis'] == 'masuk') ? format_rupiah($row['jumlah']) : '-'; ?></td>
                    <td class="text-end text-danger"><?php echo ($row['jenis'] == 'keluar') ? format_rupiah($row['jumlah']) : '-'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- LAPORAN DISTRIBUSI -->
<div class="card mb-4 printable-area">
    <div class="card-header"><h4 class="mb-0">Laporan Distribusi Daging</h4><p class="mb-0 text-muted">Status Penyaluran Daging kepada Warga</p></div>
    <div class="card-body">
        <div class="row text-center mb-4">
            <div class="col-md-4"><div class="p-3 border rounded bg-light"><small class="text-muted">Total Paket Siap Salur</small><h5 class="mb-0"><?php echo $total_paket; ?> Paket</h5></div></div>
            <div class="col-md-4"><div class="p-3 border rounded bg-light"><small class="text-muted">Sudah Disalurkan</small><h5 class="text-success mb-0"><?php echo $sudah_diambil; ?> Paket</h5></div></div>
            <div class="col-md-4"><div class="p-3 border rounded bg-light"><small class="text-muted">Belum Disalurkan</small><h5 class="text-warning mb-0"><?php echo $belum_diambil; ?> Paket</h5></div></div>
        </div>
        <h6>Rincian Penerima:</h6>
        <table class="table table-bordered table-sm">
            <thead class="table-light"><tr><th>No</th><th>Nama Penerima</th><th>Alamat</th><th class="text-center">Jatah (Kg)</th><th class="text-center">Status</th></tr></thead>
            <tbody>
                <?php $no = 1; while($dist = $result_distribusi->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($dist['nama']); ?></td>
                    <td><?php echo htmlspecialchars($dist['alamat']); ?></td>
                    <td class="text-center"><?php echo number_format($dist['berat_daging'], 2, ',', '.'); ?></td>
                    <td class="text-center"><?php echo ($dist['status_ambil'] == 'sudah') ? 'Diambil' : 'Belum'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- LAPORAN PESERTA QURBAN -->
<div class="card mb-4 printable-area">
    <div class="card-header"><h4 class="mb-0">Laporan Peserta Qurban (Shohibul Qurban)</h4></div>
    <div class="card-body">
        <table class="table table-bordered table-sm">
            <thead class="table-light"><tr><th>No</th><th>Nama Peserta</th><th>Hewan Qurban</th></tr></thead>
            <tbody>
                <?php $no = 1; $current_hewan = ''; while($p = $result_peserta->fetch_assoc()): ?>
                <?php
                    $hewan_info = ucfirst($p['jenis']) . ' #' . $p['id_hewan'];
                    if ($hewan_info != $current_hewan) {
                        if ($current_hewan != '') echo '</tbody>'; // Tutup tbody sebelumnya
                        echo '<tbody class="table-group-divider"><tr class="table-secondary fw-bold"><td colspan="3">Kelompok ' . $hewan_info . '</td></tr>';
                        $current_hewan = $hewan_info;
                        $no_kelompok = 1;
                    }
                ?>
                <tr>
                    <td><?php echo $no_kelompok++; ?>.</td>
                    <td><?php echo htmlspecialchars($p['nama']); ?></td>
                    <td><?php echo $hewan_info; ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
        </table>
    </div>
</div>

<?php
// Masukkan footer
include 'partials/footer.php';
?>
