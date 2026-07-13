<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'petugas'])) {
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

$lid    = intval($_POST['id_laporan']   ?? 0);
$detail = trim($_POST['status_detail'] ?? '');
$cat    = trim($_POST['catatan'] ?? '');
$allowed = ['terverifikasi', 'menuju_lokasi', 'tiba_dilokasi', 'proses_perbaikan', 'selesai', 'ditolak'];

if (!$lid || !in_array($detail, $allowed)) {
    echo json_encode(['ok' => false, 'msg' => 'Parameter tidak valid']);
    exit;
}

// Proses upload foto jika ada
$foto = '';
if (isset($_FILES['foto'])) {
    $foto = uploadFile($_FILES['foto'], 'penanganan');
}

$status_map = [
    'terverifikasi'    => 'diproses',
    'menuju_lokasi'    => 'diproses',
    'tiba_dilokasi'    => 'diproses',
    'proses_perbaikan' => 'diproses',
    'selesai'          => 'selesai',
    'ditolak'          => 'ditolak',
];
$status = $status_map[$detail];
$d_esc  = mysqli_real_escape_string($conn, $detail);
$s_esc  = mysqli_real_escape_string($conn, $status);

// Update status laporan utama
$conn->query("UPDATE tb_laporan SET status='$s_esc', status_detail='$d_esc' WHERE id=$lid");

$lap = $conn->query("SELECT * FROM tb_laporan WHERE id=$lid")->fetch_assoc();
if (!$lap) {
    echo json_encode(['ok' => false, 'msg' => 'Laporan tidak ditemukan']);
    exit;
}

$judul    = $lap['judul'];
$puid     = intval($lap['id_pengguna']);
$nama     = $_SESSION['nama'];

// Pesan default per step jika petugas tidak mengisi catatan
$pesan_map = [
    'terverifikasi'    => "✅ Laporan Anda \"$judul\" telah DIVERIFIKASI. Petugas akan segera ditugaskan.",
    'menuju_lokasi'    => "🚗 Update! Petugas $nama sedang MENUJU LOKASI kerusakan \"$judul\".",
    'tiba_dilokasi'    => "📍 Petugas $nama telah TIBA DI LOKASI dan melakukan pengecekan \"$judul\".",
    'proses_perbaikan' => "🔧 Perbaikan SEDANG BERLANGSUNG untuk laporan \"$judul\" oleh petugas $nama.",
    'selesai'          => "🎉 Laporan \"$judul\" telah SELESAI DIPERBAIKI! Terima kasih atas laporannya.",
    'ditolak'          => "❌ Laporan \"$judul\" tidak dapat diproses. Hubungi Dinas PU untuk info lebih lanjut.",
];
$default_pesan = $pesan_map[$detail];

// Gabungkan catatan kustom petugas ke pesan notifikasi
$pesan_notif = $cat ? "[$detail_label] $cat (Oleh petugas $nama)" : $default_pesan;
$detail_label = str_replace('_', ' ', ucwords($detail, '_'));
if ($cat) {
    $pesan_notif = "📣 Update \"$judul\" oleh petugas $nama: $detail_label. Catatan: \"$cat\"";
} else {
    $pesan_notif = $default_pesan;
}

// Notif ke warga
notifWarga($conn, $puid, $lid, $pesan_notif);

// Notif ke admin jika yang update adalah petugas
if ($_SESSION['role'] === 'petugas') {
    notifAdmin($conn, $lid,
        "📣 Update laporan #L" . str_pad($lid, 3, '0', STR_PAD_LEFT) . " \"$judul\" oleh $nama: $detail_label" . ($cat ? " (Catatan: $cat)" : "")
    );
}

// Catat di tb_penanganan jika yang mengupdate memiliki profil petugas lapangan
$pet_row = $conn->query(
    "SELECT id FROM tb_petugas WHERE id_pengguna=" . intval($_SESSION['user_id'])
)->fetch_assoc();

if ($pet_row) {
    $pet_id  = intval($pet_row['id']);
    // Catatan penanganan diisi dengan input catatan petugas, atau pesan default jika kosong
    $final_cat = $cat ? $cat : $detail_label;
    $c_esc = mysqli_real_escape_string($conn, $final_cat);
    $f_esc = mysqli_real_escape_string($conn, $foto);
    
    $conn->query("INSERT INTO tb_penanganan (id_laporan, id_petugas, catatan, status_update, foto_penanganan)
                  VALUES ($lid, $pet_id, '$c_esc', '$d_esc', '$f_esc')");
}

echo json_encode(['ok' => true, 'status_detail' => $detail, 'status' => $status, 'pesan' => $pesan_notif]);
