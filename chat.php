<?php
session_start();
require_once 'config/database.php';
requireLogin();

$my_id = intval($_SESSION['user_id']);
$role  = $_SESSION['role'];
$page_title = 'Chat & Telepon';

// 1. Ambil kontak sesuai role
$contacts = [];

if ($role === 'admin') {
    // Admin bisa chat dengan semua petugas dan semua warga
    $db_petugas = $conn->query("
        SELECT pg.id, pg.nama, pg.email, pg.no_hp, 'petugas' AS contact_role, pt.jabatan, pt.wilayah
        FROM tb_petugas pt
        JOIN tb_pengguna pg ON pt.id_pengguna = pg.id
        ORDER BY pg.nama ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $db_warga = $conn->query("
        SELECT pg.id, pg.nama, pg.email, pg.no_hp, 'warga' AS contact_role, '' AS jabatan, '' AS wilayah
        FROM tb_pengguna pg
        WHERE pg.role = 'warga'
        ORDER BY pg.nama ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $contacts = array_merge($db_petugas, $db_warga);
} 

elseif ($role === 'petugas') {
    // Petugas bisa chat dengan Admin dan Warga yang laporannya ditugaskan kepadanya
    $db_admins = $conn->query("
        SELECT id, nama, email, no_hp, 'admin' AS contact_role, 'Dinas PU' AS jabatan, 'Kantor Pusat' AS wilayah
        FROM tb_pengguna
        WHERE role = 'admin'
        ORDER BY nama ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $db_warga = $conn->query("
        SELECT DISTINCT pg.id, pg.nama, pg.email, pg.no_hp, 'warga' AS contact_role, '' AS jabatan, '' AS wilayah
        FROM tb_pengguna pg
        JOIN tb_laporan l ON l.id_pengguna = pg.id
        JOIN tb_penanganan ph ON ph.id_laporan = l.id
        JOIN tb_petugas pt ON ph.id_petugas = pt.id
        WHERE pt.id_pengguna = $my_id
        ORDER BY pg.nama ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $contacts = array_merge($db_admins, $db_warga);
} 

else {
    // Warga bisa chat dengan Admin dan Petugas yang ditugaskan menangani laporannya
    $db_admins = $conn->query("
        SELECT id, nama, email, no_hp, 'admin' AS contact_role, 'Dinas PU' AS jabatan, 'Kantor Pusat' AS wilayah
        FROM tb_pengguna
        WHERE role = 'admin'
        ORDER BY nama ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $db_petugas = $conn->query("
        SELECT DISTINCT pg.id, pg.nama, pg.email, pg.no_hp, 'petugas' AS contact_role, pt.jabatan, pt.wilayah
        FROM tb_petugas pt
        JOIN tb_pengguna pg ON pt.id_pengguna = pg.id
        JOIN tb_penanganan ph ON ph.id_petugas = pt.id
        JOIN tb_laporan l ON ph.id_laporan = l.id
        WHERE l.id_pengguna = $my_id
        ORDER BY pg.nama ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $contacts = array_merge($db_admins, $db_petugas);
}

// 2. Tentukan kontak aktif jika dilewatkan parameter GET
$active_contact_id = intval($_GET['contact_id'] ?? 0);
$active_contact = null;

if ($active_contact_id) {
    foreach ($contacts as $c) {
        if ($c['id'] === $active_contact_id) {
            $active_contact = $c;
            break;
        }
    }
    // Jika tidak ada di daftar kontak terfilter, cari langsung di database
    if (!$active_contact) {
        $db_check = $conn->query("
            SELECT pg.id, pg.nama, pg.email, pg.no_hp, pg.role AS contact_role
            FROM tb_pengguna pg
            WHERE pg.id = $active_contact_id
        ")->fetch_assoc();
        if ($db_check) {
            $active_contact = $db_check;
        }
    }
}

// Tambahkan stylesheet khusus chat
include 'includes/header.php';
?>

<style>
/* ── Layout Chat ── */
.chat-container {
  display: flex;
  height: calc(100vh - 120px);
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 4px 24px rgba(0,0,0,0.06);
  border: 1.5px solid #E5E7EB;
  overflow: hidden;
  margin-top: 10px;
}

/* ── Panel Kiri (Daftar Kontak) ── */
.chat-sidebar {
  width: 320px;
  border-right: 1.5px solid #E5E7EB;
  display: flex;
  flex-direction: column;
  background: #F9FAFB;
}
.sidebar-header {
  padding: 18px;
  background: #fff;
  border-bottom: 1.5px solid #E5E7EB;
  font-weight: 800;
  color: #1E3A6E;
  font-size: 15px;
}
.search-box {
  padding: 12px;
  background: #F3F4F6;
  border-bottom: 1.5px solid #E5E7EB;
}
.search-box input {
  width: 100%;
  padding: 8px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px;
  box-sizing: border-box;
}
.contact-list {
  flex: 1;
  overflow-y: auto;
}
.contact-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 18px;
  cursor: pointer;
  border-bottom: 1px solid #F3F4F6;
  transition: all 0.2s;
  text-decoration: none;
  color: inherit;
}
.contact-item:hover {
  background: #EEF2FF;
}
.contact-item.active {
  background: #E0E7FF;
  border-left: 4px solid #2962FF;
}
.contact-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #2962FF;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 14px;
}
.contact-avatar.petugas { background: #FF9100; }
.contact-avatar.admin { background: #D32F2F; }

.contact-info {
  flex: 1;
}
.contact-name {
  font-weight: 700;
  font-size: 13px;
  color: #111827;
  margin-bottom: 2px;
}
.contact-sub {
  font-size: 11px;
  color: #6B7280;
}
.role-badge {
  display: inline-block;
  padding: 2px 6px;
  font-size: 9px;
  font-weight: 700;
  border-radius: 4px;
  text-transform: uppercase;
}
.role-badge.admin { background: #FFEBEE; color: #C62828; }
.role-badge.petugas { background: #FFF3E0; color: #E65100; }
.role-badge.warga { background: #E8F5E9; color: #2E7D32; }

/* ── Panel Kanan (Jendela Chat) ── */
.chat-window {
  flex: 1;
  display: flex;
  flex-direction: column;
  background: #fff;
}
.chat-header {
  padding: 16px 20px;
  background: #fff;
  border-bottom: 1.5px solid #E5E7EB;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.chat-body {
  flex: 1;
  padding: 20px;
  overflow-y: auto;
  background: #F3F4F6;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.chat-footer {
  padding: 14px 20px;
  background: #fff;
  border-top: 1.5px solid #E5E7EB;
  display: flex;
  align-items: center;
  gap: 12px;
}
.chat-input {
  flex: 1;
  padding: 10px 14px;
  border: 1.5px solid #E5E7EB;
  border-radius: 12px;
  font-size: 13px;
  outline: none;
}
.btn-send {
  background: #2962FF;
  color: #fff;
  border: none;
  padding: 10px 18px;
  border-radius: 12px;
  font-weight: 700;
  font-size: 13px;
  cursor: pointer;
  transition: opacity 0.2s;
}
.btn-send:hover { opacity: 0.9; }

/* Bubble Chat */
.bubble {
  max-width: 65%;
  padding: 10px 14px;
  border-radius: 14px;
  font-size: 13px;
  line-height: 1.5;
  position: relative;
}
.bubble.me {
  background: #2962FF;
  color: #fff;
  align-self: flex-end;
  border-bottom-right-radius: 2px;
}
.bubble.other {
  background: #fff;
  color: #1F2937;
  align-self: flex-start;
  border-bottom-left-radius: 2px;
  border: 1px solid #E5E7EB;
}
.bubble-time {
  font-size: 9px;
  color: rgba(255,255,255,0.7);
  text-align: right;
  margin-top: 4px;
}
.bubble.other .bubble-time {
  color: #9CA3AF;
}

/* Call Buttons */
.call-actions {
  display: flex;
  gap: 8px;
}
.btn-call {
  background: #E8F5E9;
  color: #2E7D32;
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 16px;
  transition: all 0.2s;
}
.btn-call:hover {
  background: #C8E6C9;
}
.btn-call.whatsapp {
  background: #E8F8F5;
  color: #117A65;
  text-decoration: none;
}
.btn-call.whatsapp:hover {
  background: #D1F2EB;
}

/* ── OVERLAY VOIP SIMULATION ── */
.voip-overlay {
  position: fixed;
  inset: 0;
  background: radial-gradient(circle, #1F2937 0%, #111827 100%);
  z-index: 10000;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: #fff;
  display: none; /* Hidden by default */
}
.voip-avatar {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  background: #4F46E5;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 40px;
  font-weight: 800;
  margin-bottom: 20px;
  box-shadow: 0 0 0 8px rgba(79, 70, 229, 0.2);
  animation: pulse-avatar 2s infinite;
}
@keyframes pulse-avatar {
  0% { box-shadow: 0 0 0 0px rgba(79, 70, 229, 0.4); }
  70% { box-shadow: 0 0 0 20px rgba(79, 70, 229, 0); }
  100% { box-shadow: 0 0 0 0px rgba(79, 70, 229, 0); }
}
.voip-name {
  font-size: 24px;
  font-weight: 800;
  margin-bottom: 8px;
}
.voip-status {
  font-size: 14px;
  color: #9CA3AF;
  margin-bottom: 40px;
}
.voip-waves {
  display: flex;
  gap: 6px;
  height: 40px;
  align-items: center;
  margin-bottom: 60px;
}
.wave {
  width: 4px;
  height: 8px;
  background: #10B981;
  border-radius: 2px;
  animation: wave-anim 1.2s ease-in-out infinite;
}
.wave:nth-child(2) { animation-delay: 0.15s; }
.wave:nth-child(3) { animation-delay: 0.3s; }
.wave:nth-child(4) { animation-delay: 0.45s; }
.wave:nth-child(5) { animation-delay: 0.6s; }
@keyframes wave-anim {
  0%, 100% { height: 8px; }
  50% { height: 35px; }
}
.voip-btn-hangup {
  background: #EF4444;
  color: #fff;
  border: none;
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  cursor: pointer;
  box-shadow: 0 8px 24px rgba(239, 68, 68, 0.4);
  transition: transform 0.2s;
}
.voip-btn-hangup:hover { transform: scale(1.1); }
</style>

<div class="chat-container">
  <!-- Daftar Kontak (Kiri) -->
  <div class="chat-sidebar">
    <div class="sidebar-header">💬 Kontak Percakapan</div>
    <div class="search-box">
      <input type="text" id="contactSearch" placeholder="Cari nama kontak..." onkeyup="filterContacts()"/>
    </div>
    <div class="contact-list">
      <?php foreach ($contacts as $c): 
        $role_class = $c['contact_role'];
        $initials = strtoupper(substr($c['nama'], 0, 2));
      ?>
      <a href="?contact_id=<?= $c['id'] ?>" class="contact-item <?= ($active_contact_id === $c['id']) ? 'active' : '' ?>">
        <div class="contact-avatar <?= $role_class ?>"><?= $initials ?></div>
        <div class="contact-info">
          <div class="contact-name"><?= htmlspecialchars($c['nama']) ?></div>
          <div class="contact-sub">
            <span class="role-badge <?= $role_class ?>"><?= $role_class ?></span>
            <?= $c['jabatan'] ? '· ' . htmlspecialchars($c['jabatan']) : '' ?>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
      <?php if (empty($contacts)): ?>
      <p style="padding:20px;text-align:center;color:#9E9E9E;font-size:12px">Belum ada kontak aktif.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Jendela Chat (Kanan) -->
  <div class="chat-window">
    <?php if ($active_contact): ?>
      <!-- Header Chat -->
      <div class="chat-header">
        <div>
          <div style="font-weight:800;font-size:15px;color:#1E3A6E"><?= htmlspecialchars($active_contact['nama']) ?></div>
          <div style="font-size:11px;color:#10B981;display:flex;align-items:center;gap:4px">
            <span style="width:6px;height:6px;background:#10B981;border-radius:50%"></span> 
            <?= ucfirst($active_contact['contact_role']) ?>
          </div>
        </div>
        
        <div class="call-actions">
          <!-- WhatsApp Link -->
          <?php if (!empty($active_contact['no_hp'])): ?>
            <?php 
              $phone = preg_replace('/[^0-9]/', '', $active_contact['no_hp']);
              if (strpos($phone, '0') === 0) {
                  $phone = '62' . substr($phone, 1);
              }
            ?>
            <a href="https://wa.me/<?= $phone ?>" target="_blank" class="btn-call whatsapp" title="Hubungi via WhatsApp">
              💬
            </a>
            <a href="tel:<?= $active_contact['no_hp'] ?>" class="btn-call" title="Panggilan Seluler">
              📞
            </a>
          <?php endif; ?>
          
          <!-- Virtual VoIP Call -->
          <button class="btn-call" onclick="startVoipCall('<?= htmlspecialchars(addslashes($active_contact['nama'])) ?>')" title="Panggilan VoIP Virtual (Wow Effect)">
            📞 VoIP
          </button>
        </div>
      </div>
      
      <!-- Body Chat -->
      <div class="chat-body" id="chatBody">
        <!-- Chat bubbles akan dimuat via AJAX -->
      </div>
      
      <!-- Footer Chat -->
      <form id="chatForm" onsubmit="sendMessage(event)">
        <div class="chat-footer">
          <input type="text" id="msgInput" class="chat-input" placeholder="Ketik pesan Anda di sini..." autocomplete="off" required/>
          <button type="submit" class="btn-send">KIRIM</button>
        </div>
      </form>
    <?php else: ?>
      <!-- Placeholder Kosong -->
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#9CA3AF;background:#F9FAFB">
        <span style="font-size:4.5rem;margin-bottom:14px">💬</span>
        <h4 style="color:#4B5563;font-weight:700">Selamat Datang di Obrolan</h4>
        <p style="font-size:13px;max-width:320px;text-align:center;margin-top:6px">Silakan pilih salah satu kontak di sisi kiri untuk memulai chat dan telepon.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- VoIP Simulation Overlay -->
<div class="voip-overlay" id="voipOverlay">
  <div class="voip-avatar" id="voipAvatar">📞</div>
  <div class="voip-name" id="voipName">Nama Kontak</div>
  <div class="voip-status" id="voipStatus">Menghubungi...</div>
  <div class="voip-waves">
    <div class="wave"></div>
    <div class="wave"></div>
    <div class="wave"></div>
    <div class="wave"></div>
    <div class="wave"></div>
  </div>
  <button class="voip-btn-hangup" onclick="endVoipCall()">Hang Up 📞</button>
</div>

<!-- Web Audio API untuk membunyikan simulasi panggilan secara dinamis -->
<script>
// Filter Kontak
function filterContacts() {
  const query = document.getElementById('contactSearch').value.toLowerCase();
  document.querySelectorAll('.contact-item').forEach(item => {
    const name = item.querySelector('.contact-name').textContent.toLowerCase();
    if (name.includes(query)) {
      item.style.display = 'flex';
    } else {
      item.style.display = 'none';
    }
  });
}

<?php if ($active_contact): ?>
const contactId = <?= $active_contact['id'] ?>;
let chatTimer = null;
let lastChatCount = 0;

async function loadMessages() {
  try {
    const res = await fetch(`api/chat_handler.php?action=get&contact_id=${contactId}`);
    const resData = await res.json();
    if (resData.ok) {
      const chatBody = document.getElementById('chatBody');
      let html = '';
      let curDate = '';
      
      resData.data.forEach(ch => {
        // Tampilkan divider tanggal jika ganti hari
        if (ch.tgl_indo !== curDate) {
          curDate = ch.tgl_indo;
          html += `<div style="text-align:center;margin:10px 0;font-size:11px;color:#6B7280;background:#E5E7EB;padding:4px 10px;border-radius:20px;align-self:center">${curDate}</div>`;
        }
        
        const side = ch.is_me ? 'me' : 'other';
        html += `
          <div class="bubble ${side}">
            <div>${ch.pesan}</div>
            <div class="bubble-time">${ch.waktu}</div>
          </div>
        `;
      });
      
      // Update UI dan scroll ke bawah jika ada pesan baru
      const hasNewMessage = resData.data.length > lastChatCount;
      chatBody.innerHTML = html || `<p style="text-align:center;color:#9CA3AF;font-size:12px;margin-top:20px">Belum ada percakapan. Mulai kirim pesan sekarang!</p>`;
      
      if (hasNewMessage) {
        chatBody.scrollTop = chatBody.scrollHeight;
      }
      lastChatCount = resData.data.length;
    }
  } catch (e) {
    console.error('Gagal mengambil pesan', e);
  }
}

async function sendMessage(e) {
  e.preventDefault();
  const input = document.getElementById('msgInput');
  const msg = input.value.trim();
  if (!msg) return;
  
  input.value = '';
  
  try {
    const fd = new FormData();
    fd.append('penerima_id', contactId);
    fd.append('pesan', msg);
    
    const res = await fetch('api/chat_handler.php?action=send', {
      method: 'POST',
      body: fd
    });
    const resData = await res.json();
    if (resData.ok) {
      loadMessages();
    } else {
      alert('Gagal mengirim pesan: ' + resData.msg);
    }
  } catch (err) {
    alert('Koneksi error');
  }
}

// Polling pesan setiap 3 detik
document.addEventListener('DOMContentLoaded', () => {
  loadMessages();
  chatTimer = setInterval(loadMessages, 3000);
});
<?php endif; ?>

/* ── SIMULASI TELEPON VOIP ── */
let audioCtx = null;
let ringOsc = null;
let ringGain = null;
let ringInterval = null;
let voipTimer = null;
let seconds = 0;

function startVoipCall(contactName) {
  const overlay = document.getElementById('voipOverlay');
  overlay.style.display = 'flex';
  document.getElementById('voipName').textContent = contactName;
  document.getElementById('voipStatus').textContent = 'Menghubungi...';
  
  const initials = contactName.substring(0, 2).toUpperCase();
  document.getElementById('voipAvatar').textContent = initials;
  
  // Memulai suara berdering (Web Audio API)
  playRingtone();
  
  // Transisi Status Panggilan
  let phase = 0;
  voipTimer = setInterval(() => {
    phase++;
    if (phase === 2) {
      document.getElementById('voipStatus').textContent = 'Berdering...';
    } else if (phase === 5) {
      // Panggilan terhubung
      stopRingtone();
      document.getElementById('voipStatus').textContent = 'Tersambung (00:00)';
      startCallTimer();
    }
  }, 1000);
}

function playRingtone() {
  try {
    // Inisialisasi Audio Context
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    
    const ring = () => {
      if (!audioCtx) return;
      
      // Bunyikan 2 sine wave bersamaan untuk suara telepon ASLI
      const osc1 = audioCtx.createOscillator();
      const osc2 = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      
      osc1.frequency.value = 400; // Hz
      osc2.frequency.value = 450; // Hz
      
      osc1.connect(gain);
      osc2.connect(gain);
      gain.connect(audioCtx.destination);
      
      gain.gain.setValueAtTime(0, audioCtx.currentTime);
      gain.gain.linearRampToValueAtTime(0.1, audioCtx.currentTime + 0.1);
      gain.gain.setValueAtTime(0.1, audioCtx.currentTime + 1.5);
      gain.gain.linearRampToValueAtTime(0, audioCtx.currentTime + 1.8);
      
      osc1.start(audioCtx.currentTime);
      osc2.start(audioCtx.currentTime);
      osc1.stop(audioCtx.currentTime + 2.0);
      osc2.stop(audioCtx.currentTime + 2.0);
    };
    
    // Bunyikan ringtone setiap 3.5 detik
    ring();
    ringInterval = setInterval(ring, 3500);
  } catch (e) {
    console.log('Web Audio API ditolak browser karena interaksi user');
  }
}

function stopRingtone() {
  if (ringInterval) {
    clearInterval(ringInterval);
    ringInterval = null;
  }
}

function startCallTimer() {
  seconds = 0;
  voipTimer = setInterval(() => {
    seconds++;
    const m = String(Math.floor(seconds / 60)).padStart(2, '0');
    const s = String(seconds % 60).padStart(2, '0');
    document.getElementById('voipStatus').textContent = `Tersambung (${m}:${s})`;
  }, 1000);
}

function endVoipCall() {
  stopRingtone();
  if (voipTimer) {
    clearInterval(voipTimer);
    voipTimer = null;
  }
  if (audioCtx) {
    audioCtx.close();
    audioCtx = null;
  }
  document.getElementById('voipOverlay').style.display = 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
