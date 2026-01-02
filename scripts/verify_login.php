<?php
require_once __DIR__ . '/../classes/UserService.php';

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'admin123';

$svc = new UserService();
$user = $svc->authenticate($username, $password);

echo json_encode([
  'input' => ['username' => $username],
  'result' => $user ? $user : false
], JSON_PRETTY_PRINT), "\n";

