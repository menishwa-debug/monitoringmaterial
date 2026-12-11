<?php
session_start();
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'database.php';

// SAMAKAN nama session ini dengan yang ada di login.php
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$user_gudang = $_SESSION['gudang'] ?? '';

// Admin lihat semua notifikasi, staff hanya gudangnya sendiri
try {
    if ($isAdmin) {
        $pdo->query("UPDATE tb_notifikasi SET is_read = 1 WHERE is_read = 0");
        $stmt = $pdo->query("SELECT * FROM tb_notifikasi ORDER BY id DESC LIMIT 50");
    } else {
        $update = $pdo->prepare("UPDATE tb_notifikasi SET is_read = 1 WHERE is_read = 0 AND lokasi = ?");
        $update->execute([$user_gudang]);

        $stmt = $pdo->prepare("SELECT * FROM tb_notifikasi WHERE lokasi = ? ORDER BY id DESC LIMIT 50");
        $stmt->execute([$user_gudang]);
    }
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $notifications = [];
}

// Cek apakah baru saja login untuk menampilkan pop-up selamat datang / notif baru
$showLoginPopup = false;
if (!isset($_SESSION['welcomed_notification'])) {
    $_SESSION['welcomed_notification'] = true;
    $showLoginPopup = true;
}

// Memanggil header asli dari proyekmu
include 'layout/header.html';
?>

<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
            <i class="fa-solid fa-bell text-[#2991cc] mr-2"></i> Pusat Notifikasi
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">Riwayat aktivitas penambahan, pembaruan, dan informasi sistem inventaris material.</p>
    </div>
    
    <a href="notifikasi.php?clear=true" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-4 py-2 rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
        <i class="fa-solid fa-check-double text-[#2991cc]"></i> Tandai Semua Dibaca
    </a>
</div>

<!-- Kotak Utama Daftar Notifikasi -->
<div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6 mb-8">
    <div class="flex justify-between items-center mb-6 pb-4 border-b border-slate-100">
        <h2 class="text-sm font-extrabold text-slate-800 uppercase">
            Daftar Aktivitas Terbaru
        </h2>
        <span class="text-xs bg-sky-50 text-[#2991cc] font-bold px-3 py-1 rounded-full border border-sky-100">
            Total: <?php echo count($notifications); ?> Pemberitahuan
        </span>
    </div>

    <div class="flex flex-col gap-3">
        <?php if (count($notifications) > 0): ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="bg-slate-50 hover:bg-sky-50/50 border border-slate-200 rounded-xl p-4 flex items-start gap-4 transition shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-sky-100 text-[#2991cc] flex items-center justify-center flex-shrink-0 font-bold">
                        <i class="fa-solid fa-circle-exclamation text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-slate-800 font-medium leading-relaxed">
                            <?php echo htmlspecialchars($notif['pesan']); ?>
                        </p>
                        <span class="text-[10px] text-slate-400 mt-1 block">
                            <i class="fa-regular fa-clock mr-1"></i> <?php echo date('d M Y, H:i', strtotime($notif['created_at'])); ?> WIB
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="bg-slate-50 rounded-2xl p-12 text-center border border-slate-200">
                <i class="fa-solid fa-bell-slash text-4xl text-slate-300 mb-3"></i>
                <p class="text-slate-500 text-sm font-medium">Belum ada notifikasi atau aktivitas baru saat ini.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- POP-UP MODAL KETIKA BARU HABIS LOGIN -->
<?php if ($showLoginPopup && count($notifications) > 0): ?>
<div id="loginPopup" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 animate-fade-in">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden transform transition-all">
        <div class="bg-[#2991cc] px-6 py-4 flex justify-between items-center text-white">
            <h3 class="font-extrabold text-sm uppercase flex items-center gap-2">
                <i class="fa-solid fa-bell-ring"></i> Notifikasi Sistem Terbaru
            </h3>
            <button onclick="closePopup()" class="text-white/80 hover:text-white font-bold text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-6 max-h-80 overflow-y-auto flex flex-col gap-3">
            <p class="text-xs text-slate-500 mb-1">Selamat datang kembali! Berikut aktivitas material terbaru yang perlu Anda ketahui:</p>
            <?php 
            $recentNotifs = array_slice($notifications, 0, 3); // Ambil 3 teratas untuk pop-up
            foreach ($recentNotifs as $rn): 
            ?>
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs text-slate-700">
                    <p class="font-medium"><?php echo htmlspecialchars($rn['pesan']); ?></p>
                    <span class="text-[10px] text-slate-400 mt-1 block"><?php echo date('d M Y, H:i', strtotime($rn['created_at'])); ?> WIB</span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="bg-slate-50 px-6 py-3 border-t border-slate-100 flex justify-end gap-2">
            <button onclick="closePopup()" class="bg-[#2991cc] hover:bg-[#237aa8] text-white font-bold px-4 py-2 rounded-xl text-xs transition shadow-sm">
                Mengerti & Tutup
            </button>
        </div>
    </div>
</div>

<script>
function closePopup() {
    const modal = document.getElementById('loginPopup');
    if (modal) {
        modal.style.display = 'none';
    }
}
</script>
<?php endif; ?>

<?php 
include 'layout/footer.html'; 
?>