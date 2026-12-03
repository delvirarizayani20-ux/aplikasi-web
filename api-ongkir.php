<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if (!me()) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Masuk dulu.']); exit; }
$items=json_decode($_GET['items']??'[]',true); $lat=$_GET['lat']??null; $lon=$_GET['lon']??null;
$wil=['provinsi'=>$_GET['provinsi']??'','kabupaten'=>$_GET['kabupaten']??'','kecamatan'=>$_GET['kecamatan']??'','desa'=>$_GET['desa']??''];
$h=hitung_pengiriman($conn,is_array($items)?$items:[],(int)($_GET['tujuan']??0),false,$lat,$lon,$wil);
if ($h['ok']) { unset($h['parts']); $h['tujuan']=['id'=>(int)$h['tujuan']['id'],'kota'=>$h['tujuan']['kota'],'provinsi'=>$h['tujuan']['provinsi']]; }
echo json_encode($h,JSON_UNESCAPED_UNICODE);
