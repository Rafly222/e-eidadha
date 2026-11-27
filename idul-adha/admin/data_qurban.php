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

// Query utama untuk mengambil semua data hewan qurban
$sql_hewan = "SELECT * FROM hewan_qurban ORDER BY jenis DESC, id_hewan ASC";
$result_hewan = $conn->query($sql_hewan);

// Masukkan header standar
include 'partials/header.php';
?>

<title>Data Hewan Qurban - Admin Panel</title>

<?php if(isset($_SESSION['pesan'])): ?>
<div class="alert alert-<?php echo $_SESSION['pesan']['jenis']; ?> alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_SESSION['pesan']['teks']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['pesan']); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="m-0">Manajemen Hewan Qurban</h1>
    <a href="tambah_hewan.php" class="btn btn-primary">
        <i class="bi bi-plus-circle-fill me-2"></i>Tambah Data Hewan
    </a>
</div>

<div class="row row-cols-1 row-cols-lg-2 g-4">
    <?php if ($result_hewan && $result_hewan->num_rows > 0): ?>
        <?php while($hewan = $result_hewan->fetch_assoc()): ?>
            <?php
            $id_hewan = $hewan['id_hewan'];
            $dana_terkumpul = $hewan['total_harga'];
            
            // Query daftar peserta langsung dari tabel users yang berkurban
            $stmt_peserta = $conn->prepare("SELECT u.nik, u.nama FROM users u WHERE u.berkurban = '1'");
            $stmt_peserta->execute();
            $result_peserta = $stmt_peserta->get_result();
            
            $persentase = ($hewan['total_harga'] > 0) ? ($dana_terkumpul / $hewan['total_harga']) * 100 : 0;
            $slot_terisi = $result_peserta->num_rows;
            $total_slot = (strtolower($hewan['jenis']) == 'sapi') ? 7 : 1;
            ?>

            <div class="col">
                <div class="card h-100 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi <?php echo (strtolower($hewan['jenis']) == 'sapi') ? 'bi-cow' : 'bi-back'; ?>"></i>
                            <?php echo ucfirst($hewan['jenis']); ?> #<?php echo $hewan['id_hewan']; ?>
                        </h5>
                        <div>
                            <a href="edit_hewan.php?id=<?php echo $hewan['id_hewan']; ?>" class="btn btn-sm btn-outline-warning" title="Edit Data Hewan">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <a href="proses_qurban.php?aksi=hapus&id=<?php echo $hewan['id_hewan']; ?>" class="btn btn-sm btn-outline-danger" title="Hapus Data Hewan" onclick="return confirm('Anda yakin ingin menghapus data hewan ini?');">
                                <i class="bi bi-trash-fill"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <small class="text-muted">Status Pembayaran</small>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold fs-5 text-success"><?php echo format_rupiah($dana_terkumpul); ?></span>
                                <span>Target: <?php echo format_rupiah($hewan['total_harga']); ?></span>
                            </div>
                            <div class="progress" role="progressbar" style="height: 10px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $persentase; ?>%"></div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Peserta (<?php echo "$slot_terisi / $total_slot"; ?>)</h6>
                            <a href="tambah_peserta.php?id=<?php echo $hewan['id_hewan']; ?>" class="btn btn-sm btn-success <?php if ($slot_terisi >= $total_slot) echo 'disabled'; ?>">
                                <i class="bi bi-person-plus-fill"></i> Tambah
                            </a>
                        </div>
                        <ul class="list-group list-group-flush flex-grow-1">
                            <?php if ($slot_terisi > 0): ?>
                                <?php while($peserta = $result_peserta->fetch_assoc()): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-0">
                                        <span><strong><?php echo htmlspecialchars($peserta['nama']); ?></strong> <small class="text-muted">(<?php echo htmlspecialchars($peserta['nik']); ?>)</small></span>
                                        <a href="proses_peserta.php?aksi=hapus&nik=<?php echo urlencode($peserta['nik']); ?>" class="text-danger" title="Hapus Peserta" onclick="return confirm('Anda yakin ingin menghapus status berkurban peserta ini?')">
                                            <i class="bi bi-x-circle"></i>
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="list-group-item text-muted text-center py-3 px-0">Belum ada peserta.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info text-center">Belum ada data hewan qurban. Silakan tambahkan hewan baru.</div>
        </div>
    <?php endif; ?>
</div>

<?php
include 'partials/footer.php';
?>
