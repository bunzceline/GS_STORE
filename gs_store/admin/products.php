<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

$username_admin = $_SESSION['username'] ?? 'Admin';

// Ambil data produk disinkronkan dengan nama kategori dari database
$products = $pdo->query("
    SELECT p.*, c.category_name 
    FROM products p 
    LEFT JOIN categories c ON p.id_category = c.id_category
    ORDER BY p.id_product DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - GS STORE</title>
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
                    <a class="nav-link text-white active font-monospace" href="products.php"><i class="fa-solid fa-box me-1"></i> Kelola Produk</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-secondary font-monospace" href="users.php"><i class="fa-solid fa-users me-1"></i> Users</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-secondary font-monospace" href="transactions.php"><i class="fa-solid fa-list-check me-1"></i> Transaksi</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger font-monospace px-3"><i class="fa-solid fa-power-off"></i></a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5">
    
    <?php if(isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-cyber-success mb-4 d-flex align-items-center">
            <i class="fa-solid fa-circle-check me-2"></i> <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
        </div>
    <?php endif; ?>

    <div class="card card-cyber p-4">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center card-header-cyber mb-4 gap-3">
            <div>
                <h3 class="fw-bold m-0 text-white"><i class="fa-solid fa-box-open me-2" style="color: var(--neon-cyan);"></i>Gudang Inventory Produk</h3>
                <small class="text-muted font-monospace">Total Unit Terdaftar: <span class="text-info"><?= count($products) ?> Game/Apps</span></small>
            </div>
            <div>
                <a href="add_product.php" class="btn btn-cyber-success px-4 py-2 fw-bold font-monospace"><i class="fa-solid fa-plus me-1"></i> TAMBAH PRODUK</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-cyber align-middle">
                <thead>
                    <tr>
                        <th>Item Game / Apps</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Status DB</th>
                        <th class="text-center">Aksi Operasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($products)): ?>
                        <?php foreach($products as $p): ?>
                        <tr>
                            <td>
                                <strong class="text-white d-block"><?= htmlspecialchars($p['product_name']) ?></strong>
                                <small class="text-muted font-monospace small" style="font-size: 0.75rem;">
                                    <?= htmlspecialchars($p['platform'] ?? 'Multiplatform') ?> | <?= htmlspecialchars($p['genre'] ?? 'General') ?>
                                </small>
                            </td>
                            <td><span class="badge bg-dark border border-secondary text-secondary font-monospace small"><?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></span></td>
                            <td class="fw-bold font-monospace" style="color: var(--neon-green);">Rp <?= number_format($p['price'], 0, ',', '.') ?></td>
                            <td class="text-center font-monospace fw-bold"><?= $p['stock'] ?></td>
                            <td class="text-center">
                                <?php if($p['status'] === 'AVAILABLE'): ?>
                                    <span class="badge badge-cyber-success font-monospace" style="font-size: 0.7rem;"><i class="fa-solid fa-check-circle me-1"></i> AVAILABLE</span>
                                <?php else: ?>
                                    <span class="badge badge-cyber-danger font-monospace" style="font-size: 0.7rem;"><i class="fa-solid fa-triangle-exclamation me-1"></i> SOLD OUT</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="edit_product.php?id=<?= $p['id_product'] ?>" class="btn btn-sm btn-outline-warning font-monospace px-3"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                    <a href="delete_product.php?id=<?= $p['id_product'] ?>" class="btn btn-sm btn-outline-danger font-monospace px-2" onclick="return confirm('Sistem Warning: Menghapus produk ini otomatis menghapus seluruh lisensi yang terikat! Lanjutkan?')"><i class="fa-solid fa-trash-can"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted font-monospace py-5">Gudang kosong. Belum ada produk digital yang diinput ke database.</td>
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