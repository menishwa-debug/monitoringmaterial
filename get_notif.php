<?php
session_start();
header('Content-Type: application/json');
include 'database.php';

$notifs = [];
$unreadCount = 0;

try {
    $stmt = $pdo->query("SELECT id, pesan, kategori, is_read, created_at FROM tb_notifikasi ORDER BY id DESC LIMIT 5");
    $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtUnread = $pdo->query("SELECT COUNT(*) FROM tb_notifikasi WHERE is_read = 0");
    $unreadCount = (int)$stmtUnread->fetchColumn();
} catch (Exception $e) {
    // Abaikan jika tabel belum ada
}

$isFirstLoginView = false;
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    if (!isset($_SESSION['notif_popover_shown'])) {
        $_SESSION['notif_popover_shown'] = true;
        $isFirstLoginView = true;
    }
}

echo json_encode([
    'show_auto' => $isFirstLoginView,
    'unread' => $unreadCount,
    'data' => $notifs
]);
exit;
?>