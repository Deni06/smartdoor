<?php 
require_once('config/koneksi.php'); 
include('includes/header.php'); 
include('includes/sidebar.php'); 

// Mengambil data user dari database
$sql = "SELECT * FROM user WHERE is_admin = 0 ORDER BY id_user DESC";
$result = mysqli_query($koneksi, $sql);

if ($result) {    
    $users = mysqli_fetch_all($result, MYSQLI_ASSOC);
} else {    
    $users = [];
    $error_msg = mysqli_error($koneksi);
}
?>

<div class="main-content">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold m-0">Manajemen User</h3>
            <p class="text-muted small mb-0">Kelola daftar pengguna dan status akses akun.</p>
        </div>
        <button class="btn btn-primary px-4 shadow-sm text-nowrap" onclick="loadAddModal()">
            <i class="bi bi-person-plus-fill me-2"></i>Tambah User
        </button>
    </div>

    <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger">Error Database: <?= $error_msg ?></div>
    <?php endif; ?>

    <div class="card card-custom overflow-hidden shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-nowrap">
                    <tr>
                        <th class="px-4 py-3">Nama Lengkap</th>                        
                        <th class="py-3">Email</th>
                        <th class="py-3">Status</th>
                        <th class="text-center py-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-nowrap">
                    <?php if (count($users) > 0): ?>
                        <?php foreach ($users as $row): ?>
                        <tr>
                            <td class="px-4 fw-semibold"><?= htmlspecialchars($row['name']) ?></td>                        
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td>
                                <?php if ($row['status'] == '1'): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button class="btn btn-sm btn-outline-warning border-0" 
                                            onclick="loadPasswordModal(<?= $row['id_user'] ?>)">
                                        <i class="bi bi-key-fill"></i> Password
                                    </button>
                                    
                                    <button class="btn btn-sm btn-outline-primary border-0" 
                                            onclick="loadEditModal(<?= $row['id_user'] ?>)">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    
                                    <?php if ($row['status'] == '1'): ?>
                                        <button class="btn btn-sm btn-outline-danger border-0" 
                                                onclick="toggleStatus(<?= $row['id_user'] ?>, 0, '<?= addslashes($row['name']) ?>')">
                                            <i class="bi bi-x-circle"></i> Deactivate
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-success border-0" 
                                                onclick="toggleStatus(<?= $row['id_user'] ?>, 1, '<?= addslashes($row['name']) ?>')">
                                            <i class="bi bi-check-circle"></i> Activate
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Belum ada data user di database.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>    

    <div class="modal fade" id="dynamicModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" id="modalContent"></div>
        </div>
    </div>
</div>

<script>    
    function loadAddModal() {
        const modalContainer = document.getElementById('modalContent');
        modalContainer.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary"></div><p class="mt-2 small">Memuat Form...</p></div>';
        
        const myModal = new bootstrap.Modal(document.getElementById('dynamicModal'));
        myModal.show();

        fetch('add_user_view.php')
            .then(response => response.text())
            .then(html => {
                $("#modalContent").html(html);                
                document.getElementById('modalTitle').innerText = 'Tambah User Baru';
                document.getElementById('id_user').value = ''; 
                
                document.getElementById('passwordContainer').classList.remove('d-none'); 
                document.getElementById('password').setAttribute('required', 'required'); 
                document.getElementById('confirm_password').setAttribute('required', 'required'); 
                
                document.getElementById('btnSubmitUser').querySelector('span:last-child').innerText = 'Simpan User';
            })
            .catch(err => {                                
                modalContainer.innerHTML = '<div class="p-4 text-danger text-center">Gagal memuat form.</div>';
            });
    }

    function loadEditModal(id) {
        const modalContainer = document.getElementById('modalContent');
        modalContainer.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary"></div><p class="mt-2 small">Memuat Data...</p></div>';
        
        const myModal = new bootstrap.Modal(document.getElementById('dynamicModal'));
        myModal.show();

        const formData = new FormData();
        formData.append('id', id);

        fetch('api/users/get_user_detail.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                fetch('add_user_view.php')
                    .then(res => res.text())
                    .then(html => {
                        $("#modalContent").html(html);
                                                
                        document.getElementById('modalTitle').innerText = 'Edit Data User';
                        document.getElementById('btnSubmitUser').querySelector('span:last-child').innerText = 'Update User';
                        
                        document.getElementById('passwordContainer').classList.add('d-none');
                        document.getElementById('password').removeAttribute('required');
                        document.getElementById('confirm_password').removeAttribute('required');

                        document.getElementById('id_user').value = result.data.id_user;
                        document.getElementById('name').value = result.data.name;
                        document.getElementById('email').value = result.data.email;    
                        
                        // ---> TAMBAHAN: Centang otomatis pintu yang sudah diizinkan
                        if (result.data.doors && result.data.doors.length > 0) {
                            result.data.doors.forEach(doorId => {
                                const checkbox = document.getElementById('door_' + doorId);
                                if(checkbox) checkbox.checked = true;
                            });
                        }
                    });
            } else {
                modalContainer.innerHTML = `<div class="p-4 text-danger text-center">${result.message}</div>`;
            }
        })
        .catch(err => {
            modalContainer.innerHTML = '<div class="p-4 text-danger text-center">Gagal memuat data.</div>';
        });
    }

    function loadPasswordModal(id) {
        const modalContainer = document.getElementById('modalContent');
        modalContainer.innerHTML = '<div class="p-5 text-center"><div class="spinner-border text-primary"></div><p class="mt-2 small">Memuat Form...</p></div>';
        
        const myModal = new bootstrap.Modal(document.getElementById('dynamicModal'));
        myModal.show();

        const formData = new FormData();
        formData.append('id', id);

        fetch('api/users/get_user_detail.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                fetch('change_password_view.php')
                    .then(res => res.text())
                    .then(html => {
                        $("#modalContent").html(html);
                        document.getElementById('id_user_password').value = result.data.id_user;
                        document.getElementById('displayUserName').innerText = result.data.name;
                    });
            } else {
                modalContainer.innerHTML = `<div class="p-4 text-danger text-center">${result.message}</div>`;
            }
        }).catch(err => modalContainer.innerHTML = '<div class="p-4 text-danger text-center">Gagal memuat data.</div>');
    }

    function toggleStatus(id, targetStatus, name) {
        const actionText = targetStatus === 1 ? 'mengaktifkan' : 'menonaktifkan';
        const confirmColor = targetStatus === 1 ? '#198754' : '#d33';

        Swal.fire({
            title: 'Konfirmasi',
            text: `Apakah Anda yakin ingin ${actionText} akun "${name}"?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Lanjutkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('id_user', id);
                formData.append('status', targetStatus);

                fetch('api/users/change_status_user.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success', title: 'Berhasil!', text: data.message, timer: 1500, showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Gagal!', data.message, 'error');
                    }
                })
                .catch(error => Swal.fire('Error', 'Gagal menghubungi server.', 'error'));
            }
        });
    }
</script>

<?php include('includes/footer.php'); ?>