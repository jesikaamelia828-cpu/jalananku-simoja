<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$notif_count = isLoggedIn() ? countNotif($conn, $_SESSION['user_id']) : 0;
$notif_link  = BASE_URL . '/warga/notifikasi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <meta name="base-url" content="<?= BASE_URL ?>"/>
  <title><?= htmlspecialchars($page_title ?? 'JalanAnku') ?> – JalanAnku</title>
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo.png" type="image/png"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time() ?>"/>
</head>
<body>

<?php if (isLoggedIn()): ?>
<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-wrap" id="mainWrap">
  <header class="topbar">
    <button class="sb-toggle" onclick="toggleSidebar()">☰</button>
    <h2 class="topbar-title"><?= htmlspecialchars($page_title ?? 'Dashboard') ?></h2>
    <input type="text" class="topbar-search" placeholder="Cari laporan..."/>
    <div class="topbar-right">
      <div class="notif-wrap">
        <a href="<?= $notif_link ?>">
          <button class="notif-btn" title="Notifikasi">🔔</button>
        </a>
        <span class="notif-badge" id="notifBadge"
              style="<?= $notif_count > 0 ? '' : 'display:none' ?>">
          <?= $notif_count ?>
        </span>
      </div>
      <div class="user-btn">
        <div class="ua"><?= strtoupper(substr($_SESSION['nama'],0,2)) ?></div>
        <span><?= htmlspecialchars($_SESSION['nama']) ?> ▾</span>
      </div>
      <a href="<?= BASE_URL ?>/auth/logout.php"
         class="btn btn-sm"
         style="background:#FFEBEE;color:#C62828;text-decoration:none;border-radius:6px;padding:6px 12px;font-size:12px">
        Keluar
      </a>
    </div>
  </header>

  <?php if (!empty($_SESSION['flash'])): ?>
  <div class="flash-wrap">
    <?php foreach ($_SESSION['flash'] as $f): ?>
    <div class="flash flash-<?= $f['type'] ?>">
      <?= $f['msg'] ?>
      <button class="close-btn" onclick="this.parentElement.remove()">×</button>
    </div>
    <?php endforeach; unset($_SESSION['flash']); ?>
  </div>
  <?php endif; ?>

  <main class="content">
<?php endif; ?>
