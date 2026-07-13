<?php
session_start();
require_once '../config/database.php';
requireLogin();
$page_title = 'Peta Laporan';
include '../includes/header.php';
?>
<div class="card" style="height:calc(100vh - 160px)">
  <div class="card-header">
    <span class="card-title">🗺 Peta Interaktif Sebaran Laporan</span>
    <div class="map-legend">
      <span class="legend-dot"><span class="dot dot-red"></span>Baru</span>
      <span class="legend-dot"><span class="dot dot-orange"></span>Diproses</span>
      <span class="legend-dot"><span class="dot dot-green"></span>Selesai</span>
      <span class="legend-dot"><span class="dot dot-grey"></span>Ditolak</span>
    </div>
  </div>
  <div id="mapFull" style="height:calc(100% - 54px)"></div>
</div>
<?php
$extra_js = '<script>window._mapCallback = () => initFullMap("mapFull"); document.addEventListener("DOMContentLoaded", () => { if(typeof google !== "undefined") initFullMap("mapFull"); });</script>';
include '../includes/footer.php';
?>
