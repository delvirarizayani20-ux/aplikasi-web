<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if (!me()) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Masuk dulu.']); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); echo json_encode(['ok'=>false,'error'=>'Metode tidak valid.']); exit; }
$lat=$_POST['lat']??null; $lon=$_POST['lon']??null;
if (!is_numeric($lat)||!is_numeric($lon)||(float)$lat<-90||(float)$lat>90||(float)$lon<-180||(float)$lon>180) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Koordinat lokasi tidak valid.']); exit; }
$url='https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='.rawurlencode((string)$lat).'&lon='.rawurlencode((string)$lon).'&zoom=18&addressdetails=1&accept-language=id';
$ctx=stream_context_create(['http'=>['method'=>'GET','timeout'=>8,'header'=>"User-Agent: AromaNusaKopi/1.0 (localhost checkout)\r\nAccept: application/json\r\n"]]);
$raw=@file_get_contents($url,false,$ctx);
if ($raw===false) { http_response_code(502); echo json_encode(['ok'=>false,'error'=>'Layanan alamat sementara tidak dapat dihubungi. Anda tetap dapat mengisi alamat secara manual.']); exit; }
$data=json_decode($raw,true); if (!is_array($data)) { http_response_code(502); echo json_encode(['ok'=>false,'error'=>'Respons alamat tidak valid.']); exit; }
$a=$data['address']??[];
$province=trim((string)($a['state']??$a['province']??'')); $city=trim((string)($a['city']??$a['town']??$a['municipality']??$a['county']??''));
$district=trim((string)($a['city_district']??$a['district']??$a['suburb']??'')); $village=trim((string)($a['village']??$a['hamlet']??$a['neighbourhood']??''));
$postal=trim((string)($a['postcode']??'')); $display=trim((string)($data['display_name']??''));
echo json_encode(['ok'=>true,'address'=>['province'=>$province,'city'=>$city,'district'=>$district,'village'=>$village,'postal_code'=>$postal,'display'=>$display]],JSON_UNESCAPED_UNICODE);
