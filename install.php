<?php
// Installer satu kali untuk XAMPP. Jalankan melalui browser, bukan klik dua kali.
$host = 'localhost';
$dbName = 'kedai_kopi_senja';
$dbUser = 'root';
$dbPass = '';
try {
    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");

    $ddl = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('Owner','Admin','Kasir') NOT NULL DEFAULT 'Kasir',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS menus (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_menu VARCHAR(100) NOT NULL,
            kategori ENUM('Kopi','Non-Kopi','Makanan') NOT NULL,
            harga INT NOT NULL,
            stok INT NOT NULL DEFAULT 0,
            gambar VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS transaksis (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kode_transaksi VARCHAR(20) NOT NULL UNIQUE,
            nama_pelanggan VARCHAR(100) NOT NULL,
            user_id INT NOT NULL,
            total_bayar INT NOT NULL,
            tanggal_transaksi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_transaksi_user FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS detail_transaksis (
            id INT AUTO_INCREMENT PRIMARY KEY,
            transaksi_id INT NOT NULL,
            menu_id INT NOT NULL,
            harga_satuan INT NOT NULL,
            jumlah INT NOT NULL,
            subtotal INT NOT NULL,
            CONSTRAINT fk_detail_transaksi FOREIGN KEY (transaksi_id) REFERENCES transaksis(id) ON DELETE CASCADE,
            CONSTRAINT fk_detail_menu FOREIGN KEY (menu_id) REFERENCES menus(id)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS stock_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            menu_id INT NOT NULL,
            user_id INT NOT NULL,
            perubahan INT NOT NULL,
            stok_sebelum INT NOT NULL,
            stok_sesudah INT NOT NULL,
            keterangan VARCHAR(150) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_stock_menu FOREIGN KEY (menu_id) REFERENCES menus(id),
            CONSTRAINT fk_stock_user FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB"
    ];
    foreach ($ddl as $sql) $pdo->exec($sql);

    // Buat hash password menggunakan PHP di komputer pengguna.
    $demoPassword = password_hash('password', PASSWORD_DEFAULT);
    $saveUser = $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE nama=VALUES(nama), password=VALUES(password), role=VALUES(role)");
    foreach ([
        ['Pemilik Kedai', 'owner', 'Owner'],
        ['Administrator', 'admin', 'Admin'],
        ['Kasir Utama', 'kasir', 'Kasir'],
    ] as $account) {
        $saveUser->execute([$account[0], $account[1], $demoPassword, $account[2]]);
    }

    $menuCount = (int)$pdo->query("SELECT COUNT(*) FROM menus")->fetchColumn();
    if ($menuCount === 0) {
        $insertMenu = $pdo->prepare("INSERT INTO menus (nama_menu, kategori, harga, stok) VALUES (?, ?, ?, ?)");
        foreach ([
            ['Kopi Senja', 'Kopi', 18000, 30],
            ['Americano', 'Kopi', 15000, 25],
            ['Matcha Latte', 'Non-Kopi', 22000, 20],
            ['Cokelat Hangat', 'Non-Kopi', 20000, 18],
            ['Roti Bakar', 'Makanan', 16000, 15],
        ] as $menu) $insertMenu->execute($menu);
    }
    $success = true;
} catch (Throwable $e) {
    $success = false;
    $error = $e->getMessage();
}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalasi Kedai Kopi Senja</title>
<style>body{font:14px Arial,Helvetica,sans-serif;background:#eef2f6;color:#222;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px}.card{background:#fff;padding:28px;border:1px solid #cbd3dc;border-top:4px solid #245a9b;max-width:560px;width:100%}h1{font-size:23px}.ok{background:#eef8f0;padding:12px;border:1px solid #b9dfc2;color:#18743a}.err{background:#fff1f0;padding:12px;border:1px solid #f0c3bf;color:#b42318}code{background:#edf1f5;padding:3px 6px}a{display:inline-block;margin-top:18px;background:#245a9b;color:white;text-decoration:none;padding:10px 15px;border-radius:3px}.hint{color:#666;line-height:1.6}</style></head><body><main class="card">
<h1>☕ Instalasi Kedai Kopi Senja</h1>
<?php if ($success): ?>
<div class="ok"><b>Instalasi berhasil!</b><br>Database, tabel, akun demo, dan menu awal sudah siap.</div>
<h3>Akun untuk masuk</h3><p>Owner: <code>owner</code></p><p>Admin: <code>admin</code></p><p>Kasir: <code>kasir</code></p><p>Password ketiganya: <code>password</code></p>
<p class="hint">Demi keamanan, setelah berhasil masuk, hapus file <code>install.php</code> dari folder project.</p>
<a href="index.php?page=login">Buka halaman login →</a>
<?php else: ?>
<div class="err"><b>Instalasi gagal.</b><br><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></div>
<p class="hint">Pastikan MySQL aktif di XAMPP dan username/password MySQL pada bagian atas file install.php sesuai konfigurasi XAMPP kamu.</p>
<?php endif; ?>
</main></body></html>
