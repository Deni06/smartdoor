<?php
require_once('config/koneksi.php');

$sql_door = "SELECT id_door, door_name, location FROM door WHERE status = '1'";
$res_door = mysqli_query($koneksi, $sql_door);
$doors = $res_door ? mysqli_fetch_all($res_door, MYSQLI_ASSOC) : [];
?>
<style>
    .door-access-card {
        cursor: pointer;
        transition: all 0.2s ease-in-out;
        border: 1px solid #dee2e6;
        background-color: #fff;
    }
    .door-access-card:hover {
        background-color: #f8f9fa;
        border-color: #babbbc;
    }
</style>

<div class="modal-header border-0">
    <h5 class="modal-title fw-bold" id="modalTitle">Tambah User Baru</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="formUser" onsubmit="return submitUserForm();">
    <div class="modal-body">
        <input type="hidden" name="id_user" id="id_user">

        <div class="mb-3">
            <label class="form-label fw-bold">Nama Lengkap</label>
            <input type="text" class="form-control" name="name" id="name" placeholder="Contoh: Budi Setiawan" required>
        </div>        
        <div class="mb-3">
            <label class="form-label fw-bold">Email</label>
            <input type="email" class="form-control" name="email" id="email" placeholder="email@kampus.ac.id" required oninput="this.value = this.value.replace(/\s/g, '')">
        </div>

        <div class="mb-4">
            <label class="form-label fw-bold">Beri Akses ke Pintu:</label>
            <div class="row g-2 px-1">
                <?php if(count($doors) > 0): ?>
                    <?php foreach($doors as $d): ?>
                    <div class="col-md-6">
                        <label class="rounded p-2 door-access-card h-100 w-100 d-flex align-items-center m-0" for="door_<?= $d['id_door'] ?>">
                            <div class="form-check m-0 d-flex align-items-center w-100">
                                <input class="form-check-input me-3 flex-shrink-0 m-0" type="checkbox" name="doors[]" value="<?= $d['id_door'] ?>" id="door_<?= $d['id_door'] ?>" style="width: 1.25em; height: 1.25em;">
                                <div class="w-100" style="cursor: pointer;">
                                    <span class="fw-semibold d-block text-dark lh-sm mb-1"><?= htmlspecialchars($d['door_name']) ?></span>
                                    <span class="text-muted small d-flex align-items-center lh-sm" style="font-size: 0.8rem;">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= htmlspecialchars($d['location']) ?>
                                    </span>
                                </div>
                            </div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-warning py-2 small m-0 border-0">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Belum ada pintu yang aktif di sistem.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div id="passwordContainer">
            <div class="mb-3">
                <label class="form-label fw-bold">Password</label>
                <input type="password" class="form-control" name="password" id="password" placeholder="Minimal 8 karakter" oninput="this.value = this.value.replace(/\s/g, '')">
                <div class="invalid-feedback">Password harus memiliki minimal 8 karakter!</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Konfirmasi Password</label>
                <input type="password" class="form-control" id="confirm_password" placeholder="Ulangi password" oninput="this.value = this.value.replace(/\s/g, '')">
                <div class="invalid-feedback">Password tidak cocok!</div>
            </div>
        </div>
    </div>
    <div class="modal-footer border-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" id="btnSubmitUser" class="btn btn-primary px-4">
            <span id="submitSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span id="submitText">Simpan User</span>
        </button>
    </div>
</form>

<script>
    function submitUserForm() {
        const form = document.getElementById('formUser');
        const btn = document.getElementById('btnSubmitUser');
        const spinner = document.getElementById('submitSpinner');
        const btnText = document.getElementById('submitText');
                
        const userId = document.getElementById('id_user').value;
        const targetApi = userId ? 'api/users/update_user.php' : 'api/users/save_user.php';

        if (!userId) {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            let isValid = true;
            password.classList.remove('is-invalid');
            confirmPassword.classList.remove('is-invalid');

            if (password.value.length < 8) {
                password.classList.add('is-invalid');
                isValid = false;
            }
            if (password.value !== confirmPassword.value) {
                confirmPassword.classList.add('is-invalid');
                isValid = false;
            }
            if (!isValid) return false;
        }

        btn.disabled = true;
        spinner.classList.remove('d-none');
        btnText.innerText = ' Menyimpan...';
        
        const formData = new FormData(form);        

        fetch(targetApi, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success || data.status === 'success') {
                Swal.fire({
                    icon: 'success', title: 'Berhasil!', text: data.message, timer: 1500, showConfirmButton: false
                }).then(() => {
                    location.reload(); 
                });
            } else {
                Swal.fire('Gagal!', data.message, 'error');
                btn.disabled = false;
                spinner.classList.add('d-none');
                btnText.innerText = userId ? 'Update User' : 'Simpan User';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            btn.disabled = false;
            spinner.classList.add('d-none');
            btnText.innerText = userId ? 'Update User' : 'Simpan User';
        });
        return false;
    }
</script>