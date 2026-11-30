<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
$message=''; $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $formType=$_POST['form_type']??'station';
    if ($formType==='sensor') {
        $warning=(int)($_POST['warning_threshold']??75);
        $full=(int)($_POST['full_threshold']??90);
        $reset=(int)($_POST['reset_threshold']??85);
        $timeout=(int)($_POST['device_timeout']??30);
        $empty=(float)($_POST['empty_distance_cm']??40);
        $fullDist=(float)($_POST['full_distance_cm']??5);
        if ($warning<1 || $warning>98 || $full<2 || $full>100 || $warning >= $full || $reset<0 || $reset >= $full || $timeout<5 || $timeout>3600 || $empty <= $fullDist || $fullDist<1 || $empty>500) {
            $error='Please check the sensor settings. Warning must be lower than full, and empty distance must be greater than full distance.';
        } else {
            $values=['warning_threshold'=>$warning,'full_threshold'=>$full,'reset_threshold'=>$reset,'device_timeout'=>$timeout,'empty_distance_cm'=>$empty,'full_distance_cm'=>$fullDist];
            $stmt=$pdo->prepare("INSERT INTO settings (setting_name,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
            foreach($values as $k=>$v) $stmt->execute([$k,(string)$v]);
            $message='Sensor settings saved successfully.';
        }
    } else {
        $stationName=trim($_POST['station_name']??'ECOBIN Main Station');
        $stationAddress=trim($_POST['station_address']??'');
        $lat=trim($_POST['station_latitude']??'');
        $lng=trim($_POST['station_longitude']??'');
        $baseUrl=trim($_POST['app_base_url']??'');
        $locationValid = ($lat==='' && $lng==='') || (is_numeric($lat) && is_numeric($lng) && (float)$lat>=-90 && (float)$lat<=90 && (float)$lng>=-180 && (float)$lng<=180);
        $urlValid = $baseUrl==='' || (filter_var($baseUrl, FILTER_VALIDATE_URL) !== false && preg_match('~^https?://~i',$baseUrl));
        if ($stationName==='') $error='Station name is required.';
        elseif (!$locationValid) $error='Enter valid latitude and longitude, or leave both blank.';
        elseif (!$urlValid) $error='Enter a valid dashboard URL beginning with http:// or https://.';
        else {
            $values=['station_name'=>$stationName,'station_address'=>$stationAddress,'station_latitude'=>$lat,'station_longitude'=>$lng,'app_base_url'=>$baseUrl];
            $stmt=$pdo->prepare("INSERT INTO settings (setting_name,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
            foreach($values as $k=>$v) $stmt->execute([$k,(string)$v]);
            $message='Station profile and location saved successfully.';
        }
    }
}
$settings=[
'warning_threshold'=>getSetting($pdo,'warning_threshold','75'),
'full_threshold'=>getSetting($pdo,'full_threshold','90'),
'reset_threshold'=>getSetting($pdo,'reset_threshold','85'),
'device_timeout'=>getSetting($pdo,'device_timeout','30'),
'empty_distance_cm'=>getSetting($pdo,'empty_distance_cm','40'),
'full_distance_cm'=>getSetting($pdo,'full_distance_cm','5'),
'station_name'=>getSetting($pdo,'station_name','ECOBIN Main Station'),
'station_address'=>getSetting($pdo,'station_address',''),
'station_latitude'=>getSetting($pdo,'station_latitude',''),
'station_longitude'=>getSetting($pdo,'station_longitude',''),
'app_base_url'=>getSetting($pdo,'app_base_url','')
];
pageHeader('settings');
?>
<section class="panel">
  <div class="panel-title"><h3>Station Profile & Location</h3><span>MAP CONFIGURATION</span></div>
  <?php if($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?>
  <?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="form_type" value="station">
    <div class="form-grid">
      <div class="form-group"><label>Station / Bin Name</label><input class="form-control" name="station_name" value="<?= e($settings['station_name']) ?>" required></div>
      <div class="form-group"><label>Location / Address</label><input class="form-control" name="station_address" value="<?= e($settings['station_address']) ?>" placeholder="Building, campus, barangay, city"></div>
      <div class="form-group"><label>Latitude</label><input class="form-control" id="station_latitude" name="station_latitude" type="number" step="any" value="<?= e($settings['station_latitude']) ?>" placeholder="Click the map to select"></div>
      <div class="form-group"><label>Longitude</label><input class="form-control" id="station_longitude" name="station_longitude" type="number" step="any" value="<?= e($settings['station_longitude']) ?>" placeholder="Click the map to select"></div>
      <div class="form-group" style="grid-column:1/-1"><label>Dashboard URL for QR Code (phone-accessible LAN URL)</label><input class="form-control" style="width:100%" name="app_base_url" value="<?= e($settings['app_base_url']) ?>" placeholder="http://192.168.1.10/ecobin/"><div class="help">Use your laptop IPv4 address, not localhost. Phone and laptop must be on the same Wi-Fi.</div></div>
    </div>
    <div style="margin:18px 0 8px;font-size:12px;font-weight:700">Select the trash bin location</div>
    <div class="help" style="margin-bottom:10px">Click the map to place or move the station marker. Map tiles need internet access.</div>
    <div id="locationPicker" style="height:360px;border-radius:12px;border:1px solid #e5eaf0;z-index:1"></div>
    <div style="margin-top:20px"><button class="btn" type="submit">Save Station & System Settings</button></div>
  </form>
</section>
<section class="panel" style="margin-top:18px">
  <div class="panel-title"><h3>Sensor Monitoring Configuration</h3><span>DEVICE SETTINGS</span></div>
  <form method="post">
    <input type="hidden" name="form_type" value="sensor">
    <?php foreach($settings as $key=>$value): if(in_array($key,['station_name','station_address','station_latitude','station_longitude','app_base_url'],true)): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endif; endforeach; ?>
    <div class="form-grid">
      <div class="form-group"><label>Warning threshold (%)</label><input class="form-control" type="number" name="warning_threshold" min="1" max="98" value="<?= e($settings['warning_threshold']) ?>" required></div>
      <div class="form-group"><label>Full threshold (%)</label><input class="form-control" type="number" name="full_threshold" min="2" max="100" value="<?= e($settings['full_threshold']) ?>" required></div>
      <div class="form-group"><label>Reset threshold (%)</label><input class="form-control" type="number" name="reset_threshold" min="0" max="99" value="<?= e($settings['reset_threshold']) ?>" required></div>
      <div class="form-group"><label>Device offline timeout (seconds)</label><input class="form-control" type="number" name="device_timeout" min="5" max="3600" value="<?= e($settings['device_timeout']) ?>" required></div>
      <div class="form-group"><label>Empty bin distance (cm)</label><input class="form-control" type="number" step="0.1" name="empty_distance_cm" value="<?= e($settings['empty_distance_cm']) ?>" required></div>
      <div class="form-group"><label>Full bin distance (cm)</label><input class="form-control" type="number" step="0.1" name="full_distance_cm" value="<?= e($settings['full_distance_cm']) ?>" required></div>
    </div>
    <div style="margin-top:20px"><button class="btn" type="submit">Save Sensor Settings</button></div>
  </form>
</section>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function(){
 const latInput=document.getElementById('station_latitude'), lngInput=document.getElementById('station_longitude');
 const hasPoint=latInput.value!=='' && lngInput.value!=='';
 const initial=hasPoint?[Number(latInput.value),Number(lngInput.value)]:[12.0,122.0];
 const map=L.map('locationPicker').setView(initial,hasPoint?16:6);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
 let marker=null;
 function setPoint(lat,lng){latInput.value=lat.toFixed(7);lngInput.value=lng.toFixed(7);if(marker)marker.setLatLng([lat,lng]);else marker=L.marker([lat,lng],{draggable:true}).addTo(map);marker.on('dragend',function(e){const p=e.target.getLatLng();latInput.value=p.lat.toFixed(7);lngInput.value=p.lng.toFixed(7);});}
 if(hasPoint)marker=L.marker(initial,{draggable:true}).addTo(map).bindPopup('ECOBIN Station').openPopup();
 if(marker)marker.on('dragend',function(e){const p=e.target.getLatLng();latInput.value=p.lat.toFixed(7);lngInput.value=p.lng.toFixed(7);});
 map.on('click',e=>setPoint(e.latlng.lat,e.latlng.lng));
})();
</script>
<?php pageFooter(); ?>
