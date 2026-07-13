<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') { echo json_encode(['ok'=>false]); exit; }
$lid    = intval($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
if ($lid && $status) {
    $conn->query("UPDATE tb_laporan SET status='".mysqli_real_escape_string($conn,$status)."' WHERE id=$lid");
    echo json_encode(['ok'=>true]);
} else {
    echo json_encode(['ok'=>false,'msg'=>'Parameter tidak lengkap']);
}
