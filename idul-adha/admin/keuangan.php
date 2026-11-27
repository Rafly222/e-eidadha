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

// --- DATA FETCHING ---

// 1. Ambil data total dengan 1 query yang efisien.
$sql_totals = "SELECT 
    SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE 0 END) as total_pemasukan,
    SUM(CASE WHEN jenis = 'keluar' THEN jumlah ELSE 0 END) as total_pengeluaran
    FROM keuangan";
$totals = $conn->query($sql_totals)->fetch_assoc();

$total_pemasukan = $totals['total_pemasukan'] ?? 0;
$total_pengeluaran = $totals['total_pengeluaran'] ?? 0;
$saldo_akhir = $total_pemasukan - $total_pengeluaran;

// 2. Query data transaksi langsung dengan JOIN ke users via nik
$sql = "SELECT k.id_keuangan, k.tanggal, k.keterangan, k.jenis, k.jumlah, k.nik, k.sumber, u.nama 
        FROM keuangan k
        LEFT JOIN users u ON k.nik = u.nik
        ORDER BY k.tanggal DESC, k.id_keuangan DESC";
$result = $conn->query($sql);

// Masukkan header standar.
include 'partials/header.php';
?>

<title>Manajemen Keuangan - Admin Panel</title>

<?php if(isset($_SESSION['pesan'])): ?>
<div class="alert alert-<?php echo $_SESSION['pesan']['jenis']; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_SESSION['pesan']['teks']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['pesan']); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="m-0">Manajemen Keuangan</h1>
    <a href="tambah_transaksi.php" class="btn btn-primary">
        <i class="bi bi-plus-circle-fill me-2"></i>Tambah Transaksi
    </a>
</div>

<!-- Kartu Ringkasan Keuangan -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-title">Total Pemasukan</h6>
                <h3 class="card-text fw-bold"><?php echo format_rupiah($total_pemasukan); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h6 class="card-title">Total Pengeluaran</h6>
                <h3 class="card-text fw-bold"><?php echo format_rupiah($total_pengeluaran); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6 class="card-title">Saldo Akhir</h6>
                <h3 class="card-text fw-bold"><?php echo format_rupiah($saldo_akhir); ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Riwayat Transaksi -->
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="m-0"><i class="bi bi-clock-history me-2"></i>Riwayat Transaksi</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">Tanggal</th>
                        <th>Keterangan</th>
                        <th style="width: 15%;">Jenis</th>
                        <th style="width: 20%;" class="text-end">Jumlah</th>
                        <th style="width: 15%;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($trx = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($trx['tanggal'])); ?></td>
                            <td>
                                <?php echo htmlspecialchars($trx['keterangan']); ?>
                                <?php if(!empty($trx['nama'])): ?>
                                    <small class="d-block text-muted">Dari/Untuk: <?php echo htmlspecialchars($trx['nama']); ?> (<?php echo htmlspecialchars($trx['nik']); ?>)</small>
                                <?php elseif(!empty($trx['sumber'])): ?>
                                    <small class="d-block text-muted">Sumber: <?php echo htmlspecialchars($trx['sumber']); ?></small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if($trx['jenis'] == 'masuk'): ?>
                                    <span class="badge text-bg-success">Masuk</span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">Keluar</span>
                                <?php endif; ?>
                            </td>

                            <td class="text-end fw-bold"><?php echo format_rupiah($trx['jumlah']); ?></td>

                            <td class="text-center">
                                <a href="proses_keuangan.php?aksi=hapus&id=<?php echo $trx['id_keuangan']; ?>" class="btn btn-sm btn-outline-danger" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus transaksi ini?');">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center p-4">Belum ada data transaksi.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
// Masukkan footer standar.
include 'partials/footer.php';
?>
