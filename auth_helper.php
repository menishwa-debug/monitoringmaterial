<?php
/**
 * Helper Autentikasi, Role (Admin / Staff), dan Pembatasan Gudang
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Daftar 8 wilayah gudang resmi PT XYZ.
 */
function get_gudang_list(): array {
    return ['Bandung', 'Bekasi', 'Bogor', 'Cirebon', 'Karawang', 'Purwokerto', 'Salatiga', 'Semarang'];
}

/**
 * Pastikan pengguna sudah login; jika belum, arahkan ke login.php.
 */
function require_login(): void {
    if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Kembalikan role pengguna dalam huruf kecil ('admin' atau 'staff').
 */
function get_user_role(): string {
    $raw = strtolower(trim((string) ($_SESSION['role'] ?? 'staff')));
    if ($raw === 'admin' || $raw === 'administrator') {
        return 'admin';
    }
    return 'staff';
}

function is_staff(): bool {
    return get_user_role() === 'staff';
}

function is_admin(): bool {
    return get_user_role() === 'admin';
}

/**
 * Batasi halaman hanya untuk Admin. Jika Staff mencoba akses, arahkan ke halaman tujuan.
 */
function require_admin(string $redirect = 'gudang.php'): void {
    require_login();
    if (!is_admin()) {
        header("Location: " . $redirect);
        exit();
    }
}

/**
 * Ambil nilai lokasi_gudang mentah dari session.
 */
function get_user_gudang_raw(): string {
    return trim((string) ($_SESSION['lokasi_gudang'] ?? 'Bandung'));
}

/**
 * Normalisasi nama gudang (mis. "Gudang Bandung" / "Bandung (Kantor Induk)" / "GdUPTBKS-Bekasi" -> "Bandung" / "Bekasi").
 */
function normalize_gudang(string $raw): string {
    $raw = trim($raw);
    if ($raw === '' || $raw === '-') {
        return 'Bandung';
    }

    foreach (get_gudang_list() as $g) {
        if (stripos($raw, $g) !== false) {
            return $g;
        }
    }

    $prefixMap = [
        'GdBDG'    => 'Bandung',
        'GdUPTBKS' => 'Bekasi',
        'GdBKS'    => 'Bekasi',
        'GdBGR'    => 'Bogor',
        'GdCRB'    => 'Cirebon',
        'GdKRW'    => 'Karawang',
        'GdPWT'    => 'Purwokerto',
        'GdSLG'    => 'Salatiga',
        'GdSMG'    => 'Semarang',
    ];
    foreach ($prefixMap as $prefix => $wilayah) {
        if (stripos($raw, $prefix) !== false) {
            return $wilayah;
        }
    }

    $cleaned = trim(str_ireplace('Gudang ', '', $raw));
    return $cleaned !== '' ? $cleaned : 'Bandung';
}

/**
 * Ambil nama wilayah gudang Staff yang sudah dinormalisasi (mis. "Bekasi").
 */
function get_user_gudang(): string {
    return normalize_gudang(get_user_gudang_raw());
}

/**
 * Bangun klausa SQL WHERE dan parameter untuk memfilter tb_material berdasarkan 1 gudang.
 * Menangani variasi penulisan di DB ("Bandung", "Gudang Bandung", "Bandung (Kantor Induk)").
 */
function build_gudang_where_clause(string $gudang): array {
    $normalized = normalize_gudang($gudang);
    $variants = array_values(array_unique(array_filter([
        strtolower($normalized),
        strtolower('Gudang ' . $normalized),
        strtolower($normalized . ' (Kantor Induk)'),
        strtolower(trim($gudang)),
    ])));

    $placeholders = implode(', ', array_fill(0, count($variants), '?'));
    $sql = "(LOWER(TRIM(COALESCE(gudang, ''))) IN ($placeholders) OR LOWER(TRIM(COALESCE(lokasi_gudang, ''))) IN ($placeholders))";
    $params = array_merge($variants, $variants);

    return [$sql, $params];
}

/**
 * Cek apakah satu baris data material milik gudang tertentu.
 */
function material_matches_gudang(array $mat, string $targetGudang): bool {
    $targetNorm = strtolower(normalize_gudang($targetGudang));
    $rowGudang = trim((string) ($mat['gudang'] ?? ''));
    $rowLokasi = trim((string) ($mat['lokasi_gudang'] ?? ''));

    if ($rowGudang !== '' && strtolower(normalize_gudang($rowGudang)) === $targetNorm) {
        return true;
    }
    if ($rowLokasi !== '' && strtolower(normalize_gudang($rowLokasi)) === $targetNorm) {
        return true;
    }
    return false;
}

/**
 * Tampilkan halaman Akses Ditolak (HTTP 403) yang rapi dan hentikan eksekusi.
 */
function render_access_denied(string $message, string $backUrl = 'gudang.php', string $backLabel = 'Kembali ke Gudang Saya'): void {
    http_response_code(403);
    include __DIR__ . '/layout/header.html';
    ?>
    <div class="max-w-lg mx-auto my-12 bg-white rounded-xl border border-rose-200 shadow-sm p-8 text-center">
        <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center text-2xl mx-auto mb-4">
            <i class="fa-solid fa-lock"></i>
        </div>
        <h1 class="text-lg font-extrabold text-slate-800">Akses Gudang Dibatasi</h1>
        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
            <?php echo htmlspecialchars($message); ?>
        </p>
        <div class="mt-6 flex items-center justify-center gap-2.5">
            <a href="<?php echo htmlspecialchars($backUrl); ?>" class="inline-flex items-center gap-2 bg-[#0d88a8] hover:bg-[#0a718c] text-white font-semibold px-4 py-2.5 rounded-lg text-xs transition shadow-sm">
                <i class="fa-solid fa-warehouse"></i>
                <span><?php echo htmlspecialchars($backLabel); ?></span>
            </a>
            <a href="index.php" class="inline-flex items-center gap-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold px-4 py-2.5 rounded-lg text-xs transition">
                <span>Beranda</span>
            </a>
        </div>
    </div>
    <?php
    include __DIR__ . '/layout/footer.html';
    exit();
}
