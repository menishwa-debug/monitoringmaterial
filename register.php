<?php
session_start();

// Inisialisasi daftar akun default di session jika belum ada
if (!isset($_SESSION['users'])) {
    $_SESSION['users'] = [
        'admin' => [
            'password' => 'admin123',
            'nama' => 'Administrator Utama',
            'role' => 'admin',
            'lokasi_gudang' => 'Bandung (Kantor Induk)'
        ],
        'staff' => [
            'password' => 'staff123',
            'nama' => 'Staff Gudang Bandung',
            'role' => 'staff',
            'lokasi_gudang' => 'Bandung (Kantor Induk)'
        ]
    ];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'staff';
    $lokasi_gudang = $_POST['lokasi_gudang'] ?? '';

    if (empty($nama) || empty($username) || empty($password) || empty($lokasi_gudang)) {
        $error = 'Semua kolom dan pilihan lokasi gudang wajib diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok!';
    } elseif (isset($_SESSION['users'][$username])) {
        $error = 'Username atau email sudah terdaftar!';
    } else {
        // Simpan akun baru beserta role dan lokasi gudangnya ke session
        $_SESSION['users'][$username] = [
            'password' => $password,
            'nama' => $nama,
            'role' => $role,
            'lokasi_gudang' => $lokasi_gudang
        ];
        $success = 'Akun berhasil dibuat! Silakan login.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Sistem Monitoring Material PT XYZ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-x-hidden py-8 font-sans">

    <!-- Latar Belakang Gambar Gudang Industri -->
    <div class="fixed inset-0 bg-cover bg-center z-0" style="background-image: url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?q=80&w=1920&auto=format&fit=crop');"></div>
    <div class="fixed inset-0 bg-slate-950/80 z-0"></div>

    <!-- Kotak Form Register -->
    <div class="relative z-10 w-full max-w-md mx-4">
        <div class="bg-white rounded-xl shadow-2xl overflow-hidden border border-slate-200">
            
            <!-- Header Kotak Register -->
            <div class="bg-[#2991cc] text-white p-6 text-center relative">
                <div class="w-12 h-12 bg-[#ffd52c] rounded-lg mx-auto flex items-center justify-center text-slate-900 font-black text-2xl shadow-md mb-3">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <h1 class="text-xl font-black uppercase tracking-wide">Daftar Akun Baru</h1>
                <p class="text-xs text-sky-100 mt-1 font-medium">Sistem Informasi Gudang Terintegrasi PT XYZ</p>
            </div>

            <!-- Form Input -->
            <form action="" method="POST" class="p-8 space-y-4">
                
                <?php if (!empty($error)): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded text-xs font-semibold">
                        <i class="fa-solid fa-circle-exclamation mr-1"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-3 rounded text-xs font-semibold">
                        <i class="fa-solid fa-circle-check mr-1"></i> <?php echo $success; ?>
                        <a href="login.php" class="underline font-bold ml-1">Klik di sini untuk masuk</a>
                    </div>
                <?php endif; ?>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Nama Lengkap</label>
                    <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 focus-within:border-[#2991cc] focus-within:ring-2 focus-within:ring-[#2991cc]/20 transition">
                        <span class="text-slate-400 mr-3"><i class="fa-solid fa-id-card"></i></span>
                        <input type="text" name="nama" required placeholder="Masukkan nama lengkap..." class="w-full text-sm bg-transparent focus:outline-none text-slate-800 font-medium">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Username / Email</label>
                    <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 focus-within:border-[#2991cc] focus-within:ring-2 focus-within:ring-[#2991cc]/20 transition">
                        <span class="text-slate-400 mr-3"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="username" required placeholder="Masukkan username atau email..." class="w-full text-sm bg-transparent focus:outline-none text-slate-800 font-medium">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Pilih Role</label>
                        <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc]">
                            <span class="text-slate-400 mr-2"><i class="fa-solid fa-user-shield"></i></span>
                            <select name="role" class="w-full text-sm bg-transparent focus:outline-none text-slate-800 font-medium">
                                <option value="staff">Staff Gudang</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Lokasi Gudang</label>
                        <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-3 py-2.5 focus-within:border-[#2991cc]">
                            <span class="text-slate-400 mr-2"><i class="fa-solid fa-warehouse"></i></span>
                            <select name="lokasi_gudang" class="w-full text-sm bg-transparent focus:outline-none text-slate-800 font-medium">
                                <option value="Bandung (Kantor Induk)">Bandung (Kantor Induk)</option>
                                <option value="Bekasi">Bekasi</option>
                                <option value="Bogor">Bogor</option>
                                <option value="Cirebon">Cirebon</option>
                                <option value="Karawang">Karawang</option>
                                <option value="Purwokerto">Purwokerto</option>
                                <option value="Semarang">Semarang</option>
                                <option value="Salatiga">Salatiga</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
                    <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 focus-within:border-[#2991cc] focus-within:ring-2 focus-within:ring-[#2991cc]/20 transition">
                        <span class="text-slate-400 mr-3"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" required placeholder="••••••••" class="w-full text-sm bg-transparent focus:outline-none text-slate-800 font-medium">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Konfirmasi Password</label>
                    <div class="flex items-center bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 focus-within:border-[#2991cc] focus-within:ring-2 focus-within:ring-[#2991cc]/20 transition">
                        <span class="text-slate-400 mr-3"><i class="fa-solid fa-shield-halved"></i></span>
                        <input type="password" name="confirm_password" required placeholder="Ulangi password..." class="w-full text-sm bg-transparent focus:outline-none text-slate-800 font-medium">
                    </div>
                </div>

                <button type="submit" class="w-full bg-[#ffd52c] hover:bg-[#ffc107] text-slate-900 font-extrabold py-3.5 rounded-lg text-sm transition shadow-md flex items-center justify-center space-x-2 mt-2">
                    <span>Daftar Sekarang</span>
                    <i class="fa-solid fa-user-check"></i>
                </button>

                <!-- Link Balik ke Login -->
                <div class="text-center pt-2">
                    <p class="text-xs text-slate-600">
                        Sudah punya akun? 
                        <a href="login.php" class="text-[#2991cc] font-bold hover:underline">Masuk di sini</a>
                    </p>
                </div>
            </form>

            <!-- Footer Card -->
            <div class="bg-slate-50 px-8 py-4 border-t border-slate-100 text-center text-[11px] text-slate-500">
                &copy; 2026 PT XYZ. Hak cipta dilindungi undang-undang.
            </div>

        </div>
    </div>

</body>
</html>