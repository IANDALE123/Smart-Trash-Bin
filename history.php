<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
$rows = $pdo->query("SELECT r.*, d.device_name FROM trash_readings r JOIN devices d ON d.id=r.device_id ORDER BY r.id DESC LIMIT 200")->fetchAll();
pageHeader('history');
?>
<section class="panel">
  <div class="toolbar"><div><h3 style="margin:0 0 5px">Sensor Reading History</h3><div class="help">Latest 200 recorded readings</div></div>
    <a class="btn secondary" href="history.php">Refresh</a></div>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Date & Time</th><th>Device</th><th>Trash Level</th><th>Distance</th><th>Status</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">No sensor readings yet. Connect the ESP32 to begin.</td></tr>
  <?php else: foreach ($rows as $r): $cl=$r['status']==='FULL'?'danger':($r['status']==='WARNING'?'warning':''); ?>
  <tr><td><?= e($r['created_at']) ?></td><td><?= e($r['device_name']) ?></td><td><strong><?= (int)$r['trash_level'] ?>%</strong></td><td><?= e($r['distance']) ?> cm</td><td><span class="badge <?= $cl ?>"><?= e($r['status']) ?></span></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
</section>
<?php pageFooter(); ?>
