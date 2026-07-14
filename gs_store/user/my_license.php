<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

// Ambil ID User dari session login
$id_user = $_SESSION['id_user'] ?? 0;

try {
    /* QUERY: Mengambil data transaksi sukses yang memiliki lisensi kode.
       Kita gunakan nama kolom fleksibel atau mencocokkan struktur data Anda.
       Mencari di tabel 'transactions' milik user aktif dengan status SUCCESS.
    */
    $stmt = $pdo->prepare("SELECT t.*, p.product_name, p.platform 
                           FROM transactions t 
                           LEFT JOIN products p ON t.id_product = p.id_product 
                           WHERE t.id_user = ? AND (t.status = 'SUCCESS' OR t.status = 'PAID')
                           ORDER BY t.id_transaction DESC");
    $stmt->execute([$id_user]);
    $raw_licenses = $stmt->fetchAll();

    $my_licenses = [];

    // Proses memecah kode lisensi jika dalam 1 transaksi ada lebih dari 1 lisensi (dipisah koma)
    foreach ($raw_licenses as $row) {
        // Sesuaikan nama kolom kode lisensi Anda. Berdasarkan data phpMyAdmin Anda, 
        // kita cari kolom string yang menampung 'CYBER-AAAA...' 
        // Di sini kita asumsikan namanya 'license_codes' atau 'license_code' atau 'license'
        $raw_code = $row['license_codes'] ?? $row['license_code'] ?? $row['license'] ?? '';
        
        if (!empty($raw_code)) {
            // Pecah berdasarkan koma jika ada banyak lisensi dalam satu baris
            $codes_array = explode(',', $raw_code);
            
            foreach ($codes_array as $code) {
                $my_licenses[] = [
                    'product_name' => $row['product_name'] ?? 'Produk Premium',
                    'platform' => $row['platform'] ?? 'PC Digital',
                    'code' => trim($code),
                    'date' => $row['created_at'] ?? $row['transaction_date'] ?? '-'
                ];
            }
        }
    }

} catch (Exception $e) {
    $my_licenses = [];
    $error_msg = "Gagal memuat gudang lisensi: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lisensi Saya - GS Store</title>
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
    <h3 class="mb-4 fw-bold text-dark border-start border-4 border-primary ps-3"><i class="fa-solid fa-key text-primary me-2"></i>Gudang Kode Lisensi Saya</h3>
    
    <?php if(isset($error_msg)): ?>
        <div class="alert alert-danger shadow-sm"><i class="fa-solid fa-circle-exclamation me-2"></i><?= $error_msg ?></div>
    <?php endif; ?>

    <div class="row">
        <?php if(empty($my_licenses)): ?>
            <div class="col-12">
                <div class="bg-white p-5 rounded-3 shadow-sm border border-light text-center text-muted">
                    <i class="fa-solid fa-shield-halved mb-3 d-block" style="font-size: 3.5rem; color: #1200ff; opacity: 0.2;"></i>
                    <h5 class="fw-bold text-secondary">Belum ada kode lisensi yang Anda miliki</h5>
                    <p class="small text-muted">Kunci lisensi game atau software otomatis akan tersaji langsung di sini setelah pembayaran divalidasi sukses oleh sistem.</p>
                    <a href="index.php" class="btn btn-cyber-primary btn-sm mt-2 px-4">Beli Lisensi Sekarang</a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach($my_licenses as $index => $lic): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card-product h-100 shadow-sm p-3 d-flex flex-column bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-cyan-neon text-uppercase" style="font-size: 0.7rem;"><?= htmlspecialchars($lic['platform']) ?></span>
                        <small class="text-secondary" style="font-size: 0.75rem;"><i class="fa-solid fa-calendar-days me-1"></i><?= date('d/m/Y', strtotime($lic['date'])) ?></small>
                    </div>
                    <h5 class="text-dark fw-bold mb-3 text-truncate"><?= htmlspecialchars($lic['product_name']) ?></h5>
                    
                    <div class="mt-auto">
                        <label class="form-label small text-secondary fw-semibold mb-1">Serial Key / Lisensi:</label>
                        <div class="input-group">
                            <input type="text" class="form-control font-monospace bg-light text-dark fw-bold border-secondary small" 
                                   id="licKey-<?= $index ?>" value="<?= htmlspecialchars($lic['code']) ?>" readonly style="font-size: 0.85rem;">
                            <button class="btn btn-cyber-dark btn-sm" type="button" onclick="copyLicense('licKey-<?= $index ?>', this)">
                                <i class="fa-solid fa-copy"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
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

<script>
function copyLicense(inputId, btn) {
    var copyText = document.getElementById(inputId);
    copyText.select();
    copyText.setSelectionRange(0, 99999); // Untuk perangkat mobile
    navigator.clipboard.writeText(copyText.value);

    // Ubah ikon sementara untuk feedback visual sukses
    var originalIcon = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-check text-success"></i>';
    btn.classList.remove('btn-cyber-dark');
    btn.classList.add('btn-outline-success');
    
    setTimeout(function() {
        btn.innerHTML = originalIcon;
        btn.classList.remove('btn-outline-success');
        btn.classList.add('btn-cyber-dark');
    }, 2000);
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>