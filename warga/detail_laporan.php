<?php
session_start();
require_once '../config/database.php';
requireLogin();

$id  = intval($_GET['id'] ?? 0);
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'];

$role_filter = ($role === 'warga') ? "AND l.id_pengguna=$uid" : "";

$lap = $conn->query("
    SELECT l.*, k.nama_kategori, p.nama pelapor, p.no_hp pelapor_hp
    FROM tb_laporan l
    LEFT JOIN tb_kategori k ON l.id_kategori=k.id
    LEFT JOIN tb_pengguna p ON l.id_pengguna=p.id
    WHERE l.id=$id $role_filter
")->fetch_assoc();

if (!$lap) {
    $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Laporan tidak ditemukan atau akses ditolak.'];
    header('Location: '.($role==='admin'?'../admin/laporan.php':'riwayat.php')); exit;
}

// Tambah kolom status_detail jika belum ada (migrasi aman)
$conn->query("ALTER TABLE tb_laporan ADD COLUMN IF NOT EXISTS status_detail VARCHAR(100) DEFAULT 'menunggu_verifikasi'");

// Set default status_detail berdasarkan status jika masih null
if (empty($lap['status_detail'])) {
    $default_detail = [
        'baru'     => 'menunggu_verifikasi',
        'diproses' => 'terverifikasi',
        'selesai'  => 'selesai',
        'ditolak'  => 'ditolak',
    ][$lap['status']] ?? 'menunggu_verifikasi';
    $conn->query("UPDATE tb_laporan SET status_detail='$default_detail' WHERE id=$id");
    $lap['status_detail'] = $default_detail;
}

$penanganan = $conn->query("
    SELECT ph.*, pg.nama petugas_nama, pt.jabatan, pt.wilayah
    FROM tb_penanganan ph
    LEFT JOIN tb_petugas pt ON ph.id_petugas=pt.id
    LEFT JOIN tb_pengguna pg ON pt.id_pengguna=pg.id
    WHERE ph.id_laporan=$id ORDER BY ph.tgl_penanganan ASC
")->fetch_all(MYSQLI_ASSOC);

$petugas_list = [];
if ($role === 'admin') {
    $petugas_list = $conn->query(
        "SELECT pt.*,pg.nama FROM tb_petugas pt LEFT JOIN tb_pengguna pg ON pt.id_pengguna=pg.id"
    )->fetch_all(MYSQLI_ASSOC);
}

// Cek apakah current user adalah petugas yang ditugaskan
$is_petugas_assigned = false;
$pet_row = null;
if ($role === 'petugas') {
    $pet_row = $conn->query(
        "SELECT pt.id FROM tb_petugas pt WHERE pt.id_pengguna=$uid"
    )->fetch_assoc();
    if ($pet_row) {
        $ph_check = $conn->query(
            "SELECT id FROM tb_penanganan WHERE id_laporan=$id AND id_petugas={$pet_row['id']} LIMIT 1"
        )->fetch_assoc();
        $is_petugas_assigned = (bool)$ph_check;
    }
}

$page_title = 'Detail Laporan #L'.str_pad($lap['id'],3,'0',STR_PAD_LEFT);
$back_link  = '../warga/riwayat.php';
if ($role === 'admin')   $back_link = '../admin/laporan.php';
if ($role === 'petugas') $back_link = '../petugas/index.php';

// Definisi steps tracking
$steps = [
    ['key'=>'menunggu_verifikasi', 'label'=>'Laporan Diterima',     'icon'=>'📬', 'desc'=>'Laporan telah masuk ke sistem dan menunggu verifikasi admin'],
    ['key'=>'terverifikasi',       'label'=>'Diverifikasi',          'icon'=>'✅', 'desc'=>'Admin telah memverifikasi laporan dan menugaskan petugas lapangan'],
    ['key'=>'menuju_lokasi',       'label'=>'Petugas Menuju Lokasi', 'icon'=>'🚗', 'desc'=>'Petugas sedang dalam perjalanan menuju titik kerusakan jalan'],
    ['key'=>'tiba_dilokasi',       'label'=>'Tiba di Lokasi',        'icon'=>'📍', 'desc'=>'Petugas telah tiba di lokasi dan melakukan pengecekan kondisi jalan'],
    ['key'=>'proses_perbaikan',    'label'=>'Proses Perbaikan',      'icon'=>'🔧', 'desc'=>'Pekerjaan perbaikan sedang berlangsung di lokasi kerusakan'],
    ['key'=>'selesai',             'label'=>'Selesai Diperbaiki',    'icon'=>'🎉', 'desc'=>'Perbaikan jalan telah selesai dilakukan. Terima kasih atas laporan Anda!'],
];
$ditolak_step = ['key'=>'ditolak','label'=>'Ditolak','icon'=>'❌','desc'=>'Laporan tidak dapat diproses. Silakan hubungi Dinas PU untuk informasi lebih lanjut.'];

$step_order = array_column($steps,'key');
$cur_step   = $lap['status_detail'] ?? 'menunggu_verifikasi';
$cur_idx    = array_search($cur_step, $step_order);
if ($cur_step === 'ditolak') $cur_idx = -1;

include '../includes/header.php';
?>

<style>
/* ── Tracking Timeline (paket style) ── */
.track-wrap{background:#fff;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,.07);padding:28px;margin-bottom:20px}
.track-title{font-size:15px;font-weight:700;color:#1E3A6E;margin-bottom:24px;display:flex;align-items:center;gap:8px}
.track-steps{position:relative;padding-left:48px}
.track-steps::before{content:'';position:absolute;left:19px;top:16px;bottom:16px;width:3px;background:#E5E7EB;border-radius:2px}

.track-item{position:relative;margin-bottom:28px;last-child{margin-bottom:0}}
.track-item:last-child{margin-bottom:0}

.track-dot{position:absolute;left:-48px;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.1rem;z-index:2;transition:all .3s;border:3px solid #E5E7EB;background:#fff}
.track-dot.done{background:#dcfce7;border-color:#16a34a;box-shadow:0 0 0 4px rgba(22,163,74,.1)}
.track-dot.active{background:linear-gradient(135deg,#2563eb,#1d4ed8);border-color:#2563eb;box-shadow:0 0 0 4px rgba(37,99,235,.15);animation:pulse 2s infinite}
.track-dot.waiting{background:#f9fafb;border-color:#d1d5db;color:#9ca3af}
.track-dot.rejected{background:#fef2f2;border-color:#ef4444}
@keyframes pulse{0%,100%{box-shadow:0 0 0 4px rgba(37,99,235,.15)}50%{box-shadow:0 0 0 8px rgba(37,99,235,.05)}}

.track-line-fill{position:absolute;left:-30px;top:40px;width:3px;background:#16a34a;border-radius:2px;transition:height .5s}

.track-content{padding:2px 0 4px}
.track-label{font-size:14px;font-weight:700;color:#111827;margin-bottom:3px}
.track-label.done{color:#16a34a}
.track-label.active{color:#2563eb}
.track-label.waiting{color:#9ca3af}
.track-label.rejected{color:#ef4444}
.track-desc{font-size:12px;color:#6b7280;line-height:1.5}
.track-time{font-size:11px;color:#9ca3af;margin-top:4px}
.track-badge-active{display:inline-block;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:20px;padding:2px 10px;font-size:10px;font-weight:700;margin-left:8px;vertical-align:middle}

/* ── Progress bar ── */
.progress-bar-wrap{background:#f3f4f6;border-radius:8px;height:8px;margin-bottom:24px;overflow:hidden}
.progress-bar-fill{height:100%;border-radius:8px;background:linear-gradient(90deg,#16a34a,#22c55e);transition:width .6s ease}

/* ── Update tracker button (petugas) ── */
.tracker-btns{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.tracker-btn{padding:9px 16px;border-radius:10px;border:none;cursor:pointer;font-size:13px;font-weight:600;transition:all .2s;display:flex;align-items:center;gap:6px}
.tracker-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(0,0,0,.15)}
.tracker-btn-menuju{background:#dbeafe;color:#1e40af}
.tracker-btn-tiba{background:#fef3c7;color:#92400e}
.tracker-btn-proses{background:#fee2e2;color:#991b1b}
.tracker-btn-selesai{background:#dcfce7;color:#14532d}
.tracker-btn.disabled{opacity:.4;cursor:not-allowed;transform:none}

/* ── Notif badge baru ── */
.notif-toast{position:fixed;top:80px;right:20px;background:#1e3a8a;color:#fff;border-radius:12px;padding:14px 20px;font-size:13px;box-shadow:0 8px 32px rgba(0,0,0,.2);z-index:9000;max-width:320px;display:none;animation:slideIn .3s ease}
@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
</style>

<!-- Toast notifikasi -->
<div class="notif-toast" id="notifToast"></div>

<div style="max-width:1000px">
  <!-- Breadcrumb -->
  <div style="margin-bottom:16px;font-size:13px;color:#9E9E9E">
    <a href="<?= $back_link ?>" style="color:#2962FF">← Kembali</a> / Detail Laporan
  </div>

  <!-- ── HEADER CARD ── -->
  <div class="card mb-20">
    <div class="card-header">
      <span class="card-title">
        #L<?= str_pad($lap['id'],3,'0',STR_PAD_LEFT) ?> – <?= htmlspecialchars($lap['judul']) ?>
      </span>
      <?= badgeStatus($lap['status']) ?>
    </div>
    <div class="card-body">
      <div class="row-2">

        <!-- KIRI: foto + info -->
        <div>
          <?php if ($lap['foto']): ?>
            <img src="<?= BASE_URL ?>/assets/uploads/laporan/<?= $lap['foto'] ?>"
                 class="detail-foto" alt="Foto Laporan"
                 style="width:100%;border-radius:12px;object-fit:cover;max-height:240px"/>
          <?php else: ?>
            <div class="no-foto" style="height:180px;background:#f8faff;border-radius:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#9E9E9E">
              📷<br><small>Tidak ada foto</small></div>
          <?php endif; ?>

          <ul class="info-list" style="margin-top:16px">
            <li><span class="lbl">Kategori</span> <span class="badge-kat"><?= htmlspecialchars($lap['nama_kategori']??'-') ?></span></li>
            <li>
              <span class="lbl">Pelapor</span>  
              <?= htmlspecialchars($lap['pelapor']) ?>
              <?php if (($role === 'admin' || $role === 'petugas') && !empty($lap['pelapor_hp'])): ?>
                <?php 
                  $clean_hp = preg_replace('/[^0-9]/', '', $lap['pelapor_hp']);
                  $wa_hp = strpos($clean_hp, '0') === 0 ? '62' . substr($clean_hp, 1) : $clean_hp;
                ?>
                <span style="margin-left: 8px;">
                  (<code style="color:#2962FF"><?= htmlspecialchars($lap['pelapor_hp']) ?></code>)
                  <a href="tel:<?= $lap['pelapor_hp'] ?>" style="text-decoration:none; margin-left:4px;" title="Telepon Seluler">📞</a>
                  <a href="https://wa.me/<?= $wa_hp ?>" target="_blank" style="text-decoration:none; margin-left:4px;" title="Hubungi via WhatsApp">💬</a>
                </span>
              <?php endif; ?>
            </li>
            <li><span class="lbl">Tanggal</span>  <?= tglIndo($lap['created_at']) ?></li>
            <li><span class="lbl">Status</span>   <?= badgeStatus($lap['status']) ?></li>
            <li><span class="lbl">Alamat</span>   <?= htmlspecialchars($lap['alamat']?:'-') ?></li>
          </ul>

          <?php if ($lap['deskripsi']): ?>
          <div style="margin-top:12px;padding:14px;background:#F8FAFF;border-radius:10px;border-left:3px solid #2962FF">
            <b style="font-size:12px;color:#1E3A6E">Deskripsi:</b>
            <p style="font-size:13px;color:#607D8B;margin-top:6px;line-height:1.6">
              <?= nl2br(htmlspecialchars($lap['deskripsi'])) ?></p>
          </div>
          <?php endif; ?>
        </div>

        <!-- KANAN: peta -->
        <div>
          <div id="mapDetail" style="height:280px;border-radius:12px;background:#E8EFF8"></div>
        </div>
      </div>

      <!-- Aksi -->
      <div class="form-actions" style="margin-top:16px">
        <a href="<?= $back_link ?>" class="btn-cancel">← Kembali</a>
        <?php if ($role === 'warga' && $lap['status'] === 'baru'): ?>
          <a href="hapus_laporan.php?id=<?= $lap['id'] ?>"
             onclick="return confirm('Yakin hapus laporan ini?')"
             class="btn btn-sm" style="background:#FFEBEE;color:#C62828">🗑 Hapus</a>
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
          <button onclick="openModal('modalUpdate')" class="btn btn-primary">✏️ Update Status</button>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ══ TRACKING TIMELINE ══════════════════════════════════ -->
  <div class="track-wrap">
    <div class="track-title">
      📦 Tracking Penanganan Laporan
      <span style="font-size:12px;font-weight:400;color:#9ca3af;margin-left:auto">
        Seperti lacak paket — update real-time
      </span>
    </div>

    <?php
    // Hitung progress %
    if ($cur_step === 'ditolak') {
        $pct = 0;
    } elseif ($cur_step === 'selesai') {
        $pct = 100;
    } else {
        $pct = $cur_idx >= 0 ? round(($cur_idx / (count($steps)-1)) * 100) : 0;
    }
    ?>

    <!-- Progress bar -->
    <?php if ($cur_step !== 'ditolak'): ?>
    <div class="progress-bar-wrap">
      <div class="progress-bar-fill" style="width:<?= $pct ?>%"></div>
    </div>
    <p style="font-size:12px;color:#6b7280;text-align:right;margin:-16px 0 20px">
      <?= $pct ?>% selesai
    </p>
    <?php endif; ?>

    <!-- Steps -->
    <?php if ($cur_step === 'ditolak'): ?>
    <!-- Tampilan ditolak -->
    <div style="text-align:center;padding:30px;background:#fef2f2;border-radius:12px;color:#991b1b">
      <div style="font-size:3rem;margin-bottom:12px">❌</div>
      <h4 style="margin-bottom:8px">Laporan Tidak Dapat Diproses</h4>
      <p style="font-size:13px;color:#6b7280">Silakan hubungi Dinas Pekerjaan Umum Karawang untuk informasi lebih lanjut.</p>
    </div>
    <?php else: ?>
    <div class="track-steps">
      <?php foreach ($steps as $i => $step):
        if ($i < $cur_idx)        $state = 'done';
        elseif ($i === $cur_idx)  $state = 'active';
        else                       $state = 'waiting';

        // Cari waktu dari penanganan
        $step_time = '';
        foreach ($penanganan as $ph) {
            if ($ph['status_update'] === $step['key'] || 
                ($step['key'] === 'terverifikasi' && $ph['status_update'] === 'diproses')) {
                $step_time = tglIndo($ph['tgl_penanganan']);
                break;
            }
        }
        if ($step['key'] === 'menunggu_verifikasi') $step_time = tglIndo($lap['created_at']);
      ?>
      <div class="track-item">
        <!-- Dot -->
        <div class="track-dot <?= $state ?>">
          <?php if ($state === 'done'): ?>✓
          <?php elseif ($state === 'active'): ?><?= $step['icon'] ?>
          <?php else: ?><span style="font-size:.7rem"><?= $i+1 ?></span>
          <?php endif; ?>
        </div>

        <!-- Line ke bawah (kecuali terakhir) -->
        <?php if ($i < count($steps)-1): ?>
        <div class="track-line-fill" style="height:<?= $state==='done'?'28px':'0' ?>px"></div>
        <?php endif; ?>

        <!-- Content -->
        <div class="track-content">
          <div style="display:flex;align-items:center;flex-wrap:wrap;gap:4px">
            <span class="track-label <?= $state ?>"><?= $step['label'] ?></span>
            <?php if ($state === 'active'): ?>
              <span class="track-badge-active">● SEKARANG</span>
            <?php endif; ?>
          </div>
          <div class="track-desc"><?= $step['desc'] ?></div>
          <?php if ($step_time && $state !== 'waiting'): ?>
            <div class="track-time">📅 <?= $step_time ?></div>
          <?php endif; ?>

          <!-- Foto penanganan jika ada -->
          <?php foreach ($penanganan as $ph):
            if ($ph['foto_penanganan'] && in_array($ph['status_update'],[$step['key'],'diproses','selesai'])):
          ?>
          <div style="margin-top:8px">
            <img src="<?= BASE_URL ?>/assets/uploads/penanganan/<?= $ph['foto_penanganan'] ?>"
                 style="max-height:100px;border-radius:8px;object-fit:cover;border:1px solid #e5e7eb"
                 alt="Foto penanganan"/>
            <?php if ($ph['catatan']): ?>
            <p style="font-size:11px;color:#6b7280;margin-top:4px;font-style:italic">
              "<?= htmlspecialchars($ph['catatan']) ?>"</p>
            <?php endif; ?>
          </div>
          <?php break; endif; endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ── UPDATE TRACKER (Petugas) ── -->
    <?php if ($role === 'petugas' && $is_petugas_assigned && $cur_step !== 'selesai' && $cur_step !== 'ditolak'): ?>
    <div style="margin-top:24px;padding:18px;background:#f0f9ff;border-radius:12px;border:1.5px dashed #bae6fd">
      <p style="font-size:13px;font-weight:700;color:#0369a1;margin-bottom:12px">
        🔄 Update Status Penanganan
      </p>
      <div class="tracker-btns">
        <?php
        $next_steps = [
            'menunggu_verifikasi' => [],
            'terverifikasi'       => [['menuju_lokasi','🚗 Menuju Lokasi','tracker-btn-menuju']],
            'menuju_lokasi'       => [['tiba_dilokasi','📍 Tiba di Lokasi','tracker-btn-tiba']],
            'tiba_dilokasi'       => [['proses_perbaikan','🔧 Mulai Perbaikan','tracker-btn-proses']],
            'proses_perbaikan'    => [['selesai','🎉 Tandai Selesai','tracker-btn-selesai']],
        ];
        $available = $next_steps[$cur_step] ?? [];
        foreach ($available as [$ns, $nlabel, $ncls]):
        ?>
        <button class="tracker-btn <?= $ncls ?>"
                onclick="updateTracking(<?= $id ?>,'<?= $ns ?>')">
          <?= $nlabel ?>
        </button>
        <?php endforeach; ?>
        <?php if (empty($available)): ?>
        <p style="font-size:12px;color:#9ca3af">Tidak ada aksi yang tersedia.</p>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ── UPDATE TRACKER (Admin) ── -->
    <?php if ($role === 'admin' && $cur_step === 'menunggu_verifikasi'): ?>
    <div style="margin-top:24px;padding:18px;background:#f0fdf4;border-radius:12px;border:1.5px dashed #86efac">
      <p style="font-size:13px;font-weight:700;color:#15803d;margin-bottom:12px">
        ✅ Verifikasi Laporan Ini
      </p>
      <button class="tracker-btn" style="background:#dcfce7;color:#14532d"
              onclick="updateTracking(<?= $id ?>,'terverifikasi')">
        ✅ Verifikasi &amp; Tugaskan Petugas
      </button>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══ ULASAN & SARAN PERBAIKAN DARI WARGA ══ -->
  <?php if ($lap['status'] === 'selesai'): ?>
  <div class="card mb-20" style="border: 1.5px solid #86efac; background: #f0fdf4">
    <div class="card-header" style="background: #e6fced; border-bottom: 1.5px solid #86efac">
      <span class="card-title" style="color: #14532d">💬 Umpan Balik & Saran Perbaikan Warga</span>
    </div>
    <div class="card-body">
      <?php if (!empty($lap['saran_warga'])): ?>
        <!-- Sudah Diisi -->
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px">
          <div style="font-size:20px; color:#f59e0b">
            <?php 
              $stars = intval($lap['rating_warga']);
              for ($i = 1; $i <= 5; $i++) {
                  echo $i <= $stars ? '⭐' : '☆';
              }
            ?>
          </div>
          <span style="font-size:12px; font-weight:700; color:#15803d; background:#dcfce7; padding:2px 8px; border-radius:20px">
            <?= $stars ?> / 5 Bintang
          </span>
        </div>
        <p style="font-size:13px; font-weight:600; color:#1f2937; margin:0">Ulasan/Saran Masyarakat Pelapor:</p>
        <p style="font-size:13px; color:#4b5563; font-style:italic; margin-top:6px; background:#fff; padding:12px; border-radius:8px; border:1px solid #d1fae5">
          "<?= htmlspecialchars($lap['saran_warga']) ?>"
        </p>
      <?php else: ?>
        <!-- Belum Diisi -->
        <?php if ($role === 'warga'): ?>
          <form method="POST" action="kirim_saran.php">
            <input type="hidden" name="id_laporan" value="<?= $lap['id'] ?>"/>
            <p style="font-size:12px; color:#15803d; margin:0 0 14px">Perbaikan jalan ini telah ditandai selesai. Mohon berikan penilaian dan saran untuk kualitas perbaikan kami!</p>
            
            <div class="form-group" style="margin-bottom:14px">
              <label class="field-label" style="color:#15803d">Penilaian Kinerja (Rating)</label>
              <div style="display:flex; gap:8px; font-size:24px; margin-top:6px" class="star-rating">
                <input type="hidden" name="rating" id="ratingInput" value="5"/>
                <?php for($i=1; $i<=5; $i++): ?>
                  <span onclick="setRating(<?= $i ?>)" id="star-<?= $i ?>" style="cursor:pointer; color:#f59e0b">⭐</span>
                <?php endfor; ?>
              </div>
            </div>
            
            <div class="form-group" style="margin-bottom:14px">
              <label class="field-label" style="color:#15803d">Saran & Masukan Perbaikan</label>
              <textarea name="saran" class="form-control textarea no-icon" rows="3" placeholder="Bagikan tanggapan Anda mengenai perbaikan jalan ini (cth: Aspal rata dan rapi, terima kasih!)..." required></textarea>
            </div>
            
            <button type="submit" class="btn" style="background:#16a34a; color:#fff; font-weight:700; border:none; padding:10px 20px; border-radius:10px; cursor:pointer">
              📤 Kirim Penilaian &amp; Saran
            </button>
          </form>
          
          <script>
          function setRating(val) {
            document.getElementById('ratingInput').value = val;
            for(let i=1; i<=5; i++) {
              const star = document.getElementById('star-'+i);
              if(i <= val) {
                star.textContent = '⭐';
              } else {
                star.textContent = '☆';
              }
            }
          }
          </script>
        <?php else: ?>
          <p style="font-size:13px; color:#78350f; font-style:italic; margin:0">Belum ada saran/ulasan perbaikan yang dikirim oleh warga pelapor.</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- ══ RIWAYAT PENANGANAN ══ -->
  <?php if (!empty($penanganan)): ?>
  <div class="card mb-20">
    <div class="card-header"><span class="card-title">📝 Log Penanganan</span></div>
    <div class="card-body">
      <div class="timeline">
        <?php foreach (array_reverse($penanganan) as $ph): ?>
        <div class="tl-item">
          <div class="tl-dot" style="background:<?= $ph['status_update']==='selesai'?'#16a34a':($ph['status_update']==='ditolak'?'#ef4444':'#2563eb') ?>"></div>
          <div class="tl-body">
            <?= badgeStatus(in_array($ph['status_update'],['selesai','ditolak','diproses'])?$ph['status_update']:'diproses') ?>
            <span style="font-size:11px;color:#9ca3af;margin-left:8px">
              <?= ucwords(str_replace('_',' ',$ph['status_update'])) ?>
            </span>
            <?php if ($ph['catatan']): ?>
            <p style="margin-top:6px;font-size:13px;color:#4b5563"><?= htmlspecialchars($ph['catatan']) ?></p>
            <?php endif; ?>
            <?php if ($ph['foto_penanganan']): ?>
            <img src="<?= BASE_URL ?>/assets/uploads/penanganan/<?= $ph['foto_penanganan'] ?>"
                 style="max-width:100%;border-radius:8px;margin-top:8px;max-height:140px;object-fit:cover" alt="Foto"/>
            <?php endif; ?>
            <small style="display:block;margin-top:6px;color:#9ca3af;font-size:11px">
              <?= $ph['petugas_nama'] ? '👷 '.htmlspecialchars($ph['petugas_nama']).' · ' : '' ?>
              📅 <?= tglIndo($ph['tgl_penanganan']) ?>
            </small>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- ══ MODAL UPDATE ADMIN ══ -->
<?php if ($role === 'admin'): ?>
<div class="modal-overlay" id="modalUpdate">
  <div class="modal-box">
    <div class="modal-hdr">
      <h5>Update Status Laporan</h5>
      <button class="close" onclick="closeModal('modalUpdate')">×</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/verifikasi.php" enctype="multipart/form-data">
      <input type="hidden" name="id_laporan" value="<?= $lap['id'] ?>"/>
      <input type="hidden" name="redirect" value="<?= BASE_URL ?>/warga/detail_laporan.php?id=<?= $lap['id'] ?>"/>
      <div class="modal-body">
        <div class="form-group" style="margin-bottom:14px">
          <label class="field-label">Status Baru</label>
          <select name="status" class="form-control no-icon" required>
            <?php foreach(['baru','diproses','selesai','ditolak'] as $s): ?>
            <option value="<?=$s?>" <?=$lap['status']===$s?'selected':''?>><?=ucfirst($s)?></option>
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
          <label class="field-label">Catatan</label>
          <textarea name="catatan" class="form-control textarea no-icon" rows="3" placeholder="Catatan penanganan..."></textarea>
        </div>
        <div class="form-group">
          <label class="field-label">Foto Penanganan</label>
          <input type="file" name="foto_penanganan" class="form-control no-icon" accept="image/*"/>
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" onclick="closeModal('modalUpdate')" class="btn-cancel">Batal</button>
        <button type="submit" class="btn btn-primary">💾 Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
$lat     = floatval($lap['latitude']);
$lng     = floatval($lap['longitude']);
$jdl_js  = addslashes($lap['judul']);
$extra_js = "<script>
window._mapCallback = function() {
  initDetailMap('mapDetail', $lat, $lng, '$jdl_js');
};
document.addEventListener('DOMContentLoaded', () => {
  if (typeof google !== 'undefined' && google.maps) {
    initDetailMap('mapDetail', $lat, $lng, '$jdl_js');
  }
});

async function updateTracking(lapId, statusDetail) {
  const btn = event.target;
  btn.disabled = true;
  btn.style.opacity = '.6';

  try {
    const fd = new FormData();
    fd.append('id_laporan', lapId);
    fd.append('status_detail', statusDetail);
    const BASE = document.querySelector('meta[name=base-url]').content;
    const res  = await fetch(BASE + '/api/update_tracking.php', { method:'POST', body:fd });
    const data = await res.json();

    if (data.ok) {
      showToast('✅ ' + getLabel(statusDetail));
      setTimeout(() => location.reload(), 1800);
    } else {
      alert('Gagal: ' + (data.msg || 'Terjadi kesalahan'));
      btn.disabled = false; btn.style.opacity = '1';
    }
  } catch(e) {
    alert('Koneksi error. Coba lagi.');
    btn.disabled = false; btn.style.opacity = '1';
  }
}

function getLabel(s) {
  const m = {
    terverifikasi:    'Laporan diverifikasi',
    menuju_lokasi:    'Petugas menuju lokasi',
    tiba_dilokasi:    'Petugas tiba di lokasi',
    proses_perbaikan: 'Perbaikan dimulai',
    selesai:          'Laporan selesai!',
    ditolak:          'Laporan ditolak',
  };
  return m[s] || s;
}

function showToast(msg) {
  const t = document.getElementById('notifToast');
  t.textContent = msg;
  t.style.display = 'block';
  setTimeout(() => { t.style.display = 'none'; }, 3000);
}
</script>";
include '../includes/footer.php';
?>
