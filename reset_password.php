<?php
session_start();
include 'database.php';
include 'log_helper.php';

$error = '';
$tokenValid = false;
$resetData = $_SESSION['password_reset'] ?? null;
$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));

if (
    is_array($resetData) &&
    !empty($resetData['token']) &&
    !empty($resetData['user_id']) &&
    $token !== '' &&
    hash_equals($resetData['token'], $token)
) {
    if (time() <= (int) ($resetData['expires_at'] ?? 0)) {
        $tokenValid = true;
    } else {
        unset($_SESSION['password_reset']);
        $error = 'Sesi reset password telah kadaluarsa (lebih dari 10 menit). Silakan verifikasi ulang akun Anda.';
    }
} else {
    $error = 'Tautan atau sesi reset password tidak valid. Silakan mulai dari halaman Lupa Password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($newPassword === '' || $confirmPassword === '') {
        $error = 'Password baru dan konfirmasi password wajib diisi!';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password baru minimal harus terdiri dari 6 karakter!';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Konfirmasi password tidak cocok dengan password baru!';
    } else {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE tb_pengguna SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, (int) $resetData['user_id']]);

            catat_log_dan_notif(
                $pdo,
                $resetData['username'],
                'RESET PASSWORD',
                'Pengguna ' . $resetData['username'] . ' berhasil mengatur ulang password.'
            );

            unset($_SESSION['password_reset']);
            $_SESSION['reset_success'] = 'Password berhasil diubah! Silakan masuk menggunakan password baru Anda.';

            header("Location: login.php");
            exit();
        } catch (Exception $e) {
            $error = 'Gagal memperbarui password di database: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Sistem Monitoring Material PT XYZ</title>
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
                Buat password baru yang aman.
            </h2>
            <p class="mt-4 text-[15px] leading-relaxed text-white/75">
                Gunakan minimal 6 karakter agar akun gudang Anda tetap terlindungi dengan baik.
            </p>
        </div>

        <p class="text-xs text-white/60">&copy; 2026 PT XYZ. Sistem Informasi Gudang Terintegrasi.</p>
    </aside>

    <!-- Panel kanan: form reset -->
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

            <?php if ($tokenValid): ?>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-[#0d88a8]/10 text-[#0d88a8] text-[11px] font-bold uppercase tracking-wider mb-3">
                    <span>Langkah 2 dari 2</span>
                </div>

                <h1 class="text-[28px] font-extrabold text-slate-900 tracking-tight">Reset password</h1>
                <p class="text-sm text-slate-500 mt-1.5">
                    Atur password baru untuk akun
                    <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($resetData['nama']); ?></span>
                    (<span class="font-mono text-xs text-slate-600"><?php echo htmlspecialchars($resetData['username']); ?></span>).
                </p>

                <?php if (!empty($error)): ?>
                    <div role="alert" class="mt-6 flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-[13px] font-medium">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500 shrink-0"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form id="resetForm" action="" method="POST" class="mt-7 space-y-5">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <!-- Password Baru -->
                    <div>
                        <label for="new_password" class="block text-[13px] font-semibold text-slate-700 mb-2">Password Baru</label>
                        <div class="relative">
                            <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
                            <input
                                id="new_password"
                                type="password"
                                name="new_password"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Minimal 6 karakter"
                                class="w-full h-12 pl-11 pr-12 text-sm text-slate-900 placeholder:text-slate-400 bg-white border border-slate-200 rounded-xl hover:border-slate-300 focus:outline-none focus:border-[#0d88a8] focus:ring-4 focus:ring-[#0d88a8]/15 transition"
                            >
                            <button
                                type="button"
                                data-toggle-target="new_password"
                                aria-label="Tampilkan atau sembunyikan password baru"
                                class="toggle-password-btn absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0d88a8]/40 transition"
                            >
                                <i class="fa-regular fa-eye text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Konfirmasi Password Baru -->
                    <div>
                        <label for="confirm_password" class="block text-[13px] font-semibold text-slate-700 mb-2">Konfirmasi Password Baru</label>
                        <div class="relative">
                            <i class="fa-solid fa-shield-halved absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm pointer-events-none"></i>
                            <input
                                id="confirm_password"
                                type="password"
                                name="confirm_password"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Ulangi password baru"
                                class="w-full h-12 pl-11 pr-12 text-sm text-slate-900 placeholder:text-slate-400 bg-white border border-slate-200 rounded-xl hover:border-slate-300 focus:outline-none focus:border-[#0d88a8] focus:ring-4 focus:ring-[#0d88a8]/15 transition"
                            >
                            <button
                                type="button"
                                data-toggle-target="confirm_password"
                                aria-label="Tampilkan atau sembunyikan konfirmasi password"
                                class="toggle-password-btn absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0d88a8]/40 transition"
                            >
                                <i class="fa-regular fa-eye text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        id="submitBtn"
                        class="w-full h-12 bg-[#0d88a8] hover:bg-[#0a728e] active:scale-[0.99] text-white font-semibold rounded-xl text-sm transition shadow-lg shadow-[#0d88a8]/25 flex items-center justify-center gap-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-[#0d88a8]/30 disabled:opacity-80 disabled:cursor-not-allowed"
                    >
                        <span id="submitText">Simpan Password Baru</span>
                        <span id="submitSpinner" class="spinner hidden"></span>
                    </button>
                </form>
            <?php else: ?>
                <h1 class="text-[28px] font-extrabold text-slate-900 tracking-tight">Sesi tidak valid</h1>
                <p class="text-sm text-slate-500 mt-1.5">Verifikasi akun diperlukan sebelum Anda dapat mengatur ulang password.</p>

                <div role="alert" class="mt-6 flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-[13px] font-medium">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500 shrink-0"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>

                <a
                    href="forgot_password.php"
                    class="mt-6 w-full h-12 bg-[#0d88a8] hover:bg-[#0a728e] text-white font-semibold rounded-xl text-sm transition shadow-lg shadow-[#0d88a8]/25 flex items-center justify-center gap-2"
                >
                    <span>Ke Halaman Lupa Password</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            <?php endif; ?>

            <p class="lg:hidden mt-10 text-center text-[11px] text-slate-400">
                &copy; 2026 PT XYZ. Sistem Informasi Gudang Terintegrasi.
            </p>
        </div>
    </section>
</main>

<script>
    document.querySelectorAll('.toggle-password-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-toggle-target');
            const input = document.getElementById(targetId);
            const icon = btn.querySelector('i');
            if (!input || !icon) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !isHidden);
            icon.classList.toggle('fa-eye-slash', isHidden);
        });
    });

    const form = document.getElementById('resetForm');
    const submitBtn = document.getElementById('submitBtn');
    const submitText = document.getElementById('submitText');
    const submitSpinner = document.getElementById('submitSpinner');

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitText.textContent = 'Menyimpan...';
            submitSpinner.classList.remove('hidden');
        });
    }
</script>
</body>
</html>
