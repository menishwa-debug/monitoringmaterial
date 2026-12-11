<?php
require_once 'auth_helper.php';
require_login();
include 'database.php';

// Tentukan jenis data yang ingin diekspor (material atau pengguna)
$type = $_GET['type'] ?? 'material';

if ($type === 'material') {
    $isStaff = is_staff();
    $userGudang = get_user_gudang();
    $filename = "Data_Material_PT_XYZ_" . ($isStaff ? $userGudang . "_" : "") . date('Y-m-d') . ".csv";
    
    // Header untuk memaksa browser mendownload file Excel/CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    // Header kolom Excel
    fputcsv($output, array('ID', 'Kode Material', 'Nama Material', 'Saldo Akhir', 'Pergerakan', 'Gudang', 'Lokasi Gudang'));
    
    // Ambil data dari database (filter per gudang jika Staff)
    if ($isStaff) {
        list($gudangWhereSql, $gudangWhereParams) = build_gudang_where_clause($userGudang);
        $stmt = $pdo->prepare("SELECT * FROM tb_material WHERE $gudangWhereSql ORDER BY id DESC");
        $stmt->execute($gudangWhereParams);
    } else {
        $stmt = $pdo->query("SELECT * FROM tb_material ORDER BY id DESC");
    }
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, array(
            $row['id'] ?? '',
            $row['kode_material'] ?? ($row['no_material'] ?? ''),
            $row['nama_material'] ?? ($row['deskripsi_material'] ?? ''),
            $row['saldo_akhir'] ?? ($row['stock'] ?? 0),
            $row['pergerakan'] ?? '',
            $row['gudang'] ?? '',
            $row['lokasi_gudang'] ?? ''
        ));
    }
    fclose($output);
    exit();

} elseif ($type === 'user') {
    require_admin('gudang.php');
    $filename = "Data_Pengguna_PT_XYZ_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'NIP', 'Nama Pengguna', 'Username/Email', 'Status/Level', 'Tanggal Dibuat'));
    
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, array(
            $row['id'],
            $row['nip'] ?? '-',
            $row['username'],
            $row['email'] ?? '-',
            $row['status'] ?? 'Pegawai',
            $row['created_at']
        ));
    }
    fclose($output);
    exit();
}
?>