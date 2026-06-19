<?php
session_start();

header('Content-Type: application/json');
require_once('../../config/koneksi.php');

$response = [
    'success' => false,
    'message' => 'Terjadi kesalahan yang tidak diketahui.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {    
    $door_name = $_POST['door_name'] ?? '';    
    $location  = $_POST['location'] ?? '';

    if (empty($door_name) || empty($location)) {
        $response['message'] = 'Semua field wajib diisi.';
    } else {        
        $sql = "INSERT INTO door (door_name, location, status, created_at, created_by) 
        VALUES (?, ?, '1', NOW(), ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        
        if ($stmt) {            
            $stmt->bind_param("sss", $door_name, $location, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Pintu berhasil ditambahkan ke sistem.';
            } else {
                $response['message'] = 'Gagal menyimpan ke database: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $response['message'] = 'Gagal menyiapkan query: ' . $koneksi->error;
        }
    }
} else {
    $response['message'] = 'Metode request tidak diizinkan.';
}

echo json_encode($response);