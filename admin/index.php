<?php
session_start();
require_once '../config/database.php';
requireRole('admin');
$page_title = 'Dashboard Admin';

$total    = $conn->query("SELECT COUNT(*) c FROM tb_laporan")->fetch_assoc()['c'];
$baru     = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE status='baru'")->fetch_assoc()['c'];
$diproses = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE status='diproses'")->fetch_assoc()['c'];
$selesai  = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE status='selesai'")->fetch_assoc()['c'];
$ditolak  = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE status='ditolak'")->fetch_assoc()['c'];
$pengguna = $conn->query("SELECT COUNT(*) c FROM tb_pengguna WHERE role='warga'")->fetch_assoc()['c'];
$notif_baru = countNotif($conn, $_SESSION['user_id']);

$lap_terbaru = $conn->query("
    SELECT l.*, k.nama_kategori, p.nama pelapor
    FROM tb_laporan l
    LEFT JOIN tb_kategori k ON l.id_kategori=k.id
    LEFT JOIN tb_pengguna p ON l.id_pengguna=p.id
    ORDER BY l.created_at DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// Notifikasi untuk admin ini
$notifs = $conn->query("
    SELECT n.*, l.judul lap_judul
    FROM tb_notifikasi n
    LEFT JOIN tb_laporan l ON n.id_laporan=l.id
    WHERE n.id_pengguna={$_SESSION['user_id']}
    ORDER BY n.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<!-- Alert laporan baru -->
<?php if ($baru > 0): ?>
<div style="background:linear-gradient(135deg,#fef3c7,#fde68a);border:1.5px solid #f59e0b;border-radius:12px;padding:14px 20px;margin-bottom:20px;display:flex;align-items:center;gap:12px">
  <span style="font-size:1.8rem">🆕</span>
  <div style="flex:1">
    <b style="color:#92400e;font-size:14px">Ada <?= $baru ?> laporan baru yang belum diverifikasi!</b>
    <p style="margin:2px 0 0;font-size:12px;color:#78350f">Segera tinjau dan tugaskan petugas.</p>
  </div>
  <a href="laporan.php?status=baru" style="background:#f59e0b;color:#fff;padding:8px 16px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:700;white-space:nowrap">
    Lihat Laporan Baru →
  </a>
</div>
<?php endif; ?>

<!-- STAT CARDS -->
<div class="stats-row" style="grid-template-columns:repeat(6,1fr)">
  <div class="stat-card blue">   <div class="stat-icon">📋</div><div><div class="stat-label">Total</div>   <div class="stat-val"><?=$total?></div></div></div>
  <div class="stat-card red">    <div class="stat-icon">🆕</div><div><div class="stat-label">Baru</div>    <div class="stat-val"><?=$baru?></div></div></div>
  <div class="stat-card orange"> <div class="stat-icon">🔧</div><div><div class="stat-label">Diproses</div><div class="stat-val"><?=$diproses?></div></div></div>
  <div class="stat-card green">  <div class="stat-icon">✅</div><div><div class="stat-label">Selesai</div> <div class="stat-val"><?=$selesai?></div></div></div>
  <div class="stat-card grey">   <div class="stat-icon">❌</div><div><div class="stat-label">Ditolak</div> <div class="stat-val"><?=$ditolak?></div></div></div>
  <div class="stat-card teal">   <div class="stat-icon">👥</div><div><div class="stat-label">Warga</div>   <div class="stat-val"><?=$pengguna?></div></div></div>
</div>

<div class="row-6-4 mb-20">
  <div class="card">
    <div class="card-header">
      <span class="card-title">🗺 Peta Sebaran Laporan</span>
      <a href="<?= BASE_URL ?>/warga/peta_laporan.php" class="btn btn-sm btn-light">Lihat Penuh →</a>
    </div>
    <div id="mapMini" class="map-box"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title">📋 Laporan Terbaru</span>
      <a href="laporan.php" class="btn btn-sm btn-light">Kelola →</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Lokasi</th><th>Kategori</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($lap_terbaru as $l): ?>
          <tr style="cursor:pointer" onclick="window.location='<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $l['id'] ?>'">
            <td class="id-cell"><?= $l['status']==='baru'?'<span style="color:#ef4444;font-weight:700">🆕</span> ':'' ?>#L<?= str_pad($l['id'],3,'0',STR_PAD_LEFT) ?></td>
            <td><?= htmlspecialchars(substr($l['alamat']?:$l['judul'],0,20)) ?></td>
            <td><span class="badge-kat"><?= htmlspecialchars($l['nama_kategori']??'-') ?></span></td>
            <td><?= badgeStatus($l['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="row-half">
  <div class="card">
    <div class="card-header"><span class="card-title">⚡ Aksi Cepat</span></div>
    <div class="card-body">
      <a href="laporan.php?status=baru"   class="action-btn action-btn-red">🆕 Verifikasi Laporan Baru (<?=$baru?>)</a>
      <a href="laporan.php"               class="action-btn action-btn-blue">📋 Semua Laporan</a>
      <a href="statistik.php"             class="action-btn action-btn-orange">📊 Statistik</a>
      <a href="<?= BASE_URL ?>/admin/ekspor.php" class="action-btn action-btn-teal">📤 Ekspor CSV</a>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title">📈 Laporan per Bulan</span></div>
    <div class="card-body" style="height:220px"><canvas id="chartBulan"></canvas></div>
  </div>

  <!-- Panel notifikasi admin -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">🔔 Notifikasi
        <?php if($notif_baru>0): ?>
        <span style="background:#ef4444;color:#fff;border-radius:20px;padding:2px 8px;font-size:11px;margin-left:6px"><?=$notif_baru?> baru</span>
        <?php endif; ?>
      </span>
      <a href="<?= BASE_URL ?>/warga/notifikasi.php" class="btn btn-sm btn-light">Semua →</a>
    </div>
    <div class="notif-list">
      <?php if(empty($notifs)): ?>
      <p style="padding:16px;color:#9E9E9E;font-size:13px;text-align:center">Tidak ada notifikasi</p>
      <?php endif; ?>
      <?php foreach ($notifs as $n):
        $icon_n = strpos($n['pesan'],'📋')!==false ? '📋' : (strpos($n['pesan'],'✅')!==false ? '✅' : (strpos($n['pesan'],'🔧')!==false ? '🔧' : '📣'));
      ?>
      <div class="notif-item <?= !$n['is_read']?'unread':'' ?>" style="cursor:pointer"
           onclick="window.location='<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $n['id_laporan'] ?>'">
        <div class="notif-icon ni-blue" style="font-size:1.1rem"><?= $icon_n ?></div>
        <div style="flex:1">
          <p style="margin:0;font-size:12px;color:#1f2937;line-height:1.4"><?= htmlspecialchars(substr($n['pesan'],0,80)) ?><?= strlen($n['pesan'])>80?'…':'' ?></p>
          <small style="color:#9ca3af;font-size:11px"><?= tglIndo($n['created_at']) ?></small>
        </div>
        <?php if (!$n['is_read']): ?>
        <span style="width:8px;height:8px;background:#ef4444;border-radius:50%;flex-shrink:0;margin-top:4px"></span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$extra_js = '<script>
window._mapCallback = function() { initMiniMap("mapMini"); };
document.addEventListener("DOMContentLoaded",()=>{
  initBarBulan("chartBulan","<?= BASE_URL ?>/api/get_laporan.php?chart=bulan");
  if(typeof google !== "undefined" && google.maps){ initMiniMap("mapMini"); }
});
</script>';
include '../includes/footer.php';
?>
