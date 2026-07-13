<?php
session_start();
require_once '../config/database.php';
requireLogin();

$uid        = $_SESSION['user_id'];
$page_title = 'Dashboard – Beranda';

// Stats HANYA milik warga ini
$total_saya = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE id_pengguna=$uid")->fetch_assoc()['c'];
$diproses   = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE id_pengguna=$uid AND status='diproses'")->fetch_assoc()['c'];
$selesai    = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE id_pengguna=$uid AND status='selesai'")->fetch_assoc()['c'];
$ditolak    = $conn->query("SELECT COUNT(*) c FROM tb_laporan WHERE id_pengguna=$uid AND status='ditolak'")->fetch_assoc()['c'];

// Tabel laporan HANYA milik warga ini
$lap_saya = $conn->query("
    SELECT l.*, k.nama_kategori
    FROM tb_laporan l
    LEFT JOIN tb_kategori k ON l.id_kategori=k.id
    WHERE l.id_pengguna=$uid
    ORDER BY l.created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

// Notifikasi milik warga ini
$notifs = $conn->query("
    SELECT * FROM tb_notifikasi
    WHERE id_pengguna=$uid ORDER BY created_at DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<!-- STAT CARDS -->
<div class="stats-row">
  <div class="stat-card blue">
    <div class="stat-icon">📋</div>
    <div><div class="stat-label">Total Laporan Saya</div><div class="stat-val"><?= $total_saya ?></div><div class="stat-trend">Laporan terkirim</div></div>
  </div>
  <div class="stat-card orange">
    <div class="stat-icon">🔧</div>
    <div><div class="stat-label">Sedang Diproses</div><div class="stat-val"><?= $diproses ?></div><div class="stat-trend">Dalam penanganan</div></div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon">✅</div>
    <div><div class="stat-label">Selesai Ditangani</div><div class="stat-val"><?= $selesai ?></div><div class="stat-trend">Berhasil diperbaiki</div></div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon">❌</div>
    <div><div class="stat-label">Ditolak</div><div class="stat-val"><?= $ditolak ?></div><div class="stat-trend">Perlu ditinjau ulang</div></div>
  </div>
</div>

<!-- ROW: PETA + LAPORAN SAYA -->
<div class="row-6-4 mb-20">
  <div class="card">
    <div class="card-header">
      <span class="card-title">🗺 Peta Sebaran Laporan</span>
      <a href="peta_laporan.php" class="btn btn-sm btn-light">Lihat Penuh →</a>
    </div>
    <div id="mapMini" class="map-box"></div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title">📋 Laporan Saya</span>
      <a href="riwayat.php" class="btn btn-sm btn-light">Lihat Semua →</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Lokasi</th><th>Kategori</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($lap_saya as $l): ?>
          <tr style="cursor:pointer" onclick="window.location='detail_laporan.php?id=<?= $l['id'] ?>'">
            <td class="id-cell">#L<?= str_pad($l['id'],3,'0',STR_PAD_LEFT) ?></td>
            <td><?= htmlspecialchars(substr($l['alamat'] ?: $l['judul'], 0, 22)) ?></td>
            <td><span class="badge-kat"><?= htmlspecialchars($l['nama_kategori'] ?? '-') ?></span></td>
            <td><?= badgeStatus($l['status']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($lap_saya)): ?>
          <tr><td colspan="4" class="empty-row">
            Belum ada laporan. <a href="buat_laporan.php" style="color:#2962FF;font-weight:700">Buat sekarang →</a>
          </td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ROW: AKSI CEPAT + CHART + NOTIFIKASI -->
<div class="row-half">
  <div class="card">
    <div class="card-header"><span class="card-title">⚡ Aksi Cepat</span></div>
    <div class="card-body">
      <a href="buat_laporan.php" class="action-btn action-btn-blue">📸 Buat Laporan Baru</a>
      <a href="peta_laporan.php" class="action-btn action-btn-teal">🗺 Lihat Peta Penuh</a>
      <a href="riwayat.php"      class="action-btn action-btn-orange">📂 Riwayat Laporan Saya</a>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title">📈 Laporan per Bulan</span></div>
    <div class="card-body" style="height:220px"><canvas id="chartBulan"></canvas></div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title">🔔 Notifikasi Terbaru</span>
      <a href="notifikasi.php" class="btn btn-sm btn-light">Lihat Semua →</a>
    </div>
    <div class="notif-list">
      <?php
      $ics = ['ni-green'=>'✅','ni-blue'=>'ℹ','ni-orange'=>'⚠'];
      $ik  = array_keys($ics);
      foreach ($notifs as $i => $n):
        $k = $ik[$i % 3];
      ?>
      <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>"
           style="cursor:pointer" <?= $n['id_laporan'] ? "onclick=\"window.location='detail_laporan.php?id={$n['id_laporan']}'\"" : '' ?>>
        <div class="notif-icon <?= $k ?>"><?= $ics[$k] ?></div>
        <div>
          <p><?= htmlspecialchars($n['pesan']) ?></p>
          <small><?= tglIndo($n['created_at']) ?></small>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($notifs)): ?>
      <p style="padding:16px;color:#9E9E9E;font-size:13px;text-align:center">Tidak ada notifikasi</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$extra_js = '<script>
function runDashboard() {
  initMiniMap("mapMini");
  initBarBulan("chartBulan", "<?= BASE_URL ?>/api/get_laporan.php?chart=bulan");
}
window._mapCallback = runDashboard;
document.addEventListener("DOMContentLoaded", () => {
  initBarBulan("chartBulan", "<?= BASE_URL ?>/api/get_laporan.php?chart=bulan");
  if (typeof google !== "undefined" && google.maps) runDashboard();
});
</script>';
include '../includes/footer.php';
?>
