<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../auth/login.php"); exit(); 
}

// Proses ACC atau Tolak
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id_trans = $_GET['id'];
    
    // Sesuaikan dengan ENUM bawaan database Anda ('SUCCESS' / 'CANCEL')
    $new_status = ($action === 'approve') ? 'SUCCESS' : 'CANCEL';
    
    $stmt = $pdo->prepare("UPDATE transactions SET status = ? WHERE id_transaction = ?");
    if ($stmt->execute([$new_status, $id_trans])) {
        $msg = "Pesanan #$id_trans berhasil diubah menjadi $new_status!";
    }
}

// Ambil data yang masih PENDING dan SUDAH UPLOAD BUKTI
$stmt = $pdo->query("SELECT * FROM transactions WHERE status = 'PENDING' AND payment_proof IS NOT NULL ORDER BY id_transaction DESC");
$pending_payments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Validasi Pembayaran - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #0b0f19; color: #fff; }
        .cyber-card { background: #151f32; border: 1px solid rgba(0, 242, 254, 0.2); border-radius: 12px; }
        .proof-img { max-height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid #444; transition: transform 0.2s; }
        .proof-img:hover { transform: scale(1.1); cursor: zoom-in; }
    </style>
</head>
<body class="py-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-info fw-bold"><i class="fa-solid fa-money-check-dollar me-2"></i>Validasi Pembayaran</h3>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
    </div>

    <?php if(isset($msg)): ?> <div class="alert alert-success"><?= $msg ?></div> <?php endif; ?>

    <div class="cyber-card p-4">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle">
                <thead>
                    <tr class="text-info">
                        <th>ID TRX</th>
                        <th>Total Bayar</th>
                        <th>Bukti Transfer</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($pending_payments)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pembayaran baru.</td></tr>
                    <?php endif; ?>
                    
                    <?php foreach($pending_payments as $pay): ?>
                    <tr>
                        <td class="font-monospace fw-bold">#<?= $pay['id_transaction'] ?></td>
                        <td class="text-warning fw-bold">Rp <?= number_format($pay['total_price'], 0, ',', '.') ?></td>
                        <td>
                            <a href="../assets/payments/<?= htmlspecialchars($pay['payment_proof']) ?>" target="_blank">
                                <img src="../assets/payments/<?= htmlspecialchars($pay['payment_proof']) ?>" class="proof-img" alt="Bukti Transfer">
                            </a>
                        </td>
                        <td><span class="badge bg-warning text-dark">PENDING</span></td>
                        <td>
                            <a href="manage_payments.php?action=approve&id=<?= $pay['id_transaction'] ?>" 
                               class="btn btn-success btn-sm me-2 mb-1" onclick="return confirm('Uang sudah masuk? ACC sekarang?')">
                               <i class="fa-solid fa-check me-1"></i> ACC
                            </a>
                            <a href="manage_payments.php?action=reject&id=<?= $pay['id_transaction'] ?>" 
                               class="btn btn-danger btn-sm mb-1" onclick="return confirm('Tolak pembayaran ini?')">
                               <i class="fa-solid fa-xmark me-1"></i> Tolak
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>