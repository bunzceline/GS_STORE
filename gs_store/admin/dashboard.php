<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: ../auth/login.php"); exit(); }

$username_admin = $_SESSION['username'] ?? 'Admin';
$total_revenue = $pdo->query("SELECT SUM(total_price) AS total FROM transactions WHERE status = 'SUCCESS'")->fetch()['total'] ?? 0;
$total_transactions = $pdo->query("SELECT COUNT(*) AS total FROM transactions")->fetch()['total'] ?? 0;
$total_products = $pdo->query("SELECT COUNT(*) AS total FROM products")->fetch()['total'] ?? 0;
$total_users = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE role = 'user'")->fetch()['total'] ?? 0;

$recent_transactions = $pdo->query("SELECT t.*, u.username, p.product_name FROM transactions t LEFT JOIN users u ON t.id_user = u.id_user LEFT JOIN products p ON t.id_product = p.id_product ORDER BY t.transaction_date DESC LIMIT 5")->fetchAll();
$stock_warnings = $pdo->query("SELECT id_product, product_name, stock, status FROM products WHERE stock <= 3 ORDER BY stock ASC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Cyber Dashboard - GS STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css"> </head>
<body>

<nav class="navbar navbar-expand-lg cyber-navbar sticky-top navbar-dark py-3">
    <div class="container">
        <a class="navbar-brand brand-logo" href="dashboard.php"><i class="fa-solid fa-terminal me-2" style="color:var(--neon-cyan);"></i>GS_STORE <span style="color:var(--neon-cyan)">[ADMIN]</span></a>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item"><a class="nav-link text-white active font-monospace" href="dashboard.php"><i class="fa-solid fa-chart-pie me-1"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-secondary font-monospace" href="products.php"><i class="fa-solid fa-box me-1"></i> Kelola Produk</a></li>
                <li class="nav-item"><a class="nav-link text-secondary font-monospace" href="users.php"><i class="fa-solid fa-users me-1"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link text-secondary font-monospace" href="transactions.php"><i class="fa-solid fa-list-check me-1"></i> Transaksi</a></li>
                <li class="nav-item ms-lg-2"><a href="../auth/logout.php" class="btn btn-sm btn-outline-danger font-monospace px-3"><i class="fa-solid fa-power-off"></i></a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Overview System</h2>
            <p class="text-muted small mb-0 font-monospace text-uppercase" style="color:var(--text-muted) !important;">Live monitoring store core data</p>
        </div>
        <button onclick="window.location.reload();" class="btn btn-sm nav-cyber-btn px-3 py-2"><i class="fa-solid fa-rotate me-2"></i>REFRESH REKAP</button>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card card-cyber card-cyber-hover p-3 border-green">
                <div class="d-flex align-items-center justify-content-between">
                    <div><span class="font-monospace small text-uppercase" style="color:var(--text-muted);">Total Revenue</span><h4 class="fw-bold my-1" ><a style="color: white">Rp <?= number_format($total_revenue, 0, ',', '.') ?></a></h4></div>
                    <div class="icon-shape text-success"><i class="fa-solid fa-wallet fa-xl" style="color:var(--neon-green);"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card card-cyber card-cyber-hover p-3 border-cyan">
                <div class="d-flex align-items-center justify-content-between">
                    <div><span class="font-monospace small text-uppercase" style="color:var(--text-muted);">Total Orders</span><h4 class="fw-bold my-1"><a style="color: white"><?= $total_transactions ?> </a></h4></div>
                    <div class="icon-shape text-info"><i class="fa-solid fa-cart-shopping fa-xl" style="color:var(--neon-cyan);"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card card-cyber card-cyber-hover p-3 border-purple">
                <div class="d-flex align-items-center justify-content-between">
                    <div><span class="font-monospace small text-uppercase" style="color:var(--text-muted);">Total Items</span><h4 class="fw-bold my-1"><a style="color: white"><?= $total_products ?> Items</a></h4></div>
                    <div class="icon-shape text-warning"><i class="fa-solid fa-gamepad fa-xl" style="color:var(--neon-purple);"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card card-cyber card-cyber-hover p-3 border-red">
                <div class="d-flex align-items-center justify-content-between">
                    <div><span class="font-monospace small text-uppercase" style="color:var(--text-muted);">Active Users</span><h4 class="fw-bold my-1"><a style="color: white"><?= $total_users ?> Client</a></h4></div>
                    <div class="icon-shape text-danger"><i class="fa-solid fa-users fa-xl" style="color:var(--neon-red);"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card card-cyber p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-receipt me-2" style="color:var(--neon-cyan);"></i><a style="color: white">Aktivitas Transaksi Terbaru</a></h5>
                    <a href="transactions.php" class="text-decoration-none small font-monospace" style="color:var(--neon-cyan);">LIHAT SEMUA &raquo;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-cyber align-middle">
                        <thead>
                            <tr><th>Tanggal</th><th>User</th><th>Produk</th><th>Total Bayar</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_transactions as $tx): ?>
                            <tr>
                                <td class="small font-monospace"><?= date('d/m H:i', strtotime($tx['transaction_date'])) ?></td>
                                <td><span class="text-info fw-bold">@<?= htmlspecialchars($tx['username'] ?? 'Deleted') ?></span></td>
                                <td><?= htmlspecialchars($tx['product_name'] ?? 'Deleted') ?> <small class="text-muted">(x<?= $tx['quantity'] ?>)</small></td>
                                <td class="fw-bold">Rp <?= number_format($tx['total_price'], 0, ',', '.') ?></td>
                                <td><span class="badge badge-cyber-success"><i class="fa-solid fa-circle-check me-1"></i><?= $tx['status'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-cyber p-4">
                <div class="mb-3">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-triangle-exclamation me-2" style="color:var(--neon-red);"></i><a style="color: white">Alert Stok Lisensi</a></h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-cyber align-middle">
                        <thead>
                            <tr><th>Nama Produk</th><th class="text-center">Sisa</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($stock_warnings as $sw): ?>
                            <tr>
                                <td class="small fw-bold"><?= htmlspecialchars($sw['product_name']) ?></td>
                                <td class="text-center">
                                    <?php if($sw['stock'] == 0): ?>
                                        <span class="badge badge-cyber-danger font-monospace w-100">HABIS</span>
                                    <?php else: ?>
                                        <span class="badge badge-cyber-warning font-monospace px-2"><?= $sw['stock'] ?> Pcs</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3"><a href="add_product.php" class="btn btn-sm nav-cyber-btn w-100 py-2"><i class="fa-solid fa-plus-circle me-1"></i> TAMBAH PRODUK BARU</a></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>