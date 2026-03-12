<?php
require_once __DIR__ . '/../include/db.php';
$pageTitle  = 'Your Cart';
$activePage = 'cart';

$cartData = [];
$total    = 0;

$removedSuccess = isset($_GET['removed']) && $_GET['removed'] === '1';

if (isLoggedIn()) {
    $uid  = (int)$_SESSION['user_id'];
    $db   = getDB();
    $stmt = $db->prepare('
        SELECT c.id, c.quantity, p.id AS pid, p.name, p.brand, p.price, p.image_path
        FROM cart c JOIN products p ON p.id=c.product_id
        WHERE c.user_id=? ORDER BY c.added_at DESC
    ');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $cartData = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($cartData as $item) $total += $item['price'] * $item['quantity'];
}

include __DIR__ . '/../include/header.php';
?>

<div class="section-header">
  <h1>Your Cart</h1>
  <?php if ($cartData): ?><span><?= count($cartData) ?> item<?= count($cartData)!==1?'s':'' ?></span><?php endif; ?>
</div>

<?php if (!isLoggedIn()): ?>
  <div class="empty-state">
    <div class="empty-icon">🔒</div>
    <h3 style="color:var(--white);margin-bottom:8px">Please Log In</h3>
    <p>You need to be logged in to view your cart.</p>
    <a class="btn" href="<?= BASE_URL ?>/pages/login.php?redirect=<?= urlencode(BASE_URL . '/pages/cart.php') ?>" style="margin-top:24px">Login</a>
  </div>
<?php elseif (empty($cartData)): ?>
  <div class="empty-state">
    <div class="empty-icon">🛒</div>
    <h3 style="color:var(--white);margin-bottom:8px">Your cart is empty</h3>
    <p>Looks like you haven't added any shoes yet.</p>
    <a class="btn" href="<?= BASE_URL ?>/pages/products.php" style="margin-top:24px">Start Shopping</a>
  </div>
<?php else: ?>
  <div class="cart-layout">
    <!-- Items -->
    <div class="cart-items">
      <?php foreach ($cartData as $item):
        $imgExists = !empty($item['image_path']) && file_exists(UPLOAD_DIR . $item['image_path']);
        $lineTotal = $item['price'] * $item['quantity'];
      ?>
      <div class="cart-item">
        <div class="cart-item-thumb">
          <?php if ($imgExists): ?>
            <img src="<?= UPLOAD_URL . h($item['image_path']) ?>" alt="<?= h($item['name']) ?>">
          <?php else: ?>
            <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="no image" style="width:100%;height:100%;object-fit:cover;opacity:0.4">
          <?php endif; ?>
        </div>
        <div class="cart-item-info">
          <div class="cart-item-name"><?= h($item['name']) ?></div>
          <div class="cart-item-brand"><?= h($item['brand']) ?></div>
          <div class="cart-item-price"><?= fmt($item['price']) ?></div>
          <div class="cart-item-qty">
            <label>Qty:</label>
            <select class="qty-select" onchange="updateQty(<?= $item['id'] ?>, this.value)">
              <?php for ($q=1; $q<=5; $q++): ?>
                <option value="<?= $q ?>" <?= $item['quantity']==$q?'selected':'' ?>><?= $q ?></option>
              <?php endfor; ?>
            </select>
            <span style="color:var(--muted);font-size:0.8rem">= <?= fmt($lineTotal) ?></span>
          </div>
        </div>
        <a class="cart-item-remove" href="<?= BASE_URL ?>/pages/remove-from-cart.php?id=<?= $item['id'] ?>">Remove</a>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Summary -->
    <div class="cart-summary-panel">
      <h3>Order Summary</h3>
      <?php foreach ($cartData as $item): ?>
        <div class="summary-row">
          <span><?= h($item['name']) ?> ×<?= $item['quantity'] ?></span>
          <span><?= fmt($item['price'] * $item['quantity']) ?></span>
        </div>
      <?php endforeach; ?>
      <div class="summary-row"><span>Shipping</span><span style="color:var(--green)">Free</span></div>
      <div class="summary-total">
        <span>Total</span>
        <span><?= fmt($total) ?></span>
      </div>
      <a class="btn btn-full" href="<?= BASE_URL ?>/pages/checkout.php">Proceed to Checkout →</a>
      <a class="btn btn-outline btn-full" href="<?= BASE_URL ?>/pages/products.php" style="margin-top:12px">Continue Shopping</a>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../include/footer.php'; ?>
<?php if ($removedSuccess): ?>
<script>document.addEventListener('DOMContentLoaded', function() { showToast('Item removed from cart.'); });</script>
<?php endif; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
