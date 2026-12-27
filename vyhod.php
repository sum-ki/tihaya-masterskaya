<?php
require __DIR__ . '/app.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Вы вышли');
}
go('vhod.php');
