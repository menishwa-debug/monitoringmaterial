<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_gudang_ptxyz";

$conn = mysqli_query($host, $user,$pass, $db); // atau mysqli_connect$conn = mysqli_connect($host,$user, $pass,$db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>