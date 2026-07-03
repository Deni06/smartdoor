<?php
include('includes/header.php');
include('includes/sidebar.php');
require_once('config/koneksi.php');

// Konfigurasi MQTT WebSocket utk dashboard (browser).
// Default-nya domain saat ini + path /mqtt (lihat Ingress: rute ke mosquitto-service:9001).
$mqtt_ws_host    = getenv('MQTT_WS_HOST') ?: $_SERVER['HTTP_HOST'];
$mqtt_ws_port    = (int)(getenv('MQTT_WS_PORT') ?: 443);
$mqtt_ws_path    = getenv('MQTT_WS_PATH') ?: '/mqtt';
$mqtt_ws_use_ssl = getenv('MQTT_WS_USE_SSL') !== '0';
$mqtt_username   = getenv('MQTT_USERNAME') ?: 'admin_pintu';
$mqtt_password   = getenv('MQTT_PASSWORD') ?: '12345678';

$doors = [];

// Logika pengambilan data pintu
if($_SESSION['is_admin'] == 1) {
    $sql_doors = "SELECT d.* FROM door d WHERE d.status = '1'";
}else{
    $sql_doors = "SELECT d.* FROM door d INNER JOIN user_access ua ON 
    d.id_door = ua.id_door AND ua.id_user = ? WHERE d.status = '1'";
}

$stmt_doors = mysqli_prepare($koneksi, $sql_doors);
if ($stmt_doors) {
    if($_SESSION['is_admin'] != 1) {
        mysqli_stmt_bind_param($stmt_doors, "i", $_SESSION['user_id']);
    }    

    mysqli_stmt_execute($stmt_doors);
    $res_doors = mysqli_stmt_get_result($stmt_doors);
    $doors = mysqli_fetch_all($res_doors, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt_doors);
}
?>

<style>
    .door-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        border: 1px solid rgba(0,0,0,0.08) !important;
        background-color: #f0f4f8; 
    }
    .door-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.12) !important;
        background-color: #e2e8f0; 
    }
    .status-box {
        background-color: rgba(0, 0, 0, 0.03);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }
</style>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h3 class="fw-bold m-0 text-dark">Dashboard Pintu</h3>            
        </div>
        <div id="mqtt-connection-status" class="badge bg-warning text-dark py-2 px-3 shadow-sm rounded-pill">
            <span class="spinner-grow spinner-grow-sm me-1" role="status" aria-hidden="true"></span> Menghubungkan...
        </div>
    </div>
    
    <div class="row g-4">
        <?php if (count($doors) > 0): ?>
            <?php foreach ($doors as $door): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card door-card p-4 h-100 shadow-sm rounded-4 d-flex flex-column">
                        
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="fw-bold m-0 text-dark"><?= htmlspecialchars($door['door_name']) ?></h5>
                                <span class="text-muted small d-flex align-items-center mt-1">
                                    <i class="bi bi-geo-alt-fill text-primary me-1"></i> <?= htmlspecialchars($door['location']) ?>
                                </span>
                            </div>
                            <span id="dot_<?= $door['id_door'] ?>" class="status-dot bg-secondary mt-1 flex-shrink-0" style="height:12px;width:12px;border-radius:50%; box-shadow: 0 0 8px rgba(108,117,125,0.6); transition: all 0.3s ease;"></span>
                        </div>
                        
                        <hr class="mt-0 mb-3 border-secondary border-opacity-25">
                        
                        <div class="mb-4">
                            <p class="text-muted small mb-2 fw-semibold">Status Kunci Saat Ini:</p>
                            <div id="box_<?= $door['id_door'] ?>" class="status-box rounded-3 py-2 px-3 text-center">
                                <h4 class="text-secondary fw-bold m-0 tracking-wide" id="status_teks_<?= $door['id_door'] ?>">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> MEMUAT...
                                </h4>
                            </div>
                        </div>
                        
                        <div class="mt-auto d-flex gap-2">
                            <button class="btn btn-outline-success w-50 fw-bold py-2 rounded-3" onclick="openDoor(<?= $door['id_door'] ?>)">
                                <i class="bi bi-unlock-fill me-1"></i> BUKA
                            </button>
                            <button class="btn btn-danger w-50 fw-bold py-2 rounded-3 shadow-sm" onclick="lockDoor(<?= $door['id_door'] ?>)">
                                <i class="bi bi-lock-fill me-1"></i> KUNCI
                            </button>
                        </div>
                        
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning py-3 border-0 shadow-sm rounded-4 d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Akses Kosong</h6>
                        <span class="small text-muted">Anda belum memiliki akses ke pintu mana pun, atau tidak ada pintu yang aktif saat ini. Silakan hubungi Administrator.</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/paho-mqtt/1.0.1/mqttws31.min.js"></script>

<script>
    // ==========================================
    // 1. FUNGSI KIRIM PERINTAH API DENGAN KONFIRMASI
    // ==========================================
    function sendDoorCommand(doorId, actionValue) {
        // Tentukan teks dan warna berdasarkan tombol yang ditekan
        const actionText = (actionValue === 1) ? 'MEMBUKA' : 'MENGUNCI';
        const confirmColor = (actionValue === 1) ? '#198754' : '#dc3545'; // Hijau untuk Buka, Merah untuk Kunci

        // Munculkan Pop-Up Konfirmasi
        Swal.fire({
            title: 'Konfirmasi Tindakan',
            text: `Apakah Anda yakin ingin ${actionText} pintu ini?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: `Ya, ${actionText}!`,
            cancelButtonText: 'Batal'
        }).then((result) => {
            // Jika user menekan tombol 'Ya'
            if (result.isConfirmed) {
                
                // Tampilkan Loading
                Swal.fire({
                    title: 'Memproses...',
                    text: `Mengirim instruksi ${actionText} ke pintu...`,
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                const formData = new FormData();
                formData.append('id_door', doorId);
                formData.append('action', actionValue);

                // Kirim API
                fetch('api/doors/control_door.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success', title: 'Terkirim!', text: data.message, timer: 1500, showConfirmButton: false
                        });
                    } else {
                        Swal.fire('Gagal!', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    Swal.fire('Error', 'Gagal menghubungi server backend.', 'error');
                });
            }
        });
    }

    function openDoor(doorId) { 
        sendDoorCommand(doorId, 1); 
    }
    
    function lockDoor(doorId) { 
        sendDoorCommand(doorId, 0); 
    }

    // ==========================================
    // 2. FUNGSI KONEKSI MQTT (WEBSOCKETS)
    // ==========================================
    const mqttServer = "<?= htmlspecialchars($mqtt_ws_host, ENT_QUOTES) ?>";
    const mqttPort = <?= (int)$mqtt_ws_port ?>;
    const mqttPath = "<?= htmlspecialchars($mqtt_ws_path, ENT_QUOTES) ?>";
    const mqttUseSSL = <?= $mqtt_ws_use_ssl ? 'true' : 'false' ?>;
    const mqttClientId = "dashboard_web_" + Math.random().toString(16).substr(2, 8);
    const connectionIndicator = document.getElementById('mqtt-connection-status');

    const mqttClient = new Paho.MQTT.Client(mqttServer, mqttPort, mqttPath, mqttClientId);

    mqttClient.onConnectionLost = function (responseObject) {
        if (responseObject.errorCode !== 0) {
            console.warn("MQTT Terputus:", responseObject.errorMessage);
            connectionIndicator.className = "badge bg-danger text-white py-2 px-3 shadow-sm rounded-pill";
            connectionIndicator.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i> Terputus (Mencoba ulang...)';
            
            setTimeout(connectMQTT, 5000); 
        }
    };

    mqttClient.onMessageArrived = function (message) {
        const topic = message.destinationName;
        const payload = message.payloadString; 
        
        const topicParts = topic.split('/');
        const doorId = topicParts[topicParts.length - 1];

        const textElement = document.getElementById('status_teks_' + doorId);
        const boxElement = document.getElementById('box_' + doorId);
        const dotElement = document.getElementById('dot_' + doorId);

        console.log("MASOKKKK");
        
        if (textElement && boxElement && dotElement) {
            if (payload === "1") {
                textElement.innerHTML = '<i class="bi bi-unlock-fill me-1"></i> TERBUKA';
                textElement.className = "text-success fw-bold m-0 tracking-wide";
                boxElement.style.backgroundColor = "rgba(25, 135, 84, 0.1)"; 
                boxElement.style.borderColor = "rgba(25, 135, 84, 0.2)";
                dotElement.className = "status-dot bg-success mt-1 flex-shrink-0";
                dotElement.style.boxShadow = "0 0 8px rgba(25,135,84,0.6)";

            } else if (payload === "0") {
                textElement.innerHTML = '<i class="bi bi-lock-fill me-1"></i> TERKUNCI';
                textElement.className = "text-danger fw-bold m-0 tracking-wide";
                boxElement.style.backgroundColor = "rgba(220, 53, 69, 0.1)"; 
                boxElement.style.borderColor = "rgba(220, 53, 69, 0.2)";
                dotElement.className = "status-dot bg-danger mt-1 flex-shrink-0";
                dotElement.style.boxShadow = "0 0 8px rgba(220,53,69,0.6)";
            }
        }
    };

    function connectMQTT() {
        mqttClient.connect({
            useSSL: mqttUseSSL,
            userName: "<?= htmlspecialchars($mqtt_username, ENT_QUOTES) ?>",
            password: "<?= htmlspecialchars($mqtt_password, ENT_QUOTES) ?>",
            onSuccess: function () {
                console.log("MQTT WebSocket Terhubung!");
                connectionIndicator.className = "badge bg-success text-white py-2 px-3 shadow-sm rounded-pill";
                connectionIndicator.innerHTML = '<i class="bi bi-wifi me-1"></i> Terhubung (Real-time)';
                
                mqttClient.subscribe("smartdoor/status/+");
            },
            onFailure: function (e) {
                console.error("Gagal terhubung ke MQTT:", e);
                connectionIndicator.className = "badge bg-danger text-white py-2 px-3 shadow-sm rounded-pill";
                connectionIndicator.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> Koneksi Gagal';
                
                setTimeout(connectMQTT, 5000);
            }
        });
    }

    window.addEventListener('load', connectMQTT);
</script>

<?php include('includes/footer.php'); ?>