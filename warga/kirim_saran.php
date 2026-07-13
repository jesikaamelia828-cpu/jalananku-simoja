<?php
session_start();
require_once '../config/database.php';
requireRole('warga');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: riwayat.php');
    exit;
}

$lid    = intval($_POST['id_laporan'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$saran  = trim($_POST['saran'] ?? '');
$uid    = intval($_SESSION['user_id']);

if (!$lid || $rating < 1 || $rating > 5 || $saran === '') {
    $_SESSION['flash'][] = ['type' => 'danger', 'msg' => 'Data ulasan tidak valid. Ulasan dan rating wajib diisi!'];
    header("Location: detail_laporan.php?id=$lid");
    exit;
}

// Cek kepemilikan laporan
$lap = $conn->query("SELECT id, status FROM tb_laporan WHERE id=$lid AND id_pengguna=$uid")->fetch_assoc();
if (!$lap) {
    $_SESSION['flash'][] = ['type' => 'danger', 'msg' => 'Akses ditolak atau laporan tidak ditemukan.'];
    header('Location: riwayat.php');
    exit;
}

if ($lap['status'] !== 'selesai') {
    $_SESSION['flash'][] = ['type' => 'danger', 'msg' => 'Anda hanya bisa memberikan saran jika laporan telah berstatus selesai.'];
    header("Location: detail_laporan.php?id=$lid");
    exit;
}

$saran_esc = mysqli_real_escape_string($conn, $saran);

$q = $conn->query("UPDATE tb_laporan SET rating_warga = $rating, saran_warga = '$saran_esc' WHERE id = $lid");

if ($q) {
    $_SESSION['flash'][] = ['type' => 'success', 'msg' => '🎉 Terima kasih! Ulasan dan saran perbaikan Anda berhasil disimpan.'];
    
    // Kirim notifikasi ke Admin bahwa warga telah memberi saran
    notifAdmin($conn, $lid, "💬 Warga " . $_SESSION['nama'] . " memberikan ulasan & saran perbaikan untuk laporan #L" . str_pad($lid, 3, '0', STR_PAD_LEFT));
} else {
    $_SESSION['flash'][] = ['type' => 'danger', 'msg' => 'Gagal menyimpan ulasan: ' . $conn->error];
}

header("Location: detail_laporan.php?id=$lid");
exit;
