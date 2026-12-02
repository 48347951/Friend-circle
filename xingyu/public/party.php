<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_installed();

$code = isset($_GET['code']) ? strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)$_GET['code'])) : '';
header('Location: /player.php' . ($code !== '' ? '?code=' . urlencode($code) : ''));
exit;
