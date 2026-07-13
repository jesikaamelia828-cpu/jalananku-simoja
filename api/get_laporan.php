<?php
// api/get_laporan.php – REST API JSON
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode([]); exit; }

$chart = $_GET['chart'] ?? '';

if ($chart === 'bulan') {
    $rows = $conn->query(
        "SELECT DATE_FORMAT(created_at,'%m') mn FROM tb_laporan"
    )->fetch_all(MYSQLI_ASSOC);
    $map = array_fill_keys(['01','02','03','04','05','06','07','08','09','10','11','12'], 0);
    foreach ($rows as $r) $map[$r['mn']] = ($map[$r['mn']] ?? 0) + 1;
    $labels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
    echo json_encode(['labels'=>$labels,'values'=>array_values($map)]);
    exit;
}

// Default: semua laporan untuk marker peta
$laporan = $conn->query("
    SELECT l.id, l.judul, l.alamat, l.status,
           l.latitude  AS lat,
           l.longitude AS lng,
           DATE_FORMAT(l.created_at,'%d %b %Y') AS tanggal,
           k.nama_kategori AS kategori
    FROM tb_laporan l
    LEFT JOIN tb_kategori k ON l.id_kategori = k.id
    ORDER BY l.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

echo json_encode($laporan);
