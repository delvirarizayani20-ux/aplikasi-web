<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=30');
$r = $conn->query('SELECT id, nama, asal, kategori, harga, stok FROM produk ORDER BY nama'); $o = [];
while ($r && ($x = $r->fetch_assoc())) { $x['id'] = (int)$x['id']; $x['harga'] = (int)$x['harga']; $x['stok'] = (int)$x['stok']; $x['img'] = gambar_produk($x['nama']); $o[] = $x; }
echo json_encode($o, JSON_UNESCAPED_UNICODE);
