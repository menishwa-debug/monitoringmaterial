<?php
session_start();
include 'database.php'; // Hubungkan ke database

// Daftar 8 wilayah gudang
const DAFTAR_GUDANG = ['Bandung', 'Bekasi', 'Bogor', 'Cirebon', 'Karawang', 'Purwokerto', 'Salatiga', 'Semarang'];

/**
 * Menentukan role ('admin' / 'staff') dan gudang dari data akun.
 * Mendukung role per gudang, misalnya: "staff", "staff_bekasi", "Staff Bekasi", "staff-bogor".
 * Gudang dicari dari teks role dulu, lalu dari kolom lokasi_gudang.
 */
function resolve_account_role(array $user): array {
    $roleRaw = strtolower(trim((string) ($user['role'] ?? '')));

    if (strpos($roleRaw, 'admin') !== false) {
        return ['admin', ''];
    }

    $lokasiRaw = strtolower(trim((string) ($user['lokasi_gudang'] ?? '')));
    foreach ([$roleRaw, $lokasiRaw] as $sumber) {
        if ($sumber === '') continue;
        foreach (DAFTAR_GUDANG as $g) {
            if (strpos($sumber, strtolower($g)) !== false) {
                return ['staff', $g];
            }
        }
    }
    return ['staff', ''];
}

$error = '';
$success = $_SESSION['reset_success'] ?? '';
unset($_SESSION['reset_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $selected_role = trim($_POST['role'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi!';
    } else {
        try {
            // Ambil data user dari database berdasarkan username
            $stmt = $pdo->prepare("SELECT * FROM tb_pengguna WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $dbPassword = (string) ($user['password'] ?? '');
                $isPasswordValid = (
                    hash_equals($dbPassword, $password) ||
                    hash_equals($dbPassword, md5($password)) ||
                    password_verify($password, $dbPassword)
                );

                if ($isPasswordValid) {
                    list($roleCanonical, $gudangStaff) = resolve_account_role($user);
                    $selectedRoleLower = strtolower($selected_role);

                    if ($selectedRoleLower !== '' && $roleCanonical !== $selectedRoleLower) {
                        $error = 'Role yang dipilih tidak sesuai dengan akun ini!';
                    } elseif ($roleCanonical === 'staff' && $gudangStaff === '') {
                        $error = 'Akun staff ini belum terhubung ke gudang manapun. Hubungi admin.';
                    } else {
                        if ($roleCanonical === 'staff') {
                            $lokasi = $gudangStaff; // staff hanya untuk gudangnya sendiri
                        } else {
                            $lokasi = trim((string) ($user['lokasi_gudang'] ?? ''));
                            if ($lokasi === '' || $lokasi === '-') {
                                $lokasi = 'Bandung (Kantor Induk)';
                            }
                        }

                        // Set session login
                        $_SESSION['user_logged_in'] = true;
                        $_SESSION['user'] = $user['username'];
                        $_SESSION['nama'] = !empty($user['nama_lengkap']) ? $user['nama_lengkap'] : $user['username'];
                        $_SESSION['role'] = $roleCanonical; // 'admin' atau 'staff'
                        $_SESSION['lokasi_gudang'] = $lokasi;

                        header("Location: index.php");
                        exit();
                    }
                } else {
                    $error = 'Password salah!';
                }
            } else {
                $error = 'Username tidak ditemukan di database!';
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan pada database: ' . htmlspecialchars($e->getMessage());
        }
    }
}

$selectedRole = $_POST['role'] ?? 'Staff';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Sistem Monitoring Material PT XYZ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Panel brand kiri */
        .brand-panel {
            background-color: #0a5f78;
            background-image:
                radial-gradient(70% 55% at 0% 0%, rgba(41, 145, 204, 0.55) 0%, transparent 70%),
                radial-gradient(60% 50% at 100% 100%, rgba(255, 213, 44, 0.16) 0%, transparent 70%),
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
        }

        /* Satu momen animasi saat halaman dibuka */
        @keyframes rise {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .rise { animation: rise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both; }

        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner {
            width: 16px; height: 16px; border-radius: 9999px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            border-top-color: #fff;
            animation: spin 0.7s linear infinite;
        }

        @media (prefers-reduced-motion: reduce) {
            .rise { animation: none; }
            .spinner { animation-duration: 1.6s; }
        }
    </style>
</head>
<body class="min-h-screen bg-white text-slate-700">

<main class="min-h-screen grid lg:grid-cols-[1.05fr_1fr]">

    <!-- Panel kiri: identitas -->
    <aside class="brand-panel hidden lg:flex flex-col justify-between p-12 xl:p-16 text-white relative overflow-hidden">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur flex items-center justify-center ring-1 ring-white/25">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <span class="font-bold tracking-tight">PT XYZ Material</span>
        </div>

        <div class="max-w-md">
            <h2 class="text-4xl xl:text-[44px] font-extrabold leading-[1.1] tracking-tight">
                Stok material, selalu terpantau.
            </h2>
            <p class="mt-4 text-[15px] leading-relaxed text-white/75">
                Pantau persediaan, mutasi, dan kondisi gudang di semua lokasi dari satu tempat.
            </p>
        </div>

        <p class="text-xs text-white/60">&copy; 2026 PT XYZ. Sistem Informasi Gudang Terintegrasi.</p>
    </aside>

    <!-- Panel kanan: form -->
    <section class="flex items-center justify-center px-5 py-10 sm:px-10 bg-slate-50/60 lg:bg-white">
        <div class="w-full max-w-[400px] rise">

            <!-- Brand (mobile) -->
            <div class="lg:hidden flex items-center gap-3 mb-8">
                <div class="w-10 h-10 rounded-xl bg-[#0d88a8] text-white flex items-center justify-center">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-slate-800 leading-tight">PT XYZ Material</p>
                    <p class="text-[11px] text-slate-500">Sistem Monitoring Gudang</p>
                </div>
            </div>

            <h1 class="text-[28px] font-extrabold text-slate-900 tracking-tight">Masuk ke akun Anda</h1>
            <p class="text-sm text-slate-500 mt-1.5">Gunakan username dan password yang terdaftar.</p>

            <?php if (!empty($success)): ?>
                <div role="status" class="mt-6 flex items-start gap-2.5 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-[13px] font-medium">
                    <i class="fa-solid fa-circle-check mt-0.5 text-emerald-500 shrink-0"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div role="alert" class="mt-6 flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-[13px] font-medium">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500 shrink-0"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="" method="POST" class="mt-7 space-y-5">

                <!-- Role -->
                <fieldset>
                    <legend class="block text-[13px] font-semibold text-slate-700 mb-2">Masuk sebagai</legend>
                    <div class="grid grid-cols-2 gap-1 p-1 bg-slate-100 rounded-xl">
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="Staff" class="peer sr-only" <?php echo ($selectedRole !== 'Admin') ? 'checked' : ''; ?>>
                            <div class="flex items-center justify-center gap-2 py-2.5 rounded-lg text-[13px] font-semibold text-slate-500 transition peer-checked:bg-white peer-checked:text-[#0d88a8] peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-[#0d88a8]/40">
                                <i class="fa-solid fa-warehouse text-xs"></i>
                                <span>Staff Gudang</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="role" value="Admin" class="peer sr-only" <?php echo ($selectedRole === 'Admin') ? 'checked' : ''; ?>>
                            <div class="flex items-center justify-center gap-2 py-2.5 rounded-lg text-[13px] font-semibold text-slate-500 transition peer-checked:bg-white peer-checked:text-[#0d88a8] peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-[#0d88a8]/40">
                                <i class="fa-solid fa-user-shield text-xs"></i>
                                <span>Admin</span>
                            </div>
                        </label>
                    </div>
                </fieldset>

                <!-- Username -->
                <div>
                    <label for="username" class="block text-[13px] font-semibold text-slate-700 mb-2">Username</label>
                    <div class="relative">
                        <i class="fa-regular fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                            required
                            autocomplete="username"
                            placeholder="Masukkan username"
                            class="w-full h-12 pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 bg-white border border-slate-200 rounded-xl hover:border-slate-300 focus:outline-none focus:border-[#0d88a8] focus:ring-4 focus:ring-[#0d88a8]/15 transition"
                        >
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="password" class="block text-[13px] font-semibold text-slate-700">Password</label>
                        <a href="forgot_password.php" class="text-[13px] font-semibold text-[#0d88a8] hover:text-[#0a728e] hover:underline transition">Lupa password?</a>
                    </div>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            class="w-full h-12 pl-11 pr-12 text-sm text-slate-900 placeholder:text-slate-400 bg-white border border-slate-200 rounded-xl hover:border-slate-300 focus:outline-none focus:border-[#0d88a8] focus:ring-4 focus:ring-[#0d88a8]/15 transition"
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0d88a8]/40 transition"
                        >
                            <i class="fa-regular fa-eye text-sm" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit -->
                <button
                    type="submit"
                    id="submitBtn"
                    class="w-full h-12 bg-[#0d88a8] hover:bg-[#0a728e] active:scale-[0.99] text-white font-semibold rounded-xl text-sm transition shadow-lg shadow-[#0d88a8]/25 flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0d88a8]/30 disabled:opacity-80 disabled:cursor-not-allowed"
                >
                    <span id="submitText">Masuk</span>
                    <span id="submitSpinner" class="spinner hidden"></span>
                </button>
            </form>

            <p class="mt-8 text-sm text-slate-500 text-center">
                Belum punya akun?
                <a href="register.php" class="text-[#0d88a8] font-semibold hover:text-[#0a728e] hover:underline">Buat akun baru</a>
            </p>

            <p class="lg:hidden mt-10 text-center text-[11px] text-slate-400">
                &copy; 2026 PT XYZ. Sistem Informasi Gudang Terintegrasi.
            </p>
        </div>
    </section>
</main>

<script>
    // Tampilkan / sembunyikan password
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleIcon.classList.toggle('fa-eye', !isHidden);
            toggleIcon.classList.toggle('fa-eye-slash', isHidden);
        });
    }

    // Status loading pada tombol saat form dikirim
    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitText');
    const submitSpinner = document.getElementById('submitSpinner');

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitText.textContent = 'Memproses...';
            submitSpinner.classList.remove('hidden');
        });
    }
</script>
</body>
</html>