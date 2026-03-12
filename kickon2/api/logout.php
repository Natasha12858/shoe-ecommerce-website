<?php
require_once __DIR__ . '/../include/db.php';
startSession();
$_SESSION['flash'][] = ['type'=>'info','msg'=>'You have been logged out.'];
session_destroy();
header('Location: ' . BASE_URL . '/index.php');
exit;
