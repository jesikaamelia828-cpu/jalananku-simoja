<?php
session_start();
require_once '../config/database.php';
requireLogin();
$page_title = 'Buat Laporan Baru';

$success    = false;
$laporan_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul     = trim($_POST['judul']         ?? '');
    $deskripsi = trim($_POST['deskripsi']     ?? '');
    $id_kat    = intval($_POST['id_kategori'] ?? 0) ?: null;
    $lat       = floatval($_POST['latitude']  ?? -6.3052);
    $lng       = floatval($_POST['longitude'] ?? 107.3193);
    $alamat    = trim($_POST['alamat']        ?? '');
    $uid       = intval($_SESSION['user_id']);
    $foto      = uploadFile($_FILES['foto'] ?? [], 'laporan');

    if (!$judul) {
        $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Judul laporan wajib diisi.'];
    } elseif (!$alamat) {
        $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Alamat/lokasi wajib diisi atau pilih di peta.'];
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO tb_laporan
             (id_pengguna,id_kategori,judul,deskripsi,foto,latitude,longitude,alamat,status_detail)
             VALUES (?,?,?,?,?,?,?,?,'menunggu_verifikasi')"
        );
        if (!$stmt) {
            $_SESSION['flash'][] = ['type'=>'danger','msg'=>'DB error: '.$conn->error];
        } else {
            $stmt->bind_param('iisssdds', $uid,$id_kat,$judul,$deskripsi,$foto,$lat,$lng,$alamat);
            if ($stmt->execute()) {
                $lid = $conn->insert_id;
                $laporan_id = $lid;
                $success    = true;

                // Notif ke semua admin
                notifAdmin($conn, $lid,
                    "📋 Laporan baru masuk dari ".htmlspecialchars($_SESSION['nama']).
                    ": \"$judul\" – $alamat. Segera verifikasi!"
                );
                // Notif ke semua petugas lapangan
                notifSemuaPetugas($conn, $lid,
                    "📋 Ada laporan jalan rusak baru masuk: \"$judul\" – $alamat. Siap ditugaskan!"
                );
                // Notif konfirmasi ke warga
                notifWarga($conn, $uid, $lid,
                    "✅ Laporan Anda \"$judul\" telah dikirim dan menunggu verifikasi admin."
                );
            } else {
                $_SESSION['flash'][] = ['type'=>'danger','msg'=>'Gagal simpan: '.$stmt->error];
            }
            $stmt->close();
        }
    }
}

$kategori = $conn->query("SELECT * FROM tb_kategori ORDER BY id")->fetch_all(MYSQLI_ASSOC);
include '../includes/header.php';
?>

<!-- SUCCESS OVERLAY -->
<?php if ($success): ?>
<div class="success-overlay" id="successOverlay">
  <div class="success-card">
    <div style="font-size:4rem;margin-bottom:16px;animation:bounceIn .5s ease">✅</div>
    <h4>Laporan Berhasil Terkirim!</h4>
    <p>Admin sudah mendapat notifikasi dan akan segera memproses laporan Anda.</p>
    <?php if ($laporan_id): ?>
    <div class="success-id-box">
      📌 ID Laporan: <strong>#L<?= str_pad($laporan_id,3,'0',STR_PAD_LEFT) ?></strong>
    </div>
    <?php endif; ?>
    <p class="success-note">🔔 Anda akan mendapat notifikasi di setiap update progress.</p>
    <div class="success-btns">
      <a href="index.php"    class="sbtn sbtn-primary">🏠 Kembali ke Beranda</a>
      <a href="riwayat.php"  class="sbtn sbtn-outline">📋 Lihat Progres Laporan</a>
    </div>
  </div>
</div>
<style>
.success-overlay{position:fixed;inset:0;background:rgba(10,20,40,.6);z-index:9999;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
.success-card{background:#fff;border-radius:24px;padding:44px 36px;text-align:center;max-width:440px;width:92%;box-shadow:0 24px 64px rgba(0,0,0,.25);animation:popIn .35s cubic-bezier(.175,.885,.32,1.275)}
@keyframes popIn{from{transform:scale(.85);opacity:0}to{transform:scale(1);opacity:1}}
@keyframes bounceIn{0%{transform:scale(0)}60%{transform:scale(1.2)}100%{transform:scale(1)}}
.success-card h4{color:#14532d;font-size:1.35rem;font-weight:700;margin-bottom:8px}
.success-card p{color:#4b5563;font-size:.9rem;margin-bottom:6px}
.success-id-box{display:inline-block;background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:10px;padding:8px 20px;color:#1e40af;font-size:.95rem;margin:10px 0}
.success-note{font-size:.8rem!important;color:#9ca3af!important;margin-bottom:20px!important}
.success-btns{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.sbtn{display:inline-flex;align-items:center;gap:6px;padding:11px 20px;border-radius:10px;font-weight:600;font-size:.9rem;text-decoration:none;transition:all .2s}
.sbtn-primary{background:linear-gradient(135deg,#1e3a8a,#2563eb);color:#fff}.sbtn-primary:hover{opacity:.9;color:#fff}
.sbtn-outline{background:#f0f9ff;color:#0369a1;border:1.5px solid #bae6fd}.sbtn-outline:hover{background:#e0f2fe;color:#0369a1}
</style>
<?php endif; ?>

<div class="form-page">
<div class="card">
  <div class="card-header">
    <span class="card-title">📝 Formulir Laporan Kerusakan Jalan</span>
  </div>
  <div class="card-body">
  <form method="POST" enctype="multipart/form-data" id="formLaporan">

    <!-- Judul + Kategori -->
    <div class="form-row" style="margin-bottom:16px">
      <div>
        <label class="field-label">Judul Laporan <span class="req">*</span></label>
        <input type="text" name="judul" class="form-control no-icon"
               placeholder="Cth: Jalan berlubang di Jl. Sudirman depan RSUD"
               value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>" required/>
      </div>
      <div>
        <label class="field-label">Kategori Kerusakan</label>
        <select name="id_kategori" class="form-control">
          <option value="">-- Pilih Kategori --</option>
          <?php foreach ($kategori as $k): ?>
          <option value="<?= $k['id'] ?>"
            <?= (isset($_POST['id_kategori']) && $_POST['id_kategori']==$k['id'])? 'selected':'' ?>>
            <?= htmlspecialchars($k['nama_kategori']) ?> – <?= htmlspecialchars($k['deskripsi']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Deskripsi -->
    <div style="margin-bottom:16px">
      <label class="field-label">Deskripsi Kerusakan</label>
      <textarea name="deskripsi" class="form-control textarea no-icon" rows="3"
                placeholder="Jelaskan kondisi kerusakan (ukuran lubang, panjang retakan, bahaya yang ditimbulkan...)"><?=
        htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
    </div>

    <!-- Foto -->
    <div style="margin-bottom:16px">
      <label class="field-label">📷 Foto Kerusakan <span style="color:#9ca3af;font-weight:400">(opsional, maks 16MB)</span></label>
      <div class="upload-zone" id="uploadZone" onclick="document.getElementById('fotoInput').click()">
        <div class="u-icon">📷</div>
        <p>Klik untuk upload foto atau drag &amp; drop</p>
        <small style="color:#9E9E9E">Format: JPG, PNG, WebP</small>
        <img id="previewImg" class="preview-img" alt="Preview"/>
      </div>
      <input type="file" name="foto" id="fotoInput" accept="image/jpeg,image/png,image/webp,image/gif" hidden/>
    </div>

    <!-- PETA dengan zoom + search + input manual -->
    <div style="margin-bottom:16px">
      <label class="field-label">📍 Lokasi Kerusakan <span class="req">*</span></label>

      <!-- Search bar di atas peta -->
      <div style="position:relative;margin-bottom:8px">
        <input type="text" id="mapSearch"
               style="width:100%;padding:9px 14px 9px 36px;border:1.5px solid #e5e7eb;border-radius:10px;font-size:13px;box-sizing:border-box"
               placeholder="🔍 Cari nama jalan di Karawang... (Cth: Jl. Sudirman Karawang)"/>
        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:14px">🔍</span>
      </div>

      <!-- Peta -->
      <div id="mapPick" style="height:320px;border-radius:12px;border:1.5px solid #e5e7eb;overflow:hidden"></div>

      <!-- Hint -->
      <p style="font-size:11px;color:#9ca3af;margin:6px 0 10px">
        💡 Klik peta untuk menandai lokasi, atau cari nama jalan di kotak pencarian di atas. Peta bisa dizoom dengan scroll.
      </p>

      <!-- Input alamat manual / auto dari peta -->
      <label class="field-label">Alamat Lengkap <span class="req">*</span></label>
      <input type="text" name="alamat" id="alamat" class="form-control no-icon"
             placeholder="Nama jalan, nomor, RT/RW, kelurahan, kecamatan, Karawang"
             value="<?= htmlspecialchars($_POST['alamat'] ?? '') ?>" required/>
      <span style="font-size:11px;color:#6b7280">Alamat terisi otomatis saat klik peta, atau ketik manual di sini.</span>

      <!-- Hidden lat/lng -->
      <input type="hidden" name="latitude"  id="lat" value="<?= $_POST['latitude']  ?? '-6.3052' ?>"/>
      <input type="hidden" name="longitude" id="lng" value="<?= $_POST['longitude'] ?? '107.3193' ?>"/>
    </div>

    <div class="form-actions">
      <a href="index.php" class="btn-cancel">Batal</a>
      <button type="submit" class="btn btn-primary">📤 Kirim Laporan</button>
    </div>
  </form>
  </div>
</div>
</div>

<?php
$extra_js = '<script>
// Inisialisasi peta dengan zoom + search + autocomplete
window._mapCallback = function() {
  initPickMapFull("mapPick","lat","lng","alamat","mapSearch");
};
document.addEventListener("DOMContentLoaded", () => {
  initUploadPreview("fotoInput","previewImg","uploadZone");
  if (typeof google !== "undefined" && google.maps) {
    initPickMapFull("mapPick","lat","lng","alamat","mapSearch");
  }
});
</script>';
include '../includes/footer.php';
?>
