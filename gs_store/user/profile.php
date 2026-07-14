<?php
session_start();
require_once '../config/database.php';

// Proteksi Akun
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

$id_user = $_SESSION['id_user'] ?? 0;

// ------------------------------------------------------------------
// PROSES EDIT EMAIL (OTOMATIS TERUPDATE KE DATABASE)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $email_input = trim($_POST['email'] ?? '');
    
    if (!empty($email_input)) {
        // Eksekusi update email ke database
        $update_email = $pdo->prepare("UPDATE users SET email = ? WHERE id_user = ?");
        if ($update_email->execute([$email_input, $id_user])) {
            echo "<script>alert('Alamat email berhasil diperbarui di database!'); window.location.href='profile.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Alamat email tidak boleh kosong!');</script>";
    }
}

// 1. AMBIL DATA USER UTUH
$stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->execute([$id_user]);
$user = $stmt->fetch();

if (!$user) {
    echo "Pengguna tidak ditemukan."; exit();
}

// 2. STATISTIK: Hitung total transaksi sukses
$tx_stmt = $pdo->prepare("SELECT COUNT(DISTINCT id_transaction) as total_tx FROM transactions WHERE id_user = ?");
$tx_stmt->execute([$id_user]);
$total_tx = $tx_stmt->fetch()['total_tx'] ?? 0;

// 3. AMBIL DAFTAR 3 ULASAN TERAKHIR YANG PERNAH DITULIS OLEH USER INI
$rev_stmt = $pdo->prepare("SELECT r.*, p.product_name 
                             FROM product_reviews r 
                             JOIN products p ON r.id_product = p.id_product 
                             WHERE r.username = ? 
                             ORDER BY r.id_review DESC LIMIT 3");
$rev_stmt->execute([$user['username']]);
$my_reviews = $rev_stmt->fetchAll();
$total_rev = count($my_reviews);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - GS Store</title>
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
    <div class="row g-4">
        <div class="col-md-4">
            <div class="bg-white p-4 rounded-3 shadow-sm border border-light text-center">
                <div class="position-relative d-inline-block mb-3">
                    <img src="https://api.dicebear.com/7.x/bottts/svg?seed=<?= urlencode($user['username']) ?>" class="rounded-circle border border-3 border-primary p-1 bg-light shadow" alt="Avatar" style="width: 110px; height: 110px;">
                    <span class="position-absolute bottom-0 end-0 badge rounded-circle bg-success border border-2 border-white p-2"></span>
                </div>
                <h4 class="fw-bold text-dark mb-0">@<?= htmlspecialchars($user['username']) ?></h4>
                <p class="text-secondary small mb-3">Gamer ID: #00<?= $user['id_user'] ?></p>
                <span class="badge bg-cyan-neon text-uppercase px-3 py-2" style="font-size: 0.75rem; letter-spacing: 1px;"><i class="fa-solid fa-shield-halved me-1"></i> Verified Buyer</span>
                <hr class="opacity-25 my-4">
                <div class="text-start text-muted small">
                    <p class="mb-2"><i class="fa-solid fa-calendar-days me-2 text-primary"></i> <strong>Bergabung:</strong> <?= isset($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '01 Jul 2026' ?></p>
                    <p class="mb-0"><i class="fa-solid fa-user-shield me-2 text-success"></i> <strong>Role Akun:</strong> <span class="badge bg-dark text-info text-uppercase fs-8"><?= htmlspecialchars($user['role']) ?></span></p>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <div class="p-3 rounded-3 bg-white shadow-sm border-start border-4 border-primary d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-secondary d-block">Total Transaksi</small>
                            <span class="fs-3 fw-bold text-dark"><?= $total_tx ?> kali</span>
                        </div>
                        <i class="fa-solid fa-bag-shopping fs-2 text-primary opacity-25"></i>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-3 bg-white shadow-sm border-start border-4 border-info d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-secondary d-block">Ulasan Saya</small>
                            <span class="fs-3 fw-bold text-dark"><?= $total_rev ?> item</span>
                        </div>
                        <i class="fa-solid fa-comment-dots fs-2 text-info opacity-25"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-3 shadow-sm border border-light mb-4">
                <h5 class="fw-bold text-dark mb-4 border-start border-4 border-primary ps-3"><i class="fa-solid fa-address-card text-primary me-2"></i>Kelola Informasi Kontak Akun</h5>
                
                <form action="" method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">Username Akun</label>
                            <input type="text" class="form-control bg-light text-muted fw-semibold" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-dark">Alamat Email Aktif <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-primary text-primary"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control text-dark border-primary" value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="contoh: gamer@gsstore.com" required>
                            </div>
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-cyber-primary btn-sm px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Perbarui Alamat Email
                    </button>
                </form>
            </div>

            <div class="bg-white p-4 rounded-3 shadow-sm border border-light">
                <h5 class="fw-bold text-dark mb-3 border-start border-4 border-info ps-3"><i class="fa-solid fa-clock-rotate-left text-info me-2"></i>Aktivitas Ulasan Terakhir Anda</h5>
                
                <?php if(empty($my_reviews)): ?>
                    <div class="text-center text-muted p-3 bg-light rounded small">
                        Anda belum pernah menulis ulasan komentar di produk apapun.
                    </div>
                <?php else: ?>
                    <?php foreach($my_reviews as $mrev): ?>
                        <div class="p-3 mb-2 rounded bg-light border-start border-3 border-secondary small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark"><i class="fa-solid fa-gamepad me-1 text-primary"></i> <?= htmlspecialchars($mrev['product_name']) ?></span>
                                <span class="text-warning">
                                    <?php 
                                    for($k=1; $k<=5; $k++) {
                                        echo $k <= $mrev['rating'] ? '★' : '☆';
                                    }
                                    ?>
                                </span>
                            </div>
                            <p class="mb-0 text-secondary italic">"<?= htmlspecialchars($mrev['comment']) ?>"</p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<footer class="custom-footer pt-3 pb-3 mt-auto text-center small border-top">
    &copy; 2026 <strong style="color:var(--neon-cyan)">GS STORE</strong>. All Rights Reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>