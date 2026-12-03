<?php
require 'config.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$me = me();
if (!$me) { http_response_code(401); echo json_encode(['login' => false]); exit; }
$conn->query("CREATE TABLE IF NOT EXISTS favorit (user_id INT NOT NULL, produk_id INT NOT NULL, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (user_id, produk_id))");
$uid = (int)$me['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $tambah = $conn->prepare('INSERT IGNORE INTO favorit (user_id, produk_id) SELECT ?, id FROM produk WHERE id=?');
    if ($aksi === 'toggle') {
        $pid = (int)($_POST['id'] ?? 0);
        if (($_POST['on'] ?? '1') === '1') { $tambah->bind_param('ii', $uid, $pid); $tambah->execute(); }
        else { $d = $conn->prepare('DELETE FROM favorit WHERE user_id=? AND produk_id=?'); $d->bind_param('ii', $uid, $pid); $d->execute(); }
    } elseif ($aksi === 'gabung') {
        foreach (array_slice(array_filter(array_map('intval', explode(',', $_POST['ids'] ?? ''))), 0, 200) as $pid) { $tambah->bind_param('ii', $uid, $pid); $tambah->execute(); }
    }
}
$r = $conn->query("SELECT produk_id FROM favorit WHERE user_id=$uid ORDER BY dibuat DESC"); $ids = [];
while ($r && ($x = $r->fetch_assoc())) $ids[] = (string)$x['produk_id'];
echo json_encode(['login' => true, 'ids' => $ids]);
