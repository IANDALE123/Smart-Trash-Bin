<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
$device=$pdo->query("SELECT * FROM devices ORDER BY id ASC LIMIT 1")->fetch();
$latest=null;
if($device){$q=$pdo->prepare("SELECT trash_level,distance,status,created_at FROM trash_readings WHERE device_id=? ORDER BY id DESC LIMIT 1");$q->execute([$device['id']]);$latest=$q->fetch();}
$lat=getSetting($pdo,'station_latitude','');$lng=getSetting($pdo,'station_longitude','');
$hasLocation=$lat!=='' && $lng!=='' && is_numeric($lat) && is_numeric($lng);
$name=getSetting($pdo,'station_name','ECOBIN Main Station');
$address=getSetting($pdo,'station_address','');
$level=$latest?(int)$latest['trash_level']:null;
$status=$latest?($latest['status']??'NO DATA'):'NO DATA';
pageHeader('map');
?>
<section class="welcome"><div><h2>Smart Station Locator</h2><p>View the registered location and live condition of your ECOBIN trash bin.</p></div><div class="live-pill"><span class="dot"></span> LOCATION MONITOR</div></section>
<section class="grid">
 <article class="stat-card"><div class="stat-head">STATION NAME</div><div class="stat-value" style="font-size:20px" id="stationNameCard"><?= e($name) ?></div><div class="stat-note">Registered monitoring point</div></article>
 <article class="stat-card"><div class="stat-head">TRASH LEVEL</div><div class="stat-value" id="mapTrashLevel"><?= $level===null?'--':$level.'%' ?></div><div class="stat-note">Latest sensor reading</div></article>
 <article class="stat-card"><div class="stat-head">BIN STATUS</div><div class="stat-value" style="font-size:22px" id="mapBinStatus"><?= e($status) ?></div><div class="stat-note">Based on live ESP32 data</div></article>
</section>
<section class="panel">
 <div class="panel-title"><h3>Station Location Map</h3><span>OPENSTREETMAP</span></div>
 <?php if(!$hasLocation): ?><div class="alert error">Station coordinates are not configured yet. Open Settings, enter the address, then click the map to place your ECOBIN marker.</div><?php endif; ?>
 <div id="stationMap" style="height:480px;border-radius:12px;border:1px solid #e5eaf0;z-index:1"></div>
 <div class="info-list" style="margin-top:18px">
  <div class="info-item"><span>Station</span><strong><?= e($name) ?></strong></div>
  <div class="info-item"><span>Address</span><strong><?= e($address?:'Not provided') ?></strong></div>
  <div class="info-item"><span>Coordinates</span><strong><?= $hasLocation?e($lat.', '.$lng):'Not configured' ?></strong></div>
  <div class="info-item"><span>Device Code</span><strong><?= e($device['device_code']??'Not configured') ?></strong></div>
 </div>
 <div style="margin-top:16px"><a class="btn" href="settings.php">Edit Station Location</a> <a class="btn secondary" href="qr_code.php">View QR Code</a></div>
</section>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map=L.map('stationMap').setView(<?= $hasLocation?'['.(float)$lat.','.(float)$lng.']':'[12.0,122.0]' ?>,<?= $hasLocation?'17':'5' ?>);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
<?php if($hasLocation): ?>
const pin=L.marker([<?= (float)$lat ?>,<?= (float)$lng ?>]).addTo(map);
pin.bindPopup('<strong><?= e(addslashes($name)) ?></strong><br><?= e(addslashes($address)) ?><br>Trash level: <?= $level===null?'No data':$level.'%' ?>').openPopup();
<?php endif; ?>
async function refreshMapStatus(){try{const r=await fetch('api/get_latest.php',{cache:'no-store'});const d=await r.json();if(d.reading){document.getElementById('mapTrashLevel').textContent=Number(d.reading.trash_level)+'%';document.getElementById('mapBinStatus').textContent=d.reading.status;}}catch(e){}}
setInterval(refreshMapStatus,3000);
</script>
<?php pageFooter(); ?>
