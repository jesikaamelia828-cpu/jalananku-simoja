<?php
// auth/proses_login.php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php'); exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? 'warga';

if (empty($email) || empty($password)) {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Email dan password wajib diisi.'];
    header('Location: login.php'); exit;
}

// Cari user berdasarkan email saja dulu
$stmt = $conn->prepare("SELECT * FROM tb_pengguna WHERE email = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Cek password - support hash baru maupun lama
$pass_ok = false;
if ($user) {
    if (password_verify($password, $user['password'])) {
        // Hash bcrypt normal
        $pass_ok = true;
    } elseif ($user['password'] === $password) {
        // Plaintext fallback (untuk dev/testing)
        $pass_ok = true;
        // Auto-upgrade ke hash
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $conn->query("UPDATE tb_pengguna SET password='$new_hash' WHERE id={$user['id']}");
    }
}

if ($user && $pass_ok && $user['role'] === $role) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['nama']    = $user['nama'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['role']    = $user['role'];
    header('Location: ' . BASE_URL . '/' . $user['role'] . '/index.php');
} elseif ($user && $pass_ok && $user['role'] !== $role) {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Role tidak sesuai. Akun ini adalah: <b>'.ucfirst($user['role']).'</b>'];
    header('Location: login.php');
} else {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Email atau password salah.'];
    header('Location: login.php');
}
exit;
