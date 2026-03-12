<?php
// includes/header.php
// Usage: include with $pageTitle set beforehand

startSession();
$user = currentUser();
$activePage = $activePage ?? '';

// ---------- CART COUNT FROM DB ----------
$cartCount = 0;
if(isset($_SESSION['user_id'])){
    $uid = (int)$_SESSION['user_id'];
    $db = getDB();
    $q = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id=?");
    $q->bind_param('i', $uid);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    $cartCount = $r['total'] ?? 0;
}
// ---------------------------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle ?? 'KickOn') ?> — KickOn</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assest/css/main.css">
</head>
<body>

<nav class="navbar">
  <a class="logo" href="<?= BASE_URL ?>/index.php">KickOn</a>

  <div class="menu">
    <a href="<?= BASE_URL ?>/index.php"               class="<?= $activePage==='home'?'active':'' ?>">Home</a>
    <a href="<?= BASE_URL ?>/pages/products.php"      class="<?= $activePage==='products'?'active':'' ?>">Shop</a>

    <a href="<?= BASE_URL ?>/pages/cart.php" class="<?= $activePage==='cart'?'active':'' ?>">
        Cart 
        <?php if($cartCount > 0): ?>
            <span class="cart-badge"><?= $cartCount ?></span>
        <?php endif; ?>
    </a>

    <a href="<?= BASE_URL ?>/pages/about.php"         class="<?= $activePage==='about'?'active':'' ?>">About</a>
    <a href="<?= BASE_URL ?>/pages/contact.php"       class="<?= $activePage==='contact'?'active':'' ?>">Contact</a>
    <a href="<?= BASE_URL ?>/pages/tracking.php"      class="<?= $activePage==='tracking'?'active':'' ?>">Track Order</a>

    <?php if ($user): ?>
      <a href="<?= BASE_URL ?>/pages/orders.php"      class="<?= $activePage==='orders'?'active':'' ?>">My Orders</a>
      <a href="<?= BASE_URL ?>/pages/dashboard.php"   class="<?= $activePage==='dashboard'?'active':'' ?>">Dashboard</a>
      <a href="<?= BASE_URL ?>/api/logout.php"        class="nav-logout">Logout</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/pages/login.php"       class="<?= $activePage==='login'?'active':'' ?>">Login</a>
      <a href="<?= BASE_URL ?>/pages/register.php"    class="<?= $activePage==='register'?'active':'' ?>">Register</a>
    <?php endif; ?>
  </div>

  <button class="hamburger" onclick="this.parentElement.querySelector('.menu').classList.toggle('open')">☰</button>
</nav>

<?php
// Flash messages
if (!empty($_SESSION['flash'])):
  foreach ($_SESSION['flash'] as $f):
?>
<div class="flash flash-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
<?php endforeach; unset($_SESSION['flash']); endif; ?>