<?php
session_start();
require_once '../config/database.php';

// Pastikan yang mengakses adalah Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../auth/login.php"); 
    exit(); 
}

$username_admin = $_SESSION['username'] ?? 'Admin';
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name']);
    $cat = $_POST['id_category'];
    $desc = trim($_POST['description']);
    $min_spec = trim($_POST['min_spec']);
    $price = $_POST['price'];
    $genre = trim($_POST['genre']);
    $platform = trim($_POST['platform']);
    
    // --- LOGIKA TAMBAH FOTO ---
    $image_name = 'default.jpg'; // Nama default jika tidak upload foto
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['image']['tmp_name'];
        $file_name = $_FILES['image']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $allowed_ext)) {
            $image_name = time() . '_' . $file_name; // Rename agar unik
            move_uploaded_file($tmp_name, '../assets/images/' . $image_name);
        }
    }

    $license_input = trim($_POST['license_keys']);
    $raw_keys = explode("\n", $license_input);
    $clean_keys = [];
    foreach ($raw_keys as $key) {
        $trimmed = trim($key);
        if (!empty($trimmed)) { $clean_keys[] = $trimmed; }
    }
    
    $stock = count($clean_keys);
    $status = ($stock > 0) ? 'AVAILABLE' : 'SOLD';

    if (!empty($name) && !empty($price)) {
        try {
            $pdo->beginTransaction();

            // Pastikan kolom `image` diisi variabel $image_name
            $stmt_prod = $pdo->prepare("INSERT INTO products (id_category, product_name, description, min_spec, price, stock, image, status, genre, platform) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_prod->execute([$cat, $name, $desc, $min_spec, $price, $stock, $image_name, $status, $genre, $platform]);
            
            $id_product = $pdo->lastInsertId();

            if ($stock > 0) {
                $stmt_key = $pdo->prepare("INSERT INTO license_keys (id_product, license_code, status) VALUES (?, ?, 'AVAILABLE')");
                foreach ($clean_keys as $k) {
                    $stmt_key->execute([$id_product, $k]);
                }
            }

            $pdo->commit();
            $success = "SYSTEM SUCCESS: Produk berhasil ditambahkan dengan " . $stock . " lisensi!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "DATABASE ERROR: " . $e->getMessage();
        }
    } else {
        $error = "VALIDATION ERROR: Nama produk dan harga wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk & Lisensi - GS STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --cyber-bg: #0b0f19;
            --cyber-card: #151f32;
            --cyber-input: #1c2a42;
            --neon-cyan: #00f2fe;
            --neon-purple: #9d4edd;
            --neon-green: #39ff14;
            --neon-red: #ff3838;
            --neon-amber: #ff9f43;
            --text-muted: #8a99ad;
        }

        body {
            background-color: var(--cyber-bg);
            color: #ffffff;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        /* Top Cyber Navbar */
        .cyber-navbar {
            background-color: var(--cyber-card);
            border-bottom: 2px solid rgba(0, 242, 254, 0.2);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.1);
        }
        .brand-logo {
            font-family: 'Courier New', Courier, monospace;
            font-weight: 900;
            letter-spacing: 2px;
            color: #fff;
            text-shadow: 0 0 8px var(--neon-cyan);
        }

        /* Form Card Style */
        .card-cyber {
            background-color: var(--cyber-card);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }
        .card-header-cyber {
            border-bottom: 1px solid rgba(0, 242, 254, 0.2);
            padding-bottom: 15px;
        }

        /* Inputs & Controls Custom Styling */
        .form-label {
            font-family: monospace;
            color: var(--neon-cyan);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
        }
        .form-control, .form-select {
            background-color: var(--cyber-input) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
            border-radius: 8px;
            padding: 10px 14px;
            transition: all 0.25s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--neon-cyan) !important;
            box-shadow: 0 0 10px rgba(0, 242, 254, 0.3) !important;
            outline: none;
        }
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.3);
            font-size: 0.9rem;
        }

        /* License Textarea Accent */
        .license-box {
            background: rgba(255, 159, 67, 0.03);
            border: 1px dashed rgba(255, 159, 67, 0.3) !important;
        }
        .license-box:focus {
            border-color: var(--neon-amber) !important;
            box-shadow: 0 0 12px rgba(255, 159, 67, 0.2) !important;
        }

        /* Alerts Glow */
        .alert-cyber-danger {
            background: rgba(255, 56, 56, 0.1);
            color: #ff8888;
            border: 1px solid var(--neon-red);
            box-shadow: 0 0 10px rgba(255, 56, 56, 0.1);
        }
        .alert-cyber-success {
            background: rgba(57, 255, 20, 0.1);
            color: #b0ffb0;
            border: 1px solid var(--neon-green);
            box-shadow: 0 0 10px rgba(57, 255, 20, 0.1);
        }

        /* Buttons Core */
        .btn-cyber-success {
            background: linear-gradient(45deg, #00b894, #00f2fe);
            color: #000;
            font-weight: bold;
            font-family: monospace;
            border: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
        }
        .btn-cyber-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 0 15px var(--neon-cyan);
            color: #000;
            opacity: 0.95;
        }
        .btn-cyber-outline {
            color: #fff;
            font-family: monospace;
            border: 1px solid rgba(255,255,255,0.2);
            background: transparent;
            transition: all 0.2s;
        }
        .btn-cyber-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: #fff;
            color: #fff;
        }
    </style>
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
                    <a class="nav-link text-secondary font-monospace" href="licenses.php"><i class="fa-solid fa-key me-1"></i> Lisensi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-secondary font-monospace" href="transactions.php"><i class="fa-solid fa-list-check me-1"></i> Transaksi</a>
                </li>
                <li class="nav-item ms-lg-3">
                    <span class="badge bg-dark text-info p-2 border border-info border-opacity-20"><i class="fa-solid fa-user-shield me-1"></i> <?= htmlspecialchars($username_admin) ?></span>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5" style="max-width: 800px;">
    <div class="card card-cyber p-4 p-md-5">
        
        <div class="d-flex justify-content-between align-items-center card-header-cyber mb-4">
            <div>
                <h3 class="fw-bold m-0" style="color: #fff;"><i class="fa-solid fa-folder-plus me-2" style="color: var(--neon-cyan);"></i>Tambah Item Baru</h3>
                <small class="text-muted font-monospace">Injeksi data produk & serial key otomasi</small>
            </div>
            <a href="products.php" class="btn btn-sm btn-cyber-outline px-3 py-2"><i class="fa-solid fa-arrow-left me-1"></i> Batal</a>
        </div>
        
        <?php if($error): ?> 
            <div class="alert alert-cyber-danger d-flex align-items-center mb-4"><i class="fa-solid fa-circle-xmark me-2"></i> <?= $error ?></div> 
        <?php endif; ?>
        
        <?php if($success): ?> 
            <div class="alert alert-cyber-success d-flex align-items-center mb-4"><i class="fa-solid fa-circle-check me-2"></i> <?= $success ?></div> 
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label"><i class="fa-solid fa-gamepad me-1"></i> Nama Produk / Game</label>
                    <input type="text" name="product_name" class="form-control" placeholder="Contoh: Cyberpunk 2077 Ultimate" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label"><i class="fa-solid fa-layer-group me-1"></i> Kategori</label>
                    <select name="id_category" class="form-select" required>
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id_category'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="fa-solid fa-align-left me-1"></i> Deskripsi Ringkas</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Tulis rincian deskripsi produk digital atau isi bundel game disini..."></textarea>
            </div>
            <div class="mb-3">
    <label class="form-label"><i class="fa-solid fa-microchip me-1"></i> Spesifikasi Minimum (min_spec)</label>
    <textarea name="min_spec" class="form-control" rows="7">OS: 
Processor: 
Memory: 
Graphics: 
DirectX: 
Storage: </textarea>
</div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label"><i class="fa-solid fa-tags me-1"></i> Harga (IDR)</label>
                    <input type="number" name="price" class="form-control" placeholder="Contoh: 250000" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label"><i class="fa-solid fa-mask me-1"></i> Genre</label>
                    <input type="text" name="genre" class="form-control" placeholder="Contoh: Action, RPG">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label"><i class="fa-solid fa-laptop me-1"></i> Platform</label>
                    <input type="text" name="platform" class="form-control" placeholder="Contoh: Steam / Epic Games">
                </div>
            </div>
            <<div class="mb-3">
    <label class="form-label"><i class="fa-solid fa-image me-1"></i> Upload Foto Produk</label>
    <input type="file" name="image" class="form-control" accept="image/*">
</div>
            <div class="my-4 rgba-border" style="border-top: 1px solid rgba(255,255,255,0.08);"></div>

            <div class="mb-4 p-4 rounded" style="background: rgba(0,0,0,0.2); border: 1px solid rgba(0,242,254,0.1);">
                <label class="form-label text-warning d-flex align-items-center justify-content-between mb-2">
                    <span><i class="fa-solid fa-key me-1"></i> Tempel Kode Lisensi</span>
                    <span class="badge bg-warning text-dark font-monospace" style="font-size:0.7rem;">1 KEY PER BARIS</span>
                </label>
                <textarea name="license_keys" class="form-control font-monospace license-box" rows="6" placeholder="KEYX-1111-AAAA-BBBB&#10;KEYX-2222-CCCC-DDDD&#10;KEYX-3333-EEEE-FFFF"></textarea>
                <div class="form-text mt-2 small text-info" style="line-height:1.4;">
                    <i class="fa-solid fa-circle-info me-1"></i> <strong>Sistem Otomasi Aktif:</strong> Jumlah baris kode lisensi yang Anda masukkan di atas akan dihitung secara langsung oleh mesin PHP untuk dikonversi menjadi angka <strong>Stok Produk</strong> saat disimpan.
                </div>
            </div>

            <button href="dashboard.php"type="submit" class="btn btn-cyber-success w-100 btn-lg py-3 mt-2">
                <i class="fa-solid fa-cloud-arrow-up me-2"></i> Simpan Produk & Amankan Lisensi
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>