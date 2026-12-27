<?php
require __DIR__ . '/app.php';
$u = need_login();
$list = q('SELECT b.*, w.title AS workshop, s.parent_text
           FROM bookings b JOIN workshops w ON w.id=b.workshop_id JOIN statuses s ON s.id=b.status_id
           WHERE b.user_id=? ORDER BY b.id DESC', [$u['id']])->fetchAll();
head('Личный кабинет');
kab_menu('kabinet.php'); ?>
<div class="hello">
  <img src="images/kabinet.jpg" alt="Котик спит у ноутбука">
  <p>Здравствуйте, <?= e($u['full_name']) ?>!<br>Здесь все ваши записи на мастер-классы.</p>
</div>
<h2>Мои записи</h2>
<?php if (!$list): ?><p>Записей пока нет.</p><?php endif ?>
<div class="list">
<?php foreach ($list as $b): ?>
  <div class="item">
    <h2><?= e($b['workshop']) ?></h2>
    <p class="status s<?= (int)$b['status_id'] ?>"><?= e($b['parent_text']) ?></p>
    <p><?= date('d.m.Y, H:i', strtotime($b['visit_at'])) ?>, <?= $b['format'] === 'online' ? 'онлайн' : 'в мастерской' ?></p>
    <p>Кто придёт: <?= e($b['child_name']) ?></p>
    <?php if ($b['time_wish'] !== ''): ?><p>По времени: <?= e($b['time_wish']) ?></p><?php endif ?>
  </div>
<?php endforeach ?>
</div>
<p><a class="btn" href="zapis.php">Записаться на мастер-класс</a></p>
<?php foot();
