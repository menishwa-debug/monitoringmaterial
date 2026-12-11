<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';
include 'log_helper.php'; // Panggil helper log & notifikasi
include 'material_photo_helper.php';

$isStaff = is_staff();
$userGudang = get_user_gudang();

$pesan = "";
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_material      = trim($_POST['no_material'] ?? '');
    $nama_material      = trim($_POST['deskripsi_material'] ?? '');
    $satuan             = trim($_POST['sat'] ?? 'Pcs');
    $saldo_akhir        = (int)($_POST['stock'] ?? 0);
    $pergerakan         = trim($_POST['pergerakan'] ?? 'Normal');
    $kategori           = trim($_POST['kategori'] ?? '');
    // Paksa lokasi gudang ke gudang milik Staff jika login sebagai Staff
    $lokasi_gudang      = $isStaff ? ('Gudang ' . $userGudang) : trim($_POST['lokasi_gudang'] ?? '');
    
    $fotoName = null;
    
    // Tangani Upload Foto (Menyesuaikan kolom: dokumentasi_material)
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['foto']['tmp_name'];
        $fileName = $_FILES['foto']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $uploadFileDir = './uploads/';
            
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            $dest_path = $uploadFileDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $fotoName = $newFileName;
            }
        }
    }

    // Jika tidak mengunggah foto khusus, gunakan foto default sesuai kategori
    if (empty($fotoName)) {
        $fotoName = get_default_material_photo($kategori);
    }

    if (!empty($kode_material) && !empty($nama_material) && !empty($lokasi_gudang)) {
        try {
            // Simpan ke tabel tb_material
            $stmt = $pdo->prepare("INSERT INTO tb_material (kode_material, nama_material, satuan, saldo_akhir, pergerakan, kategori, gudang, lokasi_gudang, dokumentasi_material) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$kode_material, $nama_material, $satuan, $saldo_akhir, $pergerakan, $kategori, str_replace('Gudang ', '', $lokasi_gudang), $lokasi_gudang, $fotoName]);

            // CATAT LOG & KIRIM NOTIFIKASI OTOMATIS KE TABEL tb_notifikasi
            $user_login = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Administrator';
            catat_log_dan_notif($pdo, $user_login, 'TAMBAH', 'Material baru ditambahkan: ' . $kode_material . ' (' . $nama_material . ') di ' . $lokasi_gudang);

            $pesan = "Data material berhasil ditambahkan dan notifikasi otomatis terkirim!";
            $status = "success";
        } catch (Exception $e) {
            $pesan = "Gagal menyimpan data ke database: " . $e->getMessage();
            $status = "error";
        }
    } else {
        $pesan = "Mohon lengkapi field yang wajib diisi!";
        $status = "error";
    }
}

include 'layout/header.html';
?>

<div class="max-w-3xl mx-auto bg-white rounded-xl shadow-lg border border-slate-200 p-8 mb-8">
    <div class="mb-6 pb-4 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
                <i class="fa-solid fa-circle-plus text-[#2991cc] mr-2"></i> Tambah Material Baru
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Formulir penambahan inventaris material ke gudang PT XYZ.</p>
        </div>
        <a href="master_data.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-3 py-1.5 rounded-lg text-xs transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>

    <?php if (!empty($pesan)): ?>
        <div class="mb-6 p-4 rounded-lg text-xs font-semibold flex items-center space-x-2 <?php echo ($status === 'success') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
            <i class="fa-solid <?php echo ($status === 'success') ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-red-500'; ?> text-base"></i>
            <span><?php echo $pesan; ?></span>
        </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kode / No. Material <span class="text-red-500">*</span></label>
                <input type="text" name="no_material" required placeholder="Contoh: MAT-99821" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Satuan</label>
                <select name="sat" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]">
                    <option value="Pcs">Pcs</option>
                    <option value="Unit">Unit</option>
                    <option value="Box">Box</option>
                    <option value="Kg">Kg</option>
                    <option value="Meter">Meter</option>
                    <option value="Set">Set</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Deskripsi Material <span class="text-red-500">*</span></label>
            <textarea name="deskripsi_material" required rows="3" placeholder="Masukkan spesifikasi atau nama material..." class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]"></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Stok Awal</label>
                <input type="number" name="stock" value="0" min="0" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Pergerakan</label>
                <select name="pergerakan" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]">
                    <option value="Normal">Normal</option>
                    <option value="Fast Moving">Fast Moving</option>
                    <option value="Slow Moving">Slow Moving</option>
                    <option value="Dead Moving">Dead Moving</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kategori</label>
                <input type="text" name="kategori" placeholder="Contoh: Cadangan Material" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Lokasi Gudang <span class="text-red-500">*</span></label>
            <?php if ($isStaff): ?>
                <input type="hidden" name="lokasi_gudang" value="Gudang <?php echo htmlspecialchars($userGudang); ?>">
                <div class="w-full border border-cyan-200 bg-[#e6f5f9] text-[#0d88a8] rounded-lg px-3 py-2 text-xs font-bold flex items-center justify-between">
                    <span><i class="fa-solid fa-warehouse mr-1.5"></i> Gudang <?php echo htmlspecialchars($userGudang); ?></span>
                    <span class="text-[10px] font-semibold bg-white px-2 py-0.5 rounded border border-cyan-200"><i class="fa-solid fa-lock mr-1"></i>Terkunci sesuai akun Staff</span>
                </div>
            <?php else: ?>
                <select name="lokasi_gudang" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-[#2991cc]">
                    <option value="">-- Pilih Gudang --</option>
                    <?php foreach (get_gudang_list() as $g): ?>
                        <option value="Gudang <?php echo htmlspecialchars($g); ?>">Gudang <?php echo htmlspecialchars($g); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Foto ID / Foto Material</label>
            <input type="file" name="foto" accept="image/*" class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-xs bg-slate-50">
            <span class="text-[10px] text-slate-400 mt-1 block">Format yang didukung: JPG, JPEG, PNG, WEBP.</span>
        </div>

        <div class="pt-4 flex justify-end space-x-2">
            <button type="submit" class="bg-[#2991cc] hover:bg-sky-600 text-white font-extrabold px-6 py-2.5 rounded-lg text-xs shadow transition flex items-center space-x-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Material</span>
            </button>
        </div>
    </form>
</div>

<?php include 'layout/footer.html'; ?>