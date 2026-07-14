<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

// Pastikan data dikirim lewat metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_product = isset($_POST['id_product']) ? (int)$_POST['id_product'] : 0;

    if ($id_product > 0) {
        // 1. Cek apakah produknya memang ada di database dan stoknya ready
        $stmt = $pdo->prepare("SELECT product_name, stock, status FROM products WHERE id_product = ?");
        $stmt->execute([$id_product]);
        $product = $stmt->fetch();

        if ($product && $product['status'] === 'AVAILABLE' && $product['stock'] > 0) {
            
            // 2. Jika session 'cart' belum ada, buat array baru
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            // 3. Cek apakah produk tersebut sudah ada di dalam keranjang
            // Karena ini toko lisensi digital, idealnya per produk cukup 1 quantity dahulu 
            // (atau bisa ditambah kondisinya jika stok mencukupi)
            if (isset($_SESSION['cart'][$id_product])) {
                // Jika mau mengizinkan tambah kuantitas (tidak melebihi stok):
                if ($_SESSION['cart'][$id_product] < $product['stock']) {
                    $_SESSION['cart'][$id_product]++;
                }
            } else {
                // Jika belum ada di keranjang, masukkan dengan quantity = 1
                $_SESSION['cart'][$id_product] = 1;
            }

            // Redirect kembali ke halaman keranjang dengan status sukses
            header("Location: cart.php?status=success");
            exit();
        } else {
            // Jika stok habis atau tidak ditemukan
            header("Location: product_detail.php?id=" . $id_product . "&error=outofstock");
            exit();
        }
    }
}

// Jika diakses tidak sah, kembalikan ke katalog
header("Location: index.php");
exit();