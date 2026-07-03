<?php 
require_once('config/koneksi.php'); 
include('includes/header.php'); 
include('includes/sidebar.php'); 

$sql = "SELECT * FROM door ORDER BY id_door DESC";
$result = mysqli_query($koneksi, $sql);

if ($result) {    
    $doors = mysqli_fetch_all($result, MYSQLI_ASSOC);
} else {    
    $doors = [];
    $error_msg = mysqli_error($koneksi);
}
?>

<div class="main-content">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold m-0">Manajemen Pintu</h3>
            <p class="text-muted small mb-0">Kelola daftar pintu dan konfigurasi akses secara real-time.</p>
        </div>
        <button class="btn btn-primary px-4 shadow-sm text-nowrap" onclick="loadAddModal()">
            <i class="bi bi-plus-lg me-2"></i>Tambah Pintu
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
                        <th class="px-4 py-3">Nama Pintu</th>                        
                        <th class="py-3">Lokasi</th>
                        <th class="py-3">Status</th>
                        <th class="text-center py-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-nowrap">
                    <?php if (count($doors) > 0): ?>
                        <?php foreach ($doors as $row): ?>
                        <tr>
                            <td class="px-4 fw-semibold"><?= htmlspecialchars($row['door_name']) ?></td>                        
                            <td><?= htmlspecialchars($row['location']) ?></td>
                            <td>
                                <?php if ($row['status'] == '1'): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button class="btn btn-sm btn-outline-primary border-0" 
                                            onclick="loadEditModal(<?= $row['id_door'] ?>)">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    
                                    <?php if ($row['status'] == '1'): ?>
                                        <button class="btn btn-sm btn-outline-danger border-0" 
                                                onclick="toggleStatus(<?= $row['id_door'] ?>, 0, '<?= addslashes($row['door_name']) ?>')">
                                            <i class="bi bi-x-circle"></i> Deactivate
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-success border-0" 
                                                onclick="toggleStatus(<?= $row['id_door'] ?>, 1, '<?= addslashes($row['door_name']) ?>')">
                                            <i class="bi bi-check-circle"></i> Activate
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Belum ada data pintu di database.</td>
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

        fetch('add_door_view.php')
            .then(response => response.text())
            .then(html => {
                $("#modalContent").html(html);                
                document.getElementById('modalTitle').innerText = 'Tambah Pintu Baru';
                document.getElementById('id_door').value = ''; 
                document.getElementById('btnSubmitDoor').querySelector('span:last-child').innerText = 'Simpan Pintu';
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

        fetch('api/doors/get_door_detail.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                fetch('add_door_view.php')
                    .then(res => res.text())
                    .then(html => {
                        $("#modalContent").html(html);
                                                
                        document.getElementById('modalTitle').innerText = 'Edit Data Pintu';
                        document.getElementById('btnSubmitDoor').querySelector('span:last-child').innerText = 'Update Pintu';

                        document.getElementById('id_door').value = result.data.id_door;
                        document.getElementById('door_name').value = result.data.door_name;
                        document.getElementById('location').value = result.data.location;                                                
                    });
            } else {
                modalContainer.innerHTML = `<div class="p-4 text-danger text-center">${result.message}</div>`;
            }
        })
        .catch(err => {
            modalContainer.innerHTML = '<div class="p-4 text-danger text-center">Gagal memuat data.</div>';
        });
    }

    function toggleStatus(id, targetStatus, name) {
        const actionText = targetStatus === 1 ? 'mengaktifkan' : 'menonaktifkan';
        const confirmColor = targetStatus === 1 ? '#198754' : '#d33';

        Swal.fire({
            title: 'Konfirmasi',
            text: `Apakah Anda yakin ingin ${actionText} pintu "${name}"?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Lanjutkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('id', id);
                formData.append('status', targetStatus);

                fetch('api/doors/change_status_door.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload(); 
                        });
                    } else {
                        Swal.fire('Gagal!', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Gagal menghubungi server.', 'error');
                });
            }
        });
    }
</script>

<?php include('includes/footer.php'); ?>