<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_all'])) {
        $pdo->exec("UPDATE notifications SET is_read=1 WHERE is_read=0");
    } elseif (isset($_POST['mark_read'])) {
        $stmt=$pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=?");
        $stmt->execute([(int)$_POST['mark_read']]);
    }
    header('Location: notifications.php'); exit;
}
$rows=$pdo->query("SELECT n.*,d.device_name FROM notifications n JOIN devices d ON d.id=n.device_id ORDER BY n.id DESC LIMIT 100")->fetchAll();
$unread=(int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
pageHeader('notifications');
?>
<section class="panel">
  <div class="toolbar"><div><h3 style="margin:0 0 5px">System Alerts</h3><div class="help"><?= $unread ?> unread notification(s)</div></div>
    <form method="post"><button class="btn secondary" name="mark_all" value="1">Mark all as read</button></form></div>
  <?php if (!$rows): ?><div class="empty">No notifications yet. An alert will appear when the trash bin reaches the warning or full threshold.</div>
  <?php else: foreach($rows as $n): ?>
    <div class="notification <?= !$n['is_read']?'unread':'' ?>">
      <div><p><strong><?= e($n['device_name']) ?></strong> — <?= e($n['message']) ?></p><small><?= e($n['created_at']) ?> · <?= e(strtoupper($n['notification_type'])) ?><?= $n['is_read']?' · READ':' · UNREAD' ?></small></div>
      <?php if(!$n['is_read']): ?><form method="post"><button class="btn secondary" name="mark_read" value="<?= (int)$n['id'] ?>">Mark read</button></form><?php endif; ?>
    </div>
  <?php endforeach; endif; ?>
</section>
<?php pageFooter(); ?>
