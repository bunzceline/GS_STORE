<?php
session_start();
require_once '../config/database.php';

// 1. Pastikan user sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// 2. Tangkap parameter input dari form detail produk
$id_product = isset($_POST['id_product']) ? intval($_POST['id_product']) : 0;
$qty = isset($_POST['qty']) ? intval($_POST['qty']) : 1;

// [DEBUG] Jika id_product 0, berarti input hiddens di form kamu belum pas namanya
if ($id_product <= 0) {
    echo "<script>
            alert('Error: ID Produk tidak valid atau tidak terkirim dari form!');
            window.history.back();
          </script>";
    exit();
}

// 3. Ambil data produk langsung dari database
$stmt = $pdo->prepare("SELECT * FROM products WHERE id_product = ?");
$stmt->execute([$id_product]);
$product = $stmt->fetch();

// 4. Validasi keberadaan produk, status ketersediaan, dan kecukupan stok
if (!$product) {
    echo "<script>
            alert('Error: Produk dengan ID tersebut tidak ditemukan di database!');
            window.history.back();
          </script>";
    exit();
}

if ($product['status'] !== 'AVAILABLE') {
    echo "<script>
            alert('Maaf, status produk ini saat ini tidak tersedia (UNAVAILABLE)!');
            window.history.back();
          </script>";
    exit();
}

if ($product['stock'] < $qty) {
    echo "<script>
            alert('Maaf Lek, stok yang tersedia tidak mencukupi! Sisa stok: " . $product['stock'] . "');
            window.history.back();
          </script>";
    exit();
}

// 5. Masukkan data ke session khusus Direct Checkout (Beli Langsung)
$_SESSION['direct_checkout'] = [
    'id_product'   => $product['id_product'],
    'product_name' => $product['product_name'],
    'price'        => $product['price'],
    'image'        => $product['image'],
    'qty'          => $qty
];

// 6. Alihkan ke checkout dengan parameter source agar dibaca oleh checkout.php
header("Location: checkout.php?source=direct");
exit();