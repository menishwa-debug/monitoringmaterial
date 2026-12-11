<?php
session_start();
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'database.php';
include 'log_helper.php';

$pesan = "";
$status = "";

// Ambil username / identitas user yang sedang login dari session
$current_user = $_SESSION['user'] ?? $_SESSION['username'] ?? '';

// Ambil data lengkap user dari database `tb_pengguna`
try {
    $stmtUser = $pdo->prepare("SELECT * FROM tb_pengguna WHERE username = ? OR nama_lengkap = ?");
    $stmtUser->execute([$current_user, $current_user]);
    $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $userData = [];
}

// Fallback data jika session/database belum sinkron sempurna
$username = $userData['username'] ?? $current_user;
$nama_lengkap = $userData['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Administrator PT XYZ';
$role = $userData['role'] ?? $_SESSION['role'] ?? 'Admin';
$lokasi_gudang = $userData['lokasi_gudang'] ?? $_SESSION['lokasi_gudang'] ?? 'Bandung (Kantor Induk)';
$nip = $userData['nip'] ?? '199001012024011001';
$foto_profil = $userData['foto_profil'] ?? '';

// Logika Pemrosesan Form (Upload Foto lewat ikon kamera, Simpan Profil & Ganti Password)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_baru = trim($_POST['nama_lengkap'] ?? '');
    $username_baru = trim($_POST['username'] ?? '');
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';

    try {
        $hasError = false;
        $fotoDiperbarui = false;

        // 1. Logika Upload / Ganti Foto Profil (dikirim otomatis saat foto dipilih)
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['foto_profil']['tmp_name'];
                $fileName = $_FILES['foto_profil']['name'];
                $fileSize = $_FILES['foto_profil']['size'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($fileExtension, $allowedExtensions)) {
                    $pesan = "Format foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.";
                    $status = "error";
                    $hasError = true;
                } elseif ($fileSize > 2 * 1024 * 1024) {
                    $pesan = "Ukuran file foto maksimal 2 MB.";
                    $status = "error";
                    $hasError = true;
                } elseif (@getimagesize($fileTmpPath) === false) {
                    $pesan = "File yang dipilih bukan gambar yang valid.";
                    $status = "error";
                    $hasError = true;
                } else {
                    $newFileName = 'profile_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $fileExtension;
                    $uploadFileDir = './uploads/';

                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0755, true);
                    }

                    $dest_path = $uploadFileDir . $newFileName;
                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        $fotoLama = $foto_profil;

                        $stmtPhoto = $pdo->prepare("UPDATE tb_pengguna SET foto_profil = ? WHERE username = ?");
                        $stmtPhoto->execute([$newFileName, $username]);
                        $foto_profil = $newFileName;
                        $_SESSION['foto_profil'] = $newFileName;
                        $fotoDiperbarui = true;
                        $pesan = "Foto profil berhasil diperbarui!";
                        $status = "success";

                        // Hapus foto lama agar folder uploads tidak menumpuk
                        if (!empty($fotoLama) && basename($fotoLama) !== $newFileName && file_exists($uploadFileDir . basename($fotoLama))) {
                            @unlink($uploadFileDir . basename($fotoLama));
                        }
                    } else {
                        $pesan = "Foto gagal disimpan. Periksa izin folder uploads.";
                        $status = "error";
                        $hasError = true;
                    }
                }
            } else {
                $pesan = "Terjadi kesalahan saat mengunggah foto profil.";
                $status = "error";
                $hasError = true;
            }
        }

        // 2. Logika Update Nama & Username
        if (!$hasError && !empty($nama_baru) && !empty($username_baru)) {
            $stmtUp = $pdo->prepare("UPDATE tb_pengguna SET nama_lengkap = ?, username = ? WHERE username = ?");
            $stmtUp->execute([$nama_baru, $username_baru, $username]);

            $_SESSION['user'] = $username_baru;
            $_SESSION['nama'] = $nama_baru;
            $username = $username_baru;
            $nama_lengkap = $nama_baru;
            $pesan = "Profil berhasil diperbarui!";
            $status = "success";
        }

        // 3. Logika Ganti Password
        if (!$hasError && (!empty($password_lama) || !empty($password_baru))) {
            if (empty($password_lama) || empty($password_baru)) {
                $pesan = "Harap isi Password Lama dan Password Baru untuk mengubah kata sandi.";
                $status = "error";
                $hasError = true;
            } else {
                $dbPass = $userData['password'] ?? '';
                $isPassValid = false;

                if ($password_lama === $dbPass || md5($password_lama) === $dbPass || password_verify($password_lama, $dbPass)) {
                    $isPassValid = true;
                }

                if ($isPassValid) {
                    $newPassHashed = password_hash($password_baru, PASSWORD_DEFAULT);
                    $stmtPass = $pdo->prepare("UPDATE tb_pengguna SET password = ? WHERE username = ?");
                    $stmtPass->execute([$newPassHashed, $username]);
                    $pesan = "Profil dan Password berhasil diperbarui!";
                    $status = "success";
                } else {
                    $pesan = "Password lama yang Anda masukkan salah!";
                    $status = "error";
                    $hasError = true;
                }
            }
        }

        // Catat ke log aktivitas jika tidak ada error
        if (!$hasError) {
            $aksiLog = $fotoDiperbarui ? 'Pengguna mengganti foto profil.' : 'Pengguna memperbarui informasi profil akun.';
            catat_log_dan_notif($pdo, $username, 'UPDATE PROFIL', $aksiLog);
        }

    } catch (Exception $e) {
        $pesan = "Gagal memperbarui profil: " . $e->getMessage();
        $status = "error";
    }
}

$hasPhoto = !empty($foto_profil) && file_exists('./uploads/' . $foto_profil);
$initials = strtoupper(substr(trim($nama_lengkap), 0, 2));

// Panggil Header modular terpusat
include 'layout/header.html';
?>

<div class="max-w-6xl mx-auto">

    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-200/80">
        <div>
            <nav class="flex items-center gap-1.5 text-[11px] font-medium text-slate-400 mb-1.5">
                <a href="index.php" class="hover:text-[#0d88a8] transition flex items-center gap-1">
                    <i class="fa-solid fa-house text-[10px]"></i>
                    <span>Beranda</span>
                </a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-600 font-semibold">Pengaturan Profil</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight">
                Pengaturan Profil Pengguna
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Kelola informasi identitas akun dan pembaruan kata sandi sistem PT XYZ.
            </p>
        </div>

        <a href="index.php" class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold px-4 py-2 rounded-lg text-xs transition shadow-sm self-start sm:self-auto">
            <i class="fa-solid fa-arrow-left text-slate-400"></i>
            <span>Kembali ke Beranda</span>
        </a>
    </div>

    <!-- Alert Notifikasi -->
    <?php if (!empty($pesan)): ?>
        <div class="mb-6 px-4 py-3.5 rounded-xl text-xs font-medium flex items-center justify-between gap-3 shadow-sm border <?php echo ($status === 'success') ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-red-50 text-red-800 border-red-200'; ?>">
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 <?php echo ($status === 'success') ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600'; ?>">
                    <i class="fa-solid <?php echo ($status === 'success') ? 'fa-check' : 'fa-triangle-exclamation'; ?>"></i>
                </div>
                <span><?php echo htmlspecialchars($pesan); ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 p-1 transition cursor-pointer" aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Form khusus foto (terkirim otomatis saat foto dipilih lewat ikon kamera) -->
    <form id="photoForm" action="" method="POST" enctype="multipart/form-data" class="hidden"></form>

    <!-- Layout Grid 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: Kartu Ringkasan Identitas -->
        <aside class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Cover Banner Korporat -->
            <div class="h-24 bg-gradient-to-r from-[#0d88a8] to-[#0a6b85] relative">
                <div class="absolute inset-0 opacity-15" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 14px 14px;"></div>
            </div>

            <!-- Avatar & Identitas Utama -->
            <div class="px-6 pb-6">
                <div class="-mt-12 mb-4 flex items-end justify-between">
                    <div class="relative group">
                        <div id="cardAvatarWrapper" class="relative w-24 h-24 rounded-2xl bg-white p-1 shadow-md border border-slate-200">
                            <?php if ($hasPhoto): ?>
                                <img id="cardAvatarImg" src="./uploads/<?php echo htmlspecialchars($foto_profil); ?>" alt="Foto Profil" class="w-full h-full rounded-xl object-cover">
                                <div id="cardAvatarFallback" class="hidden w-full h-full rounded-xl bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-2xl font-extrabold">
                                    <?php echo htmlspecialchars($initials); ?>
                                </div>
                            <?php else: ?>
                                <img id="cardAvatarImg" src="" alt="Foto Profil" class="hidden w-full h-full rounded-xl object-cover">
                                <div id="cardAvatarFallback" class="w-full h-full rounded-xl bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-2xl font-extrabold">
                                    <?php echo htmlspecialchars($initials); ?>
                                </div>
                            <?php endif; ?>

                            <!-- Indikator saat foto sedang diunggah -->
                            <div id="avatarLoading" class="hidden absolute inset-1 rounded-xl bg-white/75 items-center justify-center text-[#0d88a8]">
                                <i class="fa-solid fa-spinner fa-spin text-xl"></i>
                            </div>
                        </div>

                        <!-- Input foto: ikon kamera ini satu-satunya cara mengganti foto -->
                        <input type="file" id="fotoInput" name="foto_profil" form="photoForm" accept="image/png, image/jpeg, image/webp" class="sr-only peer">
                        <label for="fotoInput" title="Ganti foto profil" class="absolute -bottom-1.5 -right-1.5 w-8 h-8 rounded-lg bg-white hover:bg-[#0d88a8] text-slate-600 hover:text-white border border-slate-200 shadow-sm flex items-center justify-center text-xs transition cursor-pointer peer-focus-visible:ring-2 peer-focus-visible:ring-[#0d88a8]/50">
                            <i class="fa-solid fa-camera"></i>
                        </label>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Aktif
                    </span>
                </div>

                <div>
                    <h2 class="text-base font-bold text-slate-800 leading-snug">
                        <?php echo htmlspecialchars($nama_lengkap); ?>
                    </h2>
                    <p class="text-xs text-slate-500 font-medium mt-0.5">
                        @<?php echo htmlspecialchars($username); ?>
                    </p>
                    <div class="mt-3">
                        <span class="inline-flex items-center gap-1.5 bg-[#e6f5f9] text-[#0d88a8] border border-cyan-200 font-bold px-2.5 py-1 rounded-md text-[11px] uppercase tracking-wide">
                            <i class="fa-solid fa-shield-halved text-[10px]"></i>
                            <?php echo htmlspecialchars($role); ?>
                        </span>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-3 leading-relaxed">
                        Klik ikon kamera pada foto untuk mengganti foto profil (JPG, PNG, atau WEBP, maksimal 2 MB).
                    </p>
                    <p id="photoError" class="hidden text-[11px] font-medium text-red-600 mt-1.5" role="alert"></p>
                </div>

                <!-- Detail Metadata Akun -->
                <div class="mt-6 pt-5 border-t border-slate-100 space-y-3.5 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-400 font-medium flex items-center gap-2">
                            <i class="fa-regular fa-id-badge w-4 text-center text-slate-400"></i>
                            <span>NIP</span>
                        </span>
                        <span class="font-mono font-semibold text-slate-700 text-right">
                            <?php echo htmlspecialchars($nip); ?>
                        </span>
                    </div>

                    <div class="flex items-start justify-between gap-3">
                        <span class="text-slate-400 font-medium flex items-center gap-2 shrink-0">
                            <i class="fa-solid fa-warehouse w-4 text-center text-slate-400"></i>
                            <span>Lokasi Gudang</span>
                        </span>
                        <span class="font-semibold text-slate-700 text-right leading-snug">
                            <?php echo htmlspecialchars($lokasi_gudang); ?>
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-400 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-circle-check w-4 text-center text-emerald-500"></i>
                            <span>Verifikasi</span>
                        </span>
                        <span class="font-semibold text-emerald-600">Terverifikasi</span>
                    </div>
                </div>
            </div>

            <div class="bg-[#f8fafc] border-t border-slate-100 px-6 py-3.5 flex items-start gap-2.5 text-[11px] text-slate-500 leading-relaxed">
                <i class="fa-solid fa-circle-info text-[#0d88a8] mt-0.5 shrink-0"></i>
                <span>Setiap perubahan data profil tercatat otomatis pada riwayat aktivitas sistem.</span>
            </div>
        </aside>

        <!-- KOLOM KANAN: Form Pengaturan Terstruktur -->
        <div class="lg:col-span-8">
            <form action="" method="POST" class="space-y-5">

                <!-- Bagian 1: Informasi Pribadi & Akun -->
                <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Informasi Akun</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Identitas utama yang digunakan untuk login dan pencatatan aktivitas.</p>
                        </div>
                        <span class="w-8 h-8 rounded-lg bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-xs">
                            <i class="fa-regular fa-user"></i>
                        </span>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Nama Lengkap -->
                        <div>
                            <label for="namaLengkapInput" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Nama Lengkap <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-signature text-xs"></i>
                                </span>
                                <input type="text" id="namaLengkapInput" name="nama_lengkap" value="<?php echo htmlspecialchars($nama_lengkap); ?>" required class="w-full pl-9 pr-3.5 py-2.5 text-xs text-slate-800 font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#0d88a8] focus:ring-2 focus:ring-[#0d88a8]/15 transition">
                            </div>
                        </div>

                        <!-- Username Login -->
                        <div>
                            <label for="usernameInput" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Username Login <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-at text-xs"></i>
                                </span>
                                <input type="text" id="usernameInput" name="username" value="<?php echo htmlspecialchars($username); ?>" required class="w-full pl-9 pr-3.5 py-2.5 text-xs text-slate-800 font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#0d88a8] focus:ring-2 focus:ring-[#0d88a8]/15 transition">
                            </div>
                        </div>

                        <!-- NIP (Read-only Info) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                NIP / ID Pegawai
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-regular fa-id-badge text-xs"></i>
                                </span>
                                <input type="text" value="<?php echo htmlspecialchars($nip); ?>" disabled class="w-full pl-9 pr-3.5 py-2.5 text-xs text-slate-500 font-mono bg-slate-50 border border-slate-200 rounded-lg cursor-not-allowed">
                            </div>
                        </div>

                        <!-- Lokasi Gudang (Read-only Info) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Unit / Lokasi Gudang
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-warehouse text-xs"></i>
                                </span>
                                <input type="text" value="<?php echo htmlspecialchars($lokasi_gudang); ?>" disabled class="w-full pl-9 pr-3.5 py-2.5 text-xs text-slate-500 font-medium bg-slate-50 border border-slate-200 rounded-lg cursor-not-allowed">
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Bagian 2: Keamanan & Kata Sandi -->
                <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-800">Keamanan Kata Sandi</h3>
                                <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-2 py-0.5 rounded-md border border-slate-200">Opsional</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Kosongkan kolom berikut jika tidak ingin mengganti kata sandi saat ini.</p>
                        </div>
                        <span class="w-8 h-8 rounded-lg bg-[#e6f5f9] text-[#0d88a8] flex items-center justify-center text-xs shrink-0">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Password Lama -->
                        <div>
                            <label for="passwordLama" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Password Lama
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-key text-xs"></i>
                                </span>
                                <input type="password" id="passwordLama" name="password_lama" placeholder="Masukkan password saat ini" autocomplete="current-password" class="w-full pl-9 pr-10 py-2.5 text-xs text-slate-800 font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#0d88a8] focus:ring-2 focus:ring-[#0d88a8]/15 transition">
                                <button type="button" onclick="togglePasswordVisibility('passwordLama', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Tampilkan password lama">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Password Baru -->
                        <div>
                            <label for="passwordBaru" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Password Baru
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-shield-halved text-xs"></i>
                                </span>
                                <input type="password" id="passwordBaru" name="password_baru" placeholder="Masukkan password baru" autocomplete="new-password" class="w-full pl-9 pr-10 py-2.5 text-xs text-slate-800 font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:border-[#0d88a8] focus:ring-2 focus:ring-[#0d88a8]/15 transition">
                                <button type="button" onclick="togglePasswordVisibility('passwordBaru', this)" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Tampilkan password baru">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Action Bar -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <p class="text-[11px] text-slate-500">
                        Pastikan seluruh informasi sudah sesuai sebelum menyimpan perubahan.
                    </p>
                    <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                        <a href="profile.php" class="px-4 py-2.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-800 hover:bg-slate-100 border border-slate-200 transition">
                            Reset
                        </a>
                        <button type="submit" class="bg-[#0d88a8] hover:bg-[#0a718c] text-white font-semibold px-5 py-2.5 rounded-lg text-xs shadow-sm transition inline-flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </div>

            </form>
        </div>

    </div>

</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Ganti foto lewat ikon kamera: validasi, tampilkan pratinjau, lalu kirim otomatis
    (function () {
        const fotoInput = document.getElementById('fotoInput');
        const photoForm = document.getElementById('photoForm');
        const cardAvatarImg = document.getElementById('cardAvatarImg');
        const cardAvatarFallback = document.getElementById('cardAvatarFallback');
        const avatarLoading = document.getElementById('avatarLoading');
        const photoError = document.getElementById('photoError');

        if (!fotoInput || !photoForm) return;

        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxSize = 2 * 1024 * 1024;

        function showError(msg) {
            photoError.textContent = msg;
            photoError.classList.remove('hidden');
            fotoInput.value = '';
        }

        fotoInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;

            photoError.classList.add('hidden');

            if (allowedTypes.indexOf(file.type) === -1) {
                showError('Format foto tidak didukung. Gunakan JPG, PNG, atau WEBP.');
                return;
            }
            if (file.size > maxSize) {
                showError('Ukuran file foto maksimal 2 MB.');
                return;
            }

            // Pratinjau langsung di avatar, lalu simpan otomatis
            const reader = new FileReader();
            reader.onload = function (e) {
                cardAvatarImg.src = e.target.result;
                cardAvatarImg.classList.remove('hidden');
                if (cardAvatarFallback) cardAvatarFallback.classList.add('hidden');
                avatarLoading.classList.remove('hidden');
                avatarLoading.classList.add('flex');
                photoForm.submit();
            };
            reader.readAsDataURL(file);
        });
    })();
</script>

<?php 
include 'layout/footer.html'; 
?>