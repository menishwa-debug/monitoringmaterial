<?php
require_once 'auth_helper.php';
require_admin('gudang.php');
include 'database.php';

$pesan = "";
$status = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nip = trim($_POST['nip'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $level = trim($_POST['level'] ?? 'Pegawai');
    $nama_foto = null;

    // Proses Upload Foto Karyawan
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['foto']['tmp_name'];
        $fileName = $_FILES['foto']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = 'user_' . time() . '_' . rand(1000, 9999) . '.' . $fileExtension;
            $uploadFileDir = './uploads/';
            
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            $dest_path = $uploadFileDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $nama_foto = $newFileName;
            }
        }
    }

    if (!empty($nip) && !empty($nama) && !empty($username) && !empty($password)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (nip, username, email, password, status, foto) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nip, $nama, $username, $hashed_password, $level, $nama_foto]);

            $pesan = "Data karyawan dan foto berhasil ditambahkan ke sistem!";
            $status = "success";
        } catch (Exception $e) {
            $pesan = "Gagal menyimpan data. Kemungkinan NIP atau Username sudah terdaftar.";
            $status = "error";
        }
    } else {
        $pesan = "Kolom NIP, Nama, Username, dan Password wajib diisi!";
        $status = "error";
    }
}

include 'layout/header.html';
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
            Tambah Pengguna <span class="text-slate-400 text-sm font-semibold lowercase tracking-normal">Form Pendaftaran Karyawan</span>
        </h1>
        <p class="text-xs text-slate-500 mt-0.5">Daftarkan akun pegawai atau admin baru lengkap dengan foto profil.</p>
    </div>
    <div class="text-xs text-slate-400 font-medium">
        <i class="fa-solid fa-house text-slate-400 mr-1"></i> Home &gt; <a href="kelola_pengguna.php" class="hover:underline">Data Pengguna</a> &gt; <span class="text-slate-700 font-bold">Tambah</span>
    </div>
</div>

<?php if (!empty($pesan)): ?>
    <div class="mb-6 p-4 rounded-lg text-xs font-semibold flex items-center space-x-2 <?php echo ($status === 'success') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
        <i class="fa-solid <?php echo ($status === 'success') ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-red-500'; ?> text-base"></i>
        <span><?php echo $pesan; ?></span>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl shadow-lg border border-slate-200 max-w-2xl mx-auto overflow-hidden mb-8">
    <div class="bg-[#2991cc] px-6 py-4 text-white flex items-center space-x-3">
        <div class="w-10 h-10 bg-[#ffd52c] rounded-lg flex items-center justify-center text-slate-900 font-bold shadow">
            <i class="fa-solid fa-user-plus text-lg"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold uppercase tracking-wider">Formulir Karyawan Baru</h2>
            <p class="text-[11px] text-sky-100">Lengkapi data diri dan unggah foto profil.</p>
        </div>
    </div>

    <!-- Tambahkan enctype="multipart/form-data" agar form bisa mengirim file foto -->
    <form action="" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
        
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">NIP / ID Pegawai</label>
            <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc] transition">
                <span class="text-slate-400 mr-3"><i class="fa-solid fa-id-card"></i></span>
                <input type="text" name="nip" required placeholder="Contoh: 201665098" class="w-full text-xs bg-transparent focus:outline-none text-slate-800 font-medium">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Nama Lengkap Karyawan</label>
            <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc] transition">
                <span class="text-slate-400 mr-3"><i class="fa-solid fa-user"></i></span>
                <input type="text" name="nama" required placeholder="Contoh: Carles Weror" class="w-full text-xs bg-transparent focus:outline-none text-slate-800 font-medium">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Username / Email Login</label>
            <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc] transition">
                <span class="text-slate-400 mr-3"><i class="fa-solid fa-at"></i></span>
                <input type="text" name="username" required placeholder="Contoh: carles@ptxyz.co.id" class="w-full text-xs bg-transparent focus:outline-none text-slate-800 font-medium">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
            <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc] transition">
                <span class="text-slate-400 mr-3"><i class="fa-solid fa-lock"></i></span>
                <input type="password" name="password" required placeholder="••••••••" class="w-full text-xs bg-transparent focus:outline-none text-slate-800 font-medium">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Level / Status Akses</label>
                <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc] transition">
                    <span class="text-slate-400 mr-3"><i class="fa-solid fa-shield-halved"></i></span>
                    <select name="level" class="w-full text-xs bg-transparent focus:outline-none text-slate-800 font-medium">
                        <option value="Pegawai">Pegawai</option>
                        <option value="Administrator">Administrator</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Foto Profil Karyawan</label>
                <input type="file" name="foto" accept="image/*" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-[#2991cc] hover:file:bg-sky-100 transition">
            </div>
        </div>

        <div class="pt-4 flex items-center justify-end space-x-3">
            <a href="kelola_pengguna.php" class="px-5 py-2.5 rounded-lg text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                Batal
            </a>
            <button type="submit" class="bg-[#ffd52c] hover:bg-[#ffc107] text-slate-900 font-extrabold px-6 py-2.5 rounded-lg text-xs shadow-md transition flex items-center space-x-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Data Karyawan</span>
            </button>
        </div>

    </form>
</div>

<?php 
include 'layout/footer.html'; 
?>