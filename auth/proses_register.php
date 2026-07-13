<?php
session_start();
require_once '../config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: register.php'); exit; }
$nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? '');
$pw   = $_POST['password'] ?? '';  $hp    = trim($_POST['no_hp'] ?? '');
if (!$nama || !$email || !$pw || !$hp) {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Semua field wajib diisi (termasuk No. HP).'];
    header('Location: register.php'); exit;
}
$chk = $conn->prepare("SELECT id FROM tb_pengguna WHERE email=?");
$chk->bind_param('s',$email); $chk->execute();
if ($chk->get_result()->num_rows > 0) {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Email sudah terdaftar.'];
    header('Location: register.php'); exit;
}
$hash = password_hash($pw, PASSWORD_DEFAULT);
$ins  = $conn->prepare("INSERT INTO tb_pengguna(nama,email,password,no_hp,role) VALUES(?,?,?,?,'warga')");
$ins->bind_param('ssss',$nama,$email,$hash,$hp);
$ins->execute();
$_SESSION['flash'][] = ['type'=>'success','msg'=>'Registrasi berhasil! Silakan login.'];
header('Location: login.php'); exit;
