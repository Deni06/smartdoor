<?php
// Konfigurasi Database untuk Docker Environment
// Gunakan variabel environment untuk fleksibilitas deployment

$server   = getenv('MYSQL_HOST') ?: 'localhost';
$username = getenv('MYSQL_USER') ?: 'root';
$password = getenv('MYSQL_PASSWORD') ?: '';
$nama_db  = getenv('MYSQL_DATABASE') ?: 'smartdoor_db';

$koneksi = mysqli_connect($server, $username, $password, $nama_db);

if(!$koneksi){
	die("Koneksi Database Gagal: " . mysqli_connect_error());
}

// Set charset untuk menghindari masalah encoding
mysqli_set_charset($koneksi, "utf8mb4");

?>
