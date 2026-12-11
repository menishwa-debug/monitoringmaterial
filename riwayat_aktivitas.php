<?php
session_start();
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'database.php';

try {
    $stmt = $pdo->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 50");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $logs = [];
}

include 'layout/header.html';
?>

<div class="mb-6">
    <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
        <i class="fa-solid fa-clock-rotate-left text-[#2991cc] mr-2"></i> Riwayat Aktivitas Sistem
    </h1>
    <p class="text-xs text-slate-500 mt-0.5">Catatan transparan mengenai siapa saja yang menambah, mengubah, atau menghapus data material.</p>
</div>

<div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6 mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse border border-slate-200">
            <thead>
                <tr class="bg-[#2991cc] text-white text-xs uppercase tracking-wider border-b border-slate-200">
                    <th class="p-3 border-r border-slate-200 w-12 text-center">No</th>
                    <th class="p-3 border-r border-slate-200">Waktu</th>
                    <th class="p-3 border-r border-slate-200">Pengguna</th>
                    <th class="p-3 border-r border-slate-200">Aksi</th>
                    <th class="p-3">Keterangan Aktivitas</th>
                </tr>
            </thead>
            <tbody class="text-xs text-slate-600">
                <?php if (count($logs) > 0): ?>
                    <?php $no = 1; foreach ($logs as $log): ?>
                    <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                        <td class="p-3 border-r border-slate-200 text-center font-semibold text-slate-700"><?php echo $no++; ?></td>
                        <td class="p-3 border-r border-slate-200 font-mono text-slate-500"><?php echo $log['created_at']; ?></td>
                        <td class="p-3 border-r border-slate-200 font-bold text-slate-800"><?php echo htmlspecialchars($log['username']); ?></td>
                        <td class="p-3 border-r border-slate-200">
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-sky-50 text-[#2991cc]">
                                <?php echo htmlspecialchars($log['aksi']); ?>
                            </span>
                        </td>
                        <td class="p-3 text-slate-700"><?php echo htmlspecialchars($log['deskripsi']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-400">Belum ada aktivitas tercatat.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'layout/footer.html'; ?>