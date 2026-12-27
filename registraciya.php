<?php
require __DIR__ . '/app.php';
if (me()) { go('kabinet.php'); }
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Проверяем каждое поле
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', post('login'))) { $err['login'] = 'От 3 до 30 знаков: латинские буквы, цифры и _'; }
    elseif (q('SELECT id FROM users WHERE login=?', [post('login')])->fetch()) { $err['login'] = 'Такой логин уже занят, придумайте другой'; }
    $p = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($bad = check_password($p)) { $err['password'] = $bad; }
    $err += check_profile();
    if (!$err) {
        try {
            q('INSERT INTO users (login,password_hash,full_name,phone,email) VALUES (?,?,?,?,?)',
              [post('login'), password_hash($p, PASSWORD_DEFAULT), post('full_name'), post('phone'), post('email')]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            flash('Добро пожаловать!');
            $back = $_SESSION['back'] ?? 'kabinet.php'; unset($_SESSION['back']);
            go($back);
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { throw $ex; }
            $err['login'] = 'Такой логин уже занят, придумайте другой';
        }
    }
}
head('Регистрация'); ?>
<form method="post" class="box" novalidate>
  <?= csrf() ?>
  <?php
  field('login', 'Логин', $err, 'text', 'Латинские буквы и цифры', 'autocomplete="username"');
  field('password', 'Пароль', $err, 'password', 'Не меньше 8 знаков', 'autocomplete="new-password"');
  field('full_name', 'Имя и фамилия родителя', $err, 'text', '', 'autocomplete="name"');
  field('phone', 'Телефон', $err, 'tel', '', 'autocomplete="tel"');
  field('email', 'Почта', $err, 'email', '', 'autocomplete="email"');
  ?>
  <button>Создать аккаунт</button>
  <p>Уже есть аккаунт? <a href="vhod.php">Войти</a></p>
</form>
<?php foot();
