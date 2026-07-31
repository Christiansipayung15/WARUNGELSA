<?php
$host     = 'localhost';
$username = 'root';
$password = '';
$database = 'warungcs'; // Disesuaikan dari phpMyAdmin Anda

try {
    // Membuat koneksi menggunakan PDO
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    
    // Mengatur mode error PDO menjadi Exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // echo "Koneksi ke database warungcs berhasil!";

} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>