<?php
session_start();
require_once '../config/database.php';

// Pastikan yang mengakses adalah user yang sah
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

$id_transaction = $_GET['id'] ?? 0;
$id_user = $_SESSION['id_user'];
$error = ''; $success = '';

// 1. AMBIL DETAIL TRANSAKSI DARI DATABASE AGAR NOMINALNYA DINAMIS
$stmt_trx = $pdo->prepare("
    SELECT t.*, p.product_name 
    FROM transactions t 
    LEFT JOIN products p ON t.id_product = p.id_product 
    WHERE t.id_transaction = ? AND t.id_user = ?
");
$stmt_trx->execute([$id_transaction, $id_user]);
$trx = $stmt_trx->fetch();

// Jika transaksi tidak ditemukan atau milik user lain, kunci aksesnya
if (!$trx) {
    die("<div class='container mt-5'><div class='alert alert-danger text-center fw-bold'>Transaksi tidak ditemukan atau Anda tidak memiliki akses!</div></div>");
}

// 2. PROSES UPLOAD BUKTI PEMBAYARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['payment_proof']['tmp_name'];
        $file_name = $_FILES['payment_proof']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $allowed_ext)) {
            // Penamaan file acak unik berbasis timestamp agar aman
            $new_name = time() . '_proof_' . $id_user . '_' . $id_transaction . '.' . $file_ext;
            $target_dir = '../assets/payments/';
            
            // Buat folder otomatis jika belum ada
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
            
            if (move_uploaded_file($tmp_name, $target_dir . $new_name)) {
                // UPDATE KOLOM payment_proof & STATUS TETAP 'PENDING'
                $stmt_update = $pdo->prepare("UPDATE transactions SET payment_proof = ?, status = 'PENDING' WHERE id_transaction = ? AND id_user = ?");
                $stmt_update->execute([$new_name, $id_transaction, $id_user]);
                
                $success = "Bukti transfer berhasil diunggah! Mohon tunggu validasi dari Admin.";
                // Refresh data transaksi setelah di-update
                $stmt_trx->execute([$id_transaction, $id_user]);
                $trx = $stmt_trx->fetch();
            } else {
                $error = "Gagal menyimpan file ke server. Coba lagi.";
            }
        } else {
            $error = "Format file salah! Gunakan format foto seperti JPG, JPEG, PNG, atau WEBP.";
        }
    } else {
        $error = "Silakan pilih berkas/file foto struk terlebih dahulu!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Pesanan #<?= htmlspecialchars($id_transaction) ?> - GS STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #0b0f19; color: #fff; font-family: 'Segoe UI', sans-serif; }
        .card-cyber { background: #151f32; border: 1px solid rgba(0, 242, 254, 0.3); border-radius: 14px; box-shadow: 0 8px 32px rgba(0,0,0,0.5); }
        .bank-box { background: rgba(0,0,0,0.4); border: 1px dashed rgba(0, 255, 204, 0.3); border-radius: 10px; }
        .btn-cyber { background: linear-gradient(45deg, #00b894, #00f2fe); color: #000; font-weight: bold; border: none; transition: 0.3s; }
        .btn-cyber:hover { background: linear-gradient(45deg, #00f2fe, #00b894); transform: translateY(-2px); color: #000; }
        .total-amount { font-size: 1.5rem; color: #ffcc00; font-weight: 800; letter-spacing: 0.5px; }
    </style>
</head>
<body class="py-5">
<div class="container" style="max-width: 650px;">
    
    <div class="card-cyber p-4 p-md-5">
        <h3 class="text-center fw-bold text-info mb-4">
            <i class="fa-solid fa-receipt me-2"></i>Instruksi Pembayaran
        </h3>
        
        <?php if($error): ?> 
            <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> <?= $error ?></div> 
        <?php endif; ?>

        <?php if($success): ?> 
            <div class="alert alert-success text-center py-3">
                <i class="fa-solid fa-circle-check me-1 fs-5"></i><br><?= $success ?>
            </div> 
            <div class="text-center mt-4">
                <a href="history.php" class="btn btn-outline-light px-4"><i class="fa-solid fa-clock-rotate-left me-1"></i> Lihat Riwayat Transaksi</a>
            </div>
        <?php else: ?>

        <div class="p-3 mb-4 rounded bg-dark bg-opacity-50 border border-secondary border-opacity-20">
            <table class="table table-sm table-borderless text-white mb-0 small">
                <tr>
                    <td class="text-secondary" style="width: 35%;">ID Transaksi</td>
                    <td class="font-monospace fw-bold text-info">#: <?= htmlspecialchars($id_transaction) ?></td>
                </tr>
                <tr>
                    <td class="text-secondary">Nama Produk</td>
                    <td><?= htmlspecialchars($trx['product_name'] ?? 'Produk Terhapus') ?> (x<?= $trx['quantity'] ?>)</td>
                </tr>
                <tr>
                    <td class="text-secondary align-middle">Total Transfer</td>
                    <td class="total-amount font-monospace">Rp <?= number_format($trx['total_price'], 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td class="text-secondary">Status Pesanan</td>
                    <td>
                        <span class="badge bg-warning text-dark font-monospace"><?= $trx['status'] ?></span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="bank-box p-3 mb-4">
            <h6 class="text-info font-monospace small mb-3 text-uppercase" style="letter-spacing: 1px;">
                <i class="fa-solid fa-building-columns me-1"></i> Rekening Tujuan Transfer GS STORE:
            </h6>
            
            <div class="d-flex justify-content-between align-items-center mb-2 border-bottom border-secondary border-opacity-20 pb-2">
                <span><i class="fa-solid fa-money-check text-primary me-2"></i>Bank BCA</span>
                <strong class="text-white font-monospace fs-5">8732-111-222</strong>
            </div>
            
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-wallet text-warning me-2"></i>DANA / E-Wallet</span>
                <strong class="text-white font-monospace fs-5">0812-3456-7890</strong>
            </div>
            <div class="mt-2 text-muted small text-end">Atas Nama: <strong>Wahabii (GS STORE)</strong></div>
        </div>

        <form action="" method="POST" enctype="multipart/form-data" class="mt-4">
            <div class="mb-4">
                <label class="form-label text-info fw-semibold mb-2">
                    <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload Foto Struk / Bukti Transfer Resmi
                </label>
                <input type="file" name="payment_proof" class="form-control bg-dark text-white border-secondary" accept="image/*" required>
                <div class="form-text text-muted small mt-1">Format didukung: JPG, JPEG, PNG, WEBP. Pastikan tulisan nominal transfer terlihat jelas.</div>
            </div>
            
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-secondary text-white w-25">Nanti</a>
                <button type="submit" class="btn btn-cyber w-75 py-2">
                    <i class="fa-solid fa-paper-plane me-2"></i>Kirim Bukti Pembayaran
                </button>
            </div>
        </form>

        <?php endif; ?>
    </div>
</div>
</body>
</html>