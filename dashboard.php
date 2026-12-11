<?php
session_start();
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include 'database.php';

// Ambil data sesi pengguna yang sedang login
$role = $_SESSION['role'] ?? 'staff';
$lokasi_user = $_SESSION['lokasi_gudang'] ?? 'Bandung (Kantor Induk)';
$nama_user = $_SESSION['nama'] ?? 'Pengguna';

// Inisialisasi variabel awal
$totalMaterials = 0;
$totalGudang = 0;
$stokSedikit = 0;
$labelsGudang = [];
$valuesGudang = [];
$labelsMov = [];
$valuesMov = [];

try {
    // Jika Staff Gudang, data difokuskan ke lokasi gudangnya sendiri. Jika Admin, bisa lihat semua.
    if ($role === 'staff') {
        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM tb_material WHERE lokasi_gudang = ?");
        $stmtTotal->execute([$lokasi_user]);
        $totalMaterials = (int) $stmtTotal->fetchColumn();

        $totalGudang = 1;

        $stmtLow = $pdo->prepare("SELECT COUNT(*) FROM tb_material WHERE lokasi_gudang = ? AND stock < 5");
        $stmtLow->execute([$lokasi_user]);
        $stokSedikit = (int) $stmtLow->fetchColumn();
    } else {
        // Admin melihat keseluruhan
        $stmtTotal = $pdo->query("SELECT COUNT(*) FROM tb_material");
        $totalMaterials = (int) $stmtTotal->fetchColumn();

        $stmtGudang = $pdo->query("SELECT COUNT(DISTINCT lokasi_gudang) FROM tb_material");
        $totalGudang = (int) $stmtGudang->fetchColumn();

        $stmtLow = $pdo->query("SELECT COUNT(*) FROM tb_material WHERE stock < 5");
        $stokSedikit = (int) $stmtLow->fetchColumn();
    }

    // Data untuk Grafik Distribusi per Wilayah Gudang
    $stmtChartGudang = $pdo->query("SELECT lokasi_gudang, COUNT(*) as jumlah FROM tb_material GROUP BY lokasi_gudang");
    $dataGudang = $stmtChartGudang->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataGudang as $row) {
        $labelsGudang[] = $row['lokasi_gudang'] ?: 'Tanpa Lokasi';
        $valuesGudang[] = (int) $row['jumlah'];
    }

    // Data untuk Grafik Rasio Pergerakan Material
    $stmtChartMov = $pdo->query("SELECT pergerakan, COUNT(*) as jumlah FROM tb_material GROUP BY pergerakan");
    $dataMov = $stmtChartMov->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataMov as $row) {
        $labelsMov[] = $row['pergerakan'] ?: 'Normal';
        $valuesMov[] = (int) $row['jumlah'];
    }
} catch (Exception $e) {
    // Tangkap error jika query bermasalah
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analitik - PT XYZ</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body {
            font-family: Calibri, 'Candara', 'Segoe UI', Arial, sans-serif;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        <!-- Header Sambutan -->
        <header class="bg-white border border-slate-200/80 rounded-2xl px-6 py-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold text-slate-900">
                        Selamat Datang, <?php echo htmlspecialchars($nama_user); ?>
                    </h2>
                    <span class="bg-sky-50 text-[#2991cc] border border-sky-200 px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase tracking-wide">
                        <?php echo htmlspecialchars($role); ?>
                    </span>
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    Wilayah Kerja: <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($lokasi_user); ?></span>
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="index.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                    <i class="fa-solid fa-house text-xs"></i>
                    <span>Beranda</span>
                </a>
                <a href="logout.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium text-red-600 bg-red-50 hover:bg-red-100 border border-red-200/70 transition">
                    <i class="fa-solid fa-right-from-bracket text-xs"></i>
                    <span>Keluar</span>
                </a>
            </div>
        </header>

        <!-- Banner Utama & Pencarian -->
        <section class="bg-white border border-slate-200/80 rounded-2xl p-6 md:p-8 shadow-sm">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-8 space-y-4">
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider text-[#2991cc] bg-sky-50 px-3 py-1 rounded-full">
                        Sistem Inventaris PT XYZ
                    </span>
                    <h1 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">
                        Dashboard Analitik &amp; Statistik Gudang
                    </h1>
                    <p class="text-sm md:text-base text-slate-500 max-w-2xl">
                        Pantau ketersediaan stok, sebaran wilayah, dan pergerakan material secara ringkas dan terstruktur.
                    </p>

                    <form action="master_data.php" method="GET" class="flex flex-col sm:flex-row gap-2.5 pt-1 max-w-xl">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </span>
                            <input
                                type="text"
                                name="search"
                                placeholder="Cari nomor atau deskripsi material..."
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl text-sm text-slate-800 bg-slate-50 border border-slate-200 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#2991cc]/40 focus:border-[#2991cc] transition"
                            >
                        </div>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 bg-[#2991cc] hover:bg-[#217bb0] text-white font-semibold px-5 py-2.5 rounded-xl text-sm transition cursor-pointer"
                        >
                            <span>Cari Material</span>
                        </button>
                    </form>
                </div>

                <div class="hidden lg:flex lg:col-span-4 justify-end">
                    <img
                        src="https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?q=80&w=600&auto=format&fit=crop"
                        alt="Ilustrasi Operasional Gudang PT XYZ"
                        class="h-44 w-full object-cover rounded-xl border border-slate-200"
                    >
                </div>
            </div>
        </section>

        <!-- Kartu Statistik Utama -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Lokasi Gudang -->
            <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Lokasi Gudang</p>
                    <h3 class="text-3xl font-bold text-slate-900 mt-1.5"><?php echo $totalGudang; ?></h3>
                    <p class="text-xs text-slate-500 mt-1">
                        <?php echo ($role === 'staff') ? 'Gudang Penugasan Anda' : 'Wilayah Operasional Aktif'; ?>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-sky-50 text-[#2991cc] flex items-center justify-center text-lg">
                    <i class="fa-solid fa-warehouse"></i>
                </div>
            </div>

            <!-- Material Tersedia -->
            <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Material Tersedia</p>
                    <h3 class="text-3xl font-bold text-slate-900 mt-1.5"><?php echo number_format($totalMaterials); ?></h3>
                    <p class="text-xs text-slate-500 mt-1">Total Master Inventaris</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>

            <!-- Stok Sedikit -->
            <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Stok Sedikit (&lt; 5)</p>
                    <h3 class="text-3xl font-bold text-red-600 mt-1.5"><?php echo $stokSedikit; ?></h3>
                    <p class="text-xs text-slate-500 mt-1">Perlu Perhatian / Restock</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
        </section>

        <!-- Grafik Analitik -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-chart-column text-[#2991cc]"></i>
                        <span>Distribusi Material per Wilayah Gudang</span>
                    </h3>
                </div>
                <div class="relative h-72">
                    <canvas id="chartGudang"></canvas>
                </div>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-[#2991cc]"></i>
                        <span>Rasio Pergerakan Material</span>
                    </h3>
                </div>
                <div class="relative h-72">
                    <canvas id="chartMov"></canvas>
                </div>
            </div>
        </section>

    </div>

    <!-- Script Grafik Chart.js -->
    <script>
        Chart.defaults.font.family = "Calibri, 'Candara', 'Segoe UI', Arial, sans-serif";
        Chart.defaults.color = '#475569';

        // Grafik Batang - Distribusi Gudang
        const ctxGudang = document.getElementById('chartGudang').getContext('2d');
        new Chart(ctxGudang, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labelsGudang); ?>,
                datasets: [{
                    label: 'Jumlah Material',
                    data: <?php echo json_encode($valuesGudang); ?>,
                    backgroundColor: '#2991cc',
                    hoverBackgroundColor: '#217bb0',
                    borderRadius: 6,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#f1f5f9' }
                    }
                }
            }
        });

        // Grafik Donat - Pergerakan Material
        const ctxMov = document.getElementById('chartMov').getContext('2d');
        new Chart(ctxMov, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($labelsMov); ?>,
                datasets: [{
                    data: <?php echo json_encode($valuesMov); ?>,
                    backgroundColor: ['#2991cc', '#ffd52c', '#10b981', '#f97316', '#6366f1'],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 16
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8
                    }
                }
            }
        });
    </script>

</body>
</html>