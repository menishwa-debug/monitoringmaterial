<?php
session_start();
// Jika sudah login, langsung arahkan ke index.php (dashboard)
if (isset($_SESSION['user_logged_in']) &&$_SESSION['user_logged_in'] === true) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Monitoring Material - PT XYZ</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- File CSS Kustom -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="min-h-screen flex flex-col justify-between relative overflow-x-hidden font-sans text-white">

    <!-- Latar Belakang Foto Gudang Industri -->
    <div class="absolute inset-0 bg-cover bg-center z-0" style="background-image: url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?q=80&w=1920&auto=format&fit=crop');"></div>
    <!-- Lapisan Gelap Netral (Tanpa Biru agar Foto Tetap Tajam) -->
    <div class="absolute inset-0 bg-slate-950/80 z-0"></div>

    <!-- Top Bar / Header Bersih (Hanya Logo PT XYZ & Tombol Login) -->
    <header class="relative z-10 w-full px-8 py-6 flex justify-between items-center max-w-7xl mx-auto">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-[#ffd52c] rounded-lg flex items-center justify-center text-slate-900 font-black text-xl shadow-md">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <div>
                <span class="text-lg font-black tracking-wider uppercase text-white">PT XYZ</span>
                <span class="block text-[10px] text-[#ffd52c] font-bold tracking-widest uppercase">Logistics & Material</span>
            </div>
        </div>
        <div>
            <a href="login.php" class="bg-[#ffd52c] hover:bg-[#ffc107] text-slate-900 font-extrabold px-6 py-2.5 rounded-lg text-xs shadow-lg transition flex items-center space-x-2">
                <i class="fa-solid fa-right-to-bracket"></i>
                <span>Login Sistem</span>
            </a>
        </div>
    </header>

    <!-- Bagian Konten Utama (Hero Section) di Tengah -->
    <main class="relative z-10 max-w-5xl mx-auto px-6 py-20 text-center flex-grow flex flex-col justify-center items-center space-y-6">
        
        <!-- Label Informasi Sistem -->
        <div class="inline-flex items-center space-x-2 bg-blue-900/60 border border-blue-400/30 px-4 py-1.5 rounded-full text-xs font-semibold text-sky-