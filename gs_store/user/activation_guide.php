<?php
session_start();
require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cara Aktivasi Lisensi - GS Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark custom-navbar sticky-top shadow">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-gamepad me-2"></i>GS STORE</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fa-solid fa-house me-1"></i> Beranda</a></li>
    <li class="nav-item"><a class="nav-link" href="gaming.php"><i class="fa-solid fa-gamepad me-1 text-info"></i> Gaming</a></li>
    <li class="nav-item"><a class="nav-link" href="software.php"><i class="fa-solid fa-laptop-code me-1 text-warning"></i> Software</a></li>
    <li class="nav-item"><a class="nav-link" href="cart.php"><i class="fa-solid fa-cart-shopping me-1"></i> Keranjang</a></li>
    <li class="nav-item"><a class="nav-link" href="history.php"><i class="fa-solid fa-clock-rotate-left me-1"></i> Riwayat</a></li>
    <li class="nav-item"><a class="nav-link" href="my_license.php"><i class="fa-solid fa-key me-1"></i> Lisensi Saya</a></li>
</ul>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle btn btn-cyber-dark btn-sm px-3 text-start d-inline-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--neon-cyan) !important;">
                        <i class="fa-solid fa-user-gear me-2"></i> Hi, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="userDropdown" style="background-color: var(--bg-dark-panel); min-width: 180px;">
                        <li>
                            <a class="dropdown-menu-item dropdown-item py-2 small" href="profile.php" style="color: #a9b1d6;">
                                <i class="fa-solid fa-id-card me-2 text-primary"></i> Profil Saya
                            </a>
                        </li>
                        <li><hr class="dropdown-divider opacity-10 bg-light"></li>
                        <li>
                            <a class="dropdown-menu-item dropdown-item py-2 small" href="../auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari GS STORE?')" style="color: #ff5555;">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Keluar / Logout
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-5 flex-grow-1">
    <div class="p-4 p-md-5 rounded-4 text-white position-relative overflow-hidden shadow-lg mb-4" 
         style="background: rgba(255, 255, 255, 0.05) !important; backdrop-filter: blur(15px); border: 1px solid rgba(0, 255, 204, 0.2);">
        
        <h2 class="fw-bold font-monospace text-uppercase mb-4" style="color: #00ffcc;"><i class="fa-solid fa-book-open me-2"></i> Cara Aktivasi Lisensi</h2>
        <p class="text-muted mb-4" style="color: #a9b1d6 !important;">Ikuti langkah-langkah mudah berikut untuk mengaktifkan produk digital atau game yang sudah Anda beli di GS STORE.</p>
        
        <div class="row g-4 text-start">
            <div class="col-md-6">
                <div class="p-4 rounded-3 h-100" style="background: #0d0e15; border: 1px solid #1f2335;">
                    <h5 class="text-white fw-bold mb-3"><i class="fa-solid fa-gamepad text-primary me-2"></i>Kategori Game (Steam/Epic)</h5>
                    <ol class="text-white-50 small" style="line-height: 1.8;">
                        <li>Buka halaman <strong class="text-white">Lisensi Saya</strong> di akun GS STORE Anda.</li>
                        <li>Salin (Copy) kode serial key yang tertera di sana.</li>
                        <li>Buka aplikasi Launcher (misal: Steam client).</li>
                        <li>Klik menu <strong class="text-white">Games</strong> di bagian atas, pilih <strong class="text-white">Activate a Product on Steam...</strong></li>
                        <li>Masukkan kode lisensi tadi dan klik Next. Game otomatis masuk ke Library!</li>
                    </ol>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-4 rounded-3 h-100" style="background: #0d0e15; border: 1px solid #1f2335;">
                    <h5 class="text-white fw-bold mb-3"><i class="fa-solid fa-laptop-code text-info me-2"></i>Kategori Software (IDM/Windows)</h5>
                    <ol class="text-white-50 small" style="line-height: 1.8;">
                        <li>Pastikan Anda sudah mengunduh software versi resmi terbaru.</li>
                        <li>Buka menu <strong class="text-white">Registration / Activation</strong> di dalam software tersebut.</li>
                        <li>Masukkan nama Anda dan tempelkan kode lisensi resmi dari GS STORE.</li>
                        <li>Klik Aktifkan dan pastikan komputer Anda terhubung ke internet untuk verifikasi server.</li>
                    </ol>
                </div>
            </div>
        </div>
        
        <div class="mt-4 text-center">
            <a href="index.php" class="btn btn-cyber-primary btn-sm px-4"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Beranda</a>
        </div>
    </div>
</div>

<footer class="custom-footer pt-5 pb-3 mt-auto">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <h5 class="mb-3"><i class="fa-solid fa-gamepad me-2"></i>GS STORE</h5>
                <p class="small text-justify">Pusat distribusi lisensi digital Game & Software teraman, termurah, dan tercepat. Belanja kebutuhan digital tanpa ribet dengan jaminan validitas produk selamanya.</p>
                <div class="mt-3">
                    <a href="https://www.instagram.com/whynobyyy_?igsh=MTJwcjk4cGN3N25pMw%3D%3D&utm_source=qr" class="btn btn-sm footer-social-btn me-2 rounded-circle"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/whynobyyy_?igsh=MTJwcjk4cGN3N25pMw%3D%3D&utm_source=qr" class="btn btn-sm footer-social-btn me-2 rounded-circle"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://youtu.be/pTHr1p1miaE?si=9CtU7zUbe2j_A2Wt" class="btn btn-sm footer-social-btn me-2 rounded-circle"><i class="fa-brands fa-twitter"></i></a>
                    <a href="https://youtu.be/pTHr1p1miaE?si=9CtU7zUbe2j_A2Wt" class="btn btn-sm footer-social-btn rounded-circle"><i class="fa-brands fa-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6>Tautan Cepat</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="index.php">Katalog Utama</a></li>
                    <li class="mb-2"><a href="cart.php">Keranjang Saya</a></li>
                    <li class="mb-2"><a href="history.php">Riwayat Pembelian</a></li>
                    <li class="mb-2"><a href="my_license.php">Koleksi Lisensi</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6>Bantuan & Regulasi</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><i class="fa-solid fa-angle-right me-1" style="color:var(--neon-cyan)"></i> <a href="activation_guide.php">Cara Aktivasi Lisensi </a></li>
                    <li class="mb-2"><i class="fa-solid fa-angle-right me-1" style="color:var(--neon-cyan)"></i><a href="refund_policy.php"> Kebijakan Refund</a></li>
                    <li class="mb-2"><i class="fa-solid fa-angle-right me-1" style="color:var(--neon-cyan)"></i><a href="terms_conditions.php"> Syarat & Ketentuan</a></li>
                    <li class="mb-2"><i class="fa-solid fa-angle-right me-1" style="color:var(--neon-cyan)"></i><a href="contact_cs.php"> Hubungi CS</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h6>Kontak Hubung</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><i class="fa-solid fa-envelope me-2" style="color:var(--neon-cyan)"></i> support@gsstore.com</li>
                    <li class="mb-2"><i class="fa-solid fa-phone me-2" style="color:var(--neon-cyan)"></i> +62 812-3456-7890</li>
                    <li class="mb-2"><i class="fa-solid fa-location-dot me-2" style="color:var(--neon-cyan)"></i> Antartika, Jupiter</li>
                    <li class="mt-3"><span class="badge bg-success text-white"><i class="fa-solid fa-clock me-1"></i> CS Online: 24 Jam</span></li>
                </ul>
            </div>
        </div>

        <hr class="my-4" style="border-color: rgba(255,255,255,0.1) !important;">

        <div class="row">
            <div class="col-12 text-center small">
                &copy; 2026 <strong style="color:var(--neon-cyan)">GS STORE</strong>. All Rights Reserved.
            </div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>