<?php
session_start();
include_once __DIR__ . '/../include/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if(!isset($_SESSION['user_id'])){
    echo "login";
    exit;
}

if(!isset($_POST['product_id'])){
    echo "no_product_id";
    exit;
}

$uid = (int)$_SESSION['user_id'];
$pid = (int)$_POST['product_id'];

$db = getDB();

/* check existing */
$check = $db->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=?");
$check->bind_param('ii', $uid, $pid);
$check->execute();
$res = $check->get_result();

if($row = $res->fetch_assoc()){
    $newQty = $row['quantity'] + 1;
    $up = $db->prepare("UPDATE cart SET quantity=? WHERE id=?");
    $up->bind_param('ii', $newQty, $row['id']);
    $up->execute();
}else{
    $ins = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?,?,1)");
    $ins->bind_param('ii', $uid, $pid);
    $ins->execute();
}

echo "ok";
?>