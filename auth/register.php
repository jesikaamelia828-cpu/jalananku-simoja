<?php
// auth/register.php
session_start();
require_once '../config/database.php';
if (isLoggedIn()) { header('Location: '.BASE_URL.'/warga/index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Daftar – JalanAnku</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time() ?>"/>
</head>
<body class="auth-body">
<div class="auth-wrap">
  <div class="auth-left">
    <div class="auth-logo-wrap">
      <?php if (file_exists(__DIR__.'/../assets/img/logo.png')): ?>
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo"/>
      <?php else: ?><span class="auth-logo-icon">🛣</span><?php endif; ?>
    </div>
    <ul class="auth-feat-list" style="margin-top: 15px;">
      <li>📍 Laporan real-time dengan GPS</li>
      <li>📸 Upload foto kerusakan</li>
      <li>🗺 Peta sebaran laporan</li>
      <li>🔔 Notifikasi status penanganan</li>
      <li>📊 Dashboard monitoring lengkap</li>
    </ul>
    <!-- Karakter Bergerak Sedang Memperbaiki Jalan -->
    <div class="road-repair-scene">
      <div class="road-line">
        <div class="road-pothole"></div>
      </div>
      <div class="worker-char">
        <div class="worker-helmet">👷‍♂️</div>
        <div class="worker-body"></div>
        <div class="worker-arm">
          <div class="worker-hammer">🔨</div>
        </div>
      </div>
      <div class="sparks">
        <div class="spark s1"></div>
        <div class="spark s2"></div>
        <div class="spark s3"></div>
      </div>
      <span style="position:absolute; top:8px; font-size:10px; font-weight:700; color:rgba(255,255,255,0.6); letter-spacing:0.5px; text-transform:uppercase;">Sedang Dalam Perbaikan...</span>
    </div>
    <p class="auth-footer">JalanAnku (SIMOJA) © 2026 · Dibuat oleh Jesika Amelia</p>
  </div>
  <div class="auth-right">
    <div class="auth-card">
      <h2 class="auth-title">Buat Akun Baru</h2>
      <p class="auth-subtitle">Daftar sebagai warga pelapor</p>
      <?php if (!empty($_SESSION['flash'])): ?>
        <?php foreach ($_SESSION['flash'] as $f): ?>
          <div class="alert alert-<?= $f['type'] ?>"><?= htmlspecialchars($f['msg']) ?></div>
        <?php endforeach; unset($_SESSION['flash']); ?>
      <?php endif; ?>
      <form method="POST" action="proses_register.php">
        <div class="form-group">
          <label class="form-label">Nama Lengkap</label>
          <div class="input-wrap"><span class="ico">👤</span>
            <input type="text" name="nama" class="form-control" placeholder="Nama lengkap Anda" required/>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email</label>
          <div class="input-wrap"><span class="ico">✉</span>
            <input type="email" name="email" class="form-control" placeholder="contoh@email.com" required/>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">No. HP / WhatsApp</label>
          <div class="input-wrap"><span class="ico">📱</span>
            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required/>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Kata Sandi</label>
          <div class="input-wrap"><span class="ico">🔒</span>
            <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required/>
          </div>
        </div>
        <button type="submit" class="btn-masuk">DAFTAR SEKARANG</button>
      </form>
      <p class="auth-links">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </div>
  </div>
</div>
<!-- Maskot Interaktif Joni -->
<div class="joni-mascot" onclick="toggleJoniBubble(event)" style="z-index: 10000;">
  <div class="joni-bubble" id="joniBubble" style="width: 220px; font-weight: normal; text-align: left;">
    <div style="font-weight: 800; margin-bottom: 8px; color: #2962FF; font-size: 12px; display: flex; align-items: center; gap: 6px;">
      <span>💬</span> Hubungi kami via WhatsApp:
    </div>
    <a href="https://wa.me/628111000001" target="_blank" style="display: flex; align-items: center; gap: 8px; text-decoration: none; padding: 6px 10px; background: #e8f0fe; border-radius: 6px; color: #1e3a6e; font-weight: 700; font-size: 11px; margin-bottom: 6px; border: 1px solid rgba(41,98,255,0.15); transition: all 0.2s;">
      👑 Chat dengan Admin (Jesika)
    </a>
    <a href="https://wa.me/628567891234" target="_blank" style="display: flex; align-items: center; gap: 8px; text-decoration: none; padding: 6px 10px; background: #e8f0fe; border-radius: 6px; color: #1e3a6e; font-weight: 700; font-size: 11px; border: 1px solid rgba(41,98,255,0.15); transition: all 0.2s;">
      👷‍♂️ Chat dengan Petugas (Aqila)
    </a>
  </div>
  <div class="joni-avatar">👷‍♂️</div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function toggleJoniBubble(event) {
  event.stopPropagation();
  const bubble = document.getElementById('joniBubble');
  bubble.classList.toggle('pop-active');
}

// Tutup bubble jika klik di luar area maskot
document.addEventListener('click', function(event) {
  const bubble = document.getElementById('joniBubble');
  const mascot = document.querySelector('.joni-mascot');
  if (bubble && mascot && !mascot.contains(event.target)) {
    bubble.classList.remove('pop-active');
  }
});

// Sapaan otomatis pertama kali
setTimeout(() => {
  const bubble = document.getElementById('joniBubble');
  if (bubble && !bubble.classList.contains('pop-active')) {
    const originalContent = bubble.innerHTML;
    bubble.innerHTML = "<div style='text-align:center;font-weight:bold;color:#2962FF;padding:6px 0;'>Halo! Silakan daftar akun atau klik saya untuk chat langsung via WA.</div>";
    bubble.classList.add('pop-active');
    setTimeout(() => {
      bubble.classList.remove('pop-active');
      setTimeout(() => {
        bubble.innerHTML = originalContent;
      }, 400);
    }, 4500);
  }
}, 1500);
</script>
</body>
</html>
