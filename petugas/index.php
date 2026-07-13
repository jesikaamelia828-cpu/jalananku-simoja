<?php
session_start();
require_once '../config/database.php';
requireRole('petugas');
$uid        = $_SESSION['user_id'];
$page_title = 'Dashboard Petugas';

// Tambah kolom jika belum ada
$conn->query("ALTER TABLE tb_laporan ADD COLUMN IF NOT EXISTS status_detail VARCHAR(100) DEFAULT 'menunggu_verifikasi'");

$pet = $conn->query("
    SELECT pt.*,pg.nama,pg.email FROM tb_petugas pt
    LEFT JOIN tb_pengguna pg ON pt.id_pengguna=pg.id
    WHERE pt.id_pengguna=$uid
")->fetch_assoc();

$tugas = [];
if ($pet) {
    $sf    = $_GET['status'] ?? '';
    $where = "ph.id_petugas={$pet['id']}";
    if ($sf) $where .= " AND ph.status_update='".mysqli_real_escape_string($conn,$sf)."'";
    $tugas = $conn->query("
        SELECT ph.*, l.judul lap_judul, l.status lap_status, l.status_detail,
               l.alamat, l.foto lap_foto, k.nama_kategori, l.id AS lid,
               pg.nama pelapor, pg.no_hp pelapor_hp
        FROM tb_penanganan ph
        LEFT JOIN tb_laporan l  ON ph.id_laporan = l.id
        LEFT JOIN tb_kategori k ON l.id_kategori = k.id
        LEFT JOIN tb_pengguna pg ON l.id_pengguna = pg.id
        WHERE $where ORDER BY ph.tgl_penanganan DESC
    ")->fetch_all(MYSQLI_ASSOC);
}

$total_tugas   = $pet ? $conn->query("SELECT COUNT(*) c FROM tb_penanganan WHERE id_petugas={$pet['id']}")->fetch_assoc()['c'] : 0;
$selesai_tugas = $pet ? $conn->query("SELECT COUNT(*) c FROM tb_penanganan WHERE id_petugas={$pet['id']} AND status_update='selesai'")->fetch_assoc()['c'] : 0;
$proses_tugas  = $pet ? $conn->query("SELECT COUNT(*) c FROM tb_penanganan WHERE id_petugas={$pet['id']} AND status_update='diproses'")->fetch_assoc()['c'] : 0;

include '../includes/header.php';
?>

<style>
/* Tracking mini buttons */
.track-mini{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.tmb{padding:6px 12px;border-radius:8px;border:none;cursor:pointer;font-size:12px;font-weight:600;transition:all .2s}
.tmb:hover{transform:translateY(-1px);box-shadow:0 3px 8px rgba(0,0,0,.15)}
.tmb-menuju{background:#dbeafe;color:#1e40af}
.tmb-tiba{background:#fef3c7;color:#92400e}
.tmb-proses{background:#fee2e2;color:#991b1b}
.tmb-selesai{background:#dcfce7;color:#14532d}
.tmb-disabled{opacity:.4;cursor:not-allowed!important;transform:none!important}
.status-track{display:inline-flex;align-items:center;gap:4px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;padding:3px 8px;font-size:11px;color:#0369a1;font-weight:600}
.notif-toast{position:fixed;top:80px;right:20px;background:#1e3a8a;color:#fff;border-radius:12px;padding:14px 20px;font-size:13px;box-shadow:0 8px 32px rgba(0,0,0,.2);z-index:9000;max-width:300px;display:none}
</style>

<div class="notif-toast" id="notifToast"></div>

<!-- Info petugas -->
<?php if ($pet): ?>
<div class="card mb-20">
  <div class="card-body" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
    <div style="width:52px;height:52px;border-radius:14px;background:#EEF2FF;display:flex;align-items:center;justify-content:center;font-size:26px">👷</div>
    <div style="flex:1">
      <div style="font-size:16px;font-weight:800;color:#1E3A6E"><?= htmlspecialchars($_SESSION['nama']) ?></div>
      <div style="color:#607D8B;font-size:13px">
        🏷 <?= htmlspecialchars($pet['jabatan']) ?> &nbsp;·&nbsp;
        📍 <?= htmlspecialchars($pet['wilayah']) ?> &nbsp;·&nbsp;
        📞 <?= htmlspecialchars($pet['no_telp']) ?>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <div class="stat-card blue"   style="padding:10px 14px;min-width:90px"><div class="stat-icon" style="font-size:16px">📋</div><div><div class="stat-label">Total</div><div class="stat-val" style="font-size:20px"><?=$total_tugas?></div></div></div>
      <div class="stat-card orange" style="padding:10px 14px;min-width:90px"><div class="stat-icon" style="font-size:16px">🔧</div><div><div class="stat-label">Proses</div><div class="stat-val" style="font-size:20px"><?=$proses_tugas?></div></div></div>
      <div class="stat-card green"  style="padding:10px 14px;min-width:90px"><div class="stat-icon" style="font-size:16px">✅</div><div><div class="stat-label">Selesai</div><div class="stat-val" style="font-size:20px"><?=$selesai_tugas?></div></div></div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="filter-bar">
  <span>Filter:</span>
  <?php foreach([''=> 'Semua','diproses'=>'Diproses','selesai'=>'Selesai'] as $v=>$lb): ?>
  <a href="?status=<?=$v?>" class="filter-btn <?=(($_GET['status']??'')===$v)?'active':''?>"><?=$lb?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header"><span class="card-title">🔧 Tugas Penanganan Saya</span></div>
  <?php if (empty($tugas)): ?>
  <div style="padding:40px;text-align:center;color:#9E9E9E">
    <div style="font-size:48px;margin-bottom:12px">📋</div>
    <p><?= $pet ? 'Belum ada tugas yang diberikan.' : 'Data petugas tidak ditemukan.' ?></p>
  </div>
  <?php else: ?>
  <div style="padding:16px;display:flex;flex-direction:column;gap:14px">
    <?php foreach ($tugas as $t):
      $sd = $t['status_detail'] ?? 'terverifikasi';
      $track_label = [
        'menunggu_verifikasi'=>['⏳','Menunggu','#f3f4f6','#6b7280'],
        'terverifikasi'      =>['✅','Terverifikasi','#eff6ff','#1e40af'],
        'menuju_lokasi'      =>['🚗','Menuju Lokasi','#dbeafe','#1e40af'],
        'tiba_dilokasi'      =>['📍','Tiba di Lokasi','#fef3c7','#92400e'],
        'proses_perbaikan'   =>['🔧','Sedang Diperbaiki','#fee2e2','#991b1b'],
        'selesai'            =>['🎉','Selesai','#dcfce7','#14532d'],
        'ditolak'            =>['❌','Ditolak','#fef2f2','#991b1b'],
      ][$sd] ?? ['📋','Diproses','#eff6ff','#1e40af'];
    ?>
    <div style="background:#fff;border:1.5px solid #e5e7eb;border-radius:14px;padding:18px;transition:box-shadow .2s"
         onmouseover="this.style.boxShadow='0 4px 16px rgba(0,0,0,.08)'"
         onmouseout="this.style.boxShadow='none'">

      <!-- Header baris -->
      <div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap">
        <div style="flex:1;min-width:200px">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
            <a href="<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $t['lid'] ?>"
               style="font-weight:700;font-size:14px;color:#1e3a8a;text-decoration:none">
              #L<?= str_pad($t['lid'],3,'0',STR_PAD_LEFT) ?> – <?= htmlspecialchars(substr($t['lap_judul'],0,35)) ?>
            </a>
            <span class="badge-kat"><?= htmlspecialchars($t['nama_kategori']??'-') ?></span>
          </div>
          <div style="font-size:12px;color:#6b7280">📍 <?= htmlspecialchars($t['alamat']) ?></div>
          <div style="font-size:12px;color:#4b5563;margin-top:4px;display:flex;align-items:center;gap:6px">
            👤 Pelapor: <strong><?= htmlspecialchars($t['pelapor'] ?? 'Warga') ?></strong>
            <?php if (!empty($t['pelapor_hp'])): ?>
              <?php 
                $clean_hp = preg_replace('/[^0-9]/', '', $t['pelapor_hp']);
                $wa_hp = strpos($clean_hp, '0') === 0 ? '62' . substr($clean_hp, 1) : $clean_hp;
              ?>
              <span>(<?= htmlspecialchars($t['pelapor_hp']) ?>)</span>
              <a href="tel:<?= $t['pelapor_hp'] ?>" title="Telepon Seluler" style="text-decoration:none">📞</a>
              <a href="https://wa.me/<?= $wa_hp ?>" target="_blank" title="Hubungi via WhatsApp" style="text-decoration:none">💬</a>
            <?php endif; ?>
          </div>
          <?php if ($t['catatan']): ?>
          <div style="font-size:12px;color:#6b7280;margin-top:4px;font-style:italic">
            "<?= htmlspecialchars(substr($t['catatan'],0,60)) ?><?= strlen($t['catatan'])>60?'…':'' ?>"</div>
          <?php endif; ?>
        </div>

        <!-- Status tracking badge -->
        <div style="text-align:right">
          <div style="background:<?= $track_label[2] ?>;color:<?= $track_label[3] ?>;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:5px">
            <?= $track_label[0] ?> <?= $track_label[1] ?>
          </div>
          <div style="font-size:11px;color:#9ca3af;margin-top:4px"><?= tglIndo($t['tgl_penanganan']) ?></div>
        </div>
      </div>

      <!-- Tombol quick update tracking -->
      <?php if ($t['status_update'] !== 'selesai' && $t['status_update'] !== 'ditolak'): ?>
      <?php
        $next_map = [
          'menunggu_verifikasi' => [],
          'terverifikasi'       => [['menuju_lokasi','🚗 Menuju Lokasi','tmb-menuju']],
          'menuju_lokasi'       => [['tiba_dilokasi','📍 Tiba di Lokasi','tmb-tiba']],
          'tiba_dilokasi'       => [['proses_perbaikan','🔧 Mulai Perbaikan','tmb-proses']],
          'proses_perbaikan'    => [['selesai','🎉 Tandai Selesai','tmb-selesai']],
          'diproses'            => [['menuju_lokasi','🚗 Menuju Lokasi','tmb-menuju']],
        ];
        $nexts = $next_map[$sd] ?? $next_map['diproses'] ?? [];
      ?>
      <?php if (!empty($nexts)): ?>
      <div class="track-mini">
        <?php foreach ($nexts as [$ns,$nlabel,$ncls]): ?>
        <button class="tmb <?= $ncls ?>"
                onclick="quickUpdate(<?= $t['lid'] ?>,'<?= $ns ?>',this)">
          <?= $nlabel ?>
        </button>
        <?php endforeach; ?>
        <a href="<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $t['lid'] ?>"
           style="padding:6px 12px;border-radius:8px;background:#f3f4f6;color:#374151;text-decoration:none;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:4px">
          📋 Lihat Detail
        </a>
      </div>
      <?php endif; ?>
      <?php else: ?>
      <div style="margin-top:10px">
        <span style="font-size:12px;color:#16a34a;font-weight:600">🎉 Penanganan selesai</span>
        <a href="<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $t['lid'] ?>"
           style="margin-left:12px;font-size:12px;color:#2563eb;text-decoration:none">Lihat Detail →</a>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Modal Update Progress Petugas -->
<div class="modal-overlay" id="modalPetugasProgress" style="display:none; position:fixed; inset:0; background:rgba(10,20,40,.6); z-index:9999; align-items:center; justify-content:center; backdrop-filter:blur(4px)">
  <div class="modal-box" style="background:#fff; border-radius:16px; width:90%; max-width:480px; box-shadow:0 12px 32px rgba(0,0,0,.15); overflow:hidden; animation:popIn .3s ease">
    <div class="modal-hdr" style="padding:16px 20px; border-bottom:1.5px solid #F3F4F6; display:flex; justify-content:space-between; align-items:center; background:#F8FAFF">
      <h5 style="margin:0; font-size:14px; font-weight:800; color:#1E3A6E" id="modalProgressTitle">🔄 Update Progress Tugas</h5>
      <button class="close" onclick="closePetugasModal()" style="border:none; background:none; font-size:22px; cursor:pointer; color:#9CA3AF">&times;</button>
    </div>
    <form id="formPetugasProgress" onsubmit="submitPetugasProgress(event)" enctype="multipart/form-data">
      <input type="hidden" name="id_laporan" id="progressLapId"/>
      <input type="hidden" name="status_detail" id="progressStatusDetail"/>
      <div class="modal-body" style="padding:20px; display:flex; flex-direction:column; gap:14px">
        <div>
          <label style="font-size:12px; font-weight:700; color:#4B5563; display:block; margin-bottom:6px">Status Baru</label>
          <div id="progressStatusLabel" style="background:#EFF6FF; color:#1E40AF; border:1px solid #BFDBFE; border-radius:8px; padding:10px 14px; font-size:13px; font-weight:700">🚗 Menuju Lokasi</div>
        </div>
        <div>
          <label style="font-size:12px; font-weight:700; color:#4B5563; display:block; margin-bottom:6px">Catatan Tambahan</label>
          <textarea name="catatan" id="progressCatatan" class="form-control" style="width:100%; border:1.5px solid #E5E7EB; border-radius:8px; padding:10px; font-size:13px; outline:none; height:80px; box-sizing:border-box" placeholder="Tulis catatan progres pengerjaan (opsional)..."></textarea>
        </div>
        <div>
          <label style="font-size:12px; font-weight:700; color:#4B5563; display:block; margin-bottom:6px">📷 Unggah Foto Bukti Progres <span style="font-weight:400; color:#9CA3AF">(opsional)</span></label>
          <div class="upload-zone" id="petugasUploadZone" onclick="document.getElementById('petugasFotoInput').click()" style="border:2px dashed #D1D5DB; border-radius:10px; padding:20px; text-align:center; cursor:pointer; transition:all .2s; background:#FAFAFA">
            <span style="font-size:24px; display:block; margin-bottom:6px">📷</span>
            <span style="font-size:12px; color:#4B5563" id="uploadStatusText">Klik untuk pilih foto progres</span>
            <img id="petugasPreviewImg" style="display:none; max-width:100%; max-height:120px; margin-top:10px; border-radius:6px; margin-left:auto; margin-right:auto" alt="Preview"/>
          </div>
          <input type="file" name="foto" id="petugasFotoInput" accept="image/*" style="display:none" onchange="previewPetugasFoto(this)"/>
        </div>
      </div>
      <div class="modal-foot" style="padding:14px 20px; border-top:1.5px solid #F3F4F6; display:flex; justify-content:flex-end; gap:10px; background:#FAFAFA">
        <button type="button" onclick="closePetugasModal()" class="btn-cancel" style="background:#fff; border:1.5px solid #E5E7EB; padding:8px 16px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer">Batal</button>
        <button type="submit" class="btn btn-primary" id="btnSubmitProgress" style="background:#2962FF; border:none; color:#fff; padding:8px 18px; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer">💾 Simpan Progress</button>
      </div>
    </form>
  </div>
</div>

<script>
function quickUpdate(lapId, statusDetail, btn) {
  // Buka Modal untuk input foto dan catatan
  document.getElementById('progressLapId').value = lapId;
  document.getElementById('progressStatusDetail').value = statusDetail;
  document.getElementById('progressStatusLabel').textContent = getStatusLabelText(statusDetail);
  
  // Reset form
  document.getElementById('progressCatatan').value = '';
  document.getElementById('petugasFotoInput').value = '';
  document.getElementById('petugasPreviewImg').style.display = 'none';
  document.getElementById('uploadStatusText').style.display = 'block';
  document.getElementById('uploadStatusText').textContent = 'Klik untuk pilih foto progres';
  
  // Tampilkan modal
  const modal = document.getElementById('modalPetugasProgress');
  modal.style.display = 'flex';
}

function closePetugasModal() {
  document.getElementById('modalPetugasProgress').style.display = 'none';
}

function getStatusLabelText(sd) {
  const m = {
    'menuju_lokasi': '🚗 Menuju Lokasi (Petugas sedang dalam perjalanan)',
    'tiba_dilokasi': '📍 Tiba di Lokasi (Petugas sampai di titik perbaikan)',
    'proses_perbaikan': '🔧 Proses Perbaikan (Pekerjaan tambal/aspal dimulai)',
    'selesai': '🎉 Selesai Diperbaiki (Pekerjaan selesai 100%)',
    'ditolak': '❌ Ditolak (Laporan tidak dapat ditindaklanjuti)'
  };
  return m[sd] || sd;
}

function previewPetugasFoto(input) {
  const file = input.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const img = document.getElementById('petugasPreviewImg');
      img.src = e.target.result;
      img.style.display = 'block';
      document.getElementById('uploadStatusText').textContent = 'File terpilih: ' + file.name;
    }
    reader.readAsDataURL(file);
  }
}

async function submitPetugasProgress(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSubmitProgress');
  btn.disabled = true;
  btn.textContent = 'Menyimpan...';
  
  try {
    const form = document.getElementById('formPetugasProgress');
    const fd = new FormData(form);
    
    const BASE = document.querySelector('meta[name=base-url]').content;
    const res  = await fetch(BASE + '/api/update_tracking.php', { method: 'POST', body: fd });
    const data = await res.json();
    
    if (data.ok) {
      closePetugasModal();
      const toast = document.getElementById('notifToast');
      toast.textContent = '✅ Progres berhasil diperbarui!';
      toast.style.display = 'block';
      setTimeout(() => { toast.style.display = 'none'; location.reload(); }, 1500);
    } else {
      alert('Gagal: ' + (data.msg || 'Terjadi kesalahan'));
      btn.disabled = false;
      btn.textContent = '💾 Simpan Progress';
    }
  } catch(err) {
    alert('Koneksi error. Coba lagi.');
    btn.disabled = false;
    btn.textContent = '💾 Simpan Progress';
  }
}
</script>

<?php include '../includes/footer.php'; ?>
