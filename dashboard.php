<?php
session_start();
// Cek apakah user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['user'];

// Tangkap halaman aktif dari URL (default ke 'dashboard')
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Koneksi ke Database MySQL (warungcs)
$host = 'localhost';
$dbname = 'warungcs';
$dbuser = 'root';
$dbpass = '';

$pdo = null;
$koneksi_error = false;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Pastikan tabel daftar_barangs ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS daftar_barangs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(255) NOT NULL,
        harga DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Pastikan tabel list_barang_beli ada (kolom jumlah_barang diubah jadi VARCHAR agar bisa menampung teks seperti "3 ikat")
    $pdo->exec("CREATE TABLE IF NOT EXISTS list_barang_beli (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_barang VARCHAR(255) NOT NULL,
        jumlah_barang VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Pastikan tabel kasir ada untuk menyimpan transaksi kasir
    $pdo->exec("CREATE TABLE IF NOT EXISTS kasir_transaksi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_barang VARCHAR(255) NOT NULL,
        jumlah_barang INT NOT NULL,
        harga_barang DECIMAL(10,2) NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        uang DECIMAL(10,2) NOT NULL,
        kembalian DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    $koneksi_error = true;
}

// Handle Proses CRUD Daftar Barang (Asli)
$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$koneksi_error) {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';

    // Aksi untuk Daftar Barang Biasa
    if ($aksi == 'tambah') {
        $nama = trim($_POST['nama']);
        $harga = str_replace('.', '', trim($_POST['harga']));
        
        if (!empty($nama) && is_numeric($harga)) {
            $stmt = $pdo->prepare("INSERT INTO daftar_barangs (nama, harga, created_at, updated_at) VALUES (:nama, :harga, NOW(), NOW())");
            $stmt->execute(['nama' => $nama, 'harga' => $harga]);
            header("Location: dashboard.php?page=daftar-barang&pesan=sukses_tambah_barang");
            exit;
        } else {
            $pesan_error = "Nama dan harga barang harus valid!";
        }
    } elseif ($aksi == 'edit') {
        $id = $_POST['id'];
        $nama = trim($_POST['nama']);
        $harga = str_replace('.', '', trim($_POST['harga']));
        
        if (!empty($nama) && is_numeric($harga)) {
            $stmt = $pdo->prepare("UPDATE daftar_barangs SET nama = :nama, harga = :harga, updated_at = NOW() WHERE id = :id");
            $stmt->execute(['nama' => $nama, 'harga' => $harga, 'id' => $id]);
            header("Location: dashboard.php?page=daftar-barang&pesan=sukses_edit_barang");
            exit;
        } else {
            $pesan_error = "Nama dan harga barang harus valid!";
        }
    }

    // Aksi untuk CRUD List Barang Beli
    elseif ($aksi == 'tambah_beli') {
        $nama_barang = trim($_POST['nama_barang']);
        $jumlah_barang = trim($_POST['jumlah_barang']);
        
        if (!empty($nama_barang) && !empty($jumlah_barang)) {
            $stmt = $pdo->prepare("INSERT INTO list_barang_beli (nama_barang, jumlah_barang) VALUES (:nama_barang, :jumlah_barang)");
            $stmt->execute(['nama_barang' => $nama_barang, 'jumlah_barang' => $jumlah_barang]);
            header("Location: dashboard.php?page=list-barang-beli&pesan=sukses_tambah");
            exit;
        } else {
            $pesan_error = "Nama barang dan jumlah harus diisi!";
        }
    } elseif ($aksi == 'edit_beli') {
        $id = $_POST['id'];
        $nama_barang = trim($_POST['nama_barang']);
        $jumlah_barang = trim($_POST['jumlah_barang']);
        
        if (!empty($nama_barang) && !empty($jumlah_barang)) {
            $stmt = $pdo->prepare("UPDATE list_barang_beli SET nama_barang = :nama_barang, jumlah_barang = :jumlah_barang WHERE id = :id");
            $stmt->execute(['nama_barang' => $nama_barang, 'jumlah_barang' => $jumlah_barang, 'id' => $id]);
            header("Location: dashboard.php?page=list-barang-beli&pesan=sukses_edit");
            exit;
        } else {
            $pesan_error = "Nama barang dan jumlah harus diisi!";
        }
    }

    // Aksi untuk Transaksi Kasir
    elseif ($aksi == 'tambah_kasir') {
        $barang_id = $_POST['barang_id'];
        $jumlah_barang = intval($_POST['jumlah_barang']);
        $uang = floatval(str_replace('.', '', $_POST['uang']));

        // Ambil data barang dari daftar_barangs
        $stmt_b = $pdo->prepare("SELECT * FROM daftar_barangs WHERE id = :id");
        $stmt_b->execute(['id' => $barang_id]);
        $data_b = $stmt_b->fetch(PDO::FETCH_ASSOC);

        if ($data_b && $jumlah_barang > 0) {
            $nama_barang = $data_b['nama'];
            $harga_barang = $data_b['harga'];
            $total = $harga_barang * $jumlah_barang;

            if ($uang >= $total) {
                $kembalian = $uang - $total;

                $stmt_ins = $pdo->prepare("INSERT INTO kasir_transaksi (nama_barang, jumlah_barang, harga_barang, total, uang, kembalian) VALUES (:nama_barang, :jumlah_barang, :harga_barang, :total, :uang, :kembalian)");
                $stmt_ins->execute([
                    'nama_barang' => $nama_barang,
                    'jumlah_barang' => $jumlah_barang,
                    'harga_barang' => $harga_barang,
                    'total' => $total,
                    'uang' => $uang,
                    'kembalian' => $kembalian
                ]);

                header("Location: dashboard.php?page=kasir&pesan=sukses_kasir");
                exit;
            } else {
                $pesan_error = "Uang pembayaran kurang dari total belanja!";
            }
        } else {
            $pesan_error = "Pilih barang dan jumlah yang valid!";
        }
    }
}

// Proses Hapus Daftar Barang via GET
if (isset($_GET['hapus']) && !$koneksi_error) {
    $id = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM daftar_barangs WHERE id = :id");
    $stmt->execute(['id' => $id]);
    header("Location: dashboard.php?page=daftar-barang&pesan=hapus");
    exit;
}

// Proses Hapus List Barang Beli via GET
if (isset($_GET['hapus_beli']) && !$koneksi_error) {
    $id = $_GET['hapus_beli'];
    $stmt = $pdo->prepare("DELETE FROM list_barang_beli WHERE id = :id");
    $stmt->execute(['id' => $id]);
    header("Location: dashboard.php?page=list-barang-beli&pesan=hapus_beli");
    exit;
}

// Proses Hapus Transaksi Kasir via GET
if (isset($_GET['hapus_kasir']) && !$koneksi_error) {
    $id = $_GET['hapus_kasir'];
    $stmt = $pdo->prepare("DELETE FROM kasir_transaksi WHERE id = :id");
    $stmt->execute(['id' => $id]);
    header("Location: dashboard.php?page=kasir&pesan=hapus_kasir");
    exit;
}

// Tangkap Pesan dari Redirect URL
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] == 'hapus') $pesan_sukses = "Barang berhasil dihapus!";
    if ($_GET['pesan'] == 'hapus_beli') $pesan_sukses = "List barang beli berhasil dihapus!";
    if ($_GET['pesan'] == 'sukses_tambah') $pesan_sukses = "List barang beli berhasil ditambahkan!";
    if ($_GET['pesan'] == 'sukses_edit') $pesan_sukses = "List barang beli berhasil diperbarui!";
    if ($_GET['pesan'] == 'sukses_tambah_barang') $pesan_sukses = "Barang berhasil ditambahkan!";
    if ($_GET['pesan'] == 'sukses_edit_barang') $pesan_sukses = "Barang berhasil diubah!";
    if ($_GET['pesan'] == 'sukses_kasir') $pesan_sukses = "Transaksi kasir berhasil disimpan!";
    if ($_GET['pesan'] == 'hapus_kasir') $pesan_sukses = "Riwayat transaksi kasir berhasil dihapus!";
}

// Ambil data untuk halaman Cek Harga
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$daftar_cek_harga = [];
if ($page == 'cek-harga' && $cari !== '' && !$koneksi_error) {
    $stmt = $pdo->prepare("SELECT * FROM daftar_barangs WHERE nama LIKE :cari ORDER BY id ASC");
    $stmt->execute(['cari' => '%' . $cari . '%']);
    $daftar_cek_harga = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ambil semua data untuk halaman Daftar Barang
$semua_barang_tabel = [];
if ($page == 'daftar-barang' && !$koneksi_error) {
    $stmt = $pdo->query("SELECT * FROM daftar_barangs ORDER BY id ASC");
    $semua_barang_tabel = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ambil semua data untuk halaman List Barang Beli
$list_barang_beli = [];
if ($page == 'list-barang-beli' && !$koneksi_error) {
    $stmt = $pdo->query("SELECT * FROM list_barang_beli ORDER BY id ASC");
    $list_barang_beli = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ambil semua data untuk halaman Kasir & pilihan dropdown barang
$semua_barang_dropdown = [];
$list_kasir = [];
if (!$koneksi_error) {
    $stmt_dd = $pdo->query("SELECT * FROM daftar_barangs ORDER BY nama ASC");
    $semua_barang_dropdown = $stmt_dd->fetchAll(PDO::FETCH_ASSOC);

    $stmt_k = $pdo->query("SELECT * FROM kasir_transaksi ORDER BY id DESC");
    $list_kasir = $stmt_k->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - WARUNG ELSA</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .text-glow {
            color: #ffffff;
            text-shadow: 0 0 8px rgba(255, 255, 255, 0.8), 0 0 15px rgba(255, 255, 255, 0.5);
        }
      @media print {
            body { background: white !important; }
            aside, header, .no-print { display: none !important; }
            main { margin: 0 !important; padding: 0 !important; }
            .print-area { box-shadow: none !important; border: none !important; position: relative !important; }
            
            /* Style untuk Watermark Transparan di Tengah Halaman PDF */
            .watermark-print {
                display: block !important;
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-45deg);
                font-size: 5rem;
                font-weight: bold;
                color: rgba(0, 0, 0, 0.05);
                z-index: -99;
                pointer-events: none;
                text-transform: uppercase;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body class="bg-gray-100 flex h-screen overflow-hidden">

    <!-- OVERLAY Gelap untuk HP ketika sidebar terbuka -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-20 hidden md:hidden"></div>

    <!-- SIDEBAR KIRI -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out w-64 bg-[#111827] text-gray-300 flex flex-col justify-between shadow-xl z-30">
        <div>
            <!-- Logo / Judul Sidebar -->
            <div class="h-16 bg-[#7E22CE] flex items-center justify-between px-6 text-white font-bold text-lg tracking-wider">
                <span>WARUNG ELSA</span>
                <button id="close-btn" class="md:hidden text-white focus:outline-none">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <!-- User Info singkat -->
            <div class="px-6 py-4 flex items-center space-x-3 border-b border-gray-800">
                <div class="w-10 h-10 rounded-full bg-[#7E22CE] flex items-center justify-center text-white font-bold flex-shrink-0">
                    <?= substr($username, 0, 2); ?>
                </div>
                <div class="overflow-hidden">
                    <div class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($username); ?></div>
                    <div class="text-xs text-green-400 flex items-center">
                        <span class="w-2 h-2 bg-green-400 rounded-full mr-1.5 inline-block"></span> Online
                    </div>
                </div>
            </div>

            <!-- Menu Navigasi -->
            <nav class="mt-4 space-y-1 px-3 overflow-y-auto max-h-[calc(100vh-250px)]">
                <a href="dashboard.php?page=dashboard" class="flex items-center px-4 py-3 text-sm font-medium rounded-xl transition <?= ($page == 'dashboard') ? 'bg-[#7E22CE] text-white shadow-md' : 'hover:bg-gray-800'; ?>">
                    <i class="fa-solid fa-house w-6"></i> Dashboard
                </a>
                <a href="dashboard.php?page=cek-harga" class="flex items-center px-4 py-3 text-sm font-medium rounded-xl transition <?= ($page == 'cek-harga') ? 'bg-[#7E22CE] text-white shadow-md' : 'hover:bg-gray-800'; ?>">
                    <i class="fa-solid fa-magnifying-glass-dollar w-6"></i> Cek Harga
                </a>
                <a href="dashboard.php?page=daftar-barang" class="flex items-center px-4 py-3 text-sm font-medium rounded-xl transition <?= ($page == 'daftar-barang') ? 'bg-[#7E22CE] text-white shadow-md' : 'hover:bg-gray-800'; ?>">
                    <i class="fa-solid fa-boxes-stacked w-6"></i> Daftar Barang
                </a>
                <a href="dashboard.php?page=list-harga" class="flex items-center px-4 py-3 text-sm font-medium rounded-xl transition <?= ($page == 'list-harga') ? 'bg-[#7E22CE] text-white shadow-md' : 'hover:bg-gray-800'; ?>">
                    <i class="fa-solid fa-list-ul w-6"></i> List Harga
                </a>
                <a href="dashboard.php?page=list-barang-beli" class="flex items-center px-4 py-3 text-sm font-medium rounded-xl transition <?= ($page == 'list-barang-beli') ? 'bg-[#7E22CE] text-white shadow-md' : 'hover:bg-gray-800'; ?>">
                    <i class="fa-solid fa-cart-shopping w-6"></i> List Barang Beli
                </a>
                <a href="dashboard.php?page=kasir" class="flex items-center px-4 py-3 text-sm font-medium rounded-xl transition <?= ($page == 'kasir') ? 'bg-[#7E22CE] text-white shadow-md' : 'hover:bg-gray-800'; ?>">
                    <i class="fa-solid fa-cash-register w-6"></i> Kasir
                </a>
            </nav>
        </div>

        <!-- Tombol Keluar & Developer di Bawah -->
        <div class="p-4 border-t border-gray-800">
            <a href="logout.php" class="flex items-center px-4 py-2.5 text-sm font-medium text-red-400 hover:bg-red-500/10 rounded-xl transition">
                <i class="fa-solid fa-right-from-bracket w-6"></i> Keluar
            </a>
            <div class="mt-3 px-4 text-[9px] font-semibold text-glow tracking-wider uppercase truncate">
                DEVELOPER by CHRISTIAN SIPAYUNG
            </div>
        </div>
    </aside>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-screen overflow-y-auto md:ml-64">
        
        <!-- Top Navbar -->
        <header class="h-16 bg-[#7E22CE] text-white flex items-center justify-between px-4 sm:px-8 shadow-md z-10">
            <div class="flex items-center space-x-3">
                <button id="menu-btn" class="md:hidden text-white text-lg focus:outline-none p-2">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="font-medium text-sm sm:text-base capitalize">
                    <?= str_replace('-', ' ', $page); ?>
                </div>
            </div>
            
            <div class="flex items-center space-x-3 bg-white/10 px-3 py-1.5 rounded-full text-sm">
                <span class="font-bold truncate max-w-[100px] sm:max-w-xs"><?= htmlspecialchars($username); ?></span>
                <span class="w-6 h-6 bg-white text-[#7E22CE] rounded-full flex items-center justify-center font-bold text-xs flex-shrink-0">
                    <?= substr($username, 0, 1); ?>
                </span>
            </div>
        </header>

        <!-- Area Konten -->
        <main class="flex-1 p-4 sm:p-8 bg-cover bg-center relative" style="background-image: url('https://images.unsplash.com/photo-1578916171728-46686eac8d58?q=80&w=1920&auto=format&fit=crop');">
            
            <div class="absolute inset-0 bg-black/30 backdrop-blur-[1px]"></div>

            <div class="relative z-10 space-y-6">

                <!-- Alert Pesan Notifikasi Sukses / Gagal -->
                <?php if (!empty($pesan_sukses)): ?>
                    <div class="bg-green-500 text-white px-5 py-3 rounded-2xl shadow-lg flex items-center justify-between no-print">
                        <div class="flex items-center space-x-2 text-sm font-semibold">
                            <i class="fa-solid fa-circle-check text-lg"></i>
                            <span><?= $pesan_sukses; ?></span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-white hover:text-gray-200"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pesan_error)): ?>
                    <div class="bg-red-500 text-white px-5 py-3 rounded-2xl shadow-lg flex items-center justify-between no-print">
                        <div class="flex items-center space-x-2 text-sm font-semibold">
                            <i class="fa-solid fa-circle-exclamation text-lg"></i>
                            <span><?= $pesan_error; ?></span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-white hover:text-gray-200"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($page == 'dashboard'): ?>
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xl flex items-center justify-between">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Dashboard</h1>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Control Panel Sistem Minimarket</p>
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl p-6 shadow-xl">
                        <h2 class="text-lg font-bold text-gray-800 mb-2">Selamat Datang, <?= htmlspecialchars($username); ?>!</h2>
                        <p class="text-sm text-gray-600">Silakan pilih menu di sebelah kiri untuk mengelola minimarket.</p>
                    </div>

                <?php elseif ($page == 'cek-harga'): ?>
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Cek Harga Barang</h1>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Ketik nama barang untuk mengecek harga dari database</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-5 shadow-xl">
                        <form action="dashboard.php" method="GET" class="flex flex-col sm:flex-row gap-3">
                            <input type="hidden" name="page" value="cek-harga">
                            <div class="relative flex-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>
                                <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Ketik nama barang..." class="w-full pl-11 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm text-gray-800" required>
                            </div>
                            <button type="submit" class="px-6 py-3 bg-[#7E22CE] hover:bg-purple-800 text-white font-semibold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                                <i class="fa-solid fa-search"></i>
                                <span>Cari Barang</span>
                            </button>
                            <?php if ($cari !== ''): ?>
                                <a href="dashboard.php?page=cek-harga" class="px-4 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold rounded-xl text-sm transition flex items-center justify-center">Reset</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                            <h2 class="font-bold text-gray-800 text-base">Hasil Pencarian</h2>
                            <span class="text-xs bg-purple-100 text-[#7E22CE] px-3 py-1 rounded-full font-semibold">Ditemukan: <?= count($daftar_cek_harga); ?> Barang</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wider border-b border-gray-200">
                                        <th class="py-3 px-6 text-center w-16">No</th>
                                        <th class="py-3 px-6">Nama Barang</th>
                                        <th class="py-3 px-6 text-center w-48">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                                    <?php if ($cari === ''): ?>
                                        <tr><td colspan="3" class="py-10 text-center text-gray-400 italic">Silakan ketik nama barang pada kolom pencarian di atas.</td></tr>
                                    <?php elseif (empty($daftar_cek_harga)): ?>
                                        <tr><td colspan="3" class="py-10 text-center text-red-500 font-semibold"><i class="fa-solid fa-circle-xmark text-xl mb-2 block"></i> Barang tidak terdaftar</td></tr>
                                    <?php else: ?>
                                        <?php $no = 1; foreach ($daftar_cek_harga as $barang): ?>
                                        <tr class="hover:bg-gray-50/80 transition">
                                            <td class="py-4 px-6 text-center font-medium text-gray-500"><?= $no++; ?></td>
                                            <td class="py-4 px-6 font-semibold text-gray-800"><?= htmlspecialchars($barang['nama']); ?></td>
                                            <td class="py-4 px-6 text-center">
                                                <button onclick="toggleHarga(<?= $barang['id']; ?>)" id="btn-<?= $barang['id']; ?>" class="inline-flex items-center justify-center space-x-2 bg-[#7E22CE] hover:bg-purple-800 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-md transition">
                                                    <i class="fa-solid fa-tag"></i> <span>Cek Harga</span>
                                                </button>
                                            </td>
                                        </tr>
                                        <tr id="row-harga-<?= $barang['id']; ?>" class="hidden bg-purple-50/60 border-b border-gray-100">
                                            <td colspan="3" class="py-3 px-6">
                                                <div class="flex items-center justify-between bg-white px-4 py-2.5 rounded-xl border border-purple-100 shadow-sm">
                                                    <span class="text-xs text-gray-500 font-medium">Harga untuk <strong><?= htmlspecialchars($barang['nama']); ?></strong>:</span>
                                                    <span class="text-sm font-extrabold text-[#7E22CE]">Rp <?= number_format($barang['harga'], 0, ',', '.'); ?></span>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($page == 'daftar-barang'): ?>
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Daftar Barang</h1>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Kelola data barang, tambah, edit, dan hapus data ke database</p>
                        </div>
                        <button onclick="bukaModalTambah()" class="px-5 py-2.5 bg-[#7E22CE] hover:bg-purple-800 text-white font-semibold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tambah Barang</span>
                        </button>
                    </div>

                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                            <h2 class="font-bold text-gray-800 text-base">Tabel Database: daftar_barangs</h2>
                            <span class="text-xs bg-purple-100 text-[#7E22CE] px-3 py-1 rounded-full font-semibold">Total: <?= count($semua_barang_tabel); ?> Barang</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wider border-b border-gray-200">
                                        <th class="py-3 px-6 text-center w-16">No</th>
                                        <th class="py-3 px-6">Nama Barang</th>
                                        <th class="py-3 px-6">Harga Barang</th>
                                        <th class="py-3 px-6 text-center w-40">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                                    <?php if ($koneksi_error): ?>
                                        <tr><td colspan="4" class="py-10 text-center text-red-500 font-medium">Koneksi database gagal.</td></tr>
                                    <?php elseif (empty($semua_barang_tabel)): ?>
                                        <tr><td colspan="4" class="py-10 text-center text-gray-400 italic">Belum ada data barang tersimpan.</td></tr>
                                    <?php else: ?>
                                        <?php $no = 1; foreach ($semua_barang_tabel as $row): ?>
                                        <tr class="hover:bg-gray-50/80 transition">
                                            <td class="py-4 px-6 text-center font-medium text-gray-500"><?= $no++; ?></td>
                                            <td class="py-4 px-6 font-semibold text-gray-800"><?= htmlspecialchars($row['nama']); ?></td>
                                            <td class="py-4 px-6 text-gray-600 font-medium">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                                            <td class="py-4 px-6 text-center space-x-1">
                                                <button onclick="bukaModalEdit(<?= $row['id']; ?>, '<?= htmlspecialchars($row['nama'], ENT_QUOTES); ?>', '<?= $row['harga']; ?>')" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold shadow transition">
                                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                                </button>
                                                <a href="dashboard.php?page=daftar-barang&hapus=<?= $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus barang ini?')" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs font-semibold shadow transition inline-block">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($page == 'list-barang-beli'): ?>
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 no-print">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">List Barang Beli</h1>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Kelola daftar rencana pembelian barang, tambah, edit, hapus, dan cetak PDF</p>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button onclick="window.print()" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>Export PDF</span>
                            </button>
                            <button onclick="bukaModalBeliTambah()" class="px-5 py-2.5 bg-[#7E22CE] hover:bg-purple-800 text-white font-semibold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                                <i class="fa-solid fa-plus"></i>
                                <span>Tambah Barang</span>
                            </button>
                        </div>
                    </div>

                    <!-- Area yang akan dicetak/export PDF -->
                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden print-area p-6">
                        <!-- Header Khusus Print -->
                        <div class="hidden print:block mb-6">
                            <div class="text-center font-bold text-xl uppercase tracking-wider mb-6 pb-2">
                                WARUNG ELSA
                            </div>
                            <div class="flex flex-col space-y-1 text-sm font-semibold text-black mb-4">
                                <div>Jam: <span id="print-jam"></span></div>
                                <div>Waktu: Hari/tanggal: <span id="print-tanggal"></span></div>
                            </div>
                        </div>

                        <!-- Header Normal di Web -->
                        <div class="p-5 border-b border-gray-100 flex items-center justify-between no-print">
                            <div>
                                <h2 class="font-bold text-gray-800 text-base">Daftar List Belanja Barang</h2>
                                <p class="text-xs text-gray-400 mt-0.5">Warung Elsa - Control Panel</p>
                            </div>
                            <span class="text-xs bg-purple-100 text-[#7E22CE] px-3 py-1 rounded-full font-semibold">Total: <?= count($list_barang_beli); ?> Item</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse print:border print:border-black">
                                <thead>
                                    <tr class="bg-gray-50 print:bg-white text-gray-600 print:text-black uppercase text-xs tracking-wider border-b border-gray-200 print:border-black">
                                        <th class="py-3 px-6 text-center w-16 print:border print:border-black">NO</th>
                                        <th class="py-3 px-6 print:border print:border-black">NAMA BARANG</th>
                                        <th class="py-3 px-6 text-center print:border print:border-black">JUMLAH BARANG</th>
                                        <th class="py-3 px-6 text-center w-40 no-print">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 print:divide-black text-sm text-gray-700 print:text-black">
                                    <?php if ($koneksi_error): ?>
                                        <tr><td colspan="4" class="py-10 text-center text-red-500 font-medium">Koneksi database gagal.</td></tr>
                                    <?php elseif (empty($list_barang_beli)): ?>
                                        <tr><td colspan="4" class="py-10 text-center text-gray-400 italic">Belum ada daftar barang beli.</td></tr>
                                    <?php else: ?>
                                        <?php $no = 1; foreach ($list_barang_beli as $row): ?>
                                        <tr class="hover:bg-gray-50/80 transition">
                                            <td class="py-4 px-6 text-center font-medium text-gray-500 print:text-black print:border print:border-black"><?= $no++; ?></td>
                                            <td class="py-4 px-6 font-semibold text-gray-800 print:text-black print:border print:border-black"><?= htmlspecialchars($row['nama_barang']); ?></td>
                                            <td class="py-4 px-6 text-center font-bold text-[#7E22CE] print:text-black print:border print:border-black"><?= htmlspecialchars($row['jumlah_barang']); ?></td>
                                            <td class="py-4 px-6 text-center space-x-1 no-print">
                                                <button onclick="bukaModalBeliEdit(<?= $row['id']; ?>, '<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES); ?>', '<?= htmlspecialchars($row['jumlah_barang'], ENT_QUOTES); ?>')" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold shadow transition">
                                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                                </button>
                                                <a href="dashboard.php?page=list-barang-beli&hapus_beli=<?= $row['id']; ?>" onclick="return confirm('Yakin ingin menghapus list ini?')" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs font-semibold shadow transition inline-block">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($page == 'kasir'): ?>
                    <!-- MENU KASIR -->
                    <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Menu Kasir</h1>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Input transaksi pembelian barang dengan harga otomatis dari database</p>
                        </div>
                    </div>

                    <!-- Form Input Kasir -->
                    <div class="bg-white rounded-2xl p-6 shadow-xl">
                        <h2 class="font-bold text-gray-800 text-base mb-4"><i class="fa-solid fa-cash-register text-[#7E22CE] mr-2"></i> Form Transaksi Baru</h2>
                        <form action="dashboard.php?page=kasir" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <input type="hidden" name="aksi" value="tambah_kasir">
                            
                            <div class="flex flex-col space-y-1">
                                <label class="text-xs font-semibold text-gray-600">Pilih Barang</label>
                                <select name="barang_id" required class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm text-gray-800">
                                    <option value="">-- Pilih Barang --</option>
                                    <?php foreach ($semua_barang_dropdown as $b): ?>
                                        <option value="<?= $b['id']; ?>"><?= htmlspecialchars($b['nama']); ?> (Rp <?= number_format($b['harga'], 0, ',', '.'); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="flex flex-col space-y-1">
                                <label class="text-xs font-semibold text-gray-600">Jumlah Barang</label>
                                <input type="number" name="jumlah_barang" min="1" placeholder="Contoh: 2" required class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm text-gray-800">
                            </div>

                            <div class="flex flex-col space-y-1">
                                <label class="text-xs font-semibold text-gray-600">Uang Tunai (Rp)</label>
                                <input type="text" name="uang" placeholder="Contoh: 50000" required class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm text-gray-800">
                            </div>

                            <div class="flex items-end">
                                <button type="submit" class="w-full py-2.5 bg-[#7E22CE] hover:bg-purple-800 text-white font-semibold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                                    <i class="fa-solid fa-cart-plus"></i>
                                    <span>Proses & Simpan</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tabel Riwayat Kasir -->
                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                            <h2 class="font-bold text-gray-800 text-base">Tabel Riwayat Transaksi Kasir</h2>
                            <span class="text-xs bg-purple-100 text-[#7E22CE] px-3 py-1 rounded-full font-semibold">Total Transaksi: <?= count($list_kasir); ?></span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wider border-b border-gray-200">
                                        <th class="py-3 px-6 text-center w-16">NO</th>
                                        <th class="py-3 px-6">NAMA BARANG</th>
                                        <th class="py-3 px-6 text-center">JUMLAH BARANG</th>
                                        <th class="py-3 px-6">HARGA BARANG</th>
                                        <th class="py-3 px-6">TOTAL</th>
                                        <th class="py-3 px-6">UANG</th>
                                        <th class="py-3 px-6">KEMBALIAN</th>
                                        <th class="py-3 px-6 text-center w-24">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                                    <?php if (empty($list_kasir)): ?>
                                        <tr><td colspan="8" class="py-10 text-center text-gray-400 italic">Belum ada transaksi kasir.</td></tr>
                                    <?php else: ?>
                                        <?php $no = 1; foreach ($list_kasir as $k): ?>
                                        <tr class="hover:bg-gray-50/80 transition">
                                            <td class="py-4 px-6 text-center font-medium text-gray-500"><?= $no++; ?></td>
                                            <td class="py-4 px-6 font-semibold text-gray-800"><?= htmlspecialchars($k['nama_barang']); ?></td>
                                            <td class="py-4 px-6 text-center font-medium text-gray-700"><?= $k['jumlah_barang']; ?></td>
                                            <td class="py-4 px-6 text-gray-600">Rp <?= number_format($k['harga_barang'], 0, ',', '.'); ?></td>
                                            <td class="py-4 px-6 font-bold text-[#7E22CE]">Rp <?= number_format($k['total'], 0, ',', '.'); ?></td>
                                            <td class="py-4 px-6 text-gray-600">Rp <?= number_format($k['uang'], 0, ',', '.'); ?></td>
                                            <td class="py-4 px-6 font-semibold text-green-600">Rp <?= number_format($k['kembalian'], 0, ',', '.'); ?></td>
                                            <td class="py-4 px-6 text-center">
                                                <a href="dashboard.php?page=kasir&hapus_kasir=<?= $k['id']; ?>" onclick="return confirm('Yakin ingin menghapus riwayat transaksi ini?')" class="px-3 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs font-semibold shadow transition inline-block">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- MODAL TAMBAH BARANG (Daftar Barang) -->
    <div id="modalTambah" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl relative">
            <h3 class="font-bold text-lg text-gray-800 mb-4">Tambah Data Barang Baru</h3>
            <form action="dashboard.php?page=daftar-barang" method="POST" class="space-y-4">
                <input type="hidden" name="aksi" value="tambah">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Barang</label>
                    <input type="text" name="nama" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Harga Barang (Rp)</label>
                    <input type="text" name="harga" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" onclick="tutupModalTambah()" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-[#7E22CE] text-white font-semibold rounded-xl text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT BARANG (Daftar Barang) -->
    <div id="modalEdit" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl relative">
            <h3 class="font-bold text-lg text-gray-800 mb-4">Edit Data Barang</h3>
            <form action="dashboard.php?page=daftar-barang" method="POST" class="space-y-4">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id" id="edit-id">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Barang</label>
                    <input type="text" name="nama" id="edit-nama" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Harga Barang (Rp)</label>
                    <input type="text" name="harga" id="edit-harga" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" onclick="tutupModalEdit()" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-amber-500 text-white font-semibold rounded-xl text-sm">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL TAMBAH LIST BELI -->
    <div id="modalBeliTambah" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl relative">
            <h3 class="font-bold text-lg text-gray-800 mb-4">Tambah List Barang Beli</h3>
            <form action="dashboard.php?page=list-barang-beli" method="POST" class="space-y-4">
                <input type="hidden" name="aksi" value="tambah_beli">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Barang</label>
                    <input type="text" name="nama_barang" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jumlah Barang</label>
                    <input type="text" name="jumlah_barang" placeholder="Contoh: 3 ikat / 2 dus" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" onclick="tutupModalBeliTambah()" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-[#7E22CE] text-white font-semibold rounded-xl text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT LIST BELI -->
    <div id="modalBeliEdit" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl relative">
            <h3 class="font-bold text-lg text-gray-800 mb-4">Edit List Barang Beli</h3>
            <form action="dashboard.php?page=list-barang-beli" method="POST" class="space-y-4">
                <input type="hidden" name="aksi" value="edit_beli">
                <input type="hidden" name="id" id="edit-beli-id">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Barang</label>
                    <input type="text" name="nama_barang" id="edit-beli-nama" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jumlah Barang</label>
                    <input type="text" name="jumlah_barang" id="edit-beli-jumlah" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm">
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" onclick="tutupModalBeliEdit()" class="px-4 py-2 bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-amber-500 text-white font-semibold rounded-xl text-sm">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript Pendukung Sidebar, Modal & Tanggal Cetak -->
    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        const menuBtn = document.getElementById('menu-btn');
        const closeBtn = document.getElementById('close-btn');

        function toggleSidebar() {
            sidebar.classList.toggle('-translate-x-full');
            sidebarOverlay.classList.toggle('hidden');
        }

        if(menuBtn) menuBtn.addEventListener('click', toggleSidebar);
        if(closeBtn) closeBtn.addEventListener('click', toggleSidebar);
        if(sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);

        // Modal Daftar Barang
        function bukaModalTambah() { document.getElementById('modalTambah').classList.remove('hidden'); }
        function tutupModalTambah() { document.getElementById('modalTambah').classList.add('hidden'); }
        function bukaModalEdit(id, nama, harga) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-nama').value = nama;
            document.getElementById('edit-harga').value = harga;
            document.getElementById('modalEdit').classList.remove('hidden');
        }
        function tutupModalEdit() { document.getElementById('modalEdit').classList.add('hidden'); }

        // Modal List Barang Beli
        function bukaModalBeliTambah() { document.getElementById('modalBeliTambah').classList.remove('hidden'); }
        function tutupModalBeliTambah() { document.getElementById('modalBeliTambah').classList.add('hidden'); }
        function bukaModalBeliEdit(id, nama, jumlah) {
            document.getElementById('edit-beli-id').value = id;
            document.getElementById('edit-beli-nama').value = nama;
            document.getElementById('edit-beli-jumlah').value = jumlah;
            document.getElementById('modalBeliEdit').classList.remove('hidden');
        }
        function tutupModalBeliEdit() { document.getElementById('modalBeliEdit').classList.add('hidden'); }

        // Toggle Cek Harga
        function toggleHarga(id) {
            const row = document.getElementById(`row-harga-${id}`);
            if (row.classList.contains('hidden')) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        }

        // Set Tanggal & Jam untuk Print PDF List Barang Beli
        window.addEventListener('beforeprint', () => {
            const now = new Date();
            const jam = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const tanggal = now.toLocaleDateString('id-ID', options);
            
            const elJam = document.getElementById('print-jam');
            const elTgl = document.getElementById('print-tanggal');
            if(elJam) elJam.innerText = jam;
            if(elTgl) elTgl.innerText = tanggal;
        });
    </script>
</body>
</html>