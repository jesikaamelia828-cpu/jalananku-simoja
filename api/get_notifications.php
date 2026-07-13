<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['count'=>0]); exit; }
$uid   = $_SESSION['user_id'];
$count = $conn->query("SELECT COUNT(*) c FROM tb_notifikasi WHERE id_pengguna=$uid AND is_read=0")->fetch_assoc()['c'];
echo json_encode(['count'=>(int)$count]);
