<?php
require __DIR__ . '/app.php';
$u = need_login();
if ($u['role'] !== 'admin') { http_response_code(403); head('Нет доступа'); echo '<p>Эта страница только для администратора.</p>'; foot(); exit; }

$statusy = q('SELECT * FROM statuses ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE);
$klassy = q('SELECT * FROM workshops ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE);
$fs = isset($statusy[(int)get('status')]) ? (int)get('status') : 0;
$fk = isset($klassy[(int)get('klass')]) ? (int)get('klass') : 0;
$page = max(1, (int)get('page'));
$link = fn(int $p) => 'admin.php?' . http_build_query(['status' => $fs, 'klass' => $fk, 'page' => $p]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $d = DateTime::createFromFormat('!Y-m-d\TH:i', post('visit_at'));
    if (!isset($statusy[(int)post('status_id')]) || !$d) {
        flash('Не сохранено: проверьте дату и статус');
    } else {
        q('UPDATE bookings SET status_id=?, visit_at=? WHERE id=?', [(int)post('status_id'), $d->format('Y-m-d H:i:s'), (int)post('id')]);
        flash('Заявка №' . (int)post('id') . ' сохранена');
    }
    go($link($page));
}
// Фильтры
$where = []; $data = [];
if ($fs) { $where[] = 'b.status_id=?'; $data[] = $fs; }
if ($fk) { $where[] = 'b.workshop_id=?'; $data[] = $fk; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)q("SELECT COUNT(*) FROM bookings b $w", $data)->fetchColumn();
$pages = max(1, (int)ceil($total / 10));
$page = min($page, $pages);
$from = ($page - 1) * 10;
$list = q("SELECT b.*, u.full_name, w.title AS workshop FROM bookings b
           JOIN users u ON u.id=b.user_id JOIN workshops w ON w.id=b.workshop_id
           $w ORDER BY b.id DESC LIMIT 10 OFFSET $from", $data)->fetchAll();
head('Все заявки'); ?>
<form method="get" class="filter">
  <label>Статус
    <select name="status"><option value="0">Все</option>
    <?php foreach ($statusy as $id => $s): ?><option value="<?= $id ?>" <?= $fs === $id ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach ?>
    </select></label>
  <label>Мастер-класс
    <select name="klass"><option value="0">Все</option>
    <?php foreach ($klassy as $id => $k): ?><option value="<?= $id ?>" <?= $fk === $id ? 'selected' : '' ?>><?= e($k['title']) ?></option><?php endforeach ?>
    </select></label>
  <button>Показать</button>
</form>
<p>Найдено заявок: <?= $total ?></p>
<div class="list">
<?php foreach ($list as $b): ?>
  <div class="item">
    <h2>№<?= (int)$b['id'] ?>. <?= e($b['workshop']) ?></h2>
    <p>Родитель: <?= e($b['full_name']) ?><br>Ребёнок: <?= e($b['child_name']) ?><br>Связь: <?= e($b['contact']) ?><br>
       Формат: <?= $b['format'] === 'online' ? 'онлайн' : 'в мастерской' ?></p>
    <?php if ($b['time_wish'] !== ''): ?><p>По времени: <?= e($b['time_wish']) ?></p><?php endif ?>
    <?php if ((string)$b['comfort'] !== ''): ?><p>Для комфорта: <?= nl2br(e($b['comfort'])) ?></p><?php endif ?>
    <form method="post" action="<?= e($link($page)) ?>">
      <?= csrf() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
      <label>День и время <input type="datetime-local" name="visit_at" value="<?= date('Y-m-d\TH:i', strtotime($b['visit_at'])) ?>"></label>
      <label>Статус <select name="status_id">
        <?php foreach ($statusy as $id => $s): ?><option value="<?= $id ?>" <?= (int)$b['status_id'] === $id ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach ?>
      </select></label>
      <button>Сохранить</button>
    </form>
  </div>
<?php endforeach ?>
</div>
<?php if ($pages > 1): ?><nav class="pages" aria-label="Страницы">
  <?php for ($i = 1; $i <= $pages; $i++): ?><a href="<?= e($link($i)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor ?>
</nav><?php endif;
foot();
