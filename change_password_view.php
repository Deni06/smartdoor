<?php 
session_start();
?>

<div class="modal-header border-0">
    <h5 class="modal-title fw-bold">Ganti Password</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="formChangePassword" onsubmit="return submitPasswordForm();">
    <div class="modal-body">
        <p class="text-muted small">Mengganti password untuk akun: <strong id="displayUserName"></strong></p>
        <input type="hidden" name="id_user" id="id_user_password">

        <div class="mb-3">
            <label class="form-label fw-bold">Password Baru</label>
            <input type="password" class="form-control" name="password" id="new_password" placeholder="Minimal 8 karakter" required oninput="this.value = this.value.replace(/\s/g, '')">
        </div>        
        <div class="mb-3">
            <label class="form-label fw-bold">Konfirmasi Password Baru</label>
            <input type="password" class="form-control" id="confirm_password" placeholder="Ulangi password baru" required oninput="this.value = this.value.replace(/\s/g, '')">
            <div class="invalid-feedback">Password tidak cocok!</div>
        </div>
    </div>
    <div class="modal-footer border-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" id="btnSubmitPassword" class="btn btn-primary px-4">
            <span id="passSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span id="passText">Simpan Password</span>
        </button>
    </div>
</form>

<script>
    function submitPasswordForm() {
        const form = document.getElementById('formChangePassword');
        const btn = document.getElementById('btnSubmitPassword');
        const spinner = document.getElementById('passSpinner');
        const btnText = document.getElementById('passText');
        
        const newPass = document.getElementById('new_password').value;
        const confirmPass = document.getElementById('confirm_password').value;

        // Validasi kecocokan password sebelum dikirim ke API
        if (newPass !== confirmPass) {
            document.getElementById('confirm_password').classList.add('is-invalid');
            return false;
        } else {
            document.getElementById('confirm_password').classList.remove('is-invalid');
        }

        btn.disabled = true;
        spinner.classList.remove('d-none');
        btnText.innerText = ' Menyimpan...';
        
        const formData = new FormData(form);        

        fetch('api/users/change_password_user.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success || data.status === 'success') {
                Swal.fire({
                    icon: 'success', title: 'Berhasil!', text: data.message, timer: 1500, showConfirmButton: false
                }).then(() => {
                    if(document.getElementById('id_user_password').value == "<?=$_SESSION['user_id']?>") {                        
                        window.location.href = 'logout.php';
                    } else {
                        const modalEl = document.getElementById('dynamicModal');
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        modalInstance.hide();
                        location.reload(); 
                    }                    
                });
            } else {
                Swal.fire('Gagal!', data.message, 'error');
                btn.disabled = false;
                spinner.classList.add('d-none');
                btnText.innerText = 'Simpan Password';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            btn.disabled = false;
            spinner.classList.add('d-none');
            btnText.innerText = 'Simpan Password';
        });

        return false;
    }
</script>