<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';

// Daftar 8 Wilayah Gudang PT XYZ sesuai dokumen
$gudangList = get_gudang_list();

$isStaff = is_staff();
$userGudang = get_user_gudang();
$accessRestrictedNotice = '';

if ($isStaff) {
    $requestedLokasi = isset($_GET['lokasi']) ? trim($_GET['lokasi']) : '';
    if ($requestedLokasi !== '' && strcasecmp(normalize_gudang($requestedLokasi), $userGudang) !== 0 || strcasecmp($requestedLokasi, 'ALL') === 0) {
        $accessRestrictedNotice = "Akses dibatasi: Akun Staff Anda hanya dapat membuka Gudang $userGudang.";
    }
    $selectedGudang = $userGudang;
    $isAllGudang = false;
} else {
    $selectedGudang = $_GET['lokasi'] ?? 'Bandung';
    $isAllGudang = ($selectedGudang === 'ALL');
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$kondisiFilter = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$pergerakanFilter = isset($_GET['pergerakan']) ? trim($_GET['pergerakan']) : '';
$kategoriFilter = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$satuanFilter = isset($_GET['satuan']) ? trim($_GET['satuan']) : '';
$lokasiDetailFilter = isset($_GET['lokasi_detail']) ? trim($_GET['lokasi_detail']) : '';
$lowFilter = (isset($_GET['filter']) && $_GET['filter'] === 'low'); // stok kritis (saldo < 5)

$dbError = '';
$materials = [];
$groupedMaterials = [];
$lokasiDetailList = [];

try {
    // Ambil daftar unik lokasi gudang detail dari database untuk dropdown filter
    if ($isStaff) {
        list($locWhereSql, $locWhereParams) = build_gudang_where_clause($userGudang);
        $stmtLoc = $pdo->prepare("SELECT DISTINCT lokasi_gudang FROM tb_material WHERE ($locWhereSql) AND lokasi_gudang IS NOT NULL AND lokasi_gudang != '' ORDER BY lokasi_gudang ASC");
        $stmtLoc->execute($locWhereParams);
    } else {
        $stmtLoc = $pdo->query("SELECT DISTINCT lokasi_gudang FROM tb_material WHERE lokasi_gudang IS NOT NULL AND lokasi_gudang != '' ORDER BY lokasi_gudang ASC");
    }
    $lokasiDetailList = $stmtLoc->fetchAll(PDO::FETCH_COLUMN);

    if ($isAllGudang) {
        // Jika mode ALL: Ambil data untuk semua gudang sekaligus
        $sql = "SELECT * FROM tb_material WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (id_material LIKE ? OR kode_material LIKE ? OR nama_material LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        if ($kondisiFilter !== '') {
            $sql .= " AND kondisi = ?";
            $params[] = $kondisiFilter;
        }
        if ($pergerakanFilter !== '') {
            $sql .= " AND pergerakan = ?";
            $params[] = $pergerakanFilter;
        }
        if ($kategoriFilter !== '') {
            $sql .= " AND kategori = ?";
            $params[] = $kategoriFilter;
        }
        if ($satuanFilter !== '') {
            $sql .= " AND satuan = ?";
            $params[] = $satuanFilter;
        }
        if ($lokasiDetailFilter !== '') {
            $sql .= " AND lokasi_gudang = ?";
            $params[] = $lokasiDetailFilter;
        }
        if ($lowFilter) {
            $sql .= " AND saldo_akhir < 5";
        }

        $sql .= " ORDER BY id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $allData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Kelompokkan data berdasarkan gudang masing-masing
        foreach ($gudangList as $g) {
            $groupedMaterials[$g] = [];
        }
        foreach ($allData as $mat) {
            $gudangRow = $mat['gudang'] ?? ($mat['lokasi_gudang'] ?? 'Bandung');
            foreach ($gudangList as $g) {
                if (strcasecmp($gudangRow, $g) === 0) {
                    $groupedMaterials[$g][] = $mat;
                    break;
                }
            }
        }
    } else {
        // Mode 1 Gudang Spesifik (mendukung variasi nama di kolom gudang / lokasi_gudang)
        list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($selectedGudang);
        $sql = "SELECT * FROM tb_material WHERE ($gudangWhereSql)";
        $params = $gudangWhereParams;

        if ($search !== '') {
            $sql .= " AND (id_material LIKE ? OR kode_material LIKE ? OR nama_material LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        if ($kondisiFilter !== '') {
            $sql .= " AND kondisi = ?";
            $params[] = $kondisiFilter;
        }
        if ($pergerakanFilter !== '') {
            $sql .= " AND pergerakan = ?";
            $params[] = $pergerakanFilter;
        }
        if ($kategoriFilter !== '') {
            $sql .= " AND kategori = ?";
            $params[] = $kategoriFilter;
        }
        if ($satuanFilter !== '') {
            $sql .= " AND satuan = ?";
            $params[] = $satuanFilter;
        }
        if ($lokasiDetailFilter !== '') {
            $sql .= " AND lokasi_gudang = ?";
            $params[] = $lokasiDetailFilter;
        }
        if ($lowFilter) {
            $sql .= " AND saldo_akhir < 5";
        }

        $sql .= " ORDER BY id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $dbError = $e->getMessage();
}

// Memanggil header asli dari proyekmu
include 'layout/header.html';
?>

<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
            <i class="fa-solid fa-warehouse text-[#2991cc] mr-2"></i> Monitoring Gudang Wilayah
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">
            <?php if ($isStaff): ?>
                Pantau inventaris material di Gudang <?php echo htmlspecialchars($userGudang); ?>.
            <?php else: ?>
                Pantau inventaris material berdasarkan 8 titik wilayah operasional PT XYZ.
            <?php endif; ?>
        </p>
    </div>
    
    <!-- Form Pencarian Interaktif -->
    <form action="gudang.php" method="GET" class="flex w-full md:w-80">
        <input type="hidden" name="lokasi" value="<?php echo htmlspecialchars($selectedGudang); ?>">
        <input type="hidden" name="kondisi" value="<?php echo htmlspecialchars($kondisiFilter); ?>">
        <input type="hidden" name="pergerakan" value="<?php echo htmlspecialchars($pergerakanFilter); ?>">
        <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($kategoriFilter); ?>">
        <input type="hidden" name="satuan" value="<?php echo htmlspecialchars($satuanFilter); ?>">
        <input type="hidden" name="lokasi_detail" value="<?php echo htmlspecialchars($lokasiDetailFilter); ?>">
        <?php if ($lowFilter): ?><input type="hidden" name="filter" value="low"><?php endif; ?>
        
        <div class="relative w-full">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </span>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari ID, Kode, atau Nama Material..." class="w-full pl-9 pr-4 py-2 rounded-xl text-xs text-slate-800 bg-white border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#2991cc] font-medium shadow-sm">
        </div>
        <button type="submit" class="ml-2 bg-[#2991cc] hover:bg-[#237aa8] text-white font-bold px-4 py-2 rounded-xl text-xs transition shadow-sm whitespace-nowrap">
            Cari
        </button>
    </form>
</div>

<!-- Notifikasi Pembatasan Akses Staff -->
<?php if (!empty($accessRestrictedNotice)): ?>
<div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl mb-6 text-xs font-medium flex items-center gap-2.5 shadow-sm">
    <i class="fa-solid fa-lock text-amber-600"></i>
    <span><?php echo htmlspecialchars($accessRestrictedNotice); ?></span>
</div>
<?php endif; ?>

<!-- Notifikasi Error Database -->
<?php if (!empty($dbError)): ?>
<div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl mb-6 text-xs font-medium">
    <strong class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Terjadi Kesalahan Database:</strong> 
    <span><?php echo htmlspecialchars($dbError); ?></span>
</div>
<?php endif; ?>

<!-- Navigasi Pilihan 8 Gudang + Tombol ALL (Semua Gudang untuk Admin) -->
<div class="flex flex-wrap items-center gap-2 mb-6">
    <?php if (!$isStaff): ?>
        <a href="gudang.php?lokasi=ALL&kondisi=<?php echo urlencode($kondisiFilter); ?>&pergerakan=<?php echo urlencode($pergerakanFilter); ?>&kategori=<?php echo urlencode($kategoriFilter); ?>&satuan=<?php echo urlencode($satuanFilter); ?>&lokasi_detail=<?php echo urlencode($lokasiDetailFilter); ?>&search=<?php echo urlencode($search); ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm <?php echo ($isAllGudang) ? 'bg-slate-900 text-white shadow-md' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200'; ?>">
            <i class="fa-solid fa-border-all mr-1.5 text-[#2991cc]"></i> Semua Gudang (Multi-View)
        </a>

        <span class="border-r border-slate-300 h-6 mx-1"></span>

        <?php foreach ($gudangList as $g): ?>
            <a href="gudang.php?lokasi=<?php echo urlencode($g); ?>&kondisi=<?php echo urlencode($kondisiFilter); ?>&pergerakan=<?php echo urlencode($pergerakanFilter); ?>&kategori=<?php echo urlencode($kategoriFilter); ?>&satuan=<?php echo urlencode($satuanFilter); ?>&lokasi_detail=<?php echo urlencode($lokasiDetailFilter); ?>&search=<?php echo urlencode($search); ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm <?php echo (!$isAllGudang && $selectedGudang === $g) ? 'bg-[#0d88a8] text-white shadow-md' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200'; ?>">
                <i class="fa-solid fa-building mr-1.5"></i> Gudang <?php echo $g; ?>
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <!-- Staff: hanya gudangnya sendiri, tanpa daftar gudang lain -->
        <span class="px-4 py-2 rounded-xl text-xs font-bold bg-[#0d88a8] text-white shadow-md inline-flex items-center gap-1.5">
            <i class="fa-solid fa-warehouse"></i>
            <span>Gudang <?php echo htmlspecialchars($userGudang); ?></span>
        </span>
    <?php endif; ?>
</div>

<!-- Form Bar Filter Lengkap Termasuk Lokasi Detail -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 mb-6">
    <form action="gudang.php" method="GET" class="flex flex-wrap items-center gap-4 text-xs">
        <input type="hidden" name="lokasi" value="<?php echo htmlspecialchars($selectedGudang); ?>">
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <?php if ($lowFilter): ?><input type="hidden" name="filter" value="low"><?php endif; ?>

        <?php if ($lowFilter): ?>
            <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 border border-rose-200 font-bold px-3 py-1.5 rounded-lg">
                <i class="fa-solid fa-triangle-exclamation"></i> Stok kritis (saldo &lt; 5)
            </span>
        <?php endif; ?>

        <!-- Filter Kondisi -->
        <div class="flex items-center gap-2">
            <label class="font-bold text-slate-600"><i class="fa-solid fa-filter mr-1 text-[#2991cc]"></i> Kondisi:</label>
            <select name="kondisi" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 rounded-lg px-3 py-1.5 font-medium focus:outline-none focus:ring-2 focus:ring-[#2991cc]">
                <option value="">-- Semua Kondisi --</option>
                <option value="Baik" <?php echo ($kondisiFilter === 'Baik') ? 'selected' : ''; ?>>Baik</option>
                <option value="Rusak" <?php echo ($kondisiFilter === 'Rusak') ? 'selected' : ''; ?>>Rusak</option>
                <option value="Layak Pakai" <?php echo ($kondisiFilter === 'Layak Pakai') ? 'selected' : ''; ?>>Layak Pakai</option>
            </select>
        </div>

        <!-- Filter Pergerakan -->
        <div class="flex items-center gap-2">
            <label class="font-bold text-slate-600">Pergerakan:</label>
            <select name="pergerakan" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 rounded-lg px-3 py-1.5 font-medium focus:outline-none focus:ring-2 focus:ring-[#2991cc]">
                <option value="">-- Semua Pergerakan --</option>
                <option value="Normal" <?php echo ($pergerakanFilter === 'Normal') ? 'selected' : ''; ?>>Normal</option>
                <option value="Fast Moving" <?php echo ($pergerakanFilter === 'Fast Moving') ? 'selected' : ''; ?>>Fast Moving</option>
                <option value="Medium" <?php echo ($pergerakanFilter === 'Medium') ? 'selected' : ''; ?>>Medium</option>
                <option value="Slow Moving" <?php echo ($pergerakanFilter === 'Slow Moving') ? 'selected' : ''; ?>>Slow Moving</option>
                <option value="Dead Moving" <?php echo ($pergerakanFilter === 'Dead Moving') ? 'selected' : ''; ?>>Dead Moving</option>
                <option value="Non Moving" <?php echo ($pergerakanFilter === 'Non Moving') ? 'selected' : ''; ?>>Non Moving</option>
            </select>
        </div>

        <!-- Filter Kategori -->
        <div class="flex items-center gap-2">
            <label class="font-bold text-slate-600">Kategori:</label>
            <select name="kategori" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 rounded-lg px-3 py-1.5 font-medium focus:outline-none focus:ring-2 focus:ring-[#2991cc]">
                <option value="">-- Semua Kategori --</option>
                <option value="Cadangan Material" <?php echo ($kategoriFilter === 'Cadangan Material') ? 'selected' : ''; ?>>Cadangan Material</option>
            </select>
        </div>

        <!-- Filter Satuan -->
        <div class="flex items-center gap-2">
            <label class="font-bold text-slate-600">Satuan:</label>
            <select name="satuan" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 rounded-lg px-3 py-1.5 font-medium focus:outline-none focus:ring-2 focus:ring-[#2991cc]">
                <option value="">-- Semua Satuan --</option>
                <option value="Pcs" <?php echo ($satuanFilter === 'Pcs') ? 'selected' : ''; ?>>Pcs</option>
                <option value="Unit" <?php echo ($satuanFilter === 'Unit') ? 'selected' : ''; ?>>Unit</option>
                <option value="Box" <?php echo ($satuanFilter === 'Box') ? 'selected' : ''; ?>>Box</option>
                <option value="Kg" <?php echo ($satuanFilter === 'Kg') ? 'selected' : ''; ?>>Kg</option>
                <option value="Meter" <?php echo ($satuanFilter === 'Meter') ? 'selected' : ''; ?>>Meter</option>
                <option value="Set" <?php echo ($satuanFilter === 'Set') ? 'selected' : ''; ?>>Set</option>
            </select>
        </div>

        <!-- Filter Lokasi Detail (Zona/Gudang Detail) -->
        <div class="flex items-center gap-2">
            <label class="font-bold text-slate-600">Lokasi Detail:</label>
            <select name="lokasi_detail" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 rounded-lg px-3 py-1.5 font-medium focus:outline-none focus:ring-2 focus:ring-[#2991cc]">
                <option value="">-- Semua Lokasi Detail --</option>
                <?php foreach ($lokasiDetailList as $loc): ?>
                    <?php if (!empty($loc)): ?>
                        <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo ($lokasiDetailFilter === $loc) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($loc); ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Tombol Reset Filter -->
        <?php if ($kondisiFilter !== '' || $pergerakanFilter !== '' || $kategoriFilter !== '' || $satuanFilter !== '' || $lokasiDetailFilter !== '' || $search !== '' || $lowFilter): ?>
            <a href="gudang.php?lokasi=<?php echo urlencode($selectedGudang); ?>" class="text-rose-500 hover:text-rose-700 font-bold ml-auto flex items-center gap-1">
                <i class="fa-solid fa-xmark"></i> Reset Filter
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- KONDISI 1: JIKA MEMILIH MODE "SEMUA GUDANG" (MULTI-GRID DENGAN FOTO, LOKASI DETAIL, & SCROLL) -->
<?php if ($isAllGudang): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <?php foreach ($gudangList as $g): ?>
            <?php $itemsGudang = $groupedMaterials[$g] ?? []; ?>
            <div class="bg-white rounded-2xl shadow-md border border-slate-200 flex flex-col overflow-hidden">
                <!-- Header Kotak Gudang + Tombol Expand -->
                <div class="bg-slate-50 px-3 py-2.5 border-b border-slate-200 flex justify-between items-center">
                    <h3 class="font-extrabold text-slate-800 text-xs uppercase flex items-center">
                        <i class="fa-solid fa-building text-[#2991cc] mr-1"></i> <?php echo $g; ?>
                        <span class="ml-1.5 text-[9px] bg-sky-50 text-[#2991cc] font-bold px-1.5 py-0.5 rounded-full border border-sky-100">
                            <?php echo count($itemsGudang); ?>
                        </span>
                    </h3>
                    <a href="gudang.php?lokasi=<?php echo urlencode($g); ?>&search=<?php echo urlencode($search); ?>&kondisi=<?php echo urlencode($kondisiFilter); ?>" title="Expand / Lihat Penuh Gudang <?php echo $g; ?>" class="bg-sky-50 hover:bg-[#2991cc] text-[#2991cc] hover:text-white px-2 py-1 rounded-lg text-[10px] font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-expand"></i> Expand
                    </a>
                </div>

                <!-- Daftar Item Compact dengan Foto, Lokasi Detail, & Fitur Scroll -->
                <div class="p-2.5 flex-1 flex flex-col gap-2 max-h-[480px] overflow-y-auto">
                    <?php if (count($itemsGudang) > 0): ?>
                        <?php foreach ($itemsGudang as $mat): ?>
                            <?php $fotoFile = $mat['dokumentasi_material'] ?? ''; ?>
                            <div class="bg-slate-50 hover:bg-white rounded-xl p-2 border border-slate-200 hover:border-[#2991cc] transition shadow-sm flex gap-2.5 items-center">
                                <!-- Foto Material Kecil -->
                                <div class="w-12 h-12 bg-slate-100 rounded-lg overflow-hidden flex-shrink-0 flex items-center justify-center border border-slate-200">
                                    <?php if (!empty($fotoFile) && file_exists('./uploads/' . $fotoFile)): ?>
                                        <img src="./uploads/<?php echo htmlspecialchars($fotoFile); ?>" alt="Foto" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i class="fa-solid fa-image text-slate-300 text-xs"></i>
                                    <?php endif; ?>
                                </div>

                                <!-- Informasi Detail & Lokasi Gudang -->
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-bold text-[11px] text-slate-800 truncate"><?php echo htmlspecialchars($mat['nama_material'] ?? 'Tanpa Nama'); ?></h4>
                                    <p class="text-[9px] text-[#2991cc] font-bold"><?php echo htmlspecialchars($mat['kode_material'] ?? ($mat['id_material'] ?? '-')); ?></p>
                                    
                                    <div class="flex justify-between items-center text-[9px] text-slate-500 mt-0.5">
                                        <span class="truncate max-w-[90px]" title="<?php echo htmlspecialchars($mat['lokasi_gudang'] ?? '-'); ?>">
                                            <i class="fa-solid fa-warehouse mr-0.5 text-[#2991cc]"></i><?php echo htmlspecialchars($mat['lokasi_gudang'] ?? '-'); ?>
                                        </span>
                                        <span>Stok: <b><?php echo htmlspecialchars($mat['saldo_akhir'] ?? 0); ?></b></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-6 text-slate-400 text-[11px] italic">
                            Tidak ada material
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<!-- KONDISI 2: JIKA MEMILIH 1 GUDANG SPESIFIK -->
<?php else: ?>
    <div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6 mb-8">
        <div class="flex justify-between items-center mb-6 pb-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800 uppercase">
                Inventaris Gudang: <span class="text-[#2991cc]"><?php echo htmlspecialchars($selectedGudang); ?></span>
            </h2>
            <span class="text-xs bg-sky-50 text-[#2991cc] font-bold px-3 py-1 rounded-full border border-sky-100">
                Total: <?php echo count($materials); ?> Item
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (count($materials) > 0): ?>
                <?php foreach ($materials as $mat): ?>
                <div class="bg-white rounded-2xl overflow-hidden shadow-md border border-slate-200 flex flex-col justify-between hover:border-[#2991cc] hover:shadow-lg transition duration-200">
                    <?php $fotoFile = $mat['dokumentasi_material'] ?? ''; ?>
                    <div class="bg-slate-100 h-36 relative flex items-center justify-center overflow-hidden border-b border-slate-100">
                        <?php if (!empty($fotoFile) && file_exists('./uploads/' . $fotoFile)): ?>
                            <img src="./uploads/<?php echo htmlspecialchars($fotoFile); ?>" alt="Foto Material" class="w-full h-full object-cover">
                        <?php else: ?>
                            <img src="https://cdni.iconscout.com/illustration/premium/thumb/warehouse-inventory-management-4384594-3645495.png" alt="Ilustrasi" class="h-24 object-contain opacity-80">
                        <?php endif; ?>
                        
                        <span class="absolute top-3 right-3 bg-slate-900/80 text-white text-[10px] font-bold px-2.5 py-1 rounded-full shadow">
                            Stok: <?php echo htmlspecialchars($mat['saldo_akhir'] ?? 0); ?> <?php echo htmlspecialchars($mat['satuan'] ?? 'Pcs'); ?>
                        </span>
                    </div>

                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-start mb-1">
                                <h3 class="font-bold text-sm text-slate-800 line-clamp-1"><?php echo htmlspecialchars($mat['nama_material'] ?? 'Tanpa Nama'); ?></h3>
                            </div>
                            <p class="text-xs text-[#2991cc] font-bold mb-3"><?php echo htmlspecialchars($mat['kode_material'] ?? ($mat['id_material'] ?? '-')); ?></p>
                            
                            <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl mb-4 border border-slate-100">
                                <div><span class="text-slate-400">Kategori:</span> <?php echo htmlspecialchars($mat['kategori'] ?? '-'); ?></div>
                                <div><span class="text-slate-400">Jenis:</span> <?php echo htmlspecialchars($mat['jenis_stok'] ?? '-'); ?></div>
                                <div><span class="text-slate-400">Pergerakan:</span> <?php echo htmlspecialchars($mat['pergerakan'] ?? '-'); ?></div>
                                <div>
                                    <span class="text-slate-400">Kondisi:</span> 
                                    <span class="<?php echo (($mat['kondisi'] ?? '') === 'Rusak') ? 'text-rose-600 font-bold' : 'text-emerald-600 font-bold'; ?>">
                                        <?php echo htmlspecialchars($mat['kondisi'] ?? 'Baik'); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-between items-center text-xs">
                            <span class="text-slate-500 font-medium truncate max-w-[130px]" title="<?php echo htmlspecialchars($mat['lokasi_gudang'] ?? ($mat['gudang'] ?? $selectedGudang)); ?>">
                                <i class="fa-solid fa-warehouse mr-1 text-[#2991cc]"></i> 
                                <?php echo htmlspecialchars($mat['lokasi_gudang'] ?? ($mat['gudang'] ?? $selectedGudang)); ?>
                            </span>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
    <a href="edit_material.php?id=<?php echo urlencode($mat['id']); ?>" class="bg-amber-50 text-amber-700 hover:bg-amber-500 hover:text-white px-3 py-1.5 rounded-lg font-bold transition shadow-sm text-xs">
        <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
    </a>
    <a href="detail_material.php?id=<?php echo urlencode($mat['id']); ?>" class="bg-sky-50 text-[#2991cc] hover:bg-[#2991cc] hover:text-white px-3 py-1.5 rounded-lg font-bold transition shadow-sm text-xs">
        <i class="fa-solid fa-circle-info mr-1"></i> Detail
    </a>
</div>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full bg-slate-50 rounded-2xl p-12 text-center border border-slate-200">
                    <i class="fa-solid fa-boxes-stacked text-4xl text-slate-300 mb-3"></i>
                    <p class="text-slate-500 text-sm font-medium">Tidak ada data material yang sesuai filter di Gudang <?php echo htmlspecialchars($selectedGudang); ?>.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php 
include 'layout/footer.html'; 
?>