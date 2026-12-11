<?php
require_once 'auth_helper.php';
require_admin('gudang.php');
include 'database.php';

// Logika Hapus Pengguna
$pesan = "";
$status = "";
if (isset($_GET['hapus'])) {
    $id_user = $_GET['hapus'];
    try {
        $stmtDel = $pdo->prepare("DELETE FROM tb_pengguna WHERE id = ? OR nip = ?");
        $stmtDel->execute([$id_user, $id_user]);
        $pesan = "Pengguna berhasil dihapus!";
        $status = "success";
    } catch (Exception $e) {
        $pesan = "Gagal menghapus pengguna.";
        $status = "error";
    }
}

// Logika Pencarian
$search = trim($_GET['search'] ?? '');
try {
    if (!empty($search)) {
        $stmtUsers = $pdo->prepare("SELECT * FROM tb_pengguna WHERE nama_lengkap LIKE ? OR username LIKE ? OR lokasi_gudang LIKE ? ORDER BY id DESC");
        $stmtUsers->execute(["%$search%", "%$search%", "%$search%"]);
    } else {
        $stmtUsers = $pdo->query("SELECT * FROM tb_pengguna ORDER BY id DESC");
    }
    $usersList = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
    $totalUsers = count($usersList);
} catch (Exception $e) {
    $usersList = [];
    $totalUsers = 0;
}

include 'layout/header.html';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
            Pengguna <span class="text-slate-400 text-sm font-semibold lowercase tracking-normal">Data Pengguna</span>
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">Kelola data seluruh akun pengelola inventaris gudang PT XYZ.</p>
    </div>
    <div class="text-xs text-slate-400 font-medium">
        <i class="fa-solid fa-house text-slate-400 mr-1"></i> Home &gt; <span class="text-slate-700 font-bold">Data Pengguna</span>
    </div>
</div>

<?php if (!empty($pesan)): ?>
    <div class="mb-6 p-4 rounded-lg text-xs font-semibold flex items-center space-x-2 <?php echo ($status === 'success') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
        <i class="fa-solid <?php echo ($status === 'success') ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-red-500'; ?> text-base"></i>
        <span><?php echo $pesan; ?></span>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6 mb-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Daftar Pengguna Sistem</h2>
        </div>
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <form action="" method="GET" class="flex items-center space-x-2 w-full sm:w-auto">
                <span class="text-xs font-bold text-slate-600">Search:</span>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari nama/username/lokasi..." class="border border-slate-300 rounded-lg px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-[#2991cc] transition w-full sm:w-48">
            </form>

            <a href="tambah_pengguna.php" class="w-full sm:w-auto bg-[#2991cc] hover:bg-sky-600 text-white font-bold px-4 py-2 rounded-lg text-xs shadow transition flex items-center justify-center space-x-1.5">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Pengguna Baru</span>
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse border border-slate-200">
            <thead>
                <tr class="bg-slate-50 text-slate-700 text-xs uppercase tracking-wider border-b border-slate-200">
                    <th class="p-3 border-r border-slate-200 w-12 text-center font-bold">NO</th>
                    <th class="p-3 border-r border-slate-200 font-bold">NAMA</th>
                    <th class="p-3 border-r border-slate-200 font-bold">USERNAME</th>
                    <th class="p-3 border-r border-slate-200 font-bold">LOKASI GUDANG</th>
                    <th class="p-3 border-r border-slate-200 font-bold">LEVEL</th>
                    <th class="p-3 border-r border-slate-200 w-28 text-center font-bold">FOTO</th>
                    <th class="p-3 text-center w-28 font-bold">OPSI</th>
                </tr>
            </thead>
            <tbody class="text-xs text-slate-600">
                <?php if ($totalUsers > 0): ?>
                    <?php $no = 1; foreach ($usersList as $usr): 
                        // Tentukan parameter unik (id atau nip)
                        $identifier = !empty($usr['id']) ? $usr['id'] : ($usr['nip'] ?? '');
                    ?>
                    <tr class="hover:bg-slate-50 transition border-b border-slate-200">
                        <td class="p-3 border-r border-slate-200 text-center font-semibold text-slate-700"><?php echo $no++; ?></td>
                        
                        <td class="p-3 border-r border-slate-200 font-bold text-slate-800">
                            <?php 
                            $cleanName = preg_replace('/\s*\(.*?\)/', '', $usr['nama_lengkap'] ?? '');
                            echo htmlspecialchars(trim($cleanName)); 
                            ?>
                        </td>
                        
                        <td class="p-3 border-r border-slate-200 font-mono text-slate-600">
                            <?php echo htmlspecialchars($usr['username'] ?? '-'); ?>
                        </td>
                        
                        <td class="p-3 border-r border-slate-200 font-medium text-slate-700">
                            <?php 
                            $lokasiGudang = $usr['lokasi_gudang'] ?? '';
                            if (empty($lokasiGudang) || $lokasiGudang === '-') {
                                preg_match('/\((.*?)\)/', $usr['nama_lengkap'], $match);
                                $lokasiGudang = $match[1] ?? 'Pusat / Admin';
                            }
                            echo htmlspecialchars($lokasiGudang);
                            ?>
                        </td>

                        <td class="p-3 border-r border-slate-200">
                            <span class="px-2.5 py-1 rounded text-[11px] font-bold capitalize <?php echo (strtolower($usr['role'] ?? '') === 'admin') ? 'bg-sky-100 text-[#2991cc]' : 'bg-slate-100 text-slate-700'; ?>">
                                <?php echo htmlspecialchars($usr['role'] ?? 'Staff'); ?>
                            </span>
                        </td>
                        
                        <td class="p-3 border-r border-slate-200 text-center">
                            <?php if (!empty($usr['foto_profil']) && file_exists('./uploads/' . $usr['foto_profil'])): ?>
                                <img src="./uploads/<?php echo htmlspecialchars($usr['foto_profil']); ?>" alt="Foto" class="w-14 h-14 rounded-xl object-cover mx-auto border shadow-sm">
                            <?php else: ?>
                                <div class="w-14 h-14 bg-amber-500 text-white rounded-xl flex items-center justify-center font-bold mx-auto shadow-sm text-lg">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        
                        <td class="p-3 text-center">
                            <div class="flex items-center justify-center space-x-1.5">
                                <a href="edit_pengguna.php?id=<?php echo $identifier; ?>" class="bg-amber-400 hover:bg-amber-500 text-slate-900 p-2 rounded text-xs transition shadow-sm inline-flex items-center justify-center" title="Edit Pengguna">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <a href="kelola_pengguna.php?hapus=<?php echo $identifier; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');" class="bg-red-500 hover:bg-red-600 text-white p-2 rounded text-xs transition shadow-sm inline-flex items-center justify-center" title="Hapus Pengguna">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="p-6 text-center text-slate-400">Belum ada data pengguna ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-2">
        <div>
            Showing 1 to <?php echo $totalUsers; ?> of <?php echo $totalUsers; ?> entries
        </div>
        <div class="flex items-center space-x-1">
            <button class="px-3 py-1 bg-slate-100 text-slate-400 rounded border border-slate-200 cursor-not-allowed">Previous</button>
            <span class="px-3 py-1 bg-[#2991cc] text-white rounded font-bold">1</span>
            <button class="px-3 py-1 bg-slate-100 text-slate-400 rounded border border-slate-200 cursor-not-allowed">Next</button>
        </div>
    </div>
</div>

<?php 
include 'layout/footer.html'; 
?>