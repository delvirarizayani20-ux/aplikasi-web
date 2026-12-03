<?php
require 'config.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$r = $conn->query('SELECT id, stok FROM produk'); $o = [];
while ($r && ($x = $r->fetch_assoc())) $o[$x['id']] = (int)$x['stok'];
echo json_encode($o);
