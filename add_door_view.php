<div class="modal-header border-0">
    <h5 class="modal-title fw-bold" id="modalTitle">Tambah Pintu Baru</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="formDoor" onsubmit="return submitDoorForm();">
    <div class="modal-body">
        <input type="hidden" name="id" id="id_door">

        <div class="mb-3">
            <label class="form-label fw-bold">Nama Pintu</label>
            <input type="text" class="form-control" name="door_name" id="door_name" placeholder="Contoh: Pintu Lab" required>
        </div>        
        <div class="mb-3">
            <label class="form-label fw-bold">Lokasi</label>
            <input type="text" class="form-control" name="location" id="location" placeholder="Contoh: Lantai 3" required>
        </div>
    </div>
    <div class="modal-footer border-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button id="btnSubmitDoor" class="btn btn-primary px-4">
            <span id="submitSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span id="submitText">Simpan Pintu</span>
        </button>
    </div>
</form>

<script>
    function submitDoorForm() {
        const form = document.getElementById('formDoor');
        const btn = document.getElementById('btnSubmitDoor');
        const spinner = document.getElementById('submitSpinner');
        const btnText = document.getElementById('submitText');
                
        const doorId = document.getElementById('id_door').value;
        const targetApi = doorId ? 'api/doors/update_door.php' : 'api/doors/save_door.php';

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
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    const modalEl = document.getElementById('dynamicModal');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    modalInstance.hide();
                    location.reload(); 
                });
            } else {
                Swal.fire('Gagal!', data.message, 'error');
                btn.disabled = false;
                spinner.classList.add('d-none');
                btnText.innerText = doorId ? 'Update Pintu' : 'Simpan Pintu';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            btn.disabled = false;
            spinner.classList.add('d-none');
            btnText.innerText = doorId ? 'Update Pintu' : 'Simpan Pintu';
        });

        return false;
    }
</script>