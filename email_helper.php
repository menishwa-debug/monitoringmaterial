<?php
// Anda bisa menggunakan fungsi mail() bawaan PHP atau konfigurasi SMTP
function kirim_notifikasi_email($penerima, $subjek, $pesan) {
    $headers = "From: system@ptxyz.co.id\r\n";
    $headers .= "Reply-To: support@ptxyz.co.id\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    // Mengirim email (Pastikan server lokal XAMPP / hosting Anda mendukung fungsi mail)
    @mail($penerima, $subjek, $pesan, $headers);
}
?>