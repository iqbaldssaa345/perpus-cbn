<?php
$conn = mysqli_connect(
"localhost",
"root",
"12345678",
"db_perpustakaan_cibinong");

if(!$conn){
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
