<?php
session_start();

header('Content-Type: application/json');
require_once('../../config/koneksi.php');

$response = [
    'success' => false,
    'message' => 'Terjadi kesalahan saat memperbarui data.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = $_POST['id'] ?? '';
    $door_name  = $_POST['door_name'] ?? '';    
    $location   = $_POST['location'] ?? '';

    if (empty($id) || empty($door_name) || empty($location)) {
        $response['message'] = 'Semua field wajib diisi.';
    } else {
        $sql = "UPDATE door SET door_name = ?, location = ?, updated_at = NOW(), 
        updated_by = ? WHERE id_door = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        
        if ($stmt) {
            $stmt->bind_param("ssii", $door_name, $location, $_SESSION['user_id'], $id);
            
            if ($stmt->execute()) {                                
                $response['success'] = true;
                $response['message'] = 'Data pintu berhasil diperbarui.';
            } else {
                $response['message'] = 'Gagal update database: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
} else {
    $response['message'] = 'Metode request tidak diizinkan.';
}

echo json_encode($response);