<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';

$device = $pdo->query("SELECT * FROM devices ORDER BY id ASC LIMIT 1")->fetch();
$latest = null;
if ($device) {
    $stmt = $pdo->prepare("SELECT * FROM trash_readings WHERE device_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$device['id']]);
    $latest = $stmt->fetch();
}
$unread = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();
pageHeader('dashboard');
?>
<section class="welcome">
  <div><h2>Welcome to ECOBIN Monitoring</h2><p>Track your smart trash bin capacity and monitor its status in real time.</p></div>
  <div class="live-pill"><span class="dot"></span> LIVE SYSTEM</div>
</section>

<section class="grid">
  <article class="stat-card"><div class="stat-head">TRASH LEVEL <span class="stat-icon">♧</span></div>
    <div class="stat-value" id="levelCard"><?= $latest ? (int)$latest['trash_level'].'%' : '--' ?></div><div class="stat-note">Current bin capacity</div></article>
  <article class="stat-card"><div class="stat-head">SENSOR DISTANCE <span class="stat-icon">↕</span></div>
    <div class="stat-value" id="distanceCard"><?= $latest ? e($latest['distance']).' <small>cm</small>' : '--' ?></div><div class="stat-note">Distance from sensor to waste</div></article>
  <article class="stat-card"><div class="stat-head">UNREAD ALERTS <span class="stat-icon">♧</span></div>
    <div class="stat-value" id="alertsCard"><?= $unread ?></div><div class="stat-note">System notifications</div></article>
</section>

<section class="content-grid">
  <article class="panel">
    <div class="panel-title"><h3>Bin Capacity Monitor</h3><span id="updatedText">Waiting for sensor...</span></div>
    <div class="level-row"><div><div class="level-number" id="mainLevel"><?= $latest ? (int)$latest['trash_level'] : '--' ?><small><?= $latest ? '%' : '' ?></small></div><div class="level-desc">Estimated trash capacity</div></div>
      <div style="margin-left:auto;text-align:right"><span class="badge neutral" id="statusBadge"><?= $latest ? e($latest['status']) : 'NO DATA' ?></span></div></div>
    <div class="progress-track"><div class="progress-fill" id="capacityBar" style="width:<?= $latest ? (int)$latest['trash_level'] : 0 ?>%"></div></div>
    <div class="scale"><span>0% Empty</span><span>50%</span><span>100% Full</span></div>
    <div class="status-line" id="statusMessage"><?= $latest ? 'Latest reading received from the sensor.' : 'WAITING FOR DATA — Connect the ESP32 to start monitoring.' ?></div>
  </article>
  <article class="panel">
    <div class="panel-title"><h3>Device Information</h3><span>DEVICE STATUS</span></div>
    <div class="info-list">
      <div class="info-item"><span>Device name</span><strong id="deviceName"><?= e($device['device_name'] ?? 'Not configured') ?></strong></div>
      <div class="info-item"><span>Device code</span><strong id="deviceCode"><?= e($device['device_code'] ?? '—') ?></strong></div>
      <div class="info-item"><span>Connection</span><strong class="connection offline" id="connectionStatus">● OFFLINE</strong></div>
      <div class="info-item"><span>Last communication</span><strong id="lastSeen"><?= e($device['last_seen'] ?? 'No connection yet') ?></strong></div>
      <div class="info-item"><span>Warning threshold</span><strong><?= e(getSetting($pdo, 'warning_threshold', '75')) ?>%</strong></div>
      <div class="info-item"><span>Full threshold</span><strong><?= e(getSetting($pdo, 'full_threshold', '90')) ?>%</strong></div>
    </div>
  </article>
</section>

<section class="grid" style="margin-top:18px">
  <article class="panel"><div class="panel-title"><h3>Station Map</h3><span>LOCATION</span></div><p class="stat-note" style="line-height:1.7">View the registered ECOBIN station on the map and check its current trash level.</p><a class="btn" href="station_map.php">Open Station Map</a></article>
  <article class="panel"><div class="panel-title"><h3>QR Code Access</h3><span>EXHIBIT</span></div><p class="stat-note" style="line-height:1.7">Let judges scan a QR code to open the live monitoring dashboard on their phones.</p><a class="btn" href="qr_code.php">Open QR Code</a></article>
  <article class="panel"><div class="panel-title"><h3>Station Profile</h3><span>CONFIGURATION</span></div><p class="stat-note" style="line-height:1.7">Set the bin location, station name and mobile-access dashboard address.</p><a class="btn secondary" href="settings.php">Configure Station</a></article>
</section>

<section class="panel" style="margin-top:18px">
  <div class="panel-title"><h3>How the monitoring works</h3><span>AUTOMATED PROCESS</span></div>
  <div class="info-list">
    <div class="info-item"><span>01 · Measure</span><strong>Ultrasonic sensor measures the distance to the waste.</strong></div>
    <div class="info-item"><span>02 · Calculate</span><strong>ESP32 calculates and sends the reading to this dashboard.</strong></div>
    <div class="info-item"><span>03 · Notify</span><strong>The system records an alert when the bin reaches the configured threshold.</strong></div>
  </div>
</section>
<script>
async function refreshDashboard(){
  try{
    const response=await fetch('api/get_latest.php',{cache:'no-store'});
    const data=await response.json();
    const online=data.online;
    const conn=document.getElementById('connectionStatus');
    conn.textContent=online?'● ONLINE':'● OFFLINE';
    conn.className='connection '+(online?'online':'offline');
    document.getElementById('deviceName').textContent=data.device_name||'Not configured';
    document.getElementById('deviceCode').textContent=data.device_code||'—';
    document.getElementById('lastSeen').textContent=data.last_seen||'No connection yet';
    if(!data.reading){
      document.getElementById('updatedText').textContent='Waiting for sensor data';
      return;
    }
    const r=data.reading, level=Number(r.trash_level);
    document.getElementById('levelCard').textContent=level+'%';
    document.getElementById('distanceCard').innerHTML=Number(r.distance).toFixed(1)+' <small>cm</small>';
    document.getElementById('mainLevel').innerHTML=level+'<small>%</small>';
    document.getElementById('capacityBar').style.width=level+'%';
    document.getElementById('updatedText').textContent='Updated: '+r.created_at;
    const badge=document.getElementById('statusBadge'), bar=document.getElementById('capacityBar'), msg=document.getElementById('statusMessage');
    badge.textContent=r.status; badge.className='badge '+(level>=90?'danger':level>=75?'warning':'');
    bar.className='progress-fill '+(level>=90?'danger':level>=75?'warning':'');
    msg.className='status-line '+(level>=90?'danger':level>=75?'warning':'');
    msg.textContent=level>=90?'BIN FULL — Please empty the trash bin immediately.':level>=75?'WARNING — The trash bin is getting full.': 'NORMAL — The trash bin has available capacity.';
  }catch(e){console.log('Dashboard refresh failed',e);}
}
refreshDashboard(); setInterval(refreshDashboard,2000);
</script>
<?php pageFooter(); ?>
