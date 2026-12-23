<?php
session_start();
// Change these four values for your server
const DB_HOST = 'mysql-gunay.alwaysdata.net', DB_NAME = 'gunay_todo', DB_USER = 'gunay_todo', DB_PASS = '112233_Lol';

$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
require __DIR__ . '/classes.php';

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit('Invalid request');
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function redirect(string $url, string $msg): void { $_SESSION['flash'] = $msg; header("Location: $url"); exit; }
function options(array $list, $selected): string {
    $html = '';
    foreach ($list as $id => $label)
        $html .= '<option value="' . $id . '"' . ($id == $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    return $html;
}
function page(string $title): void {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($title) . '</title><link rel="stylesheet" href="style.css"></head><body>'
       . '<header><h1>' . e($title) . '</h1><nav><a href="index.php">Dashboard</a><a href="task.php">New task</a><a href="stats.php">Statistics</a></nav></header><main>';
    if (isset($_SESSION['flash'])) { echo '<p class="flash" role="status">' . e($_SESSION['flash']) . '</p>'; unset($_SESSION['flash']); }
}
