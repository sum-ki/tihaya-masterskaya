<?php
require __DIR__ . '/app.php';
if (me()) { go('kabinet.php'); }
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = q('SELECT * FROM users WHERE login=?', [post('login')])->fetch();
    $p = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($u && password_verify($p, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        flash('Вы вошли');
        $back = $_SESSION['back'] ?? ($u['role'] === 'admin' ? 'admin.php' : 'kabinet.php'); unset($_SESSION['back']);
        go($back);
    }
    sleep(1); // чтобы пароль было трудно подобрать
    $err['password'] = 'Логин или пароль не подходит. Попробуйте ещё раз';
}
head('Вход'); ?>
<form method="post" class="box" novalidate>
  <?= csrf() ?>
  <?php
  field('login', 'Логин', $err, 'text', '', 'autocomplete="username"');
  field('password', 'Пароль', $err, 'password', '', 'autocomplete="current-password"');
  ?>
  <button>Войти</button>
  <p>Нет аккаунта? <a href="registraciya.php">Зарегистрироваться</a></p>
</form>
<?php foot();
