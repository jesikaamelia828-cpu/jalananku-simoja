<?php
session_start();
require_once '../config/database.php';
requireLogin();
$page_title = 'Riwayat Laporan Saya';
$uid = $_SESSION['user_id'];
$sf  = $_GET['status'] ?? '';

$where = "l.id_pengguna=$uid";
if ($sf) $where .= " AND l.status='".mysqli_real_escape_string($conn,$sf)."'";

$laporan = $conn->query("
    SELECT l.*, k.nama_kategori FROM tb_laporan l
    LEFT JOIN tb_kategori k ON l.id_kategori=k.id
    WHERE $where ORDER BY l.created_at DESC")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<div class="filter-bar">
  <span>Filter:</span>
  <?php foreach ([''=> 'Semua','baru'=>'Baru','diproses'=>'Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'] as $v=>$lbl): ?>
  <a href="?status=<?= $v ?>" class="filter-btn <?= ($sf===$v)?'active':'' ?>"><?= $lbl ?></a>
  <?php endforeach; ?>
  <a href="buat_laporan.php" class="btn btn-primary btn-sm" style="margin-left:auto">+ Buat Laporan</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>#ID</th><th>Judul</th><th>Kategori</th><th>Alamat</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($laporan as $l): ?>
        <tr>
          <td class="id-cell">#L<?= str_pad($l['id'],3,'0',STR_PAD_LEFT) ?></td>
          <td><?= htmlspecialchars($l['judul']) ?></td>
          <td><span class="badge-kat"><?= htmlspecialchars($l['nama_kategori'] ?? '-') ?></span></td>
          <td><?= htmlspecialchars(substr($l['alamat'],0,28)) ?><?= strlen($l['alamat'])>28?'…':'' ?></td>
          <td><?= badgeStatus($l['status']) ?></td>
          <td><?= tglIndo($l['created_at']) ?></td>
          <td>
            <a href="detail_laporan.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-light">Detail</a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($laporan)): ?>
        <tr><td colspan="7" class="empty-row">
          Belum ada laporan. <a href="buat_laporan.php" style="color:#2962FF;font-weight:700">Buat laporan pertama →</a>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
