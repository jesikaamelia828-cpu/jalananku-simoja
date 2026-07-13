<?php
session_start();
require_once '../config/database.php';
requireRole('admin');
$page_title = 'Daftar Warga Pelapor';

$warga = $conn->query("
    SELECT pg.id, pg.nama, pg.email, pg.no_hp, pg.created_at,
    (SELECT COUNT(*) FROM tb_laporan l WHERE l.id_pengguna=pg.id) jml_laporan
    FROM tb_pengguna pg
    WHERE pg.role='warga'
    ORDER BY pg.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<div class="card">
  <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
    <span class="card-title">👥 Daftar Akun Warga Pelapor</span>
    <span style="font-size:12px;color:#9E9E9E"><?= count($warga) ?> Warga Terdaftar</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Nama Lengkap</th>
          <th>Email</th>
          <th>No. HP / WA</th>
          <th>Jumlah Laporan</th>
          <th>Tanggal Daftar</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php $no=1; foreach ($warga as $w): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><b><?= htmlspecialchars($w['nama']) ?></b></td>
          <td><?= htmlspecialchars($w['email']) ?></td>
          <td><?= htmlspecialchars($w['no_hp'] ?: '-') ?></td>
          <td>
            <span class="badge badge-proses" style="background:#E3F2FD;color:#1E88E5;padding:4px 8px;border-radius:6px;font-size:11px">
              <?= $w['jml_laporan'] ?> Laporan
            </span>
          </td>
          <td><?= tglIndo($w['created_at']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/chat.php?contact_id=<?= $w['id'] ?>" 
               class="btn btn-sm btn-primary" 
               style="display:inline-flex;align-items:center;gap:4px;text-decoration:none;padding:5px 10px;font-size:12px;border-radius:6px;background:#2962FF;color:#fff">
              💬 Chat Warga
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($warga)): ?>
        <tr>
          <td colspan="7" class="empty-row" style="padding:40px;text-align:center;color:#9ca3af">
            Belum ada warga yang mendaftar.
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
