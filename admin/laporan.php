<?php
session_start();
require_once '../config/database.php';
requireRole('admin');
$page_title = 'Kelola Laporan';
$sf = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = '1=1';
if ($sf)     $where .= " AND l.status='".mysqli_real_escape_string($conn,$sf)."'";
if ($search) $where .= " AND (l.judul LIKE '%".mysqli_real_escape_string($conn,$search)."%' OR p.nama LIKE '%".mysqli_real_escape_string($conn,$search)."%' OR l.alamat LIKE '%".mysqli_real_escape_string($conn,$search)."%')";

$laporan = $conn->query("
    SELECT l.*, k.nama_kategori, p.nama pelapor, p.no_hp pelapor_hp
    FROM tb_laporan l
    LEFT JOIN tb_kategori k ON l.id_kategori=k.id
    LEFT JOIN tb_pengguna p ON l.id_pengguna=p.id
    WHERE $where ORDER BY l.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$petugas_list = $conn->query("SELECT pt.*,pg.nama FROM tb_petugas pt LEFT JOIN tb_pengguna pg ON pt.id_pengguna=pg.id")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>

<div class="filter-bar">
  <span>Filter:</span>
  <?php foreach([''=> 'Semua','baru'=>'Baru','diproses'=>'Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'] as $v=>$lb): ?>
  <a href="?status=<?=$v?><?= $search ? '&q='.urlencode($search) : '' ?>" class="filter-btn <?=($sf===$v)?'active':''?>"><?=$lb?></a>
  <?php endforeach; ?>
  <form method="GET" style="margin-left:auto;display:flex;gap:8px">
    <input type="hidden" name="status" value="<?= htmlspecialchars($sf) ?>"/>
    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" class="form-control no-icon" style="width:200px;padding:6px 12px;font-size:13px" placeholder="Cari laporan..."/>
    <button type="submit" class="btn btn-primary btn-sm">Cari</button>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">📋 Total: <?= count($laporan) ?> laporan</span>
    <a href="<?= BASE_URL ?>/admin/ekspor.php?status=<?= $sf ?>" class="btn btn-sm btn-light">📤 Ekspor CSV</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>#ID</th><th>Judul</th><th>Pelapor</th><th>Kategori</th><th>Alamat</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($laporan as $l): ?>
        <tr>
          <td class="id-cell">#L<?= str_pad($l['id'],3,'0',STR_PAD_LEFT) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $l['id'] ?>" style="color:#2962FF;font-weight:600">
              <?= htmlspecialchars(substr($l['judul'],0,28)) ?><?= strlen($l['judul'])>28?'…':'' ?>
            </a>
          </td>
          <td>
            <?= htmlspecialchars($l['pelapor']) ?>
            <?php if (!empty($l['pelapor_hp'])): ?>
              <?php 
                $clean_hp = preg_replace('/[^0-9]/', '', $l['pelapor_hp']);
                $wa_hp = strpos($clean_hp, '0') === 0 ? '62' . substr($clean_hp, 1) : $clean_hp;
              ?>
              <div style="font-size:11px;color:#6b7280;margin-top:2px;display:flex;align-items:center;gap:4px">
                <span><?= htmlspecialchars($l['pelapor_hp']) ?></span>
                <a href="tel:<?= $l['pelapor_hp'] ?>" title="Telepon Seluler" style="text-decoration:none">📞</a>
                <a href="https://wa.me/<?= $wa_hp ?>" target="_blank" title="Hubungi via WhatsApp" style="text-decoration:none">💬</a>
              </div>
            <?php endif; ?>
          </td>
          <td><span class="badge-kat"><?= htmlspecialchars($l['nama_kategori']??'-') ?></span></td>
          <td><?= htmlspecialchars(substr($l['alamat'],0,20)) ?><?= strlen($l['alamat'])>20?'…':'' ?></td>
          <td><?= badgeStatus($l['status']) ?></td>
          <td><?= tglIndo($l['created_at']) ?></td>
          <td style="display:flex;gap:6px">
            <a href="<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-light">👁</a>
            <button onclick="openModal('m<?= $l['id'] ?>')" class="btn btn-sm btn-primary">✏️</button>
          </td>
        </tr>

        <!-- Modal update -->
        <div class="modal-overlay" id="m<?= $l['id'] ?>">
          <div class="modal-box">
            <div class="modal-hdr">
              <h5>Update #L<?= str_pad($l['id'],3,'0',STR_PAD_LEFT) ?> – <?= htmlspecialchars(substr($l['judul'],0,30)) ?></h5>
              <button class="close" onclick="closeModal('m<?= $l['id'] ?>')">×</button>
            </div>
            <form method="POST" action="verifikasi.php">
              <input type="hidden" name="id_laporan" value="<?= $l['id'] ?>"/>
              <div class="modal-body">
                <div style="background:#F0F4FF;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:13px">
                  <b>Pelapor:</b> <?= htmlspecialchars($l['pelapor']) ?> &nbsp;|&nbsp;
                  <b>Lokasi:</b> <?= htmlspecialchars(substr($l['alamat'],0,30)) ?>
                </div>
                <div class="form-group" style="margin-bottom:14px">
                  <label class="field-label">Status Baru</label>
                  <select name="status" class="form-control no-icon" required>
                    <?php foreach(['baru','diproses','ditolak'] as $s): ?>
                    <option value="<?=$s?>" <?=$l['status']===$s?'selected':''?>><?=ucfirst($s)?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group" style="margin-bottom:14px">
                  <label class="field-label">Tugaskan Petugas</label>
                  <select name="id_petugas" class="form-control no-icon">
                    <option value="">-- Pilih Petugas --</option>
                    <?php foreach ($petugas_list as $pt): ?>
                    <option value="<?=$pt['id']?>"><?=htmlspecialchars($pt['nama'])?> (<?=htmlspecialchars($pt['wilayah'])?>)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group" style="margin-bottom:14px">
                  <label class="field-label">Catatan Verifikasi / Catatan Admin</label>
                  <textarea name="catatan" class="form-control textarea no-icon" rows="3" placeholder="Tulis alasan penolakan atau instruksi awal..."></textarea>
                </div>
              </div>
              <div class="modal-foot">
                <button type="button" onclick="closeModal('m<?=$l['id']?>')" class="btn-cancel">Batal</button>
                <button type="submit" class="btn btn-primary">💾 Simpan</button>
              </div>
            </form>
          </div>
        </div>

        <?php endforeach; ?>
        <?php if (empty($laporan)): ?>
        <tr><td colspan="8" class="empty-row">Tidak ada laporan ditemukan</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
