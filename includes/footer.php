<?php // includes/footer.php ?>
<?php if (isLoggedIn()): ?>
  </main>
</div><!-- /main-wrap -->
<?php endif; ?>

<!-- Google Maps + Places API -->
<script>
function initGoogleMaps() {
  if (typeof window._mapCallback === 'function') {
    window._mapCallback();
    window._mapCallback = null;
  }
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDVVuH6HRqZauOv8bvoaLop13GHMeq0gZw&libraries=places&callback=initGoogleMaps&loading=async" async defer></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (!empty($extra_js)) echo $extra_js; ?>

<!-- Footer credit -->
<?php if (isLoggedIn()): ?>
<div style="text-align:center;font-size:11px;color:#9ca3af;padding:12px 0;border-top:1px solid #f0f0f0;margin-top:8px">
  JalanAnku (SIMOJA) &copy; 2026 &nbsp;·&nbsp; Dibuat oleh <b>Jesika Amelia</b> – NIM 24416257201033
</div>

<!-- Maskot Interaktif Joni (SIMOJA) -->
<?php
$mascot_link = BASE_URL . '/chat.php';
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'warga' || $_SESSION['role'] === 'petugas') {
        $mascot_link = BASE_URL . '/chat.php?contact_id=1'; // Chat dengan Admin (User ID 1)
    } else {
        $mascot_link = BASE_URL . '/chat.php?contact_id=3'; // Admin chat dengan Petugas Aqila (User ID 3)
    }
}
?>
<a href="<?= $mascot_link ?>" class="joni-mascot" title="Klik untuk Chat Langsung">
  <div class="joni-bubble" id="joniBubbleFooter">Halo! Klik saya untuk chat langsung dengan <?= ($_SESSION['role'] === 'admin') ? 'Petugas' : 'Admin' ?>!</div>
  <div class="joni-avatar">👷‍♂️</div>
</a>

<script>
// Sapaan otomatis setelah 3 detik
setTimeout(() => {
  const bubble = document.getElementById('joniBubbleFooter');
  if (bubble) {
    bubble.classList.add('pop-active');
    setTimeout(() => bubble.classList.remove('pop-active'), 6000);
  }
}, 3000);
</script>
<?php endif; ?>
</body>
</html>
