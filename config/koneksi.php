<?php
$server   = "sql304.infinityfree.com";
$username = "if0_42120020";
$password = "";
$nama_db  = "if0_42120020_smartdoor";

$koneksi = mysqli_connect($server,$username,$password,$nama_db);

if(!$koneksi){
	die("Koneksi Gagal") . mysqli_error();
}
?>