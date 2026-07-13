<?php
// config/database.php – JalanAnku (SIMOJA)
// Dibuat oleh: Jesika Amelia – NIM 24416257201033 – UBP Karawang

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'jalananku_db');
define('BASE_URL', 'http://localhost/jalananku2');
define('SITE_NAME', 'JalanAnku');
define('SITE_AUTHOR', 'Jesika Amelia');
define('GOOGLE_CLIENT_ID', '851950482598-1n8r3mupnksu6df72hscghoflpt5rcck.apps.googleusercontent.com'); // Ganti dengan Client ID Google Anda jika sudah dihosting

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('<div style="font-family:Arial;padding:40px;text-align:center">
        <h2 style="color:#C62828">⚠ Koneksi Database Gagal</h2>
        <p>' . $conn->connect_error . '</p>
        <p>Pastikan MySQL berjalan dan database <b>jalananku_db</b> sudah diimport.</p>
    </div>');
}
$conn->set_charset('utf8mb4');

// Auto-create kolom status_detail jika belum ada
$check_col = $conn->query("SHOW COLUMNS FROM tb_laporan LIKE 'status_detail'");
if ($check_col && $check_col->num_rows === 0) {
    $conn->query("ALTER TABLE tb_laporan ADD COLUMN status_detail VARCHAR(100) DEFAULT 'menunggu_verifikasi' AFTER status");
}

// Auto-create tb_chat jika belum ada
$conn->query("CREATE TABLE IF NOT EXISTS tb_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_pengirim INT NOT NULL,
    id_penerima INT NOT NULL,
    pesan TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) DEFAULT 0,
    FOREIGN KEY (id_pengirim) REFERENCES tb_pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_penerima) REFERENCES tb_pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Auto-create kolom saran_warga & rating_warga jika belum ada
$check_saran = $conn->query("SHOW COLUMNS FROM tb_laporan LIKE 'saran_warga'");
if ($check_saran && $check_saran->num_rows === 0) {
    $conn->query("ALTER TABLE tb_laporan ADD COLUMN saran_warga TEXT DEFAULT NULL");
}
$check_rating = $conn->query("SHOW COLUMNS FROM tb_laporan LIKE 'rating_warga'");
if ($check_rating && $check_rating->num_rows === 0) {
    $conn->query("ALTER TABLE tb_laporan ADD COLUMN rating_warga INT DEFAULT 0");
}

// ── Helper Functions ────────────────────────────────────────

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php'); exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . '/auth/login.php'); exit;
    }
}

function tglIndo($dt) {
    if (!$dt) return '-';
    $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
    $ts  = strtotime($dt);
    return date('j', $ts).' '.$bln[(int)date('n',$ts)].' '.date('Y',$ts);
}

function badgeStatus($status) {
    $map = [
        'baru'     => ['Baru',           'badge-baru'],
        'diproses' => ['Sedang Diproses', 'badge-proses'],
        'selesai'  => ['Selesai',         'badge-selesai'],
        'ditolak'  => ['Ditolak',         'badge-tolak'],
    ];
    $b = $map[$status] ?? ['ucfirst($status)', 'badge-baru'];
    return "<span class=\"badge {$b[1]}\">{$b[0]}</span>";
}

function countNotif($conn, $uid) {
    $r = $conn->query("SELECT COUNT(*) c FROM tb_notifikasi WHERE id_pengguna=$uid AND is_read=0");
    return $r ? (int)$r->fetch_assoc()['c'] : 0;
}

function uploadFile($file, $folder) {
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return '';
    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return '';
    if ($file['size'] > 16 * 1024 * 1024) return ''; // max 16MB

    // Auto-create folder jika belum ada
    $upload_dir = __DIR__ . '/../assets/uploads/' . $folder . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $name = date('Ymd_His') . '_' . uniqid() . '.' . $ext;
    $dest = $upload_dir . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) return $name;
    return '';
}

// Kirim notifikasi ke semua admin
function notifAdmin($conn, $lid, $pesan) {
    $p = mysqli_real_escape_string($conn, $pesan);
    $admins = $conn->query("SELECT id FROM tb_pengguna WHERE role='admin'")->fetch_all(MYSQLI_ASSOC);
    foreach ($admins as $a) {
        $conn->query("INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan) VALUES ({$a['id']},$lid,'$p')");
    }
}

// Kirim notifikasi ke petugas berdasarkan id_petugas (tb_petugas.id)
function notifPetugas($conn, $pet_id, $lid, $pesan) {
    if (!$pet_id) return;
    $p   = mysqli_real_escape_string($conn, $pesan);
    $row = $conn->query("SELECT id_pengguna FROM tb_petugas WHERE id=$pet_id")->fetch_assoc();
    if ($row) {
        $puid = intval($row['id_pengguna']);
        $conn->query("INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan) VALUES ($puid,$lid,'$p')");
    }
}

// Kirim notifikasi ke semua petugas lapangan
function notifSemuaPetugas($conn, $lid, $pesan) {
    $p   = mysqli_real_escape_string($conn, $pesan);
    $petugas = $conn->query("SELECT id_pengguna FROM tb_petugas")->fetch_all(MYSQLI_ASSOC);
    foreach ($petugas as $pt) {
        $conn->query("INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan) VALUES ({$pt['id_pengguna']},$lid,'$p')");
    }
}

// Kirim notifikasi ke warga pelapor
function notifWarga($conn, $uid, $lid, $pesan) {
    $p   = mysqli_real_escape_string($conn, $pesan);
    $uid = intval($uid);
    $conn->query("INSERT INTO tb_notifikasi (id_pengguna,id_laporan,pesan) VALUES ($uid,$lid,'$p')");
}
