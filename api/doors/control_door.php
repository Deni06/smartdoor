<?php
$startTime = microtime(true);

header('Content-Type: application/json');
session_start();
require_once('../../config/koneksi.php');

// Panggil library MQTT
require_once('../../libs/phpMQTT.php');

$response = ['success' => false, 'message' => 'Terjadi kesalahan.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_door = isset($_POST['id_door']) ? (int)$_POST['id_door'] : null;
    $action  = isset($_POST['action']) ? (int)$_POST['action'] : null; // Nilainya 1 atau 0
    $user_id = $_SESSION['user_id'] ?? 0;

    // Pastikan action tidak null (karena 0 bisa dianggap false/kosong jika pakai empty())
    if ($id_door && $action !== null && $user_id > 0) {
        
        // Terjemahkan angka ke teks untuk kemudahan Log Database
        $action_text = ($action === 1) ? 'BUKA' : 'KUNCI';

        // 1. SIAPKAN DATA PAYLOAD (JSON)
        // action di sini akan dikirim sebagai angka 1 atau 0 ke ESP32
        $payloadData = json_encode([
            'id_door'   => $id_door,
            'action'    => ($action === 1) ? 'buka pintu' : 'kunci pintu', 
            'user_id'   => $user_id,
            'timestamp' => time() 
        ]);

        // ==========================================
        // 2. PROSES ENKRIPSI AES-256-GCM
        // ==========================================
        // Kunci HARUS 32 Karakter
        $encryption_key = "4fE9xR2wL7pM1nQ8vB5zY3tS6hG0kC4j"; 
        $iv = openssl_random_pseudo_bytes(12);
        $tag = ""; 

        $ciphertext = openssl_encrypt(
            $payloadData,
            "aes-256-gcm",
            $encryption_key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        $mqttMessage = json_encode([
            'iv'         => base64_encode($iv),
            'ciphertext' => base64_encode($ciphertext),
            'tag'        => base64_encode($tag)
        ]);

        // ==========================================
        // 3. KIRIM KE MQTT BROKER
        // ==========================================
        $server     = getenv('MQTT_HOST') ?: 'mosquitto-service.default.svc.cluster.local';
        $port       = (int)(getenv('MQTT_PORT') ?: 1883);
        $username   = getenv('MQTT_USERNAME') ?: 'admin_pintu';
        $password   = getenv('MQTT_PASSWORD') ?: '12345678';
        $client_id  = 'backend_ta_' . uniqid();

        $mqtt = new Bluerhinos\phpMQTT($server, $port, $client_id);

        // Coba koneksi ke MQTT dan Publish
        if ($mqtt->connect(true, NULL, $username, $password)) {
            $topic = "smartdoor/control/" . $id_door;
            $mqtt->publish($topic, $mqttMessage, 0); 
            $mqtt->close();

            // ==========================================
            // 4. CATAT KE TABEL DOOR LOGS (AUDIT TRAIL)
            // ==========================================
            $sql_log = "INSERT INTO door_logs (id_door, id_user, action, created_at) VALUES 
            (?, ?, ?, NOW())";
            $stmt_log = mysqli_prepare($koneksi, $sql_log);
            
            if ($stmt_log) {
                // Kolom 'action' di tabel door_logs bertipe INT, jadi simpan
                // angka 1/0 (bukan teks "BUKA"/"KUNCI" -- itu cuma utk pesan respons)
                mysqli_stmt_bind_param($stmt_log, "iii", $id_door, $user_id, $action);
                mysqli_stmt_execute($stmt_log);
                mysqli_stmt_close($stmt_log);
            }

            $response['success'] = true;
            $response['message'] = "Perintah $action_text berhasil dikirim.";
        } else {
            $response['message'] = 'Gagal terhubung ke MQTT Broker. Perintah dibatalkan.';
        }
    } else {
        $response['message'] = 'Parameter tidak lengkap atau Anda belum login.';
    }
} else {
    $response['message'] = 'Metode request tidak diizinkan.';
}

$endTime = microtime(true);
$latencyMs = ($endTime - $startTime) * 1000;

$response['performance'] = [
    'latency_php_ms' => round($latencyMs, 2),
    'timestamp_sent' => date('Y-m-d H:i:s.u')
];

echo json_encode($response);
?>