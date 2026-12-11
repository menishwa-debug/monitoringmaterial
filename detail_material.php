<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';

// Ambil ID dari berbagai kemungkinan parameter di URL secara fleksibel
$id = $_GET['id'] ?? $_GET['id_data'] ?? $_GET['id_material'] ?? null;

if (!$id) {
    header("Location: master_data.php");
    exit();
}

try {
    // Cek kolom yang tersedia pada tabel tb_material secara dinamis
    $columnsQuery = $pdo->query("SHOW COLUMNS FROM tb_material");
    $existingColumns = $columnsQuery->fetchAll(PDO::FETCH_COLUMN);

    $mat = false;

    // Cari berdasarkan kolom primary key atau identifikasi yang mungkin ada
    foreach (['id', 'id_data', 'id_material', 'no_material', 'kode_material'] as $col) {
        if (in_array($col, $existingColumns)) {
            $stmt = $pdo->prepare("SELECT * FROM tb_material WHERE $col = ?");
            $stmt->execute([$id]);
            $mat = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($mat) break;
        }
    }

    // Jika masih tidak ketemu dan $id berupa angka, ambil berdasarkan nomor urut baris
    if (!$mat && is_numeric($id)) {
        $stmtAll = $pdo->query("SELECT * FROM tb_material");
        $allRows = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
        if (isset($allRows[$id - 1])) {
            $mat = $allRows[$id - 1];
        }
    }
} catch (Exception $e) {
    $mat = false;
}

// Jika data tetap tidak ditemukan di database, redirect ke master_data
if (!$mat) {
    header("Location: master_data.php");
    exit();
}

// Batasi akses Staff hanya untuk material di gudang miliknya
if (is_staff() && !material_matches_gudang($mat, get_user_gudang())) {
    $userGudang = get_user_gudang();
    render_access_denied(
        "Akun Staff Anda hanya memiliki akses untuk melihat material di Gudang {$userGudang}. Material ini terdaftar di gudang lain.",
        'gudang.php',
        "Buka Gudang {$userGudang}"
    );
}

// Normalisasi field agar konsisten di seluruh tampilan
$primaryId      = $mat['id'] ?? ($mat['id_data'] ?? $id);
$kodeMaterial   = $mat['kode_material'] ?? $mat['no_material'] ?? '-';
$namaMaterial   = $mat['nama_material'] ?? $mat['deskripsi_material'] ?? 'Tanpa Nama';
$gudangUtama    = !empty($mat['gudang']) ? $mat['gudang'] : ($mat['lokasi_gudang'] ?? '-');
$lokasiGudang   = !empty($mat['lokasi_gudang']) ? $mat['lokasi_gudang'] : ($mat['gudang'] ?? '-');
$lokasiSpesifik = !empty($mat['lokasi_spesifik']) ? $mat['lokasi_spesifik'] : '-';
$satuan         = !empty($mat['satuan']) ? $mat['satuan'] : (!empty($mat['sat']) ? $mat['sat'] : 'Pcs');
$pergerakan     = !empty($mat['pergerakan']) ? $mat['pergerakan'] : 'Normal';
$kondisi        = !empty($mat['kondisi']) ? $mat['kondisi'] : 'Baik';
$kategori       = !empty($mat['kategori']) ? $mat['kategori'] : (!empty($mat['tipe_material']) ? $mat['tipe_material'] : '-');
$umurMaterial   = !empty($mat['umur_material']) ? $mat['umur_material'] : '-';

// Hitung otomatis Saldo Akhir (Total Stock) = Saldo Awal + Masuk - Keluar
$saldo_awal    = (int)($mat['saldo_awal'] ?? $mat['stock'] ?? 0);
$barang_masuk  = (int)($mat['masuk'] ?? $mat['barang_masuk'] ?? 0);
$barang_keluar = (int)($mat['keluar'] ?? $mat['barang_keluar'] ?? 0);
$saldo_akhir   = ($saldo_awal + $barang_masuk) - $barang_keluar;
if ($saldo_akhir < 0) $saldo_akhir = 0;

// Cek dokumentasi foto material
$fotoFile = '';
foreach (['foto', 'dokumentasi_material', 'dokumentasi_foto', 'foto_material'] as $fCol) {
    if (!empty($mat[$fCol])) {
        $fotoFile = $mat[$fCol];
        break;
    }
}
$hasFoto = !empty($fotoFile) && file_exists('./uploads/' . $fotoFile);

// Badge warna untuk Pergerakan
$movBadgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
$movDotClass = 'bg-slate-500';
if (stripos($pergerakan, 'Fast') !== false) {
    $movBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
    $movDotClass = 'bg-emerald-500';
} elseif (stripos($pergerakan, 'Slow') !== false) {
    $movBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
    $movDotClass = 'bg-amber-500';
} elseif (stripos($pergerakan, 'Dead') !== false) {
    $movBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
    $movDotClass = 'bg-rose-500';
}

// Badge warna untuk Kondisi
$kondisiBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
if (stripos($kondisi, 'Rusak') !== false || stripos($kondisi, 'Buruk') !== false) {
    $kondisiBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
} elseif (stripos($kondisi, 'Perbaikan') !== false || stripos($kondisi, 'Kurang') !== false) {
    $kondisiBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
}

// Status kecukupan stok
if ($saldo_akhir === 0) {
    $stokStatusText = 'Stok Kosong';
    $stokStatusClass = 'bg-rose-100/90 text-rose-800 border-rose-200';
} elseif ($saldo_akhir < 5) {
    $stokStatusText = 'Stok Menipis';
    $stokStatusClass = 'bg-amber-100/90 text-amber-900 border-amber-200';
} else {
    $stokStatusText = 'Stok Tersedia';
    $stokStatusClass = 'bg-emerald-100/90 text-emerald-800 border-emerald-200';
}

include 'layout/header.html';
?>

<div class="max-w-6xl mx-auto">

    <!-- Top Breadcrumb & Action Bar -->
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <nav class="flex flex-wrap items-center gap-1.5 text-[11px] font-medium text-slate-400">
            <a href="index.php" class="hover:text-[#0d88a8] transition inline-flex items-center gap-1">
                <i class="fa-solid fa-house text-[10px]"></i>
                <span>Beranda</span>
            </a>
            <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
            <a href="master_data.php" class="hover:text-[#0d88a8] transition">Master Data</a>
            <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
            <span class="text-slate-700 font-semibold"><?php echo htmlspecialchars($kodeMaterial); ?></span>
        </nav>

        <div class="flex flex-wrap items-center gap-2">
            <a href="master_data.php" class="inline-flex items-center gap-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold px-3.5 py-2 rounded-lg text-xs transition shadow-sm">
                <i class="fa-solid fa-arrow-left text-slate-400"></i>
                <span>Kembali</span>
            </a>
            <a href="edit_material.php?id=<?php echo urlencode($primaryId); ?>" class="inline-flex items-center gap-1.5 bg-[#0d88a8] hover:bg-[#0a718c] text-white font-semibold px-4 py-2 rounded-lg text-xs transition shadow-sm">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>Edit Material</span>
            </a>
            <a <?php if (!is_admin()) echo 'style="display:none"'; ?> href="master_data.php?hapus=<?php echo urlencode($primaryId); ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus material ini secara permanen?');" class="inline-flex items-center gap-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-semibold px-3.5 py-2 rounded-lg text-xs transition shadow-sm">
                <i class="fa-solid fa-trash-can"></i>
                <span>Hapus</span>
            </a>
        </div>
    </div>

    <!-- Header Ringkasan Material -->
    <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <div class="h-1.5 w-full bg-gradient-to-r from-[#0d88a8] via-[#139ec2] to-sky-400"></div>
        <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                    <span class="inline-flex items-center gap-1.5 font-mono text-xs font-bold bg-[#e6f5f9] text-[#0d88a8] border border-cyan-200 px-2.5 py-1 rounded-md">
                        <i class="fa-solid fa-barcode text-[11px]"></i>
                        <span id="kodeMaterialText"><?php echo htmlspecialchars($kodeMaterial); ?></span>
                    </span>
                    <button type="button" onclick="copyMaterialCode()" id="copyKodeBtn" title="Salin Kode Material" class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 hover:text-[#0d88a8] bg-slate-50 hover:bg-[#e6f5f9] border border-slate-200 px-2 py-1 rounded-md transition cursor-pointer">
                        <i class="fa-regular fa-copy"></i>
                        <span>Salin</span>
                    </button>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold border <?php echo $movBadgeClass; ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?php echo $movDotClass; ?>"></span>
                        <?php echo htmlspecialchars($pergerakan); ?>
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold border <?php echo $kondisiBadgeClass; ?>">
                        <i class="fa-solid fa-circle-check text-[10px]"></i>
                        Kondisi: <?php echo htmlspecialchars($kondisi); ?>
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight leading-snug">
                    <?php echo htmlspecialchars($namaMaterial); ?>
                </h1>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-warehouse text-[#0d88a8]"></i>
                        <span>Gudang: <strong class="font-semibold text-slate-700"><?php echo htmlspecialchars($gudangUtama); ?></strong></span>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-location-dot text-slate-400"></i>
                        <span>Rak / Lokasi: <strong class="font-semibold text-slate-700"><?php echo htmlspecialchars($lokasiSpesifik); ?></strong></span>
                    </span>
                    <span class="text-slate-300 hidden sm:inline">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-tag text-slate-400"></i>
                        <span>Kategori: <strong class="font-semibold text-slate-700"><?php echo htmlspecialchars($kategori); ?></strong></span>
                    </span>
                </div>
            </div>

            <!-- Highlight Satuan & Status Stok -->
            <div class="flex sm:flex-row md:flex-col items-start md:items-end justify-between gap-2 shrink-0 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold border <?php echo $stokStatusClass; ?>">
                    <i class="fa-solid fa-cubes text-[10px]"></i>
                    <?php echo $stokStatusText; ?>
                </span>
                <span class="text-[11px] text-slate-400 font-medium">
                    Satuan Hitung: <strong class="text-slate-700 font-bold"><?php echo htmlspecialchars($satuan); ?></strong>
                </span>
            </div>
        </div>
    </section>

    <!-- 4 Kartu Ringkasan Mutasi Stok -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Saldo Awal -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Saldo Awal</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1 leading-none">
                    <?php echo number_format($saldo_awal); ?>
                    <span class="text-xs font-semibold text-slate-400 ml-0.5"><?php echo htmlspecialchars($satuan); ?></span>
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-box-archive"></i>
            </div>
        </div>

        <!-- Barang Masuk -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Barang Masuk</p>
                <p class="text-2xl font-extrabold text-emerald-600 mt-1 leading-none">
                    +<?php echo number_format($barang_masuk); ?>
                    <span class="text-xs font-semibold text-emerald-500/80 ml-0.5"><?php echo htmlspecialchars($satuan); ?></span>
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-arrow-trend-up"></i>
            </div>
        </div>

        <!-- Barang Keluar -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Barang Keluar</p>
                <p class="text-2xl font-extrabold text-rose-600 mt-1 leading-none">
                    -<?php echo number_format($barang_keluar); ?>
                    <span class="text-xs font-semibold text-rose-400 ml-0.5"><?php echo htmlspecialchars($satuan); ?></span>
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-arrow-trend-down"></i>
            </div>
        </div>

        <!-- Saldo Akhir -->
        <div class="bg-gradient-to-br from-[#0d88a8] to-[#0a6b85] rounded-xl p-4 shadow-sm text-white flex items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-cyan-100">Saldo Akhir</p>
                <p class="text-2xl font-extrabold text-white mt-1 leading-none">
                    <?php echo number_format($saldo_akhir); ?>
                    <span class="text-xs font-semibold text-cyan-100 ml-0.5"><?php echo htmlspecialchars($satuan); ?></span>
                </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white/15 text-white border border-white/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
        </div>
    </div>

    <!-- Peringatan Stok Menipis / Habis -->
    <?php if ($saldo_akhir < 5): ?>
        <div class="mb-6 px-4 py-3 rounded-xl border flex items-center gap-3 text-xs <?php echo ($saldo_akhir === 0) ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-900'; ?>">
            <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 <?php echo ($saldo_akhir === 0) ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-700'; ?>">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <span class="font-bold"><?php echo ($saldo_akhir === 0) ? 'Perhatian: Stok material habis!' : 'Perhatian: Stok material menipis!'; ?></span>
                <span class="ml-1">Saldo akhir saat ini adalah <strong><?php echo $saldo_akhir . ' ' . htmlspecialchars($satuan); ?></strong>. Segera lakukan pengadaan atau penyesuaian stok jika diperlukan.</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Konten Detail 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Kolom Kiri: Dokumentasi Foto Material -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Dokumentasi Visual</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Foto fisik material di gudang penyimpanan.</p>
                </div>
                <?php if ($hasFoto): ?>
                    <button type="button" onclick="openImageModal()" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#0d88a8] hover:text-[#0a718c] bg-[#e6f5f9] px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass-plus"></i>
                        <span>Perbesar</span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="p-4 bg-[#f8fafc]">
                <div class="h-72 rounded-xl overflow-hidden border border-slate-200 bg-white flex items-center justify-center relative group">
                    <?php if ($hasFoto): ?>
                        <img src="./uploads/<?php echo htmlspecialchars($fotoFile); ?>" alt="Foto <?php echo htmlspecialchars($namaMaterial); ?>" onclick="openImageModal()" class="w-full h-full object-cover cursor-zoom-in transition duration-300 group-hover:scale-[1.02]">
                        <button type="button" onclick="openImageModal()" class="absolute bottom-3 right-3 bg-slate-900/75 hover:bg-slate-900 text-white text-[11px] font-medium px-2.5 py-1.5 rounded-lg backdrop-blur-sm opacity-0 group-hover:opacity-100 transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-expand"></i>
                            <span>Lihat Penuh</span>
                        </button>
                    <?php else: ?>
                        <div class="w-full h-full border-2 border-dashed border-slate-200 rounded-xl bg-slate-50 flex flex-col items-center justify-center text-center px-6">
                            <div class="w-14 h-14 rounded-2xl bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-xl mb-3">
                                <i class="fa-regular fa-image"></i>
                            </div>
                            <p class="text-xs font-bold text-slate-700">Belum Ada Dokumentasi Foto</p>
                            <p class="text-[11px] text-slate-400 mt-1 max-w-xs leading-relaxed">
                                Tambahkan foto material agar tim gudang lebih mudah mengidentifikasi barang.
                            </p>
                            <a href="edit_material.php?id=<?php echo urlencode($primaryId); ?>" class="mt-4 inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#0d88a8] hover:text-white hover:bg-[#0d88a8] bg-white border border-cyan-200 px-3 py-1.5 rounded-lg transition shadow-sm">
                                <i class="fa-solid fa-camera"></i>
                                <span>Unggah Foto</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Rumus Perhitungan Stok -->
            <div class="px-5 py-3.5 bg-white border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-500 mb-1.5">Kalkulasi Otomatis Saldo Akhir:</p>
                <div class="flex flex-wrap items-center gap-1.5 text-xs font-mono bg-[#f8fafc] border border-slate-200 rounded-lg px-3 py-2 text-slate-700">
                    <span class="font-bold"><?php echo $saldo_awal; ?></span>
                    <span class="text-slate-400">+</span>
                    <span class="font-bold text-emerald-600"><?php echo $barang_masuk; ?></span>
                    <span class="text-slate-400">-</span>
                    <span class="font-bold text-rose-600"><?php echo $barang_keluar; ?></span>
                    <span class="text-slate-400">=</span>
                    <span class="font-extrabold text-[#0d88a8]"><?php echo $saldo_akhir . ' ' . htmlspecialchars($satuan); ?></span>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Identitas, Lokasi & Spesifikasi Lengkap -->
        <div class="lg:col-span-7 space-y-5">

            <!-- Kartu 1: Spesifikasi & Identitas Material -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Spesifikasi & Identitas Material</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Data master pengenal material dalam sistem inventaris.</p>
                    </div>
                    <span class="w-8 h-8 rounded-lg bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-xs">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-3.5 rounded-lg bg-[#f8fafc] border border-slate-200/80">
                        <p class="text-[11px] font-medium text-slate-400 mb-1">ID / Kode Material</p>
                        <p class="text-sm font-bold font-mono text-slate-800"><?php echo htmlspecialchars($kodeMaterial); ?></p>
                    </div>

                    <div class="p-3.5 rounded-lg bg-[#f8fafc] border border-slate-200/80">
                        <p class="text-[11px] font-medium text-slate-400 mb-1">Kategori / Tipe Material</p>
                        <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($kategori); ?></p>
                    </div>

                    <div class="p-3.5 rounded-lg bg-[#f8fafc] border border-slate-200/80 sm:col-span-2">
                        <p class="text-[11px] font-medium text-slate-400 mb-1">Nama / Deskripsi Material</p>
                        <p class="text-sm font-bold text-slate-800 leading-snug"><?php echo htmlspecialchars($namaMaterial); ?></p>
                    </div>

                    <div class="p-3.5 rounded-lg bg-[#f8fafc] border border-slate-200/80">
                        <p class="text-[11px] font-medium text-slate-400 mb-1">Satuan</p>
                        <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($satuan); ?></p>
                    </div>

                    <div class="p-3.5 rounded-lg bg-[#f8fafc] border border-slate-200/80">
                        <p class="text-[11px] font-medium text-slate-400 mb-1">Umur Material</p>
                        <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($umurMaterial); ?></p>
                    </div>
                </div>
            </section>

            <!-- Kartu 2: Lokasi Penyimpanan & Status Operasional -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Lokasi Penyimpanan & Status</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Informasi penempatan gudang dan kondisi pergerakan stok.</p>
                    </div>
                    <span class="w-8 h-8 rounded-lg bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-xs">
                        <i class="fa-solid fa-warehouse"></i>
                    </span>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <span class="text-slate-500 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-building w-4 text-center text-slate-400"></i>
                            <span>Unit Gudang</span>
                        </span>
                        <span class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($gudangUtama); ?></span>
                    </div>

                    <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <span class="text-slate-500 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-map-location-dot w-4 text-center text-slate-400"></i>
                            <span>Wilayah / Lokasi Gudang</span>
                        </span>
                        <span class="font-semibold text-slate-700"><?php echo htmlspecialchars($lokasiGudang); ?></span>
                    </div>

                    <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <span class="text-slate-500 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-location-crosshairs w-4 text-center text-slate-400"></i>
                            <span>Lokasi Spesifik (Rak / Zona)</span>
                        </span>
                        <span class="font-semibold text-[#0d88a8] bg-[#e6f5f9] px-2.5 py-0.5 rounded-md border border-cyan-200 w-fit">
                            <?php echo htmlspecialchars($lokasiSpesifik); ?>
                        </span>
                    </div>

                    <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <span class="text-slate-500 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-arrows-rotate w-4 text-center text-slate-400"></i>
                            <span>Klasifikasi Pergerakan</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold border w-fit <?php echo $movBadgeClass; ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?php echo $movDotClass; ?>"></span>
                            <?php echo htmlspecialchars($pergerakan); ?>
                        </span>
                    </div>

                    <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                        <span class="text-slate-500 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-shield-heart w-4 text-center text-slate-400"></i>
                            <span>Kondisi Material</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold border w-fit <?php echo $kondisiBadgeClass; ?>">
                            <?php echo htmlspecialchars($kondisi); ?>
                        </span>
                    </div>
                </div>
            </section>

        </div>
    </div>

</div>

<!-- Modal Lightbox Foto Material -->
<?php if ($hasFoto): ?>
<div id="imageLightboxModal" onclick="if(event.target === this) closeImageModal();" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="relative max-w-3xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-xs font-bold text-slate-800"><?php echo htmlspecialchars($namaMaterial); ?></h3>
                <p class="text-[11px] font-mono text-slate-400"><?php echo htmlspecialchars($kodeMaterial); ?></p>
            </div>
            <button type="button" onclick="closeImageModal()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm transition cursor-pointer" aria-label="Tutup tampilan penuh">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-3 bg-slate-900 flex items-center justify-center max-h-[75vh]">
            <img src="./uploads/<?php echo htmlspecialchars($fotoFile); ?>" alt="Foto <?php echo htmlspecialchars($namaMaterial); ?>" class="max-h-[70vh] w-auto object-contain rounded-lg">
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    function copyMaterialCode() {
        const codeEl = document.getElementById('kodeMaterialText');
        const btn = document.getElementById('copyKodeBtn');
        if (!codeEl || !btn) return;

        const text = codeEl.textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i><span class="text-emerald-600">Tersalin</span>';
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                }, 1800);
            });
        }
    }

    function openImageModal() {
        const modal = document.getElementById('imageLightboxModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeImageModal() {
        const modal = document.getElementById('imageLightboxModal');
        if (modal) modal.classList.add('hidden');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeImageModal();
    });
</script>

<?php include 'layout/footer.html'; ?>
