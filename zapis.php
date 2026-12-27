<?php
require __DIR__ . '/app.php';
$u = need_login();
$klassy = q('SELECT * FROM workshops ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE);
$formaty = ['online' => 'Онлайн', 'studio' => 'В мастерской'];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $k = $klassy[(int)post('workshop')] ?? null;
    if (!$k) { $err['workshop'] = 'Выберите мастер-класс'; }
    if (mb_strlen(post('child_name')) < 2 || mb_strlen(post('child_name')) > 60) { $err['child_name'] = 'Напишите имя ребёнка'; }
    if (mb_strlen(post('contact')) < 4 || mb_strlen(post('contact')) > 60) { $err['contact'] = 'Телефон или Telegram'; }
    $d = DateTime::createFromFormat('!Y-m-d\TH:i', post('visit_at'));
    if (!$d || $d->format('Y-m-d\TH:i') !== post('visit_at')) { $err['visit_at'] = 'Выберите день и время'; }
    elseif ($d < new DateTime()) { $err['visit_at'] = 'Этот день уже прошёл, выберите другой'; }
    elseif ($d > new DateTime('+1 year')) { $err['visit_at'] = 'Выберите день в ближайший год'; }
    if (!isset($formaty[post('format')])) { $err['format'] = 'Выберите, как пройдёт занятие'; }
    elseif ($k && !$k['is_' . post('format')]) { $err['format'] = 'Этот мастер-класс так не проводится, выберите другой вариант'; }
    if (mb_strlen(post('time_wish')) > 200) { $err['time_wish'] = 'Не больше 200 знаков'; }
    if (mb_strlen(post('comfort')) > 1000) { $err['comfort'] = 'Не больше 1000 знаков'; }
    if (!$err) {
        q('INSERT INTO bookings (user_id,workshop_id,child_name,contact,visit_at,time_wish,format,comfort) VALUES (?,?,?,?,?,?,?,?)',
          [$u['id'], (int)post('workshop'), post('child_name'), post('contact'), $d->format('Y-m-d H:i:s'), post('time_wish'), post('format'), post('comfort')]);
        flash('Спасибо, что выбрали нашу мастерскую! Мы получили вашу заявку и скоро свяжемся с вами. Будем рады творить вместе!');
        go('kabinet.php');
    }
} else {
    // Мастер-класс, выбранный на главной странице
    foreach ($klassy as $id => $k) { if ($k['title'] === get('klass')) { $_POST['workshop'] = (string)$id; } }
    $_POST['contact'] = $u['phone'] === '-' ? '' : $u['phone'];
}
head('Запись на мастер-класс'); ?>
<form method="post" class="box" novalidate>
  <?= csrf() ?>
  <label for="workshop">Мастер-класс</label>
  <select id="workshop" name="workshop" <?= isset($err['workshop']) ? 'class="bad"' : '' ?>>
    <option value="">Выберите</option>
    <?php foreach ($klassy as $id => $k): ?>
      <option value="<?= $id ?>" <?= post('workshop') === (string)$id ? 'selected' : '' ?>><?= e($k['title']) ?></option>
    <?php endforeach ?>
  </select>
  <?php if (isset($err['workshop'])): ?><p class="err"><?= e($err['workshop']) ?></p><?php endif;
  field('child_name', 'Имя ребёнка', $err);
  field('contact', 'Как с вами связаться', $err, 'text', 'Телефон или Telegram');
  field('visit_at', 'День и время', $err, 'datetime-local', '', 'min="' . date('Y-m-d\TH:i') . '"');
  field('time_wish', 'Пожелание по времени', $err, 'text', 'Если удобного времени нет. Можно не заполнять'); ?>
  <fieldset>
    <legend>Как пройдёт занятие</legend>
    <?php foreach ($formaty as $f => $t): ?>
      <label class="radio"><input type="radio" name="format" value="<?= $f ?>" <?= post('format') === $f ? 'checked' : '' ?>> <?= $t ?></label>
    <?php endforeach ?>
    <?php if (isset($err['format'])): ?><p class="err"><?= e($err['format']) ?></p><?php endif ?>
  </fieldset>
  <label for="comfort">Что поможет сделать занятие комфортным?</label>
  <p class="hint">Расскажите, если есть особенности, которые нам важно учитывать. Например, ребёнку нужны перерывы, он не любит громкие звуки или предпочитает сначала понаблюдать. Это необязательно.</p>
  <textarea id="comfort" name="comfort" rows="4" maxlength="1000"><?= e(post('comfort')) ?></textarea>
  <?php if (isset($err['comfort'])): ?><p class="err"><?= e($err['comfort']) ?></p><?php endif ?>
  <button>Записаться</button>
</form>
<?php foot();
