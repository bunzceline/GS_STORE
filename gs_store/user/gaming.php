<?php
session_start();
require_once '../config/database.php';

// Ambil username session jika ada untuk menyapa di navbar
$username_session = $_SESSION['username'] ?? 'Gamer';

// Tangkap parameter filter (Sesuai dengan yang ada di index.php minus Kategori)
$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$platform = $_GET['platform'] ?? '';

// Susun Query Utama dengan LEFT JOIN ke product_reviews (Sama persis seperti di index.php)
$query = "SELECT p.*, c.category_name, 
                 COALESCE(AVG(r.rating), 0) as avg_rating, 
                 COUNT(r.id_review) as total_reviews 
          FROM products p 
          JOIN categories c ON p.id_category = c.id_category 
          LEFT JOIN product_reviews r ON p.id_product = r.id_product 
          WHERE (c.category_name LIKE '%game%' OR c.category_name LIKE '%gaming%')";
$params = [];

// Tambahkan kondisi filter dinamis
if ($search) { $query .= " AND p.product_name LIKE ?"; $params[] = "%$search%"; }
if ($genre) { $query .= " AND p.genre = ?"; $params[] = $genre; }
if ($platform) { $query .= " AND p.platform = ?"; $params[] = $platform; }

// Wajib GROUP BY agar fungsi aggregate (AVG, COUNT) tidak mengacaukan baris data
$query .= " GROUP BY p.id_product ORDER BY p.id_product DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaming Zone - GS STORE</title>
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

    <form method="GET" action="gaming.php" class="row g-3 mb-5 bg-white p-4 rounded-3 shadow-sm border border-light">
        <div class="col-md-4">
            <label class="form-label small fw-bold text-secondary">Cari Nama Game</label>
            <input type="text" name="search" class="form-control" placeholder="Contoh: Cyberpunk 2077..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-secondary">Genre</label>
            <input type="text" name="genre" class="form-control" placeholder="Contoh: RPG, Action..." value="<?= htmlspecialchars($genre) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-secondary">Platform</label>
            <input type="text" name="platform" class="form-control" placeholder="Contoh: PC, Steam, Origin..." value="<?= htmlspecialchars($platform) ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-cyber-primary w-100 p-2 fw-bold"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari Game</button>
        </div>
    </form>

    <?php if(!empty($search) || !empty($genre) || !empty($platform)): ?>
        <div class="mb-4 p-2 bg-dark rounded border border-secondary border-opacity-30 text-center small text-muted">
            Menampilkan hasil filter pencarian game khusus. 
            <a href="gaming.php" class="text-danger ms-2 text-decoration-none fw-bold"><i class="fa-solid fa-circle-xmark"></i> Bersihkan Filter</a>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <h3 class="mb-4 fw-bold text-dark border-start border-4 border-primary ps-3">ETALASE PC GAMING</h3>
        
        <div class="row">
            <?php if(empty($products)): ?>
                <div class="col-12">
                    <div class="alert alert-warning text-center shadow-sm">Game tidak ditemukan berdasarkan kriteria pencarianmu.</div>
                </div>
            <?php else: ?>
                <?php foreach($products as $prod): ?>
<div class="col-sm-6 col-md-4 col-lg-3 mb-4">
    <div class="card-product h-100 shadow-sm d-flex flex-column">
        
       <div class="img-container-cyber" style="min-height: 500px; max-height: 200px; overflow: hidden;">
    <img src="../assets/images/<?= htmlspecialchars($prod['image'] ?? 'default.jpg') ?>" 
         alt="<?= htmlspecialchars($prod['product_name']) ?>" 
         style="width: 100%; height: 100%; min-height: 100%; object-fit: cover;">
</div>
        
        <div class="card-body d-flex flex-column p-3 pt-2" " style="min-height: 48px;">
            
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
            <?php endif; ?>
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