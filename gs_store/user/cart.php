<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

// Fitur Hapus Item dari Keranjang
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id_del = (int)$_GET['id'];
    if (isset($_SESSION['cart'][$id_del])) {
        unset($_SESSION['cart'][$id_del]);
    }
    header("Location: cart.php");
    exit();
}

$cart_items = [];
$total_payment = 0;

// Ambil data produk berdasarkan ID yang ada di dalam Session Cart
if (!empty($_SESSION['cart'])) {
    // Ambil semua ID produk dari keys array session
    $ids = array_keys($_SESSION['cart']);
    
    // Buat placeholder (?) sebanyak ID produk untuk query SQL IN
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    $stmt = $pdo->prepare("SELECT p.*, c.category_name FROM products p JOIN categories c ON p.id_category = c.id_category WHERE p.id_product IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    // Satukan data database dengan quantity dari Session
    foreach ($products as $prod) {
        $qty = $_SESSION['cart'][$prod['id_product']];
        $subtotal = $prod['price'] * $qty;
        $total_payment += $subtotal;

        $cart_items[] = [
            'id_product' => $prod['id_product'],
            'product_name' => $prod['product_name'],
            'category_name' => $prod['category_name'],
            'platform' => $prod['platform'],
            'price' => $prod['price'],
            'qty' => $qty,
            'subtotal' => $subtotal
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - GS Store</title>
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
    <h3 class="mb-4 fw-bold text-dark border-start border-4 border-primary ps-3"><i class="fa-solid fa-cart-shopping text-primary me-2"></i>Keranjang Belanja Anda</h3>
    
    <?php if(isset($_GET['status']) && $_GET['status'] === 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> Produk berhasil ditambahkan ke keranjang belanja!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="bg-white p-4 rounded-3 shadow-sm border border-light">
                <?php if(empty($cart_items)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-basket-shopping text-muted mb-3" style="font-size: 4rem; opacity: 0.2; color: #1200ff !important;"></i>
                        <h5 class="text-secondary fw-bold">Keranjang belanja Anda kosong</h5>
                        <p class="text-muted small">Anda belum menambahkan lisensi game atau software apapun.</p>
                        <a href="index.php" class="btn btn-cyber-primary mt-2 px-4">Mulai Jelajah Produk</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th class="text-center">Jumlah</th>
                                    <th>Subtotal</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($item['product_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($item['category_name']) ?> | <?= htmlspecialchars($item['platform']) ?></small>
                                    </td>
                                    <td class="text-secondary">Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                                    <td class="text-center">
                                       <div class="d-flex align-items-center justify-content-center gap-2">
                                         <a href="change_cart.php?action=reduce&id=<?= $item['id_product'] ?>" class="btn btn-sm btn-outline-secondary px-2 py-0 fw-bold">-</a>
        
                                         <span class="fw-bold text-dark mx-1" style="min-width: 20px; display: inline-block;"><?= $item['qty'] ?></span>
        
                                         <a href="change_cart.php?action=add&id=<?= $item['id_product'] ?>" class="btn btn-sm btn-outline-secondary px-2 py-0 fw-bold">+</a>
                                       </div>
                                    </td>
                                    <td class="fw-bold text-primary">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                                    <td class="text-center">
                                        <a href="cart.php?action=delete&id=<?= $item['id_product'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus produk ini dari keranjang?');">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="bg-white p-4 rounded-3 shadow-sm border border-light">
                <h5 class="fw-bold text-dark mb-3">Ringkasan Belanja</h5>
                <div class="d-flex justify-content-between mb-2 text-secondary">
                    <span>Total Item</span>
                    <span class="fw-bold text-dark"><?= empty($cart_items) ? 0 : array_sum(array_column($cart_items, 'qty')) ?> Lisensi</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-4 fw-bold text-dark fs-5">
                    <span>Total Bayar</span>
                    <span class="text-primary">Rp <?= number_format($total_payment, 0, ',', '.') ?></span>
                </div>
                
                <?php if(!empty($cart_items)): ?>
                    <form action="checkout.php" method="POST">
                        <button type="submit" class="btn btn-cyber-primary w-100 py-3 shadow font-monospace fw-bold"><i class="fa-solid fa-credit-card me-2"></i> PROSES CHECKOUT</button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary w-100 py-3 font-monospace fw-bold" disabled><i class="fa-solid fa-credit-card me-2"></i> KORAK KOSONG</button>
                <?php endif; ?>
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