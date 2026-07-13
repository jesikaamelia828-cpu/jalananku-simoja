<?php
session_start();
require_once '../config/database.php';
requireRole('admin');
$page_title = 'Statistik Laporan';

$semua   = $conn->query("SELECT l.status, k.nama_kategori, DATE_FORMAT(l.created_at,'%b') bln
                          FROM tb_laporan l LEFT JOIN tb_kategori k ON l.id_kategori=k.id")->fetch_all(MYSQLI_ASSOC);

$per_status = $per_kat = $per_bln = [];
foreach ($semua as $r) {
    $per_status[$r['status']] = ($per_status[$r['status']] ?? 0) + 1;
    $k = $r['nama_kategori'] ?: 'Lainnya';
    $per_kat[$k] = ($per_kat[$k] ?? 0) + 1;
    $per_bln[$r['bln']] = ($per_bln[$r['bln']] ?? 0) + 1;
}
$total = count($semua);

$bln_order = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
$bln_vals  = array_map(fn($b) => $per_bln[$b] ?? 0, $bln_order);

include '../includes/header.php';
?>

<div class="stats-row" style="margin-bottom:20px">
  <div class="stat-card blue"><div class="stat-icon">📋</div><div><div class="stat-label">Total Laporan</div><div class="stat-val"><?=$total?></div></div></div>
  <div class="stat-card green"><div class="stat-icon">✅</div><div><div class="stat-label">Selesai</div><div class="stat-val"><?=$per_status['selesai']??0?></div></div></div>
  <div class="stat-card orange"><div class="stat-icon">🔧</div><div><div class="stat-label">Diproses</div><div class="stat-val"><?=$per_status['diproses']??0?></div></div></div>
  <div class="stat-card red"><div class="stat-icon">🆕</div><div><div class="stat-label">Baru</div><div class="stat-val"><?=$per_status['baru']??0?></div></div></div>
</div>

<div class="row-2 mb-20">
  <div class="card">
    <div class="card-header"><span class="card-title">📈 Laporan per Bulan</span></div>
    <div class="card-body" style="height:260px"><canvas id="chartBulan"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title">🥧 Distribusi Status</span></div>
    <div class="card-body" style="height:260px"><canvas id="chartStatus"></canvas></div>
  </div>
</div>
<div class="card mb-20">
  <div class="card-header"><span class="card-title">📊 Laporan per Kategori</span></div>
  <div class="card-body" style="height:240px"><canvas id="chartKat"></canvas></div>
</div>

<?php
$bln_json   = json_encode(['labels'=>$bln_order,'values'=>$bln_vals]);
$status_json= json_encode($per_status);
$kat_json   = json_encode($per_kat);
$extra_js   = "<script>
document.addEventListener('DOMContentLoaded',()=>{
  const bd=$bln_json, sd=$status_json, kd=$kat_json;
  loadChartJS(()=>{
    new Chart(document.getElementById('chartBulan'),{type:'bar',data:{labels:bd.labels,datasets:[{data:bd.values,backgroundColor:'#2962FF',borderRadius:6}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true},x:{grid:{display:false}}}}});
    new Chart(document.getElementById('chartStatus'),{type:'doughnut',data:{labels:Object.keys(sd),datasets:[{data:Object.values(sd),backgroundColor:['#C62828','#E65100','#2E7D32','#9E9E9E'],borderWidth:3,borderColor:'#fff'}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}});
    new Chart(document.getElementById('chartKat'),{type:'bar',data:{labels:Object.keys(kd),datasets:[{data:Object.values(kd),backgroundColor:['#2962FF','#E65100','#2E7D32','#C62828','#00897B'],borderRadius:6}]},options:{responsive:true,maintainAspectRatio:false,indexAxis:'y',plugins:{legend:{display:false}},scales:{x:{beginAtZero:true}}}});
  });
});
</script>";
include '../includes/footer.php';
?>
