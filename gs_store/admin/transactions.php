<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

// ==========================================
// PROSES KONFIRMASI PEMBAYARAN (ACC / TOLAK)
// ==========================================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_trx = intval($_GET['id']);
    
    if ($_GET['action'] == 'approve') {
        try {
            $pdo->beginTransaction();

            // 1. Ambil detail transaksi yang mau di-ACC
            $stmt_check = $pdo->prepare("SELECT id_product, quantity, status FROM transactions WHERE id_transaction = ? FOR UPDATE");
            $stmt_check->execute([$id_trx]);
            $trx_detail = $stmt_check->fetch();

            if ($trx_detail && $trx_detail['status'] === 'PENDING') {
                $id_prod = $trx_detail['id_product'];
                $qty     = (int)$trx_detail['quantity'];

                // 2. Ambil data produk untuk cek ketersediaan STOK
                $stmt_prod = $pdo->prepare("SELECT stock, product_name FROM products WHERE id_product = ? FOR UPDATE");
                $stmt_prod->execute([$id_prod]);
                $product = $stmt_prod->fetch();

                if (!$product || $product['stock'] < $qty) {
                    throw new Exception("Gagal ACC! Stok produk '" . ($product['product_name'] ?? 'Produk') . "' tidak mencukupi.");
                }

                // 3. Ambil LISENSI dari tabel `license_keys` yang statusnya masih 'AVAILABLE'
                $stmt_keys = $pdo->prepare("SELECT id_key, license_code FROM license_keys WHERE id_product = ? AND status = 'AVAILABLE' LIMIT ? FOR UPDATE");
                $stmt_keys->bindValue(1, $id_prod, PDO::PARAM_INT);
                $stmt_keys->bindValue(2, $qty, PDO::PARAM_INT);
                $stmt_keys->execute();
                $available_keys = $stmt_keys->fetchAll();

                // Pastikan jumlah lisensi yang tersedia cukup untuk memenuhi pesanan
                if (count($available_keys) < $qty) {
                    throw new Exception("Gagal ACC! Kunci lisensi untuk game ini di tabel 'license_keys' kosong atau kurang dari jumlah pesanan.");
                }

                // 4. Proses pengambilan kode lisensi & ID kunci yang akan diubah statusnya
                $assigned_codes = [];
                $used_key_ids = [];
                foreach ($available_keys as $key) {
                    $assigned_codes[] = $key['license_code'];
                    $used_key_ids[] = $key['id_key'];
                }

                $license_to_user = implode(', ', $assigned_codes);
                $new_stock = $product['stock'] - $qty;
                $new_prod_status = ($new_stock <= 0) ? 'SOLD' : 'AVAILABLE';

                // 5. Update tabel `products`: Kurangi stok & ubah status jika habis
                $update_prod = $pdo->prepare("UPDATE products SET stock = ?, status = ? WHERE id_product = ?");
                $update_prod->execute([$new_stock, $new_prod_status, $id_prod]);

                // 6. Update tabel `license_keys`: Ubah status lisensi menjadi 'USED'
                $in_clause = implode(',', array_fill(0, count($used_key_ids), '?'));
                $update_keys = $pdo->prepare("UPDATE license_keys SET status = 'USED' WHERE id_key IN ($in_clause)");
                $update_keys->execute($used_key_ids);

                // 7. Update tabel `transactions`: Sukseskan transaksi & tempelkan kode lisensinya
                $update_trx = $pdo->prepare("UPDATE transactions SET status = 'SUCCESS', license_code = ? WHERE id_transaction = ?");
                $update_trx->execute([$license_to_user, $id_trx]);

                $_SESSION['msg_success'] = "Pembayaran Transaksi #$id_trx berhasil di-ACC! Stok terpotong dan Lisensi resmi telah dikirim ke user.";
            } else {
                throw new Exception("Transaksi tidak ditemukan atau sudah diproses sebelumnya.");
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['msg_error'] = $e->getMessage();
        }

    } elseif ($_GET['action'] == 'reject') {
        // Jika ditolak, ubah status ke CANCEL
        $stmt = $pdo->prepare("UPDATE transactions SET status = 'CANCEL' WHERE id_transaction = ?");
        $stmt->execute([$id_trx]);
        $_SESSION['msg_error'] = "Pembayaran Transaksi #$id_trx telah ditolak!";
    }
    
    header("Location: transactions.php");
    exit();
}

// Ambil data transaksi beserta nama user dan nama produk
$transactions = $pdo->query("
    SELECT t.*, u.username, p.product_name 
    FROM transactions t 
    LEFT JOIN users u ON t.id_user = u.id_user 
    LEFT JOIN products p ON t.id_product = p.id_product 
    ORDER BY t.transaction_date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Transaksi Global - GS STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg cyber-navbar sticky-top navbar-dark py-3">
    <div class="container">
        <a class="navbar-brand brand-logo" href="dashboard.php">
            <i class="fa-solid fa-terminal me-2" style="color: var(--neon-cyan);"></i>GS_STORE <span style="color:var(--neon-cyan)">[ADMIN]</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2 mt-3 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link text-secondary font-monospace" href="dashboard.php"><i class="fa-solid fa-chart-pie me-1"></i> Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-secondary font-monospace" href="products.php"><i class="fa-solid fa-box me-1"></i> Kelola Produk</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-secondary font-monospace" href="users.php"><i class="fa-solid fa-users me-1"></i> Users</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white active font-monospace" href="transactions.php"><i class="fa-solid fa-list-check me-1"></i> Transaksi</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger font-monospace px-3"><i class="fa-solid fa-power-off"></i></a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid py-5 px-md-5">
    
    <?php if(isset($_SESSION['msg_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show font-monospace shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i><?= $_SESSION['msg_success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['msg_success']); ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['msg_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show font-monospace shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i><?= $_SESSION['msg_error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['msg_error']); ?>
    <?php endif; ?>

    <div class="card card-cyber p-4 p-md-4 shadow-lg border-0" style="background: #151f32; border: 1px solid rgba(0, 242, 254, 0.2) !important;">
        
        <div class="d-flex justify-content-between align-items-center mb-4 card-header-cyber border-bottom pb-3" style="border-color: rgba(255,255,255,0.1) !important;">
            <div>
                <h3 class="fw-bold m-0 text-white"><i class="fa-solid fa-money-check-dollar me-2" style="color:var(--neon-cyan)"></i>Validasi & Log Transaksi</h3>
                <small class="text-muted font-monospace">Kelola konfirmasi pembayaran dan histori pengeluaran lisensi</small>
            </div>
            <a href="dashboard.php" class="btn btn-sm nav-cyber-btn px-3 py-2 text-white" style="background: rgba(255,255,255,0.1);"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-hover table-cyber align-middle border-secondary" style="border-color: rgba(255,255,255,0.05) !important;">
                <thead>
                    <tr class="text-info font-monospace text-uppercase small" style="letter-spacing: 1px;">
                        <th>ID TRX</th>
                        <th>Waktu</th>
                        <th>Pembeli</th>
                        <th>Item Game / Apps</th>
                        <th>Total Nominal</th>
                        <th>Bukti Bayar</th>
                        <th>Lisensi / Kode</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi Konfirmasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($transactions)): ?>
                        <?php foreach($transactions as $t): ?>
                        <tr>
                            <td class="font-monospace fw-bold text-white">#<?= $t['id_transaction'] ?></td>
                            
                            <td class="small font-monospace text-secondary"><?= date('d/m/Y H:i', strtotime($t['transaction_date'])) ?></td>
                            
                            <td><span class="text-info fw-bold">@<?= htmlspecialchars($t['username'] ?? 'User Dihapus') ?></span></td>
                            
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($t['product_name'] ?? 'Produk Dihapus') ?></strong><br>
                                <small class="text-muted">Qty: <?= $t['quantity'] ?>x</small>
                            </td>
                            
                            <td class="fw-bold" style="color: var(--neon-green);">Rp <?= number_format($t['total_price'],0,',','.') ?></td>
                            
                            <td>
                                <?php if(!empty($t['payment_proof'])): ?>
                                    <a href="../assets/payments/<?= htmlspecialchars($t['payment_proof']) ?>" target="_blank" class="d-block" title="Klik untuk perbesar">
                                        <img src="../assets/payments/<?= htmlspecialchars($t['payment_proof']) ?>" 
                                             alt="Struk" 
                                             style="height: 50px; width: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #00f2fe; transition: transform 0.2s;"
                                             onmouseover="this.style.transform='scale(1.2)'" 
                                             onmouseout="this.style.transform='scale(1)'">
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-secondary opacity-50 small">Belum Upload</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php 
                                    $kode_lisensi = $t['license_code'] ?? '';
                                    if ($t['status'] === 'PENDING') {
                                        echo '<span class="text-warning small fst-italic"><i class="fa-solid fa-lock me-1"></i>Menunggu ACC</span>';
                                    } elseif (empty($kode_lisensi) || $kode_lisensi == 'MENUNGGU VERIFIKASI PEMBAYARAN ADMIN') {
                                        echo '<span class="text-danger small fst-italic">Lisensi Kosong/Gagal</span>';
                                    } else {
                                        $kumpulan_kode = explode(',', $kode_lisensi);
                                        foreach($kumpulan_kode as $kd):
                                ?>
                                        <div class="code-cyber font-monospace small mb-1 d-inline-block p-1 px-2 rounded" style="background: rgba(255,255,255,0.05); border: 1px dashed rgba(255, 193, 7, 0.5);">
                                            <i class="fa-solid fa-key me-1" style="font-size:0.75rem; color:var(--neon-amber)"></i> <?= htmlspecialchars(trim($kd)) ?>
                                        </div>
                                <?php 
                                        endforeach; 
                                    }
                                ?>
                            </td>
                            
                            <td class="text-center">
                                <?php if($t['status'] === 'SUCCESS'): ?>
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> SUCCESS</span>
                                <?php elseif($t['status'] === 'PENDING'): ?>
                                    <span class="badge bg-warning bg-opacity-25 text-warning border border-warning"><i class="fa-solid fa-hourglass-half me-1"></i> PENDING</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-25 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i> <?= htmlspecialchars($t['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            
                            <td class="text-center">
                                <?php if($t['status'] === 'PENDING'): ?>
                                    <div class="d-flex justify-content-center gap-2">
                                        <a href="transactions.php?action=approve&id=<?= $t['id_transaction'] ?>" 
                                           class="btn btn-sm btn-success shadow-sm" 
                                           title="ACC Pembayaran"
                                           onclick="return confirm('Uang sudah masuk? ACC transaksi ini?')">
                                           <i class="fa-solid fa-check"></i>
                                        </a>
                                        <a href="transactions.php?action=reject&id=<?= $t['id_transaction'] ?>" 
                                           class="btn btn-sm btn-danger shadow-sm" 
                                           title="Tolak Pembayaran"
                                           onclick="return confirm('Yakin ingin menolak transaksi ini?')">
                                           <i class="fa-solid fa-xmark"></i>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small"><a style="color: white">- Selesai -</a></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5 font-monospace">
                                Belum ada riwayat transaksi yang masuk ke dalam sistem.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>