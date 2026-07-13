<?php
session_start();
require_once '../config/database.php';
requireRole('admin');

$format = $_GET['format'] ?? 'csv';
$status = $_GET['status'] ?? '';
$where  = $status
    ? "WHERE l.status='" . mysqli_real_escape_string($conn, $status) . "'"
    : '';

$data = $conn->query("
    SELECT l.id, l.judul, p.nama AS pelapor, k.nama_kategori AS kategori,
           l.alamat, l.status, l.created_at
    FROM tb_laporan l
    LEFT JOIN tb_pengguna p ON l.id_pengguna = p.id
    LEFT JOIN tb_kategori k ON l.id_kategori = k.id
    $where
    ORDER BY l.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="JalanAnku_Laporan_'.date('Ymd').'.csv"');
$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
fwrite($out, "sep=,\n"); // Force comma separator in Excel
fputcsv($out, ['ID','Judul','Pelapor','Kategori','Alamat','Status','Tanggal']);
foreach ($data as $r) {
    fputcsv($out, [
        '#L' . str_pad($r['id'], 3, '0', STR_PAD_LEFT),
        $r['judul'],
        $r['pelapor'],
        $r['kategori'],
        $r['alamat'],
        $r['status'],
        $r['created_at']
    ]);
}
fclose($out);
exit;
