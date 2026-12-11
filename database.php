<?php
/**
 * Konfigurasi Koneksi Database MySQL
 * Sistem Informasi Monitoring & Manajemen Material PT XYZ
 */

$host = 'localhost';$dbname = 'materialmonitoring'; // Disesuaikan dengan database phpMyAdmin kamu
$username = 'root';$password = ''; // Kosongkan jika menggunakan XAMPP default

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username,$password);
    
    // Set mode error PDO ke Exception agar mudah mendeteksi kendala query
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode ke associative array agar praktis dipanggil
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Tampilkan pesan error yang jelas jika koneksi gagal
    die("<div style='font-family: Arial; padding: 20px; background: #fee2e2; color: #991b1b; border-radius: 8px; margin: 20px;'>
            <strong>Koneksi Database Gagal:</strong> " . htmlspecialchars($e->getMessage()) . "<br>
            <small>Pastikan XAMPP (MySQL) sudah aktif dan nama database 'materialmonitoring' sudah ada di phpMyAdmin.</small>
         </div>");
}
?>