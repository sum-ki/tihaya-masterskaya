<?php
require __DIR__ . '/app.php';
$u = need_login();
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $err = check_profile();
    if (!$err) {
        q('UPDATE users SET full_name=?, phone=?, email=? WHERE id=?', [post('full_name'), post('phone'), post('email'), $u['id']]);
        flash('Данные сохранены');
        go('dannye.php');
    }
} else {
    foreach (['full_name', 'phone', 'email'] as $k) { $_POST[$k] = $u[$k]; }
}
head('Мои данные');
kab_menu('dannye.php'); ?>
<form method="post" class="box" novalidate>
  <?= csrf() ?>
  <p>Логин: <b><?= e($u['login']) ?></b></p>
  <?php
  field('full_name', 'Имя и фамилия родителя', $err, 'text', '', 'autocomplete="name"');
  field('phone', 'Телефон', $err, 'tel', '', 'autocomplete="tel"');
  field('email', 'Почта', $err, 'email', '', 'autocomplete="email"');
  ?>
  <button>Сохранить</button>
</form>
<?php foot();
