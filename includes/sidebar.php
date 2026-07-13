<?php
$role = $_SESSION['role'] ?? 'warga';
$nav  = [];
if ($role === 'admin') {
    $nav = [
        ['href'=>BASE_URL.'/admin/index.php',       'icon'=>'🏠','label'=>'Beranda',        'page'=>'index'],
        ['href'=>BASE_URL.'/admin/laporan.php',      'icon'=>'📋','label'=>'Kelola Laporan', 'page'=>'laporan'],
        ['href'=>BASE_URL.'/warga/peta_laporan.php', 'icon'=>'🗺','label'=>'Peta Laporan',   'page'=>'peta_laporan'],
        ['href'=>BASE_URL.'/admin/petugas.php',      'icon'=>'👷','label'=>'Kelola Petugas', 'page'=>'petugas'],
        ['href'=>BASE_URL.'/admin/warga.php',        'icon'=>'👥','label'=>'Daftar Warga',   'page'=>'warga'],
        ['href'=>BASE_URL.'/chat.php',               'icon'=>'💬','label'=>'Chat & Telepon', 'page'=>'chat'],
        ['href'=>BASE_URL.'/admin/statistik.php',    'icon'=>'📊','label'=>'Statistik',       'page'=>'statistik'],
        ['href'=>BASE_URL.'/admin/ekspor.php',       'icon'=>'📤','label'=>'Ekspor Data',     'page'=>'ekspor'],
    ];
} elseif ($role === 'petugas') {
    $nav = [
        ['href'=>BASE_URL.'/petugas/index.php',      'icon'=>'🏠','label'=>'Beranda',        'page'=>'index'],
        ['href'=>BASE_URL.'/petugas/tugas.php',      'icon'=>'🔧','label'=>'Tugas Saya',      'page'=>'tugas'],
        ['href'=>BASE_URL.'/warga/peta_laporan.php', 'icon'=>'🗺','label'=>'Peta Laporan',   'page'=>'peta_laporan'],
        ['href'=>BASE_URL.'/chat.php',               'icon'=>'💬','label'=>'Chat & Telepon', 'page'=>'chat'],
        ['href'=>BASE_URL.'/warga/notifikasi.php',   'icon'=>'🔔','label'=>'Notifikasi',      'page'=>'notifikasi'],
    ];
} else {
    $nav = [
        ['href'=>BASE_URL.'/warga/index.php',        'icon'=>'🏠','label'=>'Beranda',         'page'=>'index'],
        ['href'=>BASE_URL.'/warga/buat_laporan.php', 'icon'=>'📝','label'=>'Buat Laporan',    'page'=>'buat_laporan'],
        ['href'=>BASE_URL.'/warga/peta_laporan.php', 'icon'=>'🗺','label'=>'Peta Laporan',    'page'=>'peta_laporan'],
        ['href'=>BASE_URL.'/warga/riwayat.php',      'icon'=>'📂','label'=>'Riwayat Saya',    'page'=>'riwayat'],
        ['href'=>BASE_URL.'/chat.php',               'icon'=>'💬','label'=>'Chat & Telepon', 'page'=>'chat'],
        ['href'=>BASE_URL.'/warga/notifikasi.php',   'icon'=>'🔔','label'=>'Notifikasi',      'page'=>'notifikasi'],
    ];
}
$cur = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="sidebar" id="sidebar">
  <div class="sb-brand">
    <img src="<?= BASE_URL ?>/assets/img/logo.png" class="sb-logo" alt="JalanAnku Logo"/>
    <span class="sb-name">JalanAnku</span>
  </div>
  <nav class="sb-nav">
    <?php foreach ($nav as $item): ?>
    <a href="<?= $item['href'] ?>"
       class="sb-item <?= ($cur === $item['page']) ? 'active' : '' ?>">
      <span class="sb-icon"><?= $item['icon'] ?></span>
      <span><?= $item['label'] ?></span>
    </a>
    <?php endforeach; ?>
    <div class="sb-sep"></div>
    <a href="<?= BASE_URL ?>/auth/logout.php" class="sb-item">
      <span class="sb-icon">🚪</span><span>Keluar</span>
    </a>
  </nav>
  <div class="sb-user">
    <div class="sb-avatar"><?= strtoupper(substr($_SESSION['nama'],0,2)) ?></div>
    <div>
      <div class="sb-uname"><?= htmlspecialchars($_SESSION['nama']) ?></div>
      <div class="sb-urole"><?= ucfirst($_SESSION['role']) ?></div>
    </div>
  </div>
</aside>
