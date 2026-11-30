<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
$station=getSetting($pdo,'station_name','ECOBIN Main Station');
$base=trim(getSetting($pdo,'app_base_url',''));
$qrUrl=$base!==''?rtrim($base,'/').'/' : '';
pageHeader('qr');
?>
<section class="welcome"><div><h2>Scan to Monitor ECOBIN</h2><p>Let judges and visitors open the live monitoring dashboard using their mobile phones.</p></div><div class="live-pill"><span class="dot"></span> EXHIBIT ACCESS</div></section>
<section class="panel" style="max-width:760px;margin:0 auto;text-align:center">
 <div class="panel-title"><h3>Station QR Code</h3><span>VISITOR ACCESS</span></div>
 <div style="display:inline-block;padding:18px;background:#fff;border:1px solid #e8edf3;border-radius:16px;min-width:260px;min-height:260px">
  <div id="qrcode" style="display:flex;justify-content:center;align-items:center;min-height:220px"></div>
 </div>
 <h2 style="margin:18px 0 5px;font-size:20px"><?= e($station) ?></h2>
 <p class="help">ECOBIN Smart Waste Monitoring System</p>
 <?php if($qrUrl===''): ?>
  <div class="alert error" style="text-align:left;margin-top:18px">QR code is not ready. Go to Settings and enter the dashboard URL using your laptop IPv4 address, for example <strong>http://192.168.1.10/ecobin/</strong>. Do not use localhost.</div>
 <?php else: ?>
  <div class="alert" style="text-align:left;margin-top:18px">QR destination: <strong><?= e($qrUrl) ?></strong><br>Connect the phone and laptop to the same Wi-Fi network before scanning.</div>
  <button class="btn" type="button" onclick="window.print()">Print QR Code</button>
 <?php endif; ?>
 <div class="help" style="margin-top:18px">For local exhibit use, the phone must be connected to the same Wi-Fi network as the laptop running XAMPP. Keep Apache running.</div>
</section>
<?php if($qrUrl!==''): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
if(window.QRCode){new QRCode(document.getElementById('qrcode'),{text:<?= json_encode($qrUrl,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>,width:220,height:220,colorDark:'#101d35',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.H});}
else{document.getElementById('qrcode').textContent='QR generator could not load. Check internet connection.';}
</script>
<?php endif; ?>
<style>@media print{.sidebar,.topbar,.footer,.welcome,.panel-title,.btn,.help{display:none!important}.main-content{padding:0}.panel{border:0;box-shadow:none}body{background:#fff}}</style>
<?php pageFooter(); ?>
