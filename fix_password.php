<?php
/**
 * fix_password.php – JalanAnku (jalananku2)
 * Jalankan SATU KALI: http://localhost/jalananku2/fix_password.php
 * Hapus atau abaikan file ini setelah selesai!
 */
require_once 'config/database.php';

$akun = [
    ['email'=>'admin@jalananku.id',    'password'=>'admin123',   'nama'=>'Jesika Amelia', 'role'=>'admin'],
    ['email'=>'warga@jalananku.id',    'password'=>'warga123',   'nama'=>'Budi Wibowo',   'role'=>'warga'],
    ['email'=>'warga2@jalananku.id',   'password'=>'warga123',   'nama'=>'Siti Rahayu',   'role'=>'warga'],
    ['email'=>'petugas@jalananku.id',  'password'=>'petugas123', 'nama'=>'Aqila',         'role'=>'petugas'],
    ['email'=>'petugas2@jalananku.id', 'password'=>'petugas123', 'nama'=>'Dedi Kurniawan','role'=>'petugas'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Fix Password – JalanAnku</title>
<style>
body{font-family:'Segoe UI',Arial,sans-serif;background:#F0F4FF;display:flex;justify-content:center;padding:40px 20px}
.card{background:#fff;border-radius:16px;padding:32px;max-width:600px;width:100%;box-shadow:0 4px 24px rgba(0,0,0,.1)}
.logo{display:flex;align-items:center;gap:12px;margin-bottom:24px}
.logo img{width:56px;height:56px;object-fit:contain}
.logo h2{color:#1E3A6E;margin:0;font-size:1.4rem}
.ok{color:#2E7D32;font-size:14px;margin:8px 0} .err{color:#C62828;font-size:14px}
table{width:100%;border-collapse:collapse;margin-top:16px}
th{background:#F0F4FF;padding:10px 14px;text-align:left;font-size:13px;color:#1E3A6E;border-radius:4px}
td{padding:10px 14px;border-bottom:1px solid #F0F4FF;font-size:13px}
code{background:#F0F4FF;padding:3px 8px;border-radius:4px;font-size:12px;color:#2962FF}
.btn{display:inline-block;background:#2962FF;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:700;margin-top:20px;font-size:14px}
.warn{background:#FFF8E1;border:1px solid #FFE082;border-radius:8px;padding:10px 14px;font-size:12px;color:#E65100;margin-top:16px}
hr{border:none;border-top:1px solid #F0F4FF;margin:20px 0}
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo"/>
    <h2>JalanAnku – Fix Password</h2>
  </div>

  <?php
  $berhasil = 0;
  foreach ($akun as $a) {
      $hash  = password_hash($a['password'], PASSWORD_DEFAULT);
      $email = $a['email'];
      $cek   = $conn->prepare("SELECT id FROM tb_pengguna WHERE email=?");
      $cek->bind_param('s', $email); $cek->execute();
      $row = $cek->get_result()->fetch_assoc();
      if ($row) {
          $upd = $conn->prepare("UPDATE tb_pengguna SET password=? WHERE email=?");
          $upd->bind_param('ss', $hash, $email); $upd->execute();
          echo "<p class='ok'>✅ <b>$email</b> → password di-hash (bcrypt)</p>";
      } else {
          $ins = $conn->prepare("INSERT INTO tb_pengguna(nama,email,password,role) VALUES(?,?,?,?)");
          $ins->bind_param('ssss', $a['nama'], $email, $hash, $a['role']); $ins->execute();
          echo "<p class='ok'>✅ <b>$email</b> → akun dibuat baru</p>";
      }
      $berhasil++;
  }
  ?>

  <hr>
  <h3 style="color:#2E7D32;font-size:1rem">✅ <?= $berhasil ?> akun berhasil diperbaiki!</h3>
  <p style="font-size:13px;color:#607D8B">Gunakan akun berikut untuk login:</p>
  <table>
    <tr><th>Role</th><th>Email</th><th>Password</th></tr>
    <tr><td>👑 Admin</td><td><code>admin@jalananku.id</code></td><td><code>admin123</code></td></tr>
    <tr><td>👤 Warga 1</td><td><code>warga@jalananku.id</code></td><td><code>warga123</code></td></tr>
    <tr><td>👤 Warga 2</td><td><code>warga2@jalananku.id</code></td><td><code>warga123</code></td></tr>
    <tr><td>👷 Petugas 1</td><td><code>petugas@jalananku.id</code></td><td><code>petugas123</code></td></tr>
    <tr><td>👷 Petugas 2</td><td><code>petugas2@jalananku.id</code></td><td><code>petugas123</code></td></tr>
  </table>
  <a href="<?= BASE_URL ?>/auth/login.php" class="btn">→ Ke Halaman Login</a>
  <div class="warn">⚠ Hapus file ini setelah digunakan untuk keamanan sistem.</div>
</div>
</body>
</html>
