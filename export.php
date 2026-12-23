<?php
require 'config.php';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="tasks.csv"');
$out = fopen('php://output', 'w');
$cols = ['title', 'description', 'deadline', 'status', 'priority', 'type', 'difficulty', 'tags'];
fputcsv($out, $cols, ',', '"', '');
foreach ((new Task($pdo))->search($_SESSION['filters'] ?? []) as $task)
    fputcsv($out, array_map(function ($c) use ($task) {
        $v = (string)$task[$c];
        return preg_match('/^[=+\-@]/', $v) ? "'$v" : $v; // block spreadsheet formulas
    }, $cols), ',', '"', '');
