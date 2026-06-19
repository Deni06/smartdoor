<?php
header('Content-Type: application/json');
require_once('../../config/koneksi.php');

$response = [
    'success' => false,
    'data' => null,
    'message' => 'Data tidak ditemukan.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;

    if ($id) {        
        $sql = "SELECT id_door, door_name, location, status FROM door WHERE id_door = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $doorData = $result->fetch_assoc();

            if ($doorData) {
                $response['success'] = true;
                $response['data'] = $doorData;
                $response['message'] = 'Data ditemukan.';
            } else {
                $response['message'] = 'ID pintu tidak terdaftar.';
            }
            $stmt->close();
        }
    } else {
        $response['message'] = 'ID tidak valid.';
    }
} else {
    $response['message'] = 'Metode request harus POST.';
}

echo json_encode($response);