<?php
session_start();
require_once '../config/database.php';

// Pastikan user sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php"); exit();
}

$id_product = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($id_product > 0 && isset($_SESSION['cart'][$id_product])) {
    
    // Ambil data stok asli dari database untuk validasi batas maksimum
    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id_product = ?");
    $stmt->execute([$id_product]);
    $product = $stmt->fetch();
    
    if ($product) {
        if ($action === 'add') {
            // Tambah barang, maksimal sesuai stok gudang
            if ($_SESSION['cart'][$id_product] < $product['stock']) {
                $_SESSION['cart'][$id_product]++;
            }
        } elseif ($action === 'reduce') {
            // Kurangi barang, tapi KUNCI agar minimal tetap 1
            if ($_SESSION['cart'][$id_product] > 1) {
                $_SESSION['cart'][$id_product]--;
            }
            // Jika sudah angka 1, tombol minus (-) tidak akan melakukan apa-apa lagi
        }
    }
}

// Kembalikan user ke halaman keranjang belanja
header("Location: cart.php");
exit();