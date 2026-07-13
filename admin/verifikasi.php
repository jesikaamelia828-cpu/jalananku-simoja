<?php
session_start();
require_once '../config/database.php';
requireRole('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: laporan.php'); exit; }

$lid     = intval($_POST['id_laporan']);
$status  = in_array($_POST['status'],['baru','diproses','ditolak'])
           ? $_POST['status'] : 'diproses';
$pet_id  = intval($_POST['id_petugas'] ?? 0) ?: null;
$catatan = trim($_POST['catatan'] ?? '');
$foto    = uploadFile($_FILES['foto_penanganan'] ?? [], 'penanganan');

$lap = $conn->query("SELECT * FROM tb_laporan WHERE id=$lid")->fetch_assoc();
if (!$lap) { header('Location: laporan.php'); exit; }

// 1. Update status + status_detail
$detail_map = [
    'baru'     => 'menunggu_verifikasi',
    'diproses' => 'terverifikasi',
    'selesai'  => 'selesai',
    'ditolak'  => 'ditolak',
];
$detail = $detail_map[$status];
$conn->query("UPDATE tb_laporan SET status='$status', status_detail='$detail' WHERE id=$lid");

// 2. Simpan penanganan
$cat_esc  = mysqli_real_escape_string($conn, $catatan);
$foto_esc = mysqli_real_escape_string($conn, $foto);
$pet_val  = $pet_id ?: 'NULL';
$conn->query("INSERT INTO tb_penanganan (id_laporan,id_petugas,catatan,foto_penanganan,status_update)
              VALUES ($lid,$pet_val,'$cat_esc','$foto_esc','$status')");

// 3. Label
$label = ['baru'=>'Baru','diproses'=>'Sedang Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'];
$lb    = $label[$status];
$icon  = ['baru'=>'📋','diproses'=>'✅','selesai'=>'🎉','ditolak'=>'❌'][$status];
$judul = $lap['judul'];
$puid  = intval($lap['id_pengguna']);

// 4. Notif ke WARGA
$pesan_w = "$icon Laporan Anda \"$judul\" telah diverifikasi admin. Status: $lb.";
if ($catatan) $pesan_w .= " Catatan: $catatan";
notifWarga($conn, $puid, $lid, $pesan_w);

// 5. Notif ke PETUGAS yang ditugaskan
if ($pet_id) {
    $pet_info = $conn->query("SELECT pg.nama FROM tb_petugas pt LEFT JOIN tb_pengguna pg ON pt.id_pengguna=pg.id WHERE pt.id=$pet_id")->fetch_assoc();
    $pet_nama = $pet_info['nama'] ?? 'Petugas';
    notifPetugas($conn, $pet_id, $lid,
        "🔧 TUGAS BARU! Anda ditugaskan menangani laporan: \"$judul\" – ".
        ($lap['alamat'] ?: 'Karawang').". Segera tindak lanjuti!"
    );
}

$_SESSION['flash'][] = [
    'type' => 'success',
    'msg'  => "$icon Laporan #L".str_pad($lid,3,'0',STR_PAD_LEFT)." → <b>$lb</b>.".
              ($pet_id ? " Notifikasi dikirim ke petugas." : "")
];

header("Location: ".($_POST['redirect'] ?? BASE_URL.'/admin/laporan.php')); exit;
