<?php
// Общие функции: база, вход, защита форм, шапка и подвал
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Moscow');
ini_set('display_errors', '0');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Что-то пошло не так. Попробуйте позже.';
});

// Подключение к базе
function db(): PDO {
    static $db = null;
    if ($db === null) {
        $c = require __DIR__ . '/config.php';
        $db = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $db;
}
// Запрос к базе. Данные передаются отдельно, поэтому сломать запрос нельзя
function q(string $sql, array $data = []): PDOStatement {
    $s = db()->prepare($sql);
    $s->execute($data);
    return $s;
}
// Безопасный вывод текста на страницу
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// Значение из формы
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }

// Кто сейчас вошёл
function me(): ?array {
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? (q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null) : null;
    }
    return $u;
}
function need_login(): array {
    if (!me()) { $_SESSION['back'] = $_SERVER['REQUEST_URI']; go('vhod.php'); }
    return me();
}
function go(string $url): never { header("Location: $url"); exit; }

// Всплывающее сообщение на следующей странице
function flash(string $t): void { $_SESSION['flash'] = $t; }

// Защита форм от подделки
function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? 'x', post('csrf'))) {
        http_response_code(400);
        exit('Страница устарела. Вернитесь назад и обновите её.');
    }
}

// Проверка имени, телефона и почты: нужна при регистрации и в «Моих данных»
function check_profile(): array {
    $err = [];
    if (!preg_match('/^[\p{L} \-]{3,120}$/u', post('full_name'))) { $err['full_name'] = 'Напишите имя и фамилию буквами'; }
    if (!preg_match('/^\+?[0-9 ()\-]{10,20}$/', post('phone')) || strlen(preg_replace('/\D/', '', post('phone'))) < 10) { $err['phone'] = 'Например: +7 900 000-00-00'; }
    if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL) || strlen(post('email')) > 120) { $err['email'] = 'Например: mama@example.com'; }
    return $err;
}
// Проверка нового пароля
function check_password(string $p): string {
    if (mb_strlen($p) < 8) { return 'Нужно не меньше 8 знаков'; }
    return strlen($p) > 72 ? 'Слишком длинный пароль' : '';
}
// Меню личного кабинета
function kab_menu(string $now): void {
    echo '<nav class="kab" aria-label="Личный кабинет">';
    foreach (['kabinet.php' => ['kab_zapisi', 'Мои записи'], 'dannye.php' => ['kab_dannye', 'Мои данные'], 'nastroyki.php' => ['kab_nastroyki', 'Настройки']] as $url => [$pic, $t]) {
        echo "<a href='$url'" . ($url === $now ? " aria-current='page'" : '') . "><img src='images/$pic.png' alt='$t'></a>";
    }
    echo '</nav>';
}

// Одно поле формы с подписью и ошибкой
function field(string $name, string $label, array $err, string $type = 'text', string $hint = '', string $more = ''): void {
    $bad = $err[$name] ?? '';
    $val = $type === 'password' ? '' : e(post($name));
    echo "<label for='$name'>" . e($label) . "</label>";
    if ($hint) { echo "<p class='hint'>" . e($hint) . "</p>"; }
    echo "<input id='$name' name='$name' type='$type' value='$val' " . ($bad ? "class='bad' aria-invalid='true' " : '') . "$more>";
    if ($bad) { echo "<p class='err'>" . e($bad) . "</p>"; }
}

function head(string $title): void {
    $u = me();
    ?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= e($title) ?> — Тихая мастерская</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . "/style.css") ?>">
  <link rel="icon" type="image/png" href="images/favicon.png">
</head>
<body>
  <header>
    <a href="index.html"><img src="images/logo.png" alt="" width="56" height="56">Тихая мастерская</a>
    <?php if ($u): ?>
      <a href="zapis.php">Записаться</a>
      <a href="kabinet.php">Личный кабинет</a>
      <?php if ($u['role'] === 'admin'): ?><a href="admin.php">Все заявки</a><?php endif ?>
      <form method="post" action="vyhod.php"><?= csrf() ?><button class="link">Выйти</button></form>
    <?php else: ?>
      <a href="vhod.php">Вход</a>
      <a href="registraciya.php">Регистрация</a>
    <?php endif ?>
  </header>
  <p class="note">Это учебный сайт. Пожалуйста, пишите выдуманные имена и телефоны.</p>
  <?php if (!empty($_SESSION['flash'])): ?><div class="toast" role="status"><?= e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif ?>
  <main>
    <h1><?= e($title) ?></h1>
<?php }

function foot(): void { echo "  </main>\n</body>\n</html>"; }
