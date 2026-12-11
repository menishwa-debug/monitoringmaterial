<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';
include 'log_helper.php';

$pesan = "";
$status = "";

$isStaff = is_staff();
$userGudang = get_user_gudang();

// Ambil data sesi untuk info PIC / Staff yang aktif
$nama_user = $_SESSION['nama'] ?? 'Administrator';
$lokasi_user = $_SESSION['lokasi_gudang'] ?? 'Bandung (Kantor Induk)';
$role_user = get_user_role();

// Logika Hapus Material (Staff hanya boleh menghapus material dari gudangnya sendiri)
if (isset($_GET['hapus'])) {
    $id_material = (int)$_GET['hapus'];
    try {
        $stmtCheck = $pdo->prepare("SELECT * FROM tb_material WHERE id = ?");
        $stmtCheck->execute([$id_material]);
        $matData = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($matData) {
            if ($isStaff && !material_matches_gudang($matData, $userGudang)) {
                $pesan = "Akses ditolak: Anda hanya dapat menghapus material milik Gudang $userGudang.";
                $status = "error";
            } else {
                $stmtDel = $pdo->prepare("DELETE FROM tb_material WHERE id = ?");
                $stmtDel->execute([$id_material]);

                $user_login = $_SESSION['username'] ?? $_SESSION['user'] ?? 'Administrator';
                catat_log_dan_notif($pdo, $user_login, 'HAPUS MATERIAL', 'Menghapus material: ' . ($matData['nama_material'] ?? '') . ' (' . ($matData['gudang'] ?? '') . ')');

                $pesan = "Data material berhasil dihapus!";
                $status = "success";
            }
        }
    } catch (Exception $e) {
        $pesan = "Gagal menghapus material: " . $e->getMessage();
        $status = "error";
    }
}

// Ambil daftar pilihan gudang untuk filter modal PDF
try {
    if ($isStaff) {
        $daftar_gudang = [$userGudang];
    } else {
        $stmtGudangList = $pdo->query("SELECT DISTINCT gudang FROM tb_material WHERE gudang IS NOT NULL AND gudang != '' ORDER BY gudang ASC");
        $daftar_gudang = $stmtGudangList->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Exception $e) {
    $daftar_gudang = [];
}

// Logika Pencarian & Menampilkan Data Tabel (Dibatasi per gudang untuk Staff)
$search = trim($_GET['search'] ?? '');
$filter = trim($_GET['filter'] ?? '');
try {
    $conditions = [];
    $params = [];

    if ($isStaff) {
        list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($userGudang);
        $conditions[] = $gudangWhereSql;
        $params = array_merge($params, $gudangWhereParams);
    }

    if (!empty($search)) {
        $conditions[] = "(kode_material LIKE ? OR nama_material LIKE ? OR lokasi_gudang LIKE ? OR gudang LIKE ? OR kategori LIKE ?)";
        $keyword = "%$search%";
        array_push($params, $keyword, $keyword, $keyword, $keyword, $keyword);
    }

    if ($filter === 'low') {
        $conditions[] = "saldo_akhir < 5";
    }

    $sql = "SELECT * FROM tb_material";
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $materials = [];
}

include 'layout/header.html';
?>

<!-- Kartu Utama Master Data -->
<div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6 mb-8">
    
    <!-- Header & Aksi Atas -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4 pb-6 border-b border-slate-100">
        <div>
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
                <i class="fa-solid fa-database text-[#2991cc] mr-2"></i> Master Data Material PT XYZ
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                <?php if ($isStaff): ?>
                    Menampilkan inventaris material khusus wilayah <strong class="text-[#0d88a8]">Gudang <?php echo htmlspecialchars($userGudang); ?></strong>.
                <?php else: ?>
                    Menampilkan seluruh inventaris material lengkap dengan mutasi stok dan dokumentasi.
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Bar Pencarian & Tombol Aksi -->
        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            <form action="" method="GET" class="flex w-full md:w-auto items-center">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari kode, nama, atau gudang..." class="px-4 py-2 border border-slate-300 rounded-lg text-xs focus:outline-none focus:border-[#2991cc] transition w-full md:w-56 font-medium">
                <button type="submit" class="bg-[#2991cc] hover:bg-sky-600 text-white px-4 py-2 rounded-lg text-xs font-bold transition ml-1.5 shadow-sm">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>

            <!-- Tombol Pemicu Modal Laporan PDF -->
            <button onclick="openPdfModal()" class="bg-rose-600 hover:bg-rose-700 text-white font-extrabold px-4 py-2 rounded-lg text-xs shadow transition flex items-center space-x-1.5 whitespace-nowrap">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Cetak PDF</span>
            </button>

            <!-- Tombol Tambah Material -->
            <a href="tambah_material.php" class="bg-[#ffd52c] hover:bg-[#ffc107] text-slate-900 font-extrabold px-4 py-2 rounded-lg text-xs shadow transition flex items-center space-x-1.5 whitespace-nowrap">
                <i class="fa-solid fa-circle-plus"></i>
                <span>Tambah</span>
            </a>
        </div>
    </div>

    <?php if (!empty($pesan)): ?>
        <div class="mb-6 p-4 rounded-lg text-xs font-semibold flex items-center space-x-2 <?php echo ($status === 'success') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
            <i class="fa-solid <?php echo ($status === 'success') ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-red-500'; ?> text-base"></i>
            <span><?php echo $pesan; ?></span>
        </div>
    <?php endif; ?>

    <!-- Tabel Data Material Lengkap (Termasuk Saldo Awal, Masuk, Keluar) -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse border border-slate-200 text-[11px]">
            <thead>
                <tr class="bg-[#2991cc] text-white uppercase tracking-wider border-b border-slate-200">
                    <th class="p-2 border-r border-slate-200 text-center font-bold">Foto</th>
                    <th class="p-2 border-r border-slate-200 font-bold">ID / Kode</th>
                    <th class="p-2 border-r border-slate-200 font-bold">Nama & Deskripsi</th>
                    <th class="p-2 border-r border-slate-200 text-center font-bold">Satuan</th>
                    <th class="p-2 border-r border-slate-200 text-center font-bold bg-sky-800">Awal</th>
                    <th class="p-2 border-r border-slate-200 text-center font-bold bg-emerald-700">Masuk</th>
                    <th class="p-2 border-r border-slate-200 text-center font-bold bg-amber-700">Keluar</th>
                    <th class="p-2 border-r border-slate-200 text-center font-bold bg-sky-900">Akhir</th>
                    <th class="p-2 border-r border-slate-200 font-bold">Gudang / Lokasi</th>
                    <th class="p-2 border-r border-slate-200 text-center font-bold">Pergerakan</th>
                    <th class="p-2 text-center font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-slate-700">
                <?php if (!empty($materials) && count($materials) > 0): ?>
                    <?php foreach ($materials as $row): ?>
                    <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                        <!-- Foto -->
                        <td class="p-2 border-r border-slate-200 text-center">
                            <?php if (!empty($row['dokumentasi_material']) && file_exists('./uploads/' . $row['dokumentasi_material'])): ?>
                                <img src="./uploads/<?php echo htmlspecialchars($row['dokumentasi_material']); ?>" alt="Foto" class="w-8 h-8 object-cover rounded-md shadow-sm border border-slate-200 mx-auto">
                            <?php else: ?>
                                <div class="w-8 h-8 bg-slate-100 rounded-md flex items-center justify-center text-slate-400 border border-slate-200 mx-auto">
                                    <i class="fa-solid fa-image text-[10px]"></i>
                                </div>
                            <?php endif; ?>
                        </td>

                        <!-- ID / Kode -->
                        <td class="p-2 border-r border-slate-200 font-bold text-slate-900">
                            <div><?php echo htmlspecialchars($row['id_material'] ?? '-'); ?></div>
                            <div class="text-[10px] text-slate-500 font-normal"><?php echo htmlspecialchars($row['kode_material'] ?? ''); ?></div>
                        </td>

                        <!-- Nama & Deskripsi -->
                        <td class="p-2 border-r border-slate-200 font-medium text-slate-800 max-w-xs">
                            <?php echo htmlspecialchars($row['nama_material'] ?? '-'); ?>
                        </td>

                        <!-- Satuan -->
                        <td class="p-2 border-r border-slate-200 text-center"><?php echo htmlspecialchars($row['satuan'] ?? 'Unit'); ?></td>

                        <!-- Saldo Awal -->
                        <td class="p-2 border-r border-slate-200 text-center font-semibold text-slate-600 bg-sky-50/50">
                            <?php echo htmlspecialchars($row['saldo_awal'] ?? 0); ?>
                        </td>

                        <!-- Masuk -->
                        <td class="p-2 border-r border-slate-200 text-center font-bold text-emerald-600 bg-emerald-50/30">
                            +<?php echo htmlspecialchars($row['masuk'] ?? 0); ?>
                        </td>

                        <!-- Keluar -->
                        <td class="p-2 border-r border-slate-200 text-center font-bold text-amber-600 bg-amber-50/30">
                            -<?php echo htmlspecialchars($row['keluar'] ?? 0); ?>
                        </td>

                        <!-- Saldo Akhir -->
                        <td class="p-2 border-r border-slate-200 text-center font-black text-sky-700 bg-sky-50 text-xs">
                            <?php echo htmlspecialchars($row['saldo_akhir'] ?? 0); ?>
                        </td>

                        <!-- Gudang / Lokasi -->
                        <td class="p-2 border-r border-slate-200">
                            <div class="font-bold text-slate-800"><?php echo htmlspecialchars($row['gudang'] ?? '-'); ?></div>
                            <div class="text-[10px] text-[#2991cc]"><?php echo htmlspecialchars($row['lokasi_gudang'] ?? ''); ?></div>
                        </td>

                        <!-- Pergerakan -->
                        <td class="p-2 border-r border-slate-200 text-center">
                            <?php 
                                $mov = $row['pergerakan'] ?? 'Normal';
                                $badgeColor = 'bg-slate-100 text-slate-700';
                                if(stripos($mov, 'Fast') !== false) $badgeColor = 'bg-emerald-100 text-emerald-700';
                                if(stripos($mov, 'Slow') !== false) $badgeColor = 'bg-amber-100 text-amber-700';
                                if(stripos($mov, 'Dead') !== false) $badgeColor = 'bg-red-100 text-red-700';
                            ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $badgeColor; ?>">
                                <?php echo htmlspecialchars($mov); ?>
                            </span>
                        </td>

                        <!-- Aksi -->
                        <td class="p-2 text-center">
                            <div class="flex items-center justify-center space-x-1">
                                <a href="detail_material.php?id=<?php echo $row['id']; ?>" class="bg-sky-100 text-[#2991cc] hover:bg-[#2991cc] hover:text-white px-2 py-1 rounded font-bold transition text-[10px]">Detail</a>
                                <a href="master_data.php?hapus=<?php echo $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus data ini?');" class="bg-red-50 text-red-600 hover:bg-red-600 hover:text-white px-2 py-1 rounded font-bold transition text-[10px]">Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="11" class="p-8 text-center text-slate-400 font-medium">Tidak ada data material ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Pilihan Cetak PDF -->
<div id="pdfModal" class="fixed inset-0 bg-slate-950/60 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-2xl p-6 max-w-md w-full mx-4 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h3 class="text-sm font-black uppercase tracking-wide text-slate-800 flex items-center">
                <i class="fa-solid fa-file-pdf text-rose-600 mr-2 text-base"></i> Cetak Laporan PDF Material
            </h3>
            <button onclick="closePdfModal()" class="text-slate-400 hover:text-slate-600 text-sm font-bold"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="export_pdf.php" method="GET" target="_blank" class="space-y-4">
            <?php if ($isStaff): ?>
                <input type="hidden" name="target" value="gudang">
                <input type="hidden" name="nama_gudang" value="<?php echo htmlspecialchars($userGudang); ?>">
                <div class="p-3 bg-[#e6f5f9] border border-cyan-200 rounded-xl text-xs text-slate-700">
                    <p class="font-bold text-[#0d88a8] mb-0.5"><i class="fa-solid fa-warehouse mr-1"></i> Cakupan Laporan: Gudang <?php echo htmlspecialchars($userGudang); ?></p>
                    <p class="text-[11px] text-slate-500">Laporan PDF hanya mencakup data material dari wilayah gudang Anda.</p>
                </div>
            <?php else: ?>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Pilih Cakupan Laporan:</label>
                <div class="space-y-2">
                    <label class="flex items-center p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100 transition">
                        <input type="radio" name="target" value="semua" checked class="text-[#2991cc] focus:ring-[#2991cc]" onchange="toggleGudangSelect(false)">
                        <span class="ml-3 text-xs font-bold text-slate-800">Keseluruhan Gudang PT XYZ</span>
                    </label>
                    <label class="flex items-center p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100 transition">
                        <input type="radio" name="target" value="gudang" class="text-[#2991cc] focus:ring-[#2991cc]" onchange="toggleGudangSelect(true)">
                        <span class="ml-3 text-xs font-bold text-slate-800">Per Wilayah Gudang Tertentu</span>
                    </label>
                </div>
            </div>

            <!-- Dropdown Pilihan Gudang -->
            <div id="gudangSelectContainer" class="hidden">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Pilih Nama Gudang:</label>
                <select name="nama_gudang" class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-medium focus:outline-none focus:border-[#2991cc]">
                    <?php foreach ($daftar_gudang as $g): ?>
                        <option value="<?php echo htmlspecialchars($g); ?>"><?php echo htmlspecialchars($g); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="pt-2 flex space-x-2">
                <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-extrabold py-3 rounded-xl text-xs shadow transition flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-download"></i>
                    <span>Download PDF Sekarang</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openPdfModal() {
        document.getElementById('pdfModal').classList.remove('hidden');
    }
    function closePdfModal() {
        document.getElementById('pdfModal').classList.add('hidden');
    }
    function toggleGudangSelect(show) {
        const container = document.getElementById('gudangSelectContainer');
        if(show) {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }
</script>

<?php include 'layout/footer.html'; ?>