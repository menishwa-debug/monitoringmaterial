<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';
include 'log_helper.php';
include 'material_photo_helper.php';

// Ambil ID dari berbagai kemungkinan nama parameter di URL
$id = $_GET['id'] ?? $_GET['id_data'] ?? $_GET['id_material'] ?? null;

if (!$id) {
    header("Location: master_data.php");
    exit();
}

try {
    // Cek struktur kolom tabel tb_material secara otomatis
    $columnsQuery = $pdo->query("SHOW COLUMNS FROM tb_material");
    $existingColumns = $columnsQuery->fetchAll(PDO::FETCH_COLUMN);

    $mat = false;

    // Cari berdasarkan kolom primary key yang mungkin ada
    foreach (['id', 'id_data', 'id_material', 'no_material'] as $col) {
        if (in_array($col, $existingColumns)) {
            $stmt = $pdo->prepare("SELECT * FROM tb_material WHERE $col = ?");
            $stmt->execute([$id]);
            $mat = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($mat) break;
        }
    }

    // Jika masih tidak ketemu, ambil baris berdasarkan nomor urut (index) jika $id berupa angka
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

// Jika data tetap tidak ditemukan, baru kembalikan ke master_data.php
if (!$mat) {
    header("Location: master_data.php");
    exit();
}

$isStaff = is_staff();
$userGudang = get_user_gudang();

// Batasi akses Staff hanya untuk material di gudang miliknya
if ($isStaff && !material_matches_gudang($mat, $userGudang)) {
    render_access_denied(
        "Akun Staff Anda hanya dapat mengubah material di Gudang {$userGudang}. Material ini berada di wilayah gudang lain.",
        'gudang.php',
        "Buka Gudang {$userGudang}"
    );
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kode_material   = trim($_POST['kode_material'] ?? '');
    $nama_material   = trim($_POST['nama_material'] ?? '');
    // Paksa lokasi gudang tetap ke gudang Staff jika login sebagai Staff
    $gudang_input    = $isStaff ? $userGudang : normalize_gudang(trim($_POST['lokasi_gudang'] ?? ''));
    $lokasi_spesifik = trim($_POST['lokasi_spesifik'] ?? '');
    $lokasi_gudang_db = $lokasi_spesifik !== '' ? $lokasi_spesifik : $gudang_input;
    $kategori        = trim($_POST['kategori'] ?? '');

    // Perhitungan otomatis stok
    $saldo_awal      = (int)($_POST['saldo_awal'] ?? 0);
    $barang_masuk    = (int)($_POST['barang_masuk'] ?? 0);
    $barang_keluar   = (int)($_POST['barang_keluar'] ?? 0);
    $saldo_akhir     = ($saldo_awal + $barang_masuk) - $barang_keluar;
    if ($saldo_akhir < 0) $saldo_akhir = 0;

    $satuan          = trim($_POST['satuan'] ?? '');
    $pergerakan      = trim($_POST['pergerakan'] ?? '');
    $umur_material   = trim($_POST['umur_material'] ?? '');
    $kondisi         = trim($_POST['kondisi'] ?? '');
    $syncSameCode    = !empty($_POST['sync_same_code']);
    $resetToCategory = !empty($_POST['reset_to_category']);

    $oldPhoto = '';
    foreach (['foto', 'dokumentasi_foto', 'dokumentasi_material', 'foto_material'] as $fCol) {
        if (!empty($mat[$fCol])) {
            $oldPhoto = $mat[$fCol];
            break;
        }
    }

    $nama_file_foto = $oldPhoto;
    $uploadedNewPhoto = false;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['foto']['tmp_name'];
        $fileName = $_FILES['foto']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . '_' . bin2hex(random_bytes(4)) . '_' . $fileName) . '.' . $fileExtension;
            $uploadFileDir = './uploads/';
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            $dest_path = $uploadFileDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $nama_file_foto = $newFileName;
                $uploadedNewPhoto = true;
            }
        } else {
            $message = "Format foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.";
        }
    } elseif ($resetToCategory) {
        $nama_file_foto = get_default_material_photo($kategori);
    } elseif (empty($nama_file_foto)) {
        $nama_file_foto = get_default_material_photo($kategori);
    }

    if ($message === '') {
        try {
            $whereCol = in_array('id', $existingColumns) ? 'id' : (in_array('id_data', $existingColumns) ? 'id_data' : 'kode_material');
            $currentIdVal = $mat[$whereCol] ?? $id;

            // Bangun UPDATE hanya untuk kolom yang benar-benar ada di tb_material
            $fieldCandidates = [
                'no_material'          => $kode_material,
                'kode_material'        => $kode_material,
                'deskripsi_material'   => $nama_material,
                'nama_material'        => $nama_material,
                'gudang'               => $gudang_input,
                'lokasi_gudang'        => $lokasi_gudang_db,
                'lokasi_spesifik'      => $lokasi_spesifik,
                'kategori'             => $kategori,
                'saldo_awal'           => $saldo_awal,
                'masuk'                => $barang_masuk,
                'barang_masuk'         => $barang_masuk,
                'keluar'               => $barang_keluar,
                'barang_keluar'        => $barang_keluar,
                'saldo_akhir'          => $saldo_akhir,
                'stock'                => $saldo_akhir,
                'satuan'               => $satuan,
                'sat'                  => $satuan,
                'pergerakan'           => $pergerakan,
                'umur_material'        => $umur_material,
                'kondisi'              => $kondisi,
                'foto'                 => $nama_file_foto,
                'dokumentasi_material' => $nama_file_foto,
            ];

            $setParts = [];
            $params = [];
            foreach ($fieldCandidates as $col => $val) {
                if (in_array($col, $existingColumns, true)) {
                    $setParts[] = "$col = ?";
                    $params[] = $val;
                }
            }
            $params[] = $currentIdVal;

            $stmtUp = $pdo->prepare("UPDATE tb_material SET " . implode(', ', $setParts) . " WHERE $whereCol = ?");
            $stmtUp->execute($params);

            // Hapus foto lama dengan aman (hanya jika bukan foto kategori & tidak dipakai baris lain)
            if (($uploadedNewPhoto || $resetToCategory) && $oldPhoto !== $nama_file_foto) {
                safe_delete_material_photo($pdo, $oldPhoto, (int) ($mat['id'] ?? 0));
            }

            // Sinkronkan foto baru ke semua material dengan kode_material yang sama jika diminta
            if ($uploadedNewPhoto && $syncSameCode && $kode_material !== '' && in_array('dokumentasi_material', $existingColumns, true)) {
                if ($isStaff) {
                    list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($userGudang);
                    $stmtSync = $pdo->prepare("UPDATE tb_material SET dokumentasi_material = ? WHERE kode_material = ? AND ($gudangWhereSql)");
                    $stmtSync->execute(array_merge([$nama_file_foto, $kode_material], $gudangWhereParams));
                } else {
                    $stmtSync = $pdo->prepare("UPDATE tb_material SET dokumentasi_material = ? WHERE kode_material = ?");
                    $stmtSync->execute([$nama_file_foto, $kode_material]);
                }
            }

            $user_login = $_SESSION['nama'] ?? $_SESSION['user'] ?? 'Administrator';
            catat_log_dan_notif($pdo, $user_login, 'EDIT', 'Material diperbarui: ' . $kode_material . ' (' . $nama_material . ')');

            header("Location: detail_material.php?id=" . urlencode((string) $currentIdVal));
            exit();
        } catch (Exception $e) {
            $message = "Gagal memperbarui data: " . $e->getMessage();
        }
    }
}

include 'layout/header.html';
?>

<div class="max-w-5xl mx-auto bg-gray-800 rounded-2xl shadow-2xl p-8 border border-gray-700 text-gray-100 my-6">
    <div class="text-xs text-yellow-400 mb-2 font-medium">Beranda / Master Data / Edit Material</div>
    <h1 class="text-2xl font-extrabold tracking-wide mb-6 text-white">Form Edit Material</h1>

    <?php if(!empty($message)): ?>
        <div class="mb-4 bg-red-600 text-white p-3 rounded-xl text-sm font-medium"><?php echo $message; ?></div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">ID / Kode Material</label>
                <input type="text" name="kode_material" value="<?php echo htmlspecialchars($mat['no_material'] ?? $mat['kode_material'] ?? ''); ?>" required class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Deskripsi / Nama Material</label>
                <input type="text" name="nama_material" value="<?php echo htmlspecialchars($mat['deskripsi_material'] ?? $mat['nama_material'] ?? ''); ?>" required class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none text-sm">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Lokasi Gudang</label>
                    <?php if ($isStaff): ?>
                        <input type="hidden" name="lokasi_gudang" value="<?php echo htmlspecialchars($userGudang); ?>">
                        <input type="text" value="Gudang <?php echo htmlspecialchars($userGudang); ?> (Terkunci)" disabled class="w-full bg-gray-900/70 border border-gray-700 rounded-xl px-4 py-3 text-gray-400 text-sm cursor-not-allowed">
                    <?php else: ?>
                        <select name="lokasi_gudang" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none text-sm">
                            <?php 
                            $gudangs = get_gudang_list();
                            $currGudang = $mat['gudang'] ?? $mat['lokasi_gudang'] ?? 'Bandung';
                            foreach($gudangs as $g) {
                                $sel = (strcasecmp(normalize_gudang($currGudang), $g) === 0) ? 'selected' : '';
                                echo "<option value=\"$g\" $sel>$g</option>";
                            }
                            ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Lokasi Spesifik / Zona</label>
                    <input type="text" name="lokasi_spesifik" value="<?php echo htmlspecialchars($mat['lokasi_spesifik'] ?? $mat['lokasi_gudang'] ?? ''); ?>" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none text-sm">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Kategori</label>
                    <input type="text" name="kategori" value="<?php echo htmlspecialchars($mat['kategori'] ?? $mat['tipe_material'] ?? ''); ?>" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Satuan</label>
                    <input type="text" name="satuan" value="<?php echo htmlspecialchars($mat['satuan'] ?? $mat['sat'] ?? 'Pcs'); ?>" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none text-sm">
                </div>
            </div>

            <!-- Input Saldo Awal, Masuk, Keluar -->
            <div class="grid grid-cols-3 gap-3 bg-gray-900/60 p-4 rounded-xl border border-gray-700">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Saldo Awal</label>
                    <input type="number" name="saldo_awal" value="<?php echo htmlspecialchars($mat['saldo_awal'] ?? $mat['stock'] ?? 0); ?>" min="0" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-emerald-400 mb-1">Barang Masuk</label>
                    <input type="number" name="barang_masuk" value="<?php echo htmlspecialchars($mat['masuk'] ?? $mat['barang_masuk'] ?? 0); ?>" min="0" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-rose-400 mb-1">Barang Keluar</label>
                    <input type="number" name="barang_keluar" value="<?php echo htmlspecialchars($mat['keluar'] ?? $mat['barang_keluar'] ?? 0); ?>" min="0" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Pergerakan</label>
                    <select name="pergerakan" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm">
                        <?php 
                        $pergs = ['Normal', 'Fast Moving', 'Medium', 'Slow Moving', 'Dead Moving', 'Non Moving'];
                        $currPerg = $mat['pergerakan'] ?? 'Normal';
                        foreach($pergs as $p) {
                            $sel = ($currPerg === $p) ? 'selected' : '';
                            echo "<option value=\"$p\" $sel>$p</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Umur Material</label>
                    <input type="text" name="umur_material" value="<?php echo htmlspecialchars($mat['umur_material'] ?? ''); ?>" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-400 mb-1">Kondisi</label>
                    <select name="kondisi" class="w-full bg-gray-900 border border-gray-700 rounded-xl px-3 py-2 text-white text-sm">
                        <?php 
                        $conds = ['Baik', 'Layak Pakai', 'Rusak Ringan', 'Rusak Berat', 'Rusak'];
                        $currCond = trim((string) ($mat['kondisi'] ?? 'Baik'));
                        if ($currCond !== '' && !in_array($currCond, $conds, true)) {
                            $conds[] = $currCond;
                        }
                        foreach($conds as $c) {
                            $sel = ($currCond === $c) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($c) . "\" $sel>" . htmlspecialchars($c) . "</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 flex flex-col items-center space-y-4">
            <div class="w-full h-56 bg-gray-900 rounded-xl relative overflow-hidden border border-gray-700 shadow flex items-center justify-center">
                <?php 
                    $fotoFile = '';
                    foreach (['foto', 'dokumentasi_foto', 'dokumentasi_material', 'foto_material'] as $fCol) {
                        if (!empty($mat[$fCol])) {
                            $fotoFile = $mat[$fCol];
                            break;
                        }
                    }
                    $isCategoryDefault = is_default_category_photo($fotoFile);
                ?>
                <?php if (!empty($fotoFile) && file_exists('./uploads/' . $fotoFile)): ?>
                    <img id="previewImg" src="./uploads/<?php echo htmlspecialchars($fotoFile); ?>" alt="Foto" class="w-full h-full object-cover">
                    <span id="photoBadge" class="absolute top-3 left-3 text-[10px] font-bold px-2.5 py-1 rounded-full shadow <?php echo $isCategoryDefault ? 'bg-sky-900/90 text-sky-200 border border-sky-500/40' : 'bg-emerald-900/90 text-emerald-200 border border-emerald-500/40'; ?>">
                        <?php echo $isCategoryDefault ? 'Foto Kategori Default' : 'Foto Khusus Material'; ?>
                    </span>
                <?php else: ?>
                    <div id="defaultIllustration" class="w-full h-full bg-gradient-to-b from-blue-400 to-green-500 flex flex-col items-center justify-center relative">
                        <i class="fa-solid fa-camera text-3xl text-gray-700 z-10 mb-1"></i>
                        <span class="text-xs font-bold text-gray-700 z-10">Belum ada foto</span>
                    </div>
                    <img id="previewImg" src="#" alt="Preview" class="hidden w-full h-full object-cover absolute inset-0 z-20">
                <?php endif; ?>
            </div>

            <input type="file" name="foto" id="fileInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewImage(event)">
            <button type="button" onclick="document.getElementById('fileInput').click();" class="bg-gray-700 hover:bg-gray-600 text-white px-6 py-2.5 rounded-xl text-xs font-semibold shadow transition flex items-center space-x-2">
                <i class="fa-solid fa-camera text-yellow-400"></i>
                <span>Ganti / Unggah Foto Baru</span>
            </button>

            <div class="w-full bg-gray-900/70 border border-gray-700 rounded-xl p-3.5 space-y-2.5 text-xs text-gray-300">
                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="sync_same_code" value="1" class="mt-0.5 rounded border-gray-600 bg-gray-800 text-sky-500 focus:ring-sky-500">
                    <span>
                        <strong class="text-white block">Terapkan foto baru ke kode material yang sama</strong>
                        <span class="text-[11px] text-gray-400">
                            <?php echo $isStaff ? ('Menyinkronkan foto untuk kode yang sama di Gudang ' . htmlspecialchars($userGudang) . '.') : 'Menyinkronkan foto untuk kode yang sama di seluruh gudang.'; ?>
                        </span>
                    </span>
                </label>

                <?php if (!$isCategoryDefault && !empty($fotoFile)): ?>
                <label class="flex items-start gap-2.5 cursor-pointer pt-2 border-t border-gray-700/80">
                    <input type="checkbox" name="reset_to_category" value="1" class="mt-0.5 rounded border-gray-600 bg-gray-800 text-amber-500 focus:ring-amber-500">
                    <span>
                        <strong class="text-amber-300 block">Kembalikan ke foto default kategori</strong>
                        <span class="text-[11px] text-gray-400">Hapus foto khusus dan gunakan gambar kategori bawaan.</span>
                    </span>
                </label>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-span-full pt-6 border-t border-gray-700 flex justify-end space-x-4">
            <a href="detail_material.php?id=<?php echo $id; ?>" class="bg-gray-700 hover:bg-gray-600 text-white px-6 py-2 rounded-lg text-sm font-semibold shadow">Cancel</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-2 rounded-lg text-sm font-semibold shadow">Update</button>
        </div>
    </form>
</div>

<script>
function previewImage(event) {
    const reader = new FileReader();
    reader.onload = function(){
        const output = document.getElementById('previewImg');
        output.src = reader.result;
        output.classList.remove('hidden');
        const defaultIll = document.getElementById('defaultIllustration');
        if(defaultIll) defaultIll.classList.add('hidden');
    };
    reader.readAsDataURL(event.target.files[0]);
}
</script>

<?php include 'layout/footer.html'; ?>