<?php
require_once 'auth_helper.php';
require_admin('gudang.php');

include 'database.php'; // Hubungkan ke file koneksi database PDO kamu

$message = '';
$error = '';

if (isset($_POST['submit'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $fileTmpPath = $_FILES['csv_file']['tmp_name'];
        $fileName = $_FILES['csv_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension === 'csv') {
            try {
                if (($handle = fopen($fileTmpPath, 'r')) !== FALSE) {
                    
                    // 1. Kosongkan tabel terlebih dahulu agar data lama tidak menumpuk/double
                    $pdo->exec("TRUNCATE TABLE tb_material");

                    // 2. Lewati baris pertama (header CSV: gudang, id_material, dll)
                    fgetcsv($handle, 1000, ",");

                    // 3. Siapkan prepared statement agar aman dari SQL Injection
                    $sql = "INSERT INTO tb_material (gudang, id_material, kode_material, nama_material, satuan, kategori, lokasi_gudang, saldo_awal, masuk, keluar, saldo_akhir, jenis_stok, pergerakan, kondisi, umur_material, dokumentasi_material) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);

                    $rowCount = 0;
                    // 4. Baca isi CSV baris demi baris secara otomatis
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (count($data) >= 15) {
                            $gudang               = $data[0] ?? '';
                            $id_material          = $data[1] ?? '';
                            $kode_material        = $data[2] ?? '';
                            $nama_material        = $data[3] ?? '';
                            $satuan               = $data[4] ?? '';
                            $kategori             = $data[5] ?? '';
                            $lokasi_gudang        = $data[6] ?? '';
                            $saldo_awal           = is_numeric($data[7]) ? $data[7] : 0;
                            $masuk                = is_numeric($data[8]) ? $data[8] : 0;
                            $keluar               = is_numeric($data[9]) ? $data[9] : 0;
                            $saldo_akhir          = is_numeric($data[10]) ? $data[10] : 0;
                            $jenis_stok           = $data[11] ?? '';
                            $pergerakan           = $data[12] ?? '';
                            $kondisi              = $data[13] ?? '';
                            $umur_material        = $data[14] ?? '';
                            $dokumentasi_material = !empty($data[15]) ? $data[15] : null;

                            $stmt->execute([
                                $gudang, $id_material, $kode_material, $nama_material, 
                                $satuan, $kategori, $lokasi_gudang, $saldo_awal, 
                                $masuk, $keluar, $saldo_akhir, $jenis_stok, 
                                $pergerakan, $kondisi, $umur_material, $dokumentasi_material
                            ]);
                            $rowCount++;
                        }
                    }
                    fclose($handle);
                    $message = "Berhasil mengimpor $rowCount data material dari semua gudang ke database!";
                } else {
                    $error = "Gagal membuka file CSV.";
                }
            } catch (Exception $e) {
                $error = "Terjadi kesalahan database: " . $e->getMessage();
            }
        } else {
            $error = "Format file salah! Harap unggah file berformat .csv";
        }
    } else {
        $error = "Silakan pilih file CSV terlebih dahulu.";
    }
}

// Panggil layout header proyekmu
include 'layout/header.html';
?>

<div class="max-w-xl mx-auto bg-white rounded-xl shadow-lg border border-slate-200 p-8 mt-10 mb-10">
    <h1 class="text-xl font-black text-slate-800 uppercase tracking-tight mb-2">
        <i class="fa-solid fa-file-csv text-[#2991cc] mr-2"></i> Import Data Material CSV
    </h1>
    <p class="text-xs text-slate-500 mb-6">Unggah file CSV stok material gudang PT XYZ untuk dimasukkan otomatis ke database.</p>

    <?php if (!empty($message)): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs p-4 rounded-xl mb-6 font-medium flex items-center">
            <i class="fa-solid fa-circle-check mr-2 text-base"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs p-4 rounded-xl mb-6 font-medium flex items-center">
            <i class="fa-solid fa-circle-exclamation mr-2 text-base"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form action="import.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">Pilih File CSV Stok Material</label>
            <input type="file" name="csv_file" accept=".csv" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-[#2991cc] hover:file:bg-sky-100 border border-slate-200 rounded-xl p-2 bg-slate-50">
        </div>

        <button type="submit" name="submit" class="w-full bg-[#2991cc] hover:bg-[#237aa8] text-white font-bold py-2.5 px-4 rounded-xl text-xs transition shadow-sm">
            <i class="fa-solid fa-upload mr-1.5"></i> Proses Import ke Database
        </button>
    </form>
</div>

<?php 
// Panggil layout footer proyekmu
include 'layout/footer.html'; 
?>