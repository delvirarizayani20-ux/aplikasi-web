<?php
// Proxy + cache data wilayah Indonesia (Kepmendagri 2025).
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$allowed = ['provinces' => 'provinces', 'regencies' => 'regencies', 'districts' => 'districts', 'villages' => 'villages'];
$level = $_GET['level'] ?? '';
if (!isset($allowed[$level])) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Level wilayah tidak valid.']); exit; }
$parent = preg_replace('/[^0-9]/', '', (string)($_GET['parent'] ?? ''));
if ($level !== 'provinces' && $parent === '') { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Kode wilayah induk wajib diisi.']); exit; }
$path = $level === 'provinces' ? '/provinces' : '/'. $level;
$params = $level === 'regencies' ? ['province_id'=>$parent] : ($level === 'districts' ? ['regency_id'=>$parent] : ($level === 'villages' ? ['district_id'=>$parent] : []));
$cacheDir = __DIR__ . '/storage/wilayah';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$cacheKey = $level . '_' . ($parent ?: 'all') . '.json';
$cacheFile = $cacheDir . '/' . $cacheKey;
$cached = is_file($cacheFile) && (time() - filemtime($cacheFile) < 2592000);
if ($cached) { readfile($cacheFile); exit; }
$url = 'https://api.ibnuhabib.web.id/api/v1/wilayah' . $path;
if ($params) $url .= '?' . http_build_query($params);
$ctx = stream_context_create(['http'=>['timeout'=>12,'header'=>"User-Agent: AromaNusaKopi/1.0\r\nAccept: application/json\r\n"]]);
$raw = @file_get_contents($url, false, $ctx);
if ($raw !== false) {
    $decoded = json_decode($raw, true);
    $items = $decoded['items'] ?? (is_array($decoded) ? $decoded : null);
    if (is_array($items)) {
        $out = json_encode(['ok'=>true,'items'=>$items], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        @file_put_contents($cacheFile, $out, LOCK_EX);
        echo $out; exit;
    }
}
if (is_file($cacheFile)) { readfile($cacheFile); exit; }
http_response_code(502);
echo json_encode(['ok'=>false,'error'=>'Data wilayah belum dapat diakses. Periksa koneksi server lalu coba lagi.']);
