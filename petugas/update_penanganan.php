<?php
session_start();
require_once '../config/database.php';
requireRole('petugas');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$pid  = intval($_POST['id_penanganan']);
$st   = mysqli_real_escape_string($conn, $_POST['status_update']);
$cat  = trim($_POST['catatan'] ?? '');
$foto = uploadFile($_FILES['foto'] ?? [], 'penanganan');

$ph = $conn->query("SELECT * FROM tb_penanganan WHERE id=$pid")->fetch_assoc();
if (!$ph) { header('Location: index.php'); exit; }

$foto     = $foto ?: $ph['foto_penanganan'];
$cat_esc  = mysqli_real_escape_string($conn, $cat);
$foto_esc = mysqli_real_escape_string($conn, $foto);

// Update penanganan
$conn->query(
    "UPDATE tb_penanganan
     SET status_update='$st', catatan='$cat_esc', foto_penanganan='$foto_esc'
     WHERE id=$pid"
);

// Ambil data laporan
$lap = $conn->query(
    "SELECT * FROM tb_laporan WHERE id={$ph['id_laporan']}"
)->fetch_assoc();

if ($lap) {
    $judul_esc = mysqli_real_escape_string($conn, $lap['judul']);
    $lid       = intval($lap['id']);
    $puid      = intval($lap['id_pengguna']);
    $nama_pet  = mysqli_real_escape_string($conn, $_SESSION['nama']);

    if ($st === 'selesai') {
        // Update status laporan jadi selesai
        $conn->query("UPDATE tb_laporan SET status='selesai' WHERE id=$lid");

        // Notifikasi ke WARGA – selesai
        $pesan_w = "✅ Kabar baik! Laporan \"$judul_esc\" telah SELESAI ditangani oleh petugas $nama_pet." .
                   ($cat ? " Catatan: $cat" : '');
        $pw_esc = mysqli_real_escape_string($conn, $pesan_w);
        $conn->query(
            "INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan)
             VALUES ($puid, $lid, '$pw_esc')"
        );

        // Notifikasi ke ADMIN
        $admins = $conn->query("SELECT id FROM tb_pengguna WHERE role='admin'")->fetch_all(MYSQLI_ASSOC);
        $pesan_a = "✅ Laporan #L".str_pad($lid,3,'0',STR_PAD_LEFT)." \"$judul_esc\" telah selesai ditangani oleh $nama_pet.";
        $pa_esc = mysqli_real_escape_string($conn, $pesan_a);
        foreach ($admins as $adm) {
            $conn->query(
                "INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan)
                 VALUES ({$adm['id']}, $lid, '$pa_esc')"
            );
        }

    } else {
        // Update status laporan jadi diproses
        $conn->query("UPDATE tb_laporan SET status='diproses' WHERE id=$lid");

        // Notifikasi ke WARGA – progress
        $pesan_w = "🔧 Laporan \"$judul_esc\" sedang dalam proses penanganan oleh petugas $nama_pet." .
                   ($cat ? " Update: $cat" : '');
        $pw_esc = mysqli_real_escape_string($conn, $pesan_w);
        $conn->query(
            "INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan)
             VALUES ($puid, $lid, '$pw_esc')"
        );
    }
}

$label = ['diproses'=>'Sedang Diproses','selesai'=>'Selesai Ditangani'];
$_SESSION['flash'][] = [
    'type' => 'success',
    'msg'  => '💾 Progress diperbarui: <b>'.($label[$st]??$st).'</b>. Warga sudah diberitahu.'
];
header('Location: index.php'); exit;
