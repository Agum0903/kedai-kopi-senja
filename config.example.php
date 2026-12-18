<?php
// Salin file ini menjadi config.php, lalu isi sesuai database masing-masing.
$host = 'HOST_DATABASE';
$db   = 'NAMA_DATABASE';
$user = 'USERNAME_DATABASE';
$pass = 'PASSWORD_DATABASE';
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit('Koneksi database gagal. Periksa konfigurasi database.');
}
