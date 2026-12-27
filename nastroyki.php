<?php
require __DIR__ . '/app.php';
$u = need_login();
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old = is_string($_POST['old'] ?? null) ? $_POST['old'] : '';
    $new = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!password_verify($old, $u['password_hash'])) { sleep(1); $err['old'] = 'Старый пароль не подходит'; }
    if ($bad = check_password($new)) { $err['password'] = $bad; }
    elseif ($new !== ($_POST['repeat'] ?? '')) { $err['repeat'] = 'Пароли не совпали'; }
    if (!$err) {
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('Пароль изменён');
        go('nastroyki.php');
    }
}
head('Настройки');
kab_menu('nastroyki.php'); ?>
<form method="post" class="box" novalidate>
  <?= csrf() ?>
  <h2>Сменить пароль</h2>
  <?php
  field('old', 'Старый пароль', $err, 'password', '', 'autocomplete="current-password"');
  field('password', 'Новый пароль', $err, 'password', 'Не меньше 8 знаков', 'autocomplete="new-password"');
  field('repeat', 'Новый пароль ещё раз', $err, 'password', '', 'autocomplete="new-password"');
  ?>
  <button>Сохранить</button>
</form>
<?php foot();
