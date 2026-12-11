<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';

// Ambil info staff/PIC yang sedang aktif dari sesi login
$nama_pic = $_SESSION['nama'] ?? $_SESSION['user'] ?? 'Administrator';
$role_pic = get_user_role();
$isStaff = is_staff();
$userGudang = get_user_gudang();
$lokasi_pic = $isStaff ? ('Gudang ' . $userGudang) : ($_SESSION['lokasi_gudang'] ?? 'Pusat');
$waktu_unduh = date('d-m-Y H:i:s');

// Tangkap parameter filter dari modal (Staff selalu dikunci ke gudang miliknya)
$target = $_GET['target'] ?? 'semua';
$nama_gudang = $_GET['nama_gudang'] ?? '';

try {
    if ($isStaff) {
        list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($userGudang);
        $stmt = $pdo->prepare("SELECT * FROM tb_material WHERE $gudangWhereSql ORDER BY id DESC");
        $stmt->execute($gudangWhereParams);
        $judul_laporan = "LAPORAN INVENTARIS MATERIAL - GUDANG: " . strtoupper($userGudang);
    } elseif ($target === 'gudang' && !empty($nama_gudang)) {
        list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($nama_gudang);
        $stmt = $pdo->prepare("SELECT * FROM tb_material WHERE $gudangWhereSql ORDER BY id DESC");
        $stmt->execute($gudangWhereParams);
        $judul_laporan = "LAPORAN INVENTARIS MATERIAL - GUDANG: " . strtoupper($nama_gudang);
    } else {
        $stmt = $pdo->query("SELECT * FROM tb_material ORDER BY id DESC");
        $judul_laporan = "LAPORAN KESELURUHAN INVENTARIS MATERIAL PT XYZ";
    }
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $materials = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?php echo $judul_laporan; ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; font-size: 11px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #2991cc; padding-bottom: 10px; }
        .header h2 { margin: 0; color: #2991cc; text-transform: uppercase; font-size: 16px; }
        .header p { margin: 3px 0; color: #666; font-size: 11px; }
        .meta-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 10px; }
        .meta-box table { width: 100%; border: none; }
        .meta-box td { border: none; padding: 2px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        table.data th { background-color: #2991cc; color: #fff; font-weight: bold; text-align: center; font-size: 10px; }
        table.data td.center { text-align: center; }
        .footer { margin-top: 30px; text-align: right; font-size: 10px; color: #666; }
    </style>
</head>
<body onload="window.print()">

    <div class="header">
        <h2>PT XYZ - Sistem Informasi Gudang Terintegrasi</h2>
        <p><b><?php echo $judul_laporan; ?></b></p>
    </div>

    <!-- Informasi Meta Unduh & PIC Staff -->
    <div class="meta-box">
        <table>
            <tr>
                <td><b>Waktu Unduh:</b> <?php echo $waktu_unduh; ?> WIB</td>
                <td><b>Wilayah Kerja PIC:</b> <?php echo htmlspecialchars($lokasi_pic); ?></td>
            </tr>
            <tr>
                <td><b>Dibuat Oleh (PIC):</b> <?php echo htmlspecialchars($nama_pic); ?> (<?php echo ucfirst($role_pic); ?>)</td>
                <td><b>Total Data Ditampilkan:</b> <?php echo count($materials); ?> Item Material</td>
            </tr>
        </table>
    </div>

    <!-- Tabel Data PDF -->
    <table class="data">
        <thead>
            <tr>
                <th>No</th>
                <th>ID / Kode</th>
                <th>Nama & Deskripsi Material</th>
                <th>Satuan</th>
                <th>Awal</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Akhir</th>
                <th>Gudang / Lokasi</th>
                <th>Pergerakan</th>
                <th>Kondisi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($materials) > 0): ?>
                <?php $no = 1; foreach ($materials as $row): ?>
                <tr>
                    <td class="center"><?php echo $no++; ?></td>
                    <td><b><?php echo htmlspecialchars($row['id_material']); ?></b><br><span style="font-size:9px; color:#666;"><?php echo htmlspecialchars($row['kode_material']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['nama_material']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['satuan']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['saldo_awal'] ?? 0); ?></td>
                    <td class="center" style="color: green; font-weight: bold;">+<?php echo htmlspecialchars($row['masuk'] ?? 0); ?></td>
                    <td class="center" style="color: #b45309; font-weight: bold;">-<?php echo htmlspecialchars($row['keluar'] ?? 0); ?></td>
                    <td class="center" style="font-weight: bold; color: #2991cc;"><?php echo htmlspecialchars($row['saldo_akhir'] ?? 0); ?></td>
                    <td><b><?php echo htmlspecialchars($row['gudang']); ?></b><br><span style="font-size:9px; color:#2991cc;"><?php echo htmlspecialchars($row['lokasi_gudang']); ?></span></td>
                    <td class="center"><?php echo htmlspecialchars($row['pergerakan']); ?></td>
                    <td><?php echo htmlspecialchars($row['kondisi']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="11" class="center" style="padding: 20px; color: #777;">Tidak ada data material untuk laporan ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>Dokumen ini dicetak secara otomatis oleh Sistem Monitoring Material PT XYZ pada <?php echo $waktu_unduh; ?></p>
    </div>

</body>
</html>