<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$carts   = []; // Tempat menampung produk yang valid untuk dibayar
$error_checkout = null;

// ==========================================
// 1. DETEKSI JALUR PEMBELIAN (BELI SEKARANG / KERANJANG SESSION)
// ==========================================
$is_direct = isset($_GET['source']) && $_GET['source'] === 'direct' && isset($_SESSION['direct_checkout']);

if ($is_direct) {
    // --- JALUR A: BELI SEKARANG ---\
    $carts[] = [
        'id_product'   => intval($_SESSION['direct_checkout']['id_product']),
        'product_name' => $_SESSION['direct_checkout']['product_name'],
        'price'        => floatval($_SESSION['direct_checkout']['price']),
        'quantity'     => intval($_SESSION['direct_checkout']['qty']),
    ];
} elseif (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    // --- JALUR B: DARI KERANJANG SESSION ($_SESSION['cart']) ---\
    $clean_ids = array_map('intval', array_keys($_SESSION['cart']));

    if (!empty($clean_ids)) {
        $in_clause = implode(',', array_fill(0, count($clean_ids), '?'));
        $stmt = $pdo->prepare("SELECT id_product, product_name, price, stock FROM products WHERE id_product IN ($in_clause)");
        $stmt->execute($clean_ids);
        $db_products = $stmt->fetchAll();

        foreach ($db_products as $p) {
            $qty = intval($_SESSION['cart'][$p['id_product']]);
            $carts[] = [
                'id_product'   => $p['id_product'],
                'product_name' => $p['product_name'],
                'price'        => floatval($p['price']),
                'quantity'     => $qty,
                'db_stock'     => intval($p['stock'])
            ];
        }
    }
}

// Jika tidak ada barang di kasir, kembalikan ke keranjang
if (empty($carts)) {
    header("Location: cart.php");
    exit();
}

// Hitung total harga belanjaan
$total_payment = 0;
foreach ($carts as $c) {
    $total_payment += ($c['price'] * $c['quantity']);
}

// ==========================================
// 2. PROSES KETIKA TOMBOL "BAYAR SEKARANG" DIKLIK
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now'])) {
    try {
        $pdo->beginTransaction();

        foreach ($carts as $item) {
            $id_prod = $item['id_product'];
            $qty     = $item['quantity'];
            $subtotal = $item['price'] * $qty;

            // Cek ketersediaan stok fisik terbaru di database
            $st = $pdo->prepare("SELECT stock, product_name FROM products WHERE id_product = ? FOR UPDATE");
            $st->execute([$id_prod]);
            $current_product = $st->fetch();

            if (!$current_product || $current_product['stock'] < $qty) {
                throw new Exception("Stok untuk produk '" . ($current_product['product_name'] ?? $item['product_name']) . "' tidak mencukupi atau sudah habis!");
            }

            // PERBAIKAN ALUR: Masukkan transaksi dengan status 'PENDING' dan license_code kosong sementara
            $ins_stmt = $pdo->prepare("
                INSERT INTO transactions (id_user, id_product, quantity, total_price, license_code, status) 
                VALUES (?, ?, ?, ?, ?, 'PENDING')
            ");
            // Mengisi license_code sementara dengan instruksi menunggu verifikasi admin
            $ins_stmt->execute([$id_user, $id_prod, $qty, $subtotal, 'MENUNGGU VERIFIKASI PEMBAYARAN ADMIN']);
            
            // Mengambil ID Transaksi yang baru saja dimasukkan untuk halaman pembayaran
            $last_id_transaction = $pdo->lastInsertId();

            // CATATAN: Pengurangan stok produk dan pengambilan license_code asli dialihkan ke MANAGE_PAYMENTS.PHP (Saat Admin Klik ACC)
        }

        $pdo->commit();

        // Bersihkan data checkout setelah berhasil masuk ke DB
        if ($is_direct) {
            unset($_SESSION['direct_checkout']);
        } else {
            unset($_SESSION['cart']);
        }

        // REDIRECT KE HALAMAN PEMBAYARAN: Membawa ID transaksi terakhir untuk diupload bukti transfernya
        header("Location: payment.php?id=" . $last_id_transaction);
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_checkout = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Sistem - GS STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; color: #333; }
        .checkout-container { max-width: 750px; margin: 50px auto; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="container checkout-container">
    <div class="card card-custom p-4 bg-white">
        <h3 class="text-center fw-bold text-dark mb-4"><i class="fa-solid fa-cash-register text-success me-2"></i>Ringkasan Transaksi</h3>

        <?php if ($error_checkout): ?>
            <div class="alert alert-danger text-center fw-semibold">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error_checkout) ?>
            </div>
        <?php endif; ?>

        <div class="mb-3">
            <h6 class="fw-bold text-secondary text-uppercase font-monospace small"><i class="fa-solid fa-list-check me-1"></i> Item Yang Dibeli:</h6>
        </div>

        <ul class="list-group mb-4 shadow-sm rounded-3">
            <?php foreach ($carts as $c): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="my-0 fw-bold text-dark"><?= htmlspecialchars($c['product_name']) ?></h6>
                        <small class="text-muted">Jumlah: <?= intval($c['quantity']) ?></small>
                    </div>
                    <span class="text-muted fw-bold">
                        Rp <?= number_format($c['price'] * $c['quantity'], 0, ',', '.') ?>
                    </span>
                </li>
            <?php endforeach; ?>
            <li class="list-group-item d-flex justify-content-between bg-light fw-bold text-dark fs-5">
                <span>Total Biaya (IDR)</span>
                <span class="text-primary">Rp <?= number_format($total_payment, 0, ',', '.') ?></span>
            </li>
        </ul>

        <div class="alert alert-warning small text-center">
            <i class="fa-solid fa-circle-info me-1"></i> <strong>Sistem Transfer Manual Aktif:</strong> Setelah menekan tombol bayar, Anda akan dialihkan ke instruksi rekening bank untuk mengunggah foto struk transfer/bukti pembayaran.
        </div>

        <form action="" method="POST">
            <div class="d-flex gap-2">
                <a href="cart.php" class="btn btn-outline-secondary w-50 py-2.5 fw-bold">Kembali</a>
                <button type="submit" name="pay_now" class="btn btn-success w-50 py-2.5 fw-bold">
                    <i class="fa-solid fa-wallet me-2"></i>Proses Pembayaran
                </button>
            </div>
        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>