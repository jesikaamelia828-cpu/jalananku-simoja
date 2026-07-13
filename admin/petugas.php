<?php
session_start();
require_once '../config/database.php';
requireRole('admin');
$page_title = 'Kelola Petugas';
$petugas = $conn->query("
    SELECT pt.*,pg.nama,pg.email,pg.no_hp,
    (SELECT COUNT(*) FROM tb_penanganan ph WHERE ph.id_petugas=pt.id) jml_tugas
    FROM tb_petugas pt LEFT JOIN tb_pengguna pg ON pt.id_pengguna=pg.id
    ORDER BY pt.id DESC")->fetch_all(MYSQLI_ASSOC);
include '../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <span class="card-title">👷 Daftar Petugas Lapangan</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>#</th><th>Nama</th><th>Email</th><th>Jabatan</th><th>Wilayah</th><th>No. Telp</th><th>Tugas</th></tr></thead>
      <tbody>
        <?php foreach ($petugas as $pt): ?>
        <tr>
          <td><?= $pt['id'] ?></td>
          <td><b><?= htmlspecialchars($pt['nama']) ?></b></td>
          <td><?= htmlspecialchars($pt['email']) ?></td>
          <td><?= htmlspecialchars($pt['jabatan']) ?></td>
          <td><?= htmlspecialchars($pt['wilayah']) ?></td>
          <td><?= htmlspecialchars($pt['no_hp'] ?: $pt['no_telp']) ?></td>
          <td><span class="badge badge-proses"><?= $pt['jml_tugas'] ?> Tugas</span></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($petugas)): ?><tr><td colspan="7" class="empty-row">Belum ada petugas</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
