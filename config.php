<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli('localhost', 'root', '', 'aroma_nusa_kopi');
if ($conn->connect_error) {
    die('Koneksi database gagal. Pastikan MySQL di XAMPP aktif dan database sudah di-import.');
}
$conn->set_charset('utf8mb4');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((int)$n, 0, ',', '.'); }
function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
define('WA_NUMBER', '6282241123966'); // ganti dengan nomor WhatsApp toko (format 62...)
function me() { return $_SESSION['user'] ?? null; }

require_once __DIR__ . '/partials/kartu.php';

function gambar_produk($nama) {
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($nama)), '-');
    foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $x) { $f = 'assets/produk/' . $s . '.' . $x; if (is_file(__DIR__ . '/' . $f)) return $f; }
    return null;
}

// Perbarui struktur database otomatis bila masih versi lama (tambah tabel pengguna dan kolom user_id)
if (empty($_SESSION['skema_ok'])) {
    $r = $conn->query("SHOW COLUMNS FROM pesanan LIKE 'user_id'");
    if ($r && $r->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS pengguna (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL UNIQUE, telepon VARCHAR(20) NOT NULL, password VARCHAR(255) NOT NULL, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $conn->query("ALTER TABLE pesanan ADD COLUMN user_id INT NULL AFTER id");
        $conn->query("ALTER TABLE pesanan ADD FOREIGN KEY (user_id) REFERENCES pengguna(id) ON DELETE SET NULL");
    }
    $_SESSION['skema_ok'] = 1;
}
