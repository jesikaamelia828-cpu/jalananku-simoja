<?php
session_start();
require_once '../config/database.php';
requireLogin();
$page_title = 'Notifikasi';
$uid = $_SESSION['user_id'];

// Tandai semua sudah dibaca
$conn->query("UPDATE tb_notifikasi SET is_read=1 WHERE id_pengguna=$uid AND is_read=0");

$notifs = $conn->query("
    SELECT n.*, l.judul lap_judul, l.status lap_status, l.alamat lap_alamat
    FROM tb_notifikasi n
    LEFT JOIN tb_laporan l ON n.id_laporan = l.id
    WHERE n.id_pengguna = $uid
    ORDER BY n.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <span class="card-title">🔔 Semua Notifikasi</span>
    <span style="font-size:12px;color:#9E9E9E"><?= count($notifs) ?> notifikasi</span>
  </div>
  <div class="notif-list">
    <?php if (empty($notifs)): ?>
    <div style="padding:50px;text-align:center;color:#9E9E9E">
      <div style="font-size:52px;margin-bottom:12px">🔔</div>
      <p style="font-size:14px">Tidak ada notifikasi saat ini</p>
    </div>
    <?php else: ?>
    <?php foreach ($notifs as $n):
      // Tentukan icon & warna berdasarkan isi pesan
      $icon  = '📋'; $color = 'ni-blue';
      if (strpos($n['pesan'],'✅') !== false || $n['lap_status'] === 'selesai') {
          $icon = '✅'; $color = 'ni-green';
      } elseif (strpos($n['pesan'],'🔧') !== false || $n['lap_status'] === 'diproses') {
          $icon = '🔧'; $color = 'ni-blue';
      } elseif (strpos($n['pesan'],'❌') !== false || $n['lap_status'] === 'ditolak') {
          $icon = '❌'; $color = 'ni-orange';
      } elseif (strpos($n['pesan'],'baru') !== false || strpos($n['pesan'],'masuk') !== false) {
          $icon = '📬'; $color = 'ni-blue';
      }
    ?>
    <div class="notif-item"
         <?= $n['id_laporan'] ? "style='cursor:pointer' onclick=\"window.location='detail_laporan.php?id={$n['id_laporan']}'\"" : '' ?>>
      <div class="notif-icon <?= $color ?>" style="font-size:1.2rem"><?= $icon ?></div>
      <div style="flex:1">
        <p style="margin:0;font-size:13px;color:#1F2937;line-height:1.5">
          <?= htmlspecialchars($n['pesan']) ?>
        </p>
        <?php if ($n['lap_judul']): ?>
        <p style="font-size:11px;color:#2962FF;margin:4px 0 2px">
          📋 <?= htmlspecialchars($n['lap_judul']) ?>
          <?= $n['lap_alamat'] ? ' · 📍 '.htmlspecialchars(substr($n['lap_alamat'],0,35)) : '' ?>
        </p>
        <?php endif; ?>
        <small style="color:#9E9E9E;font-size:11px">⏰ <?= tglIndo($n['created_at']) ?></small>
      </div>
      <?php if ($n['id_laporan']): ?>
      <span style="color:#9E9E9E;font-size:18px;flex-shrink:0">›</span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
