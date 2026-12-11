<?php
/**
 * Helper pemetaan kategori material ke foto default di uploads/kategori/
 * serta utilitas penghapusan foto aman agar foto bersama tidak ikut terhapus.
 */

function get_material_category_photo_map(): array {
    return [
        'Clamp'                  => 'kategori/clamp.svg',
        'Relay'                  => 'kategori/relay.svg',
        'Baterai'                => 'kategori/baterai.svg',
        'Kabel'                  => 'kategori/kabel.svg',
        'String Set'             => 'kategori/string_set.svg',
        'CT/PT/CVT'              => 'kategori/ct_pt_cvt.svg',
        'Circuit Breaker'        => 'kategori/circuit_breaker.svg',
        'Box/Panel'              => 'kategori/box_panel.svg',
        'Fastener'               => 'kategori/fastener.svg',
        'Terminasi & Lug'        => 'kategori/terminasi_lug.svg',
        'Transformator'          => 'kategori/transformator.svg',
        'Insulator'              => 'kategori/insulator.svg',
        'Spare Part'             => 'kategori/spare_part.svg',
        'Tower & Tiang'          => 'kategori/tower_tiang.svg',
        'Aksesori Konduktor'     => 'kategori/aksesori_konduktor.svg',
        'Grounding'              => 'kategori/grounding.svg',
        'Disconnecting Switch'   => 'kategori/disconnecting_switch.svg',
        'Oli/Gas/Kimia'          => 'kategori/oli_gas_kimia.svg',
        'Lampu'                  => 'kategori/lampu.svg',
        'SCADA & Telekomunikasi' => 'kategori/scada_telekomunikasi.svg',
        'Alat Kerja'             => 'kategori/alat_kerja.svg',
        'Rectifier/Charger'      => 'kategori/rectifier_charger.svg',
        'Mekanikal & Utilitas'   => 'kategori/mekanikal_utilitas.svg',
        'Bushing'                => 'kategori/bushing.svg',
        'Pengaman (Fuse/MCB)'    => 'kategori/pengaman_fuse_mcb.svg',
        'Cadangan Material'      => 'kategori/cadangan_material.svg',
    ];
}

function get_default_material_photo(?string $kategori): string {
    $kategoriTrim = trim((string) $kategori);
    $map = get_material_category_photo_map();

    foreach ($map as $key => $relPath) {
        if (strcasecmp($kategoriTrim, $key) === 0) {
            return $relPath;
        }
    }

    return 'kategori/umum.svg';
}

function is_default_category_photo(?string $filename): bool {
    $filename = ltrim(str_replace('\\', '/', trim((string) $filename)), '/');
    return strpos($filename, 'kategori/') === 0;
}

/**
 * Hapus file foto lama hanya jika bukan foto kategori bawaan
 * dan tidak lagi dipakai oleh baris material lain di database.
 */
function safe_delete_material_photo(PDO $pdo, ?string $filename, int $excludeId = 0, string $uploadDir = './uploads/'): void {
    $filename = trim((string) $filename);
    if ($filename === '' || is_default_category_photo($filename)) {
        return;
    }

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tb_material WHERE dokumentasi_material = ? AND id != ?");
        $stmt->execute([$filename, $excludeId]);
        $usageCount = (int) $stmt->fetchColumn();
        if ($usageCount > 0) {
            return;
        }
    } catch (Exception $e) {
        return;
    }

    $fullPath = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . basename($filename);
    if (file_exists($fullPath) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}
