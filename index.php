<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';

// Ambil data sesi pengguna yang sedang login
$role = get_user_role();
$isAdmin = is_admin();
$user_gudang = get_user_gudang();
$lokasi_user = $isAdmin ? ($_SESSION['lokasi_gudang'] ?? 'Bandung (Kantor Induk)') : ('Gudang ' . $user_gudang);
$nama_user = $_SESSION['nama'] ?? 'Pengguna';

// Tautan: staff diarahkan ke halaman gudangnya sendiri, admin tetap ke master data
$linkMaterial = $isAdmin ? 'master_data.php' : 'gudang.php?lokasi=' . urlencode($user_gudang);
$linkLow = $isAdmin ? 'master_data.php?filter=low' : 'gudang.php?lokasi=' . urlencode($user_gudang) . '&filter=low';

// Inisialisasi variabel awal
$totalMaterials = 0;
$totalGudang = 0;
$stokSedikit = 0;
$labelsGudang = [];
$valuesGudang = [];
$labelsMov = [];
$valuesMov = [];
$gudangKritis = []; // khusus admin: peringkat gudang dengan stok kritis

try {
    if (!$isAdmin) {
        // ===== STAFF: semua data dibatasi ke gudang miliknya =====
        list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($user_gudang);

        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM tb_material WHERE ($gudangWhereSql)");
        $stmtTotal->execute($gudangWhereParams);
        $totalMaterials = (int) $stmtTotal->fetchColumn();
        $totalGudang = 1;

        $stmtLow = $pdo->prepare("SELECT COUNT(*) FROM tb_material WHERE ($gudangWhereSql) AND saldo_akhir < 5");
        $stmtLow->execute($gudangWhereParams);
        $stokSedikit = (int) $stmtLow->fetchColumn();

        $stmtChartMov = $pdo->prepare("SELECT pergerakan, COUNT(*) as jumlah FROM tb_material WHERE ($gudangWhereSql) GROUP BY pergerakan");
        $stmtChartMov->execute($gudangWhereParams);
        $dataMov = $stmtChartMov->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // ===== ADMIN: seluruh gudang =====
        $totalMaterials = (int) $pdo->query("SELECT COUNT(*) FROM tb_material")->fetchColumn();
        $totalGudang = (int) $pdo->query("SELECT COUNT(DISTINCT gudang) FROM tb_material")->fetchColumn();
        $stokSedikit = (int) $pdo->query("SELECT COUNT(*) FROM tb_material WHERE saldo_akhir < 5")->fetchColumn();

        $dataGudang = $pdo->query("SELECT gudang, COUNT(*) as jumlah FROM tb_material GROUP BY gudang")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($dataGudang as $row) {
            $labelsGudang[] = $row['gudang'] ?: 'Lainnya';
            $valuesGudang[] = (int)$row['jumlah'];
        }

        $gudangKritis = $pdo->query(
            "SELECT gudang, COUNT(*) AS total, SUM(CASE WHEN saldo_akhir < 5 THEN 1 ELSE 0 END) AS kritis
             FROM tb_material GROUP BY gudang ORDER BY kritis DESC, total DESC LIMIT 5"
        )->fetchAll(PDO::FETCH_ASSOC);

        $dataMov = $pdo->query("SELECT pergerakan, COUNT(*) as jumlah FROM tb_material GROUP BY pergerakan")->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($dataMov as $row) {
        $labelsMov[] = $row['pergerakan'] ?: 'Normal';
        $valuesMov[] = (int)$row['jumlah'];
    }
} catch (Exception $e) {
    // Error handling
}

$stokAman = max(0, $totalMaterials - $stokSedikit);

// Ambil notifikasi terbaru untuk pop-up & panel aktivitas
$popupNotifs = [];
try {
    $stmtPop = $pdo->query("SELECT * FROM tb_notifikasi ORDER BY id DESC LIMIT 3");
    $popupNotifs = $stmtPop->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $popupNotifs = [];
}

$showHomePopup = true;
$lowAlert = ($stokSedikit > 0);

include 'layout/header.html';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    html, body {
        overflow-x: hidden;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        background-color: #f5f7fa;
        scroll-behavior: smooth;
        -webkit-font-smoothing: antialiased;
    }
    .pertamina-ui { font-family: 'Plus Jakarta Sans', sans-serif; }

    /* Hero: warna berbeda untuk admin dan staff */
    .hero {
        background-image:
            radial-gradient(60% 90% at 0% 0%, var(--glow) 0%, transparent 70%),
            radial-gradient(40% 70% at 100% 100%, rgba(250, 204, 21, 0.20) 0%, transparent 70%),
            linear-gradient(to right, rgba(255,255,255,0.05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255,255,255,0.05) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 36px 36px, 36px 36px;
    }
    .hero-admin { background-color: #0b3a5e; --glow: rgba(56, 189, 248, 0.40); }
    .hero-staff { background-color: #0a6f8a; --glow: rgba(110, 231, 183, 0.35); }

    @keyframes rise {
        from { opacity: 0; transform: translateY(12px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .rise { animation: rise 0.55s cubic-bezier(0.22, 1, 0.36, 1) both; }
    .rise-2 { animation-delay: 0.08s; }
    .rise-3 { animation-delay: 0.16s; }

    .lift { transition: transform .22s cubic-bezier(0.22,1,0.36,1), box-shadow .22s ease, border-color .22s ease; }
    .lift:hover { transform: translateY(-3px); border-color: #7cc0ec; box-shadow: 0 14px 28px -14px rgba(0,119,200,.28); }
    .lift .go { transition: transform .22s ease, background-color .22s ease, color .22s ease; }
    .lift:hover .go { transform: translateX(3px); background-color: #0077c8; color: #fff; }

    @keyframes pulseRing {
        0%   { box-shadow: 0 0 0 0 rgba(239, 68, 68, .45); }
        100% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
    }
    .pulse-ring { animation: pulseRing 1.8s ease-out infinite; }

    .seg-btn[aria-pressed="true"] { background: #fff; color: #0077c8; box-shadow: 0 1px 2px rgba(15,23,42,.08); }
    .legend-item[data-off="true"] { opacity: .4; text-decoration: line-through; }

    kbd {
        font-family: inherit; font-size: 10px; font-weight: 600;
        padding: 1px 6px; border-radius: 6px; border: 1px solid rgba(255,255,255,.35); color: rgba(255,255,255,.85);
    }

    @media (prefers-reduced-motion: reduce) {
        .rise, .pulse-ring { animation: none; }
        .lift, .lift .go { transition: none; }
    }
</style>

<!-- 1. HERO -->
<section class="hero <?php echo $isAdmin ? 'hero-admin' : 'hero-staff'; ?> rise relative rounded-2xl overflow-hidden mb-6 text-white shadow-sm">
    <div class="p-6 md:p-8">
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-5">
            <div class="min-w-0">
                <p class="text-xs text-white/70 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <i class="fa-solid <?php echo $isAdmin ? 'fa-globe' : 'fa-location-dot'; ?> text-[#fde047]"></i>
                    <span><?php echo $isAdmin ? 'Semua gudang' : htmlspecialchars($lokasi_user); ?></span>
                    <span class="text-white/40">/</span>
                    <span id="clock">-</span>
                </p>
                <h2 class="mt-2 text-2xl md:text-[32px] font-extrabold tracking-tight leading-tight">
                    <span id="greet">Selamat datang</span>, <?php echo htmlspecialchars($nama_user); ?>
                </h2>
                <p class="mt-2 text-sm text-white/80 max-w-xl leading-relaxed">
                    <span class="inline-block bg-[#fef08a] text-slate-900 px-2 py-0.5 rounded-md font-bold text-[11px] align-middle"><?php echo $isAdmin ? 'Admin' : 'Staff Gudang'; ?></span>
                    <?php if ($isAdmin): ?>
                        Anda memantau seluruh gudang dan dapat membandingkan kondisi stok antar lokasi.
                    <?php else: ?>
                        Anda mengelola material di <strong class="font-semibold text-white"><?php echo htmlspecialchars($lokasi_user); ?></strong>.
                    <?php endif; ?>
                </p>
            </div>

        <form action="<?php echo $isAdmin ? 'master_data.php' : 'gudang.php'; ?>" method="GET" class="mt-6 w-full max-w-2xl sm:min-w-[26rem]">
            <?php if (!$isAdmin): ?><input type="hidden" name="lokasi" value="<?php echo htmlspecialchars($user_gudang); ?>"><?php endif; ?>
            <label for="searchInput" class="sr-only">Cari material</label>
            <div class="flex items-center gap-2 bg-white rounded-xl p-1.5 shadow-lg shadow-black/10 focus-within:ring-4 focus-within:ring-white/30 transition">
                <i class="fa-solid fa-magnifying-glass text-slate-400 text-sm pl-3"></i>
                <input id="searchInput" type="text" name="search" autocomplete="off"
                       placeholder="Cari nomor atau deskripsi material..."
                       class="flex-1 min-w-0 h-10 bg-transparent text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none">
                <button type="submit" class="h-10 px-5 rounded-lg bg-[#0077c8] hover:bg-[#005fa3] text-white text-sm font-semibold transition cursor-pointer">Cari</button>
            </div>
            <p class="mt-2 text-xs text-white/70 hidden sm:block">Tekan <kbd>/</kbd> untuk langsung mencari dari mana saja.</p>
        </form>
    </div>
</section>

<?php if (!$isAdmin && $lowAlert): ?>
<!-- Peringatan khusus staff -->
<a href="<?php echo $linkLow; ?>" class="rise rise-2 lift flex items-center gap-3 mb-6 bg-red-50 border border-red-200 rounded-2xl px-5 py-4">
    <span class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0 pulse-ring"><i class="fa-solid fa-triangle-exclamation"></i></span>
    <span class="flex-1 min-w-0">
        <span class="block text-sm font-bold text-red-700"><?php echo $stokSedikit; ?> material di gudang Anda hampir habis</span>
        <span class="block text-xs text-red-700/80">Saldo di bawah 5 unit. Klik untuk melihat daftar dan ajukan restock.</span>
    </span>
    <i class="go fa-solid fa-arrow-right text-xs w-8 h-8 rounded-full border border-red-200 text-red-500 flex items-center justify-center shrink-0"></i>
</a>
<?php endif; ?>

<!-- 2. STATISTIK -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 rise rise-2" aria-label="Ringkasan">
    <a href="<?php echo $linkMaterial; ?>" class="lift bg-white border border-slate-200 rounded-2xl p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-[#e6f2fa] text-[#0077c8] flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-warehouse"></i>
        </div>
        <div class="min-w-0 flex-1">
            <?php if ($isAdmin): ?>
                <p class="text-xs font-medium text-slate-500">Lokasi gudang</p>
                <p class="text-3xl font-extrabold text-slate-900 tracking-tight count-up" data-target="<?php echo $totalGudang; ?>"><?php echo $totalGudang; ?></p>
                <p class="text-xs text-slate-500">Wilayah operasional aktif</p>
            <?php else: ?>
                <p class="text-xs font-medium text-slate-500">Gudang saya</p>
                <p class="text-lg font-extrabold text-slate-900 tracking-tight leading-snug mt-1 truncate" title="<?php echo htmlspecialchars($lokasi_user); ?>"><?php echo htmlspecialchars($lokasi_user); ?></p>
                <p class="text-xs text-slate-500 mt-1">Gudang penugasan Anda</p>
            <?php endif; ?>
        </div>
    </a>

    <a href="<?php echo $linkMaterial; ?>" class="lift bg-white border border-slate-200 rounded-2xl p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-[#fef9c3] text-amber-700 flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-boxes-stacked"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium text-slate-500">Material tersedia</p>
            <p class="text-3xl font-extrabold text-slate-900 tracking-tight count-up" data-target="<?php echo $totalMaterials; ?>"><?php echo number_format($totalMaterials); ?></p>
            <p class="text-xs text-slate-500"><?php echo $isAdmin ? 'Total master inventaris' : 'Item di gudang Anda'; ?></p>
        </div>
    </a>

    <a href="<?php echo $linkLow; ?>" class="lift border rounded-2xl p-5 flex items-center gap-4 <?php echo $lowAlert ? 'bg-red-50/60 border-red-200' : 'bg-white border-slate-200'; ?>">
        <div class="w-12 h-12 rounded-xl flex items-center justify-center text-lg shrink-0 <?php echo $lowAlert ? 'bg-red-100 text-red-600 pulse-ring' : 'bg-emerald-100 text-emerald-600'; ?>">
            <i class="fa-solid <?php echo $lowAlert ? 'fa-triangle-exclamation' : 'fa-circle-check'; ?>"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium <?php echo $lowAlert ? 'text-red-700' : 'text-slate-500'; ?>">Stok sedikit</p>
            <p class="text-3xl font-extrabold tracking-tight count-up <?php echo $lowAlert ? 'text-red-600' : 'text-slate-900'; ?>" data-target="<?php echo $stokSedikit; ?>"><?php echo $stokSedikit; ?></p>
            <p class="text-xs <?php echo $lowAlert ? 'text-red-700/80' : 'text-slate-500'; ?>"><?php echo $lowAlert ? 'Perlu restock, klik untuk lihat' : 'Semua stok aman'; ?></p>
        </div>
    </a>
</section>

<!-- 3. AKSES CEPAT -->
<section class="mb-6 rise rise-3" aria-label="Akses cepat">
    <h3 class="text-sm font-bold text-slate-800 mb-3">Akses cepat</h3>
    <div class="grid grid-cols-2 <?php echo $isAdmin ? 'lg:grid-cols-4' : 'lg:grid-cols-3'; ?> gap-3">
        <a href="<?php echo $linkMaterial; ?>" class="lift bg-white border border-slate-200 rounded-2xl p-4 flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-[#e6f2fa] text-[#0077c8] flex items-center justify-center shrink-0"><i class="fa-solid fa-database"></i></span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-slate-800 truncate"><?php echo $isAdmin ? 'Master data' : 'Material gudang saya'; ?></span>
                <span class="block text-xs text-slate-500 truncate">Daftar material</span>
            </span>
        </a>
        <a href="<?php echo $linkLow; ?>" class="lift bg-white border border-slate-200 rounded-2xl p-4 flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-battery-quarter"></i></span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-slate-800 truncate">Stok kritis</span>
                <span class="block text-xs text-slate-500 truncate">Saldo di bawah 5</span>
            </span>
        </a>
        <?php if ($isAdmin): ?>
        <a href="<?php echo $linkMaterial; ?>" class="lift bg-white border border-slate-200 rounded-2xl p-4 flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-[#fef9c3] text-amber-700 flex items-center justify-center shrink-0"><i class="fa-solid fa-truck-fast"></i></span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-slate-800 truncate">Pergerakan</span>
                <span class="block text-xs text-slate-500 truncate">Fast, slow, dead</span>
            </span>
        </a>
        <?php endif; ?>
        <a href="notifikasi.php" class="lift bg-white border border-slate-200 rounded-2xl p-4 flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0"><i class="fa-regular fa-bell"></i></span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-slate-800 truncate">Log dan notifikasi</span>
                <span class="block text-xs text-slate-500 truncate">Riwayat pembaruan</span>
            </span>
        </a>
    </div>
</section>

<!-- 4. GRAFIK -->
<section class="grid grid-cols-1 lg:grid-cols-5 gap-4 mb-6 rise rise-3" aria-label="Grafik">
    <?php if ($isAdmin): ?>
    <!-- Admin: perbandingan antar gudang -->
    <div class="lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Distribusi material per gudang</h3>
                <p class="text-xs text-slate-500 mt-0.5">Jumlah item material di tiap gudang</p>
            </div>
            <div class="flex gap-1 p-1 bg-slate-100 rounded-lg" role="group" aria-label="Orientasi grafik">
                <button type="button" class="seg-btn px-3 py-1.5 rounded-md text-xs font-semibold text-slate-500 transition cursor-pointer" data-orient="v" aria-pressed="true">Vertikal</button>
                <button type="button" class="seg-btn px-3 py-1.5 rounded-md text-xs font-semibold text-slate-500 transition cursor-pointer" data-orient="h" aria-pressed="false">Horizontal</button>
            </div>
        </div>
        <div class="relative h-72">
            <canvas id="chartGudang"></canvas>
            <p id="emptyGudang" class="hidden absolute inset-0 items-center justify-center text-sm text-slate-400">Belum ada data material.</p>
        </div>
    </div>
    <?php else: ?>
    <!-- Staff: kondisi stok gudang sendiri -->
    <div class="lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-5">
        <div class="mb-4">
            <h3 class="text-sm font-bold text-slate-800">Kondisi stok gudang saya</h3>
            <p class="text-xs text-slate-500 mt-0.5">Perbandingan material aman dan menipis</p>
        </div>
        <?php $pctAman = $totalMaterials > 0 ? round($stokAman / $totalMaterials * 100) : 0; ?>
        <div class="grid sm:grid-cols-2 gap-6 items-center">
            <div class="relative h-52">
                <canvas id="chartStatus"></canvas>
                <p id="emptyStatus" class="hidden absolute inset-0 items-center justify-center text-sm text-slate-400">Belum ada data material.</p>
            </div>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between text-xs font-semibold text-slate-600 mb-1.5"><span>Aman</span><span><?php echo $stokAman; ?> item (<?php echo $pctAman; ?>%)</span></div>
                    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-emerald-500" style="width: <?php echo $pctAman; ?>%"></div></div>
                </div>
                <div>
                    <div class="flex justify-between text-xs font-semibold text-slate-600 mb-1.5"><span>Menipis</span><span><?php echo $stokSedikit; ?> item (<?php echo $totalMaterials > 0 ? 100 - $pctAman : 0; ?>%)</span></div>
                    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-red-500" style="width: <?php echo $totalMaterials > 0 ? 100 - $pctAman : 0; ?>%"></div></div>
                </div>
                <a href="<?php echo $linkLow; ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0077c8] hover:underline">Lihat material menipis <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-5">
        <div class="mb-4">
            <h3 class="text-sm font-bold text-slate-800">Rasio pergerakan material</h3>
            <p class="text-xs text-slate-500 mt-0.5"><?php echo $isAdmin ? 'Seluruh gudang. ' : 'Gudang Anda. '; ?>Klik legenda untuk menyembunyikan kategori</p>
        </div>
        <div class="relative h-52">
            <canvas id="chartMov"></canvas>
            <p id="emptyMov" class="hidden absolute inset-0 items-center justify-center text-sm text-slate-400">Belum ada data pergerakan.</p>
        </div>
        <div id="movLegend" class="mt-4 flex flex-wrap gap-2"></div>
    </div>
</section>

<?php if ($isAdmin && count($gudangKritis) > 0): ?>
<!-- Admin: gudang yang perlu perhatian -->
<section class="bg-white border border-slate-200 rounded-2xl p-5 mb-6 rise rise-3" aria-label="Gudang perlu perhatian">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm font-bold text-slate-800">Gudang yang perlu perhatian</h3>
            <p class="text-xs text-slate-500 mt-0.5">Diurutkan dari stok kritis terbanyak</p>
        </div>
        <a href="<?php echo $linkLow; ?>" class="text-xs font-semibold text-[#0077c8] hover:underline">Lihat semua stok kritis</a>
    </div>
    <ul class="space-y-4">
        <?php foreach ($gudangKritis as $g):
            $tot = (int)$g['total']; $kri = (int)$g['kritis'];
            $pct = $tot > 0 ? round($kri / $tot * 100) : 0; ?>
            <li>
                <div class="flex items-center justify-between text-sm mb-1.5">
                    <span class="font-semibold text-slate-800 truncate pr-3"><?php echo htmlspecialchars($g['gudang'] ?: 'Lainnya'); ?></span>
                    <span class="text-xs text-slate-500 shrink-0"><strong class="<?php echo $kri > 0 ? 'text-red-600' : 'text-emerald-600'; ?>"><?php echo $kri; ?></strong> dari <?php echo $tot; ?> item kritis</span>
                </div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full <?php echo $pct >= 30 ? 'bg-red-500' : ($pct > 0 ? 'bg-amber-400' : 'bg-emerald-500'); ?>" style="width: <?php echo max($pct, $kri > 0 ? 3 : 0); ?>%"></div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<!-- 5. AKTIVITAS TERBARU -->
<section class="bg-white border border-slate-200 rounded-2xl p-5 mb-8 rise rise-3" aria-label="Aktivitas terbaru">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-bold text-slate-800">Aktivitas terbaru</h3>
        <a href="notifikasi.php" class="text-xs font-semibold text-[#0077c8] hover:underline">Lihat semua</a>
    </div>
    <?php if (count($popupNotifs) > 0): ?>
        <ul class="divide-y divide-slate-100">
            <?php foreach ($popupNotifs as $pn): ?>
                <li class="py-3 flex items-start gap-3">
                    <span class="mt-0.5 w-8 h-8 rounded-lg bg-[#e6f2fa] text-[#0077c8] flex items-center justify-center shrink-0 text-xs"><i class="fa-solid fa-bell"></i></span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($pn['pesan']); ?></p>
                        <p class="text-xs text-slate-400 mt-0.5"><?php echo date('d M Y, H:i', strtotime($pn['created_at'])); ?> WIB</p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="text-sm text-slate-400 py-4">Belum ada aktivitas baru.</p>
    <?php endif; ?>
</section>

</div><!-- penutup wrapper konten dari layout/header.html (sama seperti kode asli) -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const IS_ADMIN = <?php echo $isAdmin ? 'true' : 'false'; ?>;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Sapaan & jam ---------- */
    (function () {
        const greetEl = document.getElementById('greet');
        const clockEl = document.getElementById('clock');
        function tick() {
            const now = new Date();
            const hour = parseInt(new Intl.DateTimeFormat('en-GB', { hour: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' }).format(now), 10);
            let g = 'Selamat malam';
            if (hour >= 4 && hour < 11) g = 'Selamat pagi';
            else if (hour >= 11 && hour < 15) g = 'Selamat siang';
            else if (hour >= 15 && hour < 19) g = 'Selamat sore';
            greetEl.textContent = g;
            clockEl.textContent = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
                hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta'
            }).format(now).replace(/\./g, ':') + ' WIB';
        }
        tick();
        setInterval(tick, 30000);
    })();

    /* ---------- Angka statistik menghitung naik ---------- */
    document.querySelectorAll('.count-up').forEach(function (el) {
        const target = parseInt(el.getAttribute('data-target') || '0', 10);
        if (reduceMotion || target === 0) return;
        const start = performance.now(), duration = 800;
        function step(now) {
            const p = Math.min((now - start) / duration, 1);
            el.textContent = Math.round((1 - Math.pow(1 - p, 3)) * target).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(step);
        }
        el.textContent = '0';
        requestAnimationFrame(step);
    });

    /* ---------- Pintasan keyboard ---------- */
    document.addEventListener('keydown', function (e) {
        const tag = (document.activeElement && document.activeElement.tagName) || '';
        if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) {
            e.preventDefault();
            document.getElementById('searchInput').focus();
        }
        if (e.key === 'Escape') closeHomePopup();
    });

    /* ---------- Grafik ---------- */
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#64748b';

    function showEmpty(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    /* Doughnut dengan total di tengah (dipakai di beberapa grafik) */
    function makeCenterPlugin(label) {
        return {
            id: 'centerText',
            afterDraw: function (chart) {
                const meta = chart.getDatasetMeta(0);
                if (!meta.data.length) return;
                let total = 0;
                chart.data.datasets[0].data.forEach(function (v, i) { if (chart.getDataVisibility(i)) total += v; });
                const x = meta.data[0].x, y = meta.data[0].y, ctx = chart.ctx;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = '#0f172a';
                ctx.font = '800 26px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(total.toLocaleString('id-ID'), x, y - 6);
                ctx.fillStyle = '#94a3b8';
                ctx.font = '500 11px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(label, x, y + 16);
                ctx.restore();
            }
        };
    }

    function buildDonut(canvasId, labels, values, colors) {
        return new Chart(document.getElementById(canvasId), {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 3, borderColor: '#ffffff', hoverOffset: 6 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                animation: { duration: reduceMotion ? 0 : 700 },
                plugins: { legend: { display: false }, tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 8 } }
            },
            plugins: [makeCenterPlugin('material')]
        });
    }

    /* Rasio pergerakan + legenda interaktif (admin dan staff) */
    const labelsMov = <?php echo json_encode($labelsMov); ?>;
    const valuesMov = <?php echo json_encode($valuesMov); ?>;
    const movColors = ['#0077c8', '#facc15', '#94a3b8', '#38bdf8', '#fde047', '#1e3a5f'];

    if (labelsMov.length > 0) {
        const movChart = buildDonut('chartMov', labelsMov, valuesMov, movColors);
        const legendEl = document.getElementById('movLegend');
        const sum = valuesMov.reduce(function (a, b) { return a + b; }, 0) || 1;
        labelsMov.forEach(function (label, i) {
            const pct = Math.round((valuesMov[i] / sum) * 100);
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'legend-item inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-medium text-slate-700 transition cursor-pointer';
            item.innerHTML = '<span class="w-2.5 h-2.5 rounded-full" style="background:' + movColors[i % movColors.length] + '"></span>' +
                             '<span></span><span class="text-slate-400">' + pct + '%</span>';
            item.children[1].textContent = label;
            item.addEventListener('click', function () {
                movChart.toggleDataVisibility(i);
                movChart.update();
                item.dataset.off = movChart.getDataVisibility(i) ? 'false' : 'true';
            });
            legendEl.appendChild(item);
        });
    } else {
        showEmpty('emptyMov');
    }

    if (IS_ADMIN) {
        /* ADMIN: bar chart per gudang (vertikal / horizontal) */
        const labelsGudang = <?php echo json_encode($labelsGudang); ?>;
        const valuesGudang = <?php echo json_encode($valuesGudang); ?>;
        let barChart = null;

        function buildBar(horizontal) {
            if (barChart) barChart.destroy();
            barChart = new Chart(document.getElementById('chartGudang'), {
                type: 'bar',
                data: {
                    labels: labelsGudang,
                    datasets: [{ label: 'Jumlah material', data: valuesGudang, backgroundColor: '#0077c8', hoverBackgroundColor: '#fde047', borderRadius: 8, maxBarThickness: 44 }]
                },
                options: {
                    indexAxis: horizontal ? 'y' : 'x',
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: reduceMotion ? 0 : 600 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a', padding: 10, cornerRadius: 8,
                            callbacks: { label: function (c) { return ' ' + c.parsed[horizontal ? 'x' : 'y'].toLocaleString('id-ID') + ' material'; } }
                        }
                    },
                    scales: {
                        x: { beginAtZero: true, grid: { display: horizontal, color: '#f1f5f9' }, border: { display: false } },
                        y: { beginAtZero: true, grid: { display: !horizontal, color: '#f1f5f9' }, border: { display: false } }
                    }
                }
            });
        }

        if (labelsGudang.length > 0) {
            buildBar(false);
            document.querySelectorAll('.seg-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.seg-btn').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
                    btn.setAttribute('aria-pressed', 'true');
                    buildBar(btn.dataset.orient === 'h');
                });
            });
        } else {
            showEmpty('emptyGudang');
        }
    } else {
        /* STAFF: donut status stok (aman vs menipis) */
        const aman = <?php echo (int)$stokAman; ?>;
        const menipis = <?php echo (int)$stokSedikit; ?>;
        if (aman + menipis > 0) {
            buildDonut('chartStatus', ['Aman', 'Menipis'], [aman, menipis], ['#10b981', '#ef4444']);
        } else {
            showEmpty('emptyStatus');
        }
    }
</script>

<!-- POP-UP NOTIFIKASI -->
<?php if ($showHomePopup): ?>
<div id="homeLoginPopup" class="pertamina-ui fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4" role="dialog" aria-modal="true" aria-labelledby="popupTitle">
    <div class="rise bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 flex justify-between items-center border-b border-slate-100">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-[#e6f2fa] text-[#0077c8] flex items-center justify-center"><i class="fa-solid fa-bell"></i></span>
                <div>
                    <h3 id="popupTitle" class="text-sm font-bold text-slate-900">Aktivitas terbaru</h3>
                    <p class="text-xs text-slate-500">Pembaruan terkini di sistem gudang</p>
                </div>
            </div>
            <button type="button" onclick="closeHomePopup()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-5 max-h-80 overflow-y-auto flex flex-col gap-2.5">
            <?php if (count($popupNotifs) > 0): ?>
                <?php foreach ($popupNotifs as $pn): ?>
                    <div class="bg-slate-50 hover:bg-slate-100 p-3 rounded-xl border border-slate-200 transition">
                        <p class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($pn['pesan']); ?></p>
                        <span class="text-xs text-slate-400 mt-1 block">
                            <i class="fa-regular fa-clock mr-1"></i><?php echo date('d M Y, H:i', strtotime($pn['created_at'])); ?> WIB
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 text-sm text-slate-500 text-center">Belum ada aktivitas baru.</div>
            <?php endif; ?>
        </div>

        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
            <a href="notifikasi.php" class="bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold px-4 py-2 rounded-lg text-xs transition">Lihat semua</a>
            <button type="button" onclick="closeHomePopup()" class="bg-[#0077c8] hover:bg-[#005fa3] text-white font-semibold px-4 py-2 rounded-lg text-xs transition cursor-pointer">Tutup</button>
        </div>
    </div>
</div>
<script>
    const popupEl = document.getElementById('homeLoginPopup');
    function closeHomePopup() { if (popupEl) popupEl.style.display = 'none'; }
    function openHomePopup()  { if (popupEl) popupEl.style.display = 'flex'; }
    popupEl.addEventListener('click', function (e) { if (e.target === popupEl) closeHomePopup(); });
    document.getElementById('openNotif').addEventListener('click', openHomePopup);
</script>
<?php else: ?>
<script>
    function closeHomePopup() {}
    document.getElementById('openNotif').addEventListener('click', function () { window.location.href = 'notifikasi.php'; });
</script>
<?php endif; ?>

<?php include 'layout/footer.html'; ?>