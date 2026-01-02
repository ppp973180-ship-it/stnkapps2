<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/app.php';

$session = new Session();
$session->destroy();

header('Location: ' . AppConfig::baseUrl() . '/index.php');
exit();
