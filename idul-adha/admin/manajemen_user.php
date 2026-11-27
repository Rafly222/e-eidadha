<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

// Simulasi login untuk development jika session belum ada
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
}

// Query untuk mengambil semua data user langsung dari tabel users asli
$sql = "SELECT u.nik, u.nama, u.alamat, u.warga, u.panitia, u.berkurban, u.admin
        FROM users u
        ORDER BY u.nama ASC";
$result = $conn->query($sql);

// Masukkan header
include 'partials/header.php';
?>

<!-- Setel Judul Halaman -->
<title>Manajemen User - Admin Panel</title>

<!-- Header Halaman -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="m-0">Manajemen User</h1>
    <button type="button" class="btn btn-primary" id="tombolTambahUser">
        <i class="bi bi-plus-circle-fill me-2"></i>Tambah User Baru
    </button>
</div>

<?php
if (isset($_SESSION['sukses'])) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
            ' . $_SESSION['sukses'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>';
    unset($_SESSION['sukses']);
}

if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
            ' . $_SESSION['error'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>';
    unset($_SESSION['error']);
}
?>

<!-- Tabel Daftar User -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col" style="width: 5%;">#</th>
                        <th scope="col" style="width: 25%;">Nama</th>
                        <th scope="col" style="width: 20%;">NIK</th>
                        <th scope="col" style="width: 15%;">Role</th>
                        <th scope="col" style="width: 15%;">Status</th>
                        <th scope="col" class="text-center" style="width: 20%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php $i = 1; ?>
                        <?php while ($user = $result->fetch_assoc()): ?>
                            <?php
                            $role_text = 'Warga';
                            $role_key = 'warga';
                            if ($user['admin'] == '1') {
                                $role_text = 'Admin';
                                $role_key = 'admin';
                            } elseif ($user['panitia'] == '1') {
                                $role_text = 'Panitia';
                                $role_key = 'panitia';
                            } elseif ($user['berkurban'] == '1') {
                                $role_text = 'Peserta Qurban';
                                $role_key = 'berqurban';
                            }
                            ?>
                            <tr id="user-row-<?php echo htmlspecialchars($user['nik']); ?>">
                                <th scope="row"><?php echo $i++; ?></th>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['nama']); ?></strong>
                                    <small class="d-block text-muted"><?php echo htmlspecialchars(!empty($user['alamat']) ? $user['alamat'] : 'Alamat belum diisi'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($user['nik']); ?></td>
                                <td><span class="fw-semibold"><?php echo $role_text; ?></span></td>
                                <td>
                                    <?php if ($user['panitia'] == '1'): ?>
                                        <span class="badge bg-info">Panitia</span>
                                    <?php endif; ?>
                                    <?php if ($user['berkurban'] == '1'): ?>
                                        <span class="badge bg-success">Peserta Qurban</span>
                                    <?php endif; ?>
                                    <?php if ($user['admin'] == '1'): ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php endif; ?>
                                    <?php if ($user['panitia'] != '1' && $user['berkurban'] != '1' && $user['admin'] != '1'): ?>
                                        <span class="badge bg-secondary">Warga</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <!-- Tombol Edit -->
                                    <button type="button" class="btn btn-sm btn-warning tombol-edit-user"
                                        data-id="<?php echo htmlspecialchars($user['nik']); ?>"
                                        data-nama="<?php echo htmlspecialchars($user['nama']); ?>"
                                        data-nik="<?php echo htmlspecialchars($user['nik']); ?>"
                                        data-alamat="<?php echo htmlspecialchars($user['alamat'] ?? ''); ?>"
                                        data-role="<?php echo $role_key; ?>">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger tombol-hapus-user"
                                        data-id="<?php echo htmlspecialchars($user['nik']); ?>"
                                        data-nama="<?php echo htmlspecialchars($user['nama']); ?>">
                                        <i class="bi bi-trash-fill"></i> Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">Tidak ada data user.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah User Baru -->
<div class="modal fade" id="tambahUserModal" tabindex="-1" aria-labelledby="tambahUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tambahUserModalLabel">Formulir Tambah User Baru</h5>
                <button type="button" class="btn-close" id="tombolCloseModal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="proses/proses_tambah_user.php" method="POST">
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label for="nik" class="form-label">NIK (Nomor Induk Kependudukan)</label>
                        <input type="text" class="form-control" id="nik" name="nik" placeholder="Contoh: 350421000001" required>
                    </div>
                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat Lengkap</label>
                        <input type="text" class="form-control" id="alamat" name="alamat" placeholder="Contoh: Blok A-01 / RT 001" required>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">Role / Peran</label>
                        <select class="form-select" id="role" name="role" required>
                            <option selected disabled value="">Pilih Role...</option>
                            <option value="admin">Admin</option>
                            <option value="panitia">Panitia</option>
                            <option value="berqurban">Peserta Qurban</option>
                            <option value="warga">Warga</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Buat password untuk user baru" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="tombolBatalModal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Formulir Edit User</h5>
                <button type="button" class="btn-close" id="tombolCloseModalEdit" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="editErrorAlert" class="alert alert-danger d-none" role="alert"></div>
                <form id="formEditUser" action="proses/proses_edit_user.php" method="POST">
                    <input type="hidden" id="edit_old_nik" name="old_nik">
                    <input type="hidden" id="edit_user_id" name="user_id">

                    <div class="mb-3">
                        <label for="edit_nama" class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" id="edit_nama" name="nama" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_nik" class="form-label">NIK</label>
                        <input type="text" class="form-control" id="edit_nik" name="nik" placeholder="Masukkan NIK" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_alamat" class="form-label">Alamat</label>
                        <input type="text" class="form-control" id="edit_alamat" name="alamat" placeholder="Masukkan alamat" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_role" class="form-label">Role</label>
                        <select class="form-select" id="edit_role" name="role" required>
                            <option value="admin">Admin</option>
                            <option value="panitia">Panitia</option>
                            <option value="berqurban">Peserta Qurban</option>
                            <option value="warga">Warga</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">Password Baru (Opsional)</label>
                        <input type="password" class="form-control" id="edit_password" name="password" placeholder="Isi jika ingin mengubah password">
                        <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah password.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" id="tombolBatalModalEdit">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-labelledby="modalHapusLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalHapusLabel">Konfirmasi Hapus User</h5>
                <button type="button" class="btn-close" id="tombolCloseModalHapus" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="hapusErrorAlert" class="alert alert-danger d-none" role="alert"></div>
                Apakah Anda yakin ingin menghapus user <strong id="namaUserHapus"></strong>? Tindakan ini tidak dapat dibatalkan.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="tombolBatalModalHapus">Batal</button>
                <button type="button" id="tombolKonfirmasiHapus" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk modal hapus -->
<script>
    const modalHapus = document.getElementById('modalHapus');
    const semuaTombolHapus = document.querySelectorAll('.tombol-hapus-user');
    const tombolCloseModalHapus = document.getElementById('tombolCloseModalHapus');
    const tombolBatalModalHapus = document.getElementById('tombolBatalModalHapus');
    const tombolKonfirmasiHapus = document.getElementById('tombolKonfirmasiHapus');
    const namaUserHapus = document.getElementById('namaUserHapus');
    const hapusErrorAlert = document.getElementById('hapusErrorAlert');

    let userIdToDelete = null;

    function tampilkanModalHapus() {
        hapusErrorAlert.classList.add('d-none');
        modalHapus.style.display = 'block';
        modalHapus.classList.add('show');

        if (!document.querySelector('.modal-backdrop')) {
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            document.body.appendChild(backdrop);
        }
    }

    function sembunyikanModalHapus() {
        modalHapus.style.display = 'none';
        modalHapus.classList.remove('show');

        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }

    semuaTombolHapus.forEach(button => {
        button.addEventListener('click', function() {
            userIdToDelete = this.getAttribute('data-id');
            const userName = this.getAttribute('data-nama');
            namaUserHapus.textContent = userName;
            tampilkanModalHapus();
        });
    });

    tombolKonfirmasiHapus.addEventListener('click', function() {
        if (!userIdToDelete) return;

        const originalButtonText = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menghapus...';
        hapusErrorAlert.classList.add('d-none');

        const formData = new FormData();
        formData.append('nik', userIdToDelete);
        formData.append('user_id', userIdToDelete);

        fetch('proses/proses_hapus_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Respons jaringan tidak OK.');
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    sembunyikanModalHapus();
                    const rowId = 'user-row-' + userIdToDelete;
                    const rowToDelete = document.getElementById(rowId);
                    if (rowToDelete) {
                        rowToDelete.style.transition = 'opacity 0.5s ease';
                        rowToDelete.style.opacity = '0';
                        setTimeout(() => {
                            rowToDelete.remove();
                        }, 500);
                    }
                } else {
                    hapusErrorAlert.textContent = data.message;
                    hapusErrorAlert.classList.remove('d-none');
                }
            })
            .catch(error => {
                hapusErrorAlert.textContent = 'Gagal terhubung ke server. Silakan coba lagi.';
                hapusErrorAlert.classList.remove('d-none');
                console.error('Fetch Error:', error);
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalButtonText;
            });
    });

    tombolCloseModalHapus.addEventListener('click', sembunyikanModalHapus);
    tombolBatalModalHapus.addEventListener('click', sembunyikanModalHapus);
    window.addEventListener('click', (event) => {
        if (event.target == modalHapus) {
            sembunyikanModalHapus();
        }
    });
</script>

<!-- JavaScript untuk modal tambah user -->
<script>
    const tombolBuka = document.getElementById('tombolTambahUser');
    const modal = document.getElementById('tambahUserModal');
    const tombolTutup = document.getElementById('tombolCloseModal');
    const tombolBatal = document.getElementById('tombolBatalModal');

    function tampilkanModal() {
        modal.style.display = 'block';
        modal.classList.add('show');
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        document.body.appendChild(backdrop);
    }

    function sembunyikanModal() {
        modal.style.display = 'none';
        modal.classList.remove('show');
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            document.body.removeChild(backdrop);
        }
    }

    tombolBuka.addEventListener('click', tampilkanModal);
    tombolTutup.addEventListener('click', sembunyikanModal);
    tombolBatal.addEventListener('click', sembunyikanModal);
    window.addEventListener('click', function(event) {
        if (event.target == modal) {
            sembunyikanModal();
        }
    });
</script>

<!-- JavaScript untuk modal edit user -->
<script>
    const modalEdit = document.getElementById('editUserModal');
    const formEdit = document.getElementById('formEditUser');
    const tombolTutupEdit = document.getElementById('tombolCloseModalEdit');
    const tombolBatalEdit = document.getElementById('tombolBatalModalEdit');
    const semuaTombolEdit = document.querySelectorAll('.tombol-edit-user'); 
    const editErrorAlert = document.getElementById('editErrorAlert'); 

    let currentEditingUserId = null;

    function tampilkanModalEdit() {
        if(editErrorAlert) editErrorAlert.classList.add('d-none');
        modalEdit.style.display = 'block';
        modalEdit.classList.add('show');
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        document.body.appendChild(backdrop);
    }

    function sembunyikanModalEdit() {
        modalEdit.style.display = 'none';
        modalEdit.classList.remove('show');
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove(); 
        }
    }

    semuaTombolEdit.forEach(button => {
        button.addEventListener('click', function() {
            currentEditingUserId = this.getAttribute('data-id');
            const nik = this.getAttribute('data-nik');

            document.getElementById('edit_old_nik').value = nik;
            document.getElementById('edit_user_id').value = nik;
            document.getElementById('edit_nama').value = this.getAttribute('data-nama');
            document.getElementById('edit_nik').value = nik;
            document.getElementById('edit_alamat').value = this.getAttribute('data-alamat');
            document.getElementById('edit_role').value = this.getAttribute('data-role').toLowerCase();
            document.getElementById('edit_password').value = '';

            tampilkanModalEdit();
        });
    });

    if (formEdit) {
        formEdit.addEventListener('submit', function(event) {
            event.preventDefault(); 

            const formData = new FormData(formEdit);
            const submitButton = formEdit.querySelector('button[type="submit"]');
            
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';
            if(editErrorAlert) editErrorAlert.classList.add('d-none');

            fetch('proses/proses_edit_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    sembunyikanModalEdit();
                    
                    const updatedRow = document.getElementById('user-row-' + currentEditingUserId);
                    if(updatedRow) {
                        const d = data.updated_data;
                        updatedRow.id = 'user-row-' + d.nik;
                        updatedRow.cells[1].innerHTML = `<strong>${d.nama}</strong><small class="d-block text-muted">${d.alamat ? d.alamat : 'Alamat belum diisi'}</small>`;
                        updatedRow.cells[2].textContent = d.nik;
                        updatedRow.cells[3].innerHTML = `<span class="fw-semibold">${d.role}</span>`;
                        
                        let statusHtml = '';
                        if (d.is_panitia) statusHtml += '<span class="badge bg-info">Panitia</span> ';
                        if (d.is_berqurban) statusHtml += '<span class="badge bg-success">Peserta Qurban</span> ';
                        if (d.is_admin) statusHtml += '<span class="badge bg-danger">Admin</span> ';
                        if (!d.is_panitia && !d.is_berqurban && !d.is_admin) statusHtml = '<span class="badge bg-secondary">Warga</span>';
                        updatedRow.cells[4].innerHTML = statusHtml.trim();

                        const editBtn = updatedRow.querySelector('.tombol-edit-user');
                        editBtn.setAttribute('data-id', d.nik);
                        editBtn.setAttribute('data-nama', d.nama);
                        editBtn.setAttribute('data-nik', d.nik);
                        editBtn.setAttribute('data-alamat', d.alamat);
                        editBtn.setAttribute('data-role', d.role_key || 'warga');

                        const delBtn = updatedRow.querySelector('.tombol-hapus-user');
                        delBtn.setAttribute('data-id', d.nik);
                        delBtn.setAttribute('data-nama', d.nama);
                    }
                } else {
                    if(editErrorAlert) {
                        editErrorAlert.textContent = data.message;
                        editErrorAlert.classList.remove('d-none');
                    }
                }
            })
            .catch(error => {
                if(editErrorAlert) {
                    editErrorAlert.textContent = 'Terjadi kesalahan jaringan.';
                    editErrorAlert.classList.remove('d-none');
                }
                console.error('Error:', error);
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.innerHTML = 'Simpan Perubahan';
            });
        });
    }

    tombolTutupEdit.addEventListener('click', sembunyikanModalEdit);
    tombolBatalEdit.addEventListener('click', sembunyikanModalEdit);
    window.addEventListener('click', (event) => {
        if (event.target == modalEdit) {
            sembunyikanModalEdit();
        }
    });
</script>

<?php
// Masukkan footer
include 'partials/footer.php';
?>
