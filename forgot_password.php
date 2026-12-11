<?php
session_start();
include 'database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $nip = trim($_POST['nip'] ?? '');

    if ($username === '' || $nip === '') {
        $error = 'Username dan NIP wajib diisi untuk verifikasi akun!';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nip, nama_lengkap, username, aktif FROM tb_pengguna WHERE username = ? AND nip = ? LIMIT 1");
            $stmt->execute([$username, $nip]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                if ((int) ($user['aktif'] ?? 1) !== 1) {
                    $error = 'Akun ini sedang dinonaktifkan. Silakan hubungi admin.';
                } else {
                    $token = bin2hex(random_bytes(32));
                    $_SESSION['password_reset'] = [
                        'user_id' => (int) $user['id'],
                        'username' => $user['username'],
                        'nama' => !empty($user['nama_lengkap']) ? $user['nama_lengkap'] : $user['username'],
                        'token' => $token,
                        'expires_at' => time() + 600 // Berlaku 10 menit
                    ];

                    header("Location: reset_password.php?token=" . urlencode($token));
                    exit();
                }
            } else {
                $error = 'Kombinasi username dan NIP tidak ditemukan!';
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan pada database: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sistem Monitoring Material PT XYZ</title>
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

        .brand-panel {
            background-color: #0a5f78;
            background-image:
                radial-gradient(70% 55% at 0% 0%, rgba(41, 145, 204, 0.55) 0%, transparent 70%),
                radial-gradient(60% 50% at 100% 100%, rgba(255, 213, 44, 0.16) 0%, transparent 70%),
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 40px 40px, 40px 40px;
        }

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
                Pemulihan akses akun Anda.
            </h2>
            <p class="mt-4 text-[15px] leading-relaxed text-white/75">
                Verifikasi identitas dengan username dan NIP terdaftar untuk mengatur ulang password akun gudang.
            </p>
        </div>

        <p class="text-xs text-white/60">&copy; 2026 PT XYZ. Sistem Informasi Gudang Terintegrasi.</p>
    </aside>

    <!-- Panel kanan: form verifikasi -->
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

            <a href="login.php" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-[#0d88a8] transition mb-6">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Kembali ke halaman masuk</span>
            </a>

            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#0d88a8]/10 text-[#0d88a8] text-[11px] font-bold uppercase tracking-wider mb-3">
                <span>Langkah 1 dari 2</span>
            </div>

            <h1 class="text-[28px] font-extrabold text-slate-900 tracking-tight">Lupa password?</h1>
            <p class="text-sm text-slate-500 mt-1.5">Masukkan username dan NIP yang terdaftar untuk melanjutkan reset password.</p>

            <?php if (!empty($error)): ?>
                <div role="alert" class="mt-6 flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-[13px] font-medium">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500 shrink-0"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form id="forgotForm" action="" method="POST" class="mt-7 space-y-5">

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

                <!-- NIP -->
                <div>
                    <label for="nip" class="block text-[13px] font-semibold text-slate-700 mb-2">NIP / ID Pegawai</label>
                    <div class="relative">
                        <i class="fa-regular fa-id-card absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
                        <input
                            id="nip"
                            type="text"
                            name="nip"
                            value="<?php echo htmlspecialchars($_POST['nip'] ?? ''); ?>"
                            required
                            placeholder="Masukkan NIP terdaftar"
                            class="w-full h-12 pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 bg-white border border-slate-200 rounded-xl hover:border-slate-300 focus:outline-none focus:border-[#0d88a8] focus:ring-4 focus:ring-[#0d88a8]/15 transition"
                        >
                    </div>
                </div>

                <!-- Submit -->
                <button
                    type="submit"
                    id="submitBtn"
                    class="w-full h-12 bg-[#0d88a8] hover:bg-[#0a728e] active:scale-[0.99] text-white font-semibold rounded-xl text-sm transition shadow-lg shadow-[#0d88a8]/25 flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0d88a8]/30 disabled:opacity-80 disabled:cursor-not-allowed"
                >
                    <span id="submitText">Verifikasi &amp; Lanjutkan</span>
                    <span id="submitSpinner" class="spinner hidden"></span>
                </button>
            </form>

            <p class="mt-8 text-sm text-slate-500 text-center">
                Sudah ingat password Anda?
                <a href="login.php" class="text-[#0d88a8] font-semibold hover:text-[#0a728e] hover:underline">Masuk sekarang</a>
            </p>

            <p class="lg:hidden mt-10 text-center text-[11px] text-slate-400">
                &copy; 2026 PT XYZ. Sistem Informasi Gudang Terintegrasi.
            </p>
        </div>
    </section>
</main>

<script>
    const form = document.getElementById('forgotForm');
    const submitBtn = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitText');
    const submitSpinner = document.getElementById('submitSpinner');

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitText.textContent = 'Memverifikasi...';
            submitSpinner.classList.remove('hidden');
        });
    }
</script>
</body>
</html>
