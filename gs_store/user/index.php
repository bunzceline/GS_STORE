<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

// Handling Filter & Search
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$genre = $_GET['genre'] ?? '';
$platform = $_GET['platform'] ?? '';

// PERBAIKAN DI SINI: Menggunakan LEFT JOIN agar produk tanpa review TETAP TAMPIL!
$query = "SELECT p.*, c.category_name, 
                 COALESCE(AVG(r.rating), 0) as avg_rating, 
                 COUNT(r.id_review) as total_reviews 
          FROM products p 
          JOIN categories c ON p.id_category = c.id_category 
          LEFT JOIN product_reviews r ON p.id_product = r.id_product 
          WHERE 1=1";
$params = [];

if ($search) { $query .= " AND p.product_name LIKE ?"; $params[] = "%$search%"; }
if ($category) { $query .= " AND p.id_category = ?"; $params[] = $category; }
if ($genre) { $query .= " AND p.genre = ?"; $params[] = $genre; }
if ($platform) { $query .= " AND p.platform = ?"; $params[] = $platform; }

// WAJIB PAKAI GROUP BY agar hitungan AVG() dan COUNT() tidak menyatukan semua baris produk menjadi satu item
$query .= " GROUP BY p.id_product ORDER BY p.id_product DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GS Store - Toko Lisensi Game & Software</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* CSS TAMBAHAN UNTUK MEMBUAT EFEK GRADASI GAMBAR MENYATU DENGAN CARD */
        .card-product {

            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 229, 255, 0.15) !important;
            background: #ffffff !important;
            transition: all 0.3s ease;
        }
        .card-product:hover {
            border-color: var(--neon-cyan) !important;
            box-shadow: 0 5px 1px rgba(0, 229, 255, 0.2) !important;
            transform: translateY(-4px);
        }

    </style>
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
    
    <div class="p-4 p-md-5 mb-5 rounded-4 position-relative overflow-hidden shadow-lg" 
         style="background: rgba(255, 255, 255, 0.08) !important; 
                backdrop-filter: blur(15px) saturate(180%); 
                -webkit-backdrop-filter: blur(15px) saturate(180%); 
                border: 1px solid rgba(0, 255, 204, 0.3); 
                box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.45);">
        
        <div class="position-absolute" style="width: 250px; height: 250px; background: radial-gradient(circle, rgba(0,255,204,0.22) 0%, rgba(0,0,0,0) 70%); top: -30px; right: -30px; z-index: 1;"></div>
        <div class="position-absolute" style="width: 200px; height: 200px; background: radial-gradient(circle, rgba(13,110,253,0.2) 0%, rgba(0,0,0,0) 70%); bottom: -40px; left: -40px; z-index: 1;"></div>

        <div class="row align-items-center position-relative" style="z-index: 2;">
            <div class="col-lg-7 text-center text-lg-start mb-4 mb-lg-0">
                <span class="badge text-uppercase mb-3 px-3 py-2 border border-info border-opacity-40 font-monospace" style="letter-spacing: 1.5px; font-size: 0.75rem; background-color: #0d0e15 !important; color: #00ffcc !important;">
                    <i class="fa-solid fa-bolt me-1 text-warning animate-pulse"></i> 100% Automated System
                </span>
                <h1 class="display-4 font-monospace text-uppercase mb-3" style="letter-spacing: -1px; line-height: 1.1; font-weight: 900; color: #000000 !important;">
                    Instant Delivery, <br>
                    <span style="color: #00b893; text-shadow: 0 0 20px rgba(0,255,204,0.5);">Genuine Keys.</span>
                </h1>
                <p class="lead my-3 fs-6 pe-lg-4 fw-medium" style="line-height: 1.6; color: #000000 !important; text-shadow: 1px 1px 2px rgba(0,0,0,0.6);">
                    Dapatkan akses penuh ke lisensi software premium original dan game favorit terpopuler dengan pengiriman otomatis instan langsung setelah pembayaran sukses.
                </p>
                <div class="mt-4 d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start">
                    <span class="badge border border-secondary border-opacity-30 p-2 px-3 small rounded-3" style="background-color: #0d0e15 !important; color: #ffffff !important;"><i class="fa-solid fa-circle-check text-success me-1"></i> Original Global Retail</span>
                    <span class="badge border border-secondary border-opacity-30 p-2 px-3 small rounded-3" style="background-color: #0d0e15 !important; color: #ffffff !important;"><i class="fa-solid fa-shield-halved text-primary me-1"></i> Anti-Revoke Warranty</span>
                </div>
            </div>
            
            <div class="col-lg-5 text-center d-none d-lg-block">
                <div class="position-relative d-inline-block p-4">
                    <div class="p-4 rounded-4" 
                         style="background: #0d0e15 !important; 
                                border: 1px dashed rgba(0, 255, 204, 0.5); 
                                box-shadow: 0 15px 35px rgba(0,0,0,0.6);">
                        <i class="fa-solid fa-cubes-technological text-info mb-3 d-block" style="font-size: 3.5rem; filter: drop-shadow(0 0 12px rgba(0, 180, 255, 0.6));"></i>
                        <h6 class="fw-bold font-monospace text-white mb-1" style="letter-spacing: 0.5px;">GS-Store extended</h6>
                        <p class="text-muted small mb-0 font-monospace" style="font-size: 0.7rem;">STATUS: <span class="text-success fw-bold"><i class="fa-solid fa-circle small me-1 animate-ping"></i> OPERATIONAL</span></p>
                    </div>
                </div>
            </div>
        </div>

    </div>

   

    <h3 class="mb-4 fw-bold text-dark border-start border-4 border-primary ps-3">Produk Terkini</h3>
    <div class="row">
        <?php if(empty($products)): ?>
            <div class="col-12"><div class="alert alert-warning text-center shadow-sm">Produk tidak ditemukan atau belum ditambahkan oleh admin.</div></div>
        <?php endif; ?>
        <?php foreach($products as $prod): ?>
<div class="col-sm-6 col-md-4 col-lg-3 mb-4">
    <div class="card-product h-100 shadow-sm d-flex flex-column">
        
        <div class="img-container-cyber" style="min-height: 500px; max-height: 200px; overflow: hidden;">
            <img src="../assets/images/<?= htmlspecialchars($prod['image'] ?? 'default.jpg') ?>" 
                 alt="<?= htmlspecialchars($prod['product_name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        
        <div class="card-body d-flex flex-column p-3 pt-2">
            <div class="mt-auto">
                <span class="badge bg-cyan-neon mb-2 align-self-start small text-uppercase" style="font-size: 0.7rem;"><?= htmlspecialchars($prod['category_name']) ?></span>
                
                <h5 class="card-title text-dark fw-bold mb-1 text-truncate-2" title="<?= htmlspecialchars($prod['product_name']) ?>" style="min-height: 48px;">
                    <?= htmlspecialchars($prod['product_name']) ?>
                </h5>
                
                <p class="text-muted small mb-0"><i class="fa-solid fa-laptop text-primary me-1"></i><?= $prod['platform'] ?> | <?= $prod['genre'] ?></p>
            </div>
            
            <div class="mt-auto">
                <p class="product-price fs-5 mb-1 mt-2">Rp <?= number_format($prod['price'], 0, ',', '.') ?></p>
                
                <div class="mb-3 small text-warning">
                    <?php 
                    $rating = round($prod['avg_rating']); 
                    for ($i = 1; $i <= 5; $i++) {
                        echo ($i <= $rating) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                    }
                    ?>
                    <span class="text-secondary ms-1">(<?= number_format($prod['avg_rating'], 1) ?> / <?= $prod['total_reviews'] ?> Ulasan)</span>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge rounded-pill <?= $prod['status'] == 'AVAILABLE' ? 'bg-success' : 'bg-danger' ?>"><?= $prod['status'] ?></span>
                    <small class="text-secondary fw-bold">Stok: <?= $prod['stock'] ?></small>
                </div>
                
                <a href="product_detail.php?id=<?= $prod['id_product'] ?>" class="btn btn-cyber-dark btn-sm w-100"><i class="fa-solid fa-circle-info me-1"></i> Lihat Detail</a>
            </div>
        </div>
</div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row align-items-center bg-white p-4 p-md-5 rounded-3 shadow-sm border border-light my-5">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-3">Tentang <span style="color: #1200ff;">GS STORE</span></h2>
            <p class="text-muted lead">Penyedia terpercaya untuk pemenuhan lisensi digital Video Game premium dan Software produktivitas original.</p>
            <p class="text-secondary" style="text-align: justify;"><strong>GS STORE</strong> berkomitmen menghadirkan produk 100% legal dan bergaransi penuh. Menggunakan arsitektur sistem pengiriman kode otomatis instan kami, Anda tidak perlu lagi menunggu barang fisik dikirimkan—cukup selesaikan pembayaran, dan kode lisensi resmi Anda langsung tersaji detik itu juga di dasbor akun Anda.</p>
            <div class="row g-3 mt-2 fw-semibold text-dark">
                <div class="col-sm-6"><i class="fa-solid fa-bolt text-info me-2"></i> Pengiriman Instan Otomatis</div>
                <div class="col-sm-6"><i class="fa-solid fa-shield-halved text-primary me-2"></i> 100% Kunci Lisensi Original</div>
                <div class="col-sm-6"><i class="fa-solid fa-headset text-success me-2"></i> Layanan Bantuan Tech Support</div>
                <div class="col-sm-6"><i class="fa-solid fa-wallet text-warning me-2"></i> Harga Kompetitif & Hemat</div>
            </div>
        </div>
        <div class="col-md-4 mt-4 mt-md-0 text-center d-none d-md-block">
            <i class="fa-solid fa-user-shield text-gradient" style="font-size: 11rem; background: var(--bg-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; opacity: 0.9;"></i>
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