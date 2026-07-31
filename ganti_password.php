<?php
session_start();

// Konfigurasi Database (Sesuaikan dengan setting lokal Anda)
$host = 'localhost';
$dbname = 'WARUNGGCS';
$username_db = 'root';
$password_db = '';

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (!empty($username) && !empty($password)) {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username_db, $password_db);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Ambil data user dari tabel users
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // Cek apakah user ditemukan dan verivikasi password-nya
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user'] = $user['username'];
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Username atau Password salah!";
            }
        } catch (PDOException $e) {
            $error = "Koneksi database gagal: " . $e->getMessage();
        }
    } else {
        $error = "Username dan Password harus diisi!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WARUNG ELSA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="flex items-center justify-center min-h-screen px-4 py-6 bg-cover bg-center relative" style="background-image: url('https://images.unsplash.com/photo-1578916171728-46686eac8d58?q=80&w=1920&auto=format&fit=crop');">

    <!-- Overlay gelap agar form login tetap terbaca jelas -->
    <div class="absolute inset-0 bg-black/60 backdrop-blur-[2px] z-0"></div>

    <!-- Konten Form Login -->
    <div class="relative z-10 bg-white w-full max-w-md rounded-2xl shadow-2xl p-6 sm:p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">WARUNG ELSA</h1>
            <p class="text-sm text-gray-500 mt-1">Silakan melakukan login</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="mb-4 p-3 text-sm text-red-700 bg-red-100 rounded-xl text-center">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Username</label>
                <input type="text" name="username" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm bg-blue-50/30">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Password</label>
                <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7E22CE] text-sm bg-blue-50/30">
            </div>
            <button type="submit" name="login" class="w-full py-3 bg-[#7E22CE] text-white font-semibold rounded-xl hover:bg-purple-700 transition shadow-lg text-sm mt-2">
                Masuk
            </button>
        </form>

        <!-- Tambahan Link ke Ganti Password -->
        <div class="mt-4 text-center">
            <a href="ganti_password.php" class="text-xs text-[#7E22CE] hover:underline font-medium">Ganti Password?</a>
        </div>
    </div>

</body>
</html>