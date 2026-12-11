<?php
// Pastikan fungsi ini menerima parameter dengan benar agar masuk ke tb_notifikasi
function catat_log_dan_notif($pdo, $username, $aksi, $pesan) {
    try {
        $stmt = $pdo->prepare("INSERT INTO tb_notifikasi (pesan, kategori) VALUES (?, ?)");
        $stmt->execute([$pesan, strtolower($aksi)]);
    } catch (Exception $e) {
        // Abaikan error jika tabel belum siap
    }
}
?>