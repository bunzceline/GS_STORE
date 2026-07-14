<?php
session_start();
if (!isset($_SESSION['role']) || !isset($_SESSION['last_purchase'])) {
    header("Location: index.php");
    exit();
}

$items = $_SESSION['last_purchase'];
// Bersihkan session setelah ditampilkan agar tidak terduplikasi secara visual saat di-refresh
unset($_SESSION['last_purchase']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Pembayaran Berhasil!</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5 text-center" style="max-width:650px;">
    <div class="card p-5 shadow-sm border-0 bg-white">
        <div class="text-success mb-3">
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
            </svg>
        </div>
        <h2 class="text-success fw-bold mb-4">Pembelian Berhasil</h2>

        <div class="text-start bg-dark text-light p-3 rounded mb-4">
            <?php foreach ($items as $it): ?>
                <div class="mb-3 border-bottom border-secondary pb-2">
                    <p class="mb-1 fw-bold"><?= htmlspecialchars($it['product_name']) ?></p>
                    <p class="mb-1 text-muted small">
                        Harga: Rp <?= number_format($it['price'], 0, ',', '.') ?> | Status: SUCCESS
                    </p>
                    <div class="p-2 bg-secondary rounded mt-1">
                        <span class="text-warning small d-block">Kode Lisensi Anda:</span>
                        <code class="text-white font-monospace"><?= htmlspecialchars($it['serial_key']) ?></code>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <a href="index.php" class="btn btn-primary w-100">Kembali Ke Beranda</a>
    </div>
</div>
</body>
</html>