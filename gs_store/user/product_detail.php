<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

$id = $_GET['id'] ?? 0;
$username_aktif = $_SESSION['username'] ?? 'Guest';

// 1. PROSES SIMPAN KOMENTAR & RATING BARU (JIKA FORM DI-SUBMIT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $rating_input = intval($_POST['rating'] ?? 5);
    $review_text = trim($_POST['review_text'] ?? '');

    if ($rating_input >= 1 && $rating_input <= 5 && !empty($review_text)) {
        // PERBAIKAN: Memasukkan data langsung menggunakan username aktif sesuai struktur gs_store.sql
        $insert_stmt = $pdo->prepare("INSERT INTO product_reviews (id_product, username, rating, comment, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
        $insert_stmt->execute([$id, $username_aktif, $rating_input, $review_text]);
        
        // Refresh halaman agar review langsung muncul
        header("Location: product_detail.php?id=" . $id);
        exit();
    }
}

// 2. QUERY UTAMA: Mengambil produk sekaligus kalkulasi rata-rata rating & total ulasan
$stmt = $pdo->prepare("SELECT p.*, c.category_name, 
                             COALESCE(AVG(r.rating), 0) as avg_rating, 
                             COUNT(r.id_review) as total_reviews 
                      FROM products p 
                      JOIN categories c ON p.id_category = c.id_category 
                      LEFT JOIN product_reviews r ON p.id_product = r.id_product 
                      WHERE p.id_product = ?
                      GROUP BY p.id_product");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    echo "Produk tidak ditemukan.";
    exit();
}

// 3. QUERY DAFTAR KOMENTAR: PERBAIKAN DI SINI! Mengambil langsung dari product_reviews tanpa JOIN ke tabel users
$review_stmt = $pdo->prepare("SELECT * FROM product_reviews WHERE id_product = ? ORDER BY id_review DESC");
$review_stmt->execute([$id]); // <-- BARIS 51 YANG TADI ERROR, SEKARANG SUDAH AMAN!
$reviews = $review_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['product_name']) ?> - GS Store</title>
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
    <a href="index.php" class="btn btn-sm btn-outline-secondary mb-4"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Beranda</a>
    
    <div class="row bg-white p-4 rounded-3 shadow-sm border border-light">
        <div class="col-md-5 mb-4 mb-md-0">
            <?php 
            $img_name = (!empty($product['image']) && $product['image'] !== 'default.jpg') ? $product['image'] : 'default.jpg'; 
            ?>
            <img src="../assets/images/<?= $img_name ?>" class="img-fluid rounded-3 shadow-sm" alt="Product" style="width: 100%; max-height: 700px; object-fit: cover;">
        </div>
        <div class="col-md-7">
            <span class="badge bg-cyan-neon mb-2 text-uppercase" style="font-size: 0.8rem;"><?= htmlspecialchars($product['category_name']) ?></span>
            <h2 class="fw-bold text-dark mb-1"><?= htmlspecialchars($product['product_name']) ?></h2>
            <p class="text-muted small mb-2"><i class="fa-solid fa-laptop text-primary me-1"></i><?= htmlspecialchars($product['platform']) ?> | <?= htmlspecialchars($product['genre']) ?></p>
            
            <div class="mb-3 small text-warning d-flex align-items-center">
                <?php 
                $rating_avg = round($product['avg_rating']); 
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $rating_avg) {
                        echo '<i class="fa-solid fa-star me-1"></i>';
                    } else {
                        echo '<i class="fa-regular fa-star me-1"></i>';
                    }
                }
                ?>
                <span class="text-secondary ms-1 fw-bold" style="font-size: 0.85rem;">
                    (<?= number_format($product['avg_rating'], 1) ?> / <?= $product['total_reviews'] ?> Ulasan)
                </span>
            </div>
            
            <div class="p-3 rounded-3 mb-4" style="background-color: #f8fafc; border-left: 4px solid #1200ff;">
                <small class="text-secondary d-block">Harga Spesial</small>
                <span class="fs-3 fw-bold text-primary">Rp <?= number_format($product['price'], 0, ',', '.') ?></span>
            </div>

            <div class="mb-4">
                <h6 class="fw-bold text-dark"><i class="fa-solid fa-file-lines me-2 text-secondary"></i>Deskripsi Produk</h6>
                <p class="text-secondary" style="white-space: pre-line; text-align: justify; line-height: 1.6;"><?= htmlspecialchars($product['description'] ?? 'Belum ada deskripsi lengkap untuk produk ini.') ?></p>
            </div>

<div class="mb-4">
    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-microchip me-2 text-primary"></i>Spesifikasi Minimum Systems</h6>
    <div class="p-3 rounded-3 font-monospace small mb-0 shadow" style="background-color: #0d0e15 !important; border: 1px solid #1f2335; text-align: left !important;">
        <?php 
        if (!empty($product['min_spec'])): 
            // Memecah setiap baris spesifikasi
            $spec_lines = explode("\n", str_replace("\r", "", $product['min_spec']));
            foreach ($spec_lines as $line):
                $line = trim($line); // Bersihkan spasi liar
                if (empty($line)) continue;
                
                // Pisahkan antara Label dan Isi menggunakan tanda titik dua ":"
                if (strpos($line, ':') !== false) {
                    list($label, $value) = explode(':', $line, 2);
                    echo '<div class="row py-2 border-bottom border-secondary border-opacity-10 align-items-center" style="text-align: left !important;">';
                    // WARNA LABEL: Diubah ke #a9b1d6 (Abu terang kontras tinggi)
                    echo '<div class="col-4 col-md-3 fw-bold text-uppercase" style="color: #a9b1d6 !important; font-size: 0.75rem; letter-spacing: 0.8px;">' . htmlspecialchars(trim($label)) . '</div>';
                    // WARNA ISI: Diubah ke #00ffcc (Cyan/Hijau Neon Terang ala Cyberpunk)
                    echo '<div class="col-8 col-md-9 fw-semibold" style="color: #00ffcc !important;">' . htmlspecialchars(trim($value)) . '</div>';
                    echo '</div>';
                } else {
                    // Jika teks baris biasa tanpa tanda ":"
                    echo '<div class="py-2 text-start" style="color: #00ffcc !important;">' . htmlspecialchars($line) . '</div>';
                }
            endforeach;
        else: 
        ?>
            <span class="text-muted font-sans-serif">Spesifikasi tidak diperlukan atau belum diinput untuk produk ini.</span>
        <?php endif; ?>
    </div>
</div>

            <div class="d-flex align-items-center mb-4">
                <span class="badge rounded-pill p-2 px-3 me-3 <?= $product['status'] == 'AVAILABLE' ? 'bg-success' : 'bg-danger' ?>"><?= $product['status'] ?></span>
                <span class="text-dark fw-bold">Stok Tersedia: <span class="text-primary"><?= $product['stock'] ?></span> pcs</span>
            </div>

            <?php if($product['status'] == 'AVAILABLE' && $product['stock'] > 0): ?>
                <form action="add_to_cart.php" method="POST" id="purchaseForm">
    <input type="hidden" name="id_product" value="<?= $product['id_product'] ?>">
    
    <div class="mb-3">
        <label class="form-label small fw-bold text-secondary">Jumlah Pembelian</label>
        <input type="number" name="qty" class="form-control" value="1" min="1" max="<?= $product['stock'] ?>" style="width: 100px;">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary fw-bold px-4">
            <i class="fa-solid fa-cart-plus me-1"></i> + Keranjang
        </button>

        <button type="submit" formaction="buy_now.php" class="btn btn-cyber-primary fw-bold px-4 flex-grow-1">
            <i class="fa-solid fa-bolt me-1"></i> Beli Sekarang
        </button>
    </div>
</form>
            <?php else: ?>
                <button class="btn btn-secondary btn-lg w-100 py-3" disabled><i class="fa-solid fa-circle-xmark me-2"></i> Stok Habis / Sold Out</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row mt-5 g-4">
        <div class="col-lg-5">
            <div class="bg-white p-4 rounded-3 shadow-sm border border-light">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Tulis Ulasan Anda</h5>
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Berikan Rating Bintang</label>
                        <select name="rating" class="form-select text-warning fw-bold" required>
                            <option value="5">⭐⭐⭐⭐⭐ (5 - Sangat Puas)</option>
                            <option value="4">⭐⭐⭐⭐ (4 - Puas)</option>
                            <option value="3">⭐⭐⭐ (3 - Cukup)</option>
                            <option value="2">⭐⭐ (2 - Kurang)</option>
                            <option value="1">⭐ (1 - Kecewa)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Komentar / Review</label>
                        <textarea name="review_text" class="form-control" rows="4" placeholder="Tuliskan pengalaman Anda menggunakan produk/lisensi ini..." required></textarea>
                    </div>
                    <button type="submit" name="submit_review" class="btn btn-cyber-dark btn-sm w-100 p-2">
                        <i class="fa-solid fa-paper-plane me-1"></i> Kirim Ulasan
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="bg-white p-4 rounded-3 shadow-sm border border-light">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-comments text-info me-2"></i>Ulasan Pelanggan (<?= count($reviews) ?>)</h5>
                
                <div class="review-scroll-box" style="max-height: 450px; overflow-y: auto; padding-right: 5px;">
                    <?php if (empty($reviews)): ?>
                        <div class="text-center text-muted my-4 py-3 bg-light rounded">
                            <i class="fa-solid fa-comment-slash fs-3 d-block mb-2 text-secondary"></i>
                            Belum ada ulasan untuk produk ini. Jadilah yang pertama memberikan review!
                        </div>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div class="p-3 mb-3 rounded-3 bg-light border border-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-dark small"><i class="fa-solid fa-circle-user text-primary me-1"></i> <?= htmlspecialchars($rev['username']) ?></strong>
                                    <small class="text-muted" style="font-size: 0.75rem;"><?= date('d M Y, H:i', strtotime($rev['created_at'])) ?></small>
                                </div>
                                <div class="text-warning mb-2 small">
                                    <?php 
                                    for ($j = 1; $j <= 5; $j++) {
                                        echo $j <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                                    }
                                    ?>
                                </div>
                                <p class="mb-0 text-secondary small" style="text-align: justify;"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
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