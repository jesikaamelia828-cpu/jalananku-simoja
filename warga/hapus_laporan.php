<?php
session_start();
require_once '../config/database.php';
requireLogin();

$id  = intval($_GET['id'] ?? 0);
$uid = $_SESSION['user_id'];

// Hanya bisa hapus laporan sendiri yang masih 'baru'
$lap = $conn->query("SELECT * FROM tb_laporan WHERE id=$id AND id_pengguna=$uid AND status='baru'")->fetch_assoc();

if ($lap) {
    // Hapus notifikasi terkait
    $conn->query("DELETE FROM tb_notifikasi WHERE id_laporan=$id");
    // Hapus laporan
    $conn->query("DELETE FROM tb_laporan WHERE id=$id AND id_pengguna=$uid");
    $_SESSION['flash'][] = ['type'=>'success','msg'=>'Laporan berhasil dihapus.'];
} else {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Laporan tidak dapat dihapus (sudah diproses atau bukan milik Anda).'];
}
header('Location: riwayat.php'); exit;
