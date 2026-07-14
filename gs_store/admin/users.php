<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

$username_admin = $_SESSION['username'] ?? 'Admin';

// Ambil seluruh user dari database
$users = $pdo->query("SELECT id_user, username, email, role, created_at FROM users ORDER BY id_user DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Users - GS STORE</title>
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
                    <a class="nav-link text-white active font-monospace" href="users.php"><i class="fa-solid fa-users me-1"></i> Users</a>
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

<div class="container py-5" style="max-width: 1000px;">
    <div class="card card-cyber p-4">
        
        <div class="d-flex justify-content-between align-items-center card-header-cyber mb-4">
            <div>
                <h3 class="fw-bold m-0 text-white"><i class="fa-solid fa-users-gear me-2" style="color: var(--neon-cyan);"></i>Database Keanggotaan User</h3>
                <small class="text-muted font-monospace">Hak Akses Node Klien Terdaftar secara Global</small>
            </div>
            <span class="badge bg-dark text-info border border-info border-opacity-20 font-monospace p-2">Total: <?= count($users) ?> Akun</span>
        </div>

        <div class="table-responsive">
            <table class="table table-cyber align-middle">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 80px;">UID</th>
                        <th>Username</th>
                        <th>Alamat Email</th>
                        <th class="text-center">Role Ototoritas</th>
                        <th>Tanggal Registrasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($users)): ?>
                        <?php foreach($users as $u): ?>
                        <tr>
                            <td class="text-center font-monospace text-secondary">#<?= $u['id_user'] ?></td>
                            <td>
                                <span class="fw-bold text-white">@<?= htmlspecialchars($u['username']) ?></span>
                            </td>
                            <td class="font-monospace text-info small"><?= htmlspecialchars($u['email']) ?></td>
                            <td class="text-center">
                                <?php if($u['role'] === 'admin'): ?>
                                    <span class="badge badge-cyber-success font-monospace" style="font-size:0.75rem;"><i class="fa-solid fa-user-shield me-1"></i> ADMIN NODE</span>
                                <?php else: ?>
                                    <span class="badge bg-dark text-light font-monospace border border-secondary small px-3 py-1" style="font-size:0.7rem;"><i class="fa-solid fa-user me-1"></i> CLIENT USER</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted font-monospace small"><a style="color: white"><?= date('d M Y (H:i)', strtotime($u['created_at'])) ?></a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted font-monospace py-5">Belum ada client user yang mendaftar ke server database.</td>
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