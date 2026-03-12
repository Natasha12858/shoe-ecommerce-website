<?php
require_once __DIR__ . '/../include/db.php';
$pageTitle  = 'Remove Item';
$activePage = 'cart';

// Must be logged in
if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/login.php?redirect=' . urlencode(BASE_URL . '/pages/cart.php'));
    exit;
}

$uid    = (int)$_SESSION['user_id'];
$cartId = (int)($_GET['id'] ?? 0);
$item   = null;
$error  = '';

if ($cartId > 0) {
    $db   = getDB();
    $stmt = $db->prepare('
        SELECT c.id, c.quantity, p.id AS pid, p.name, p.brand, p.price, p.image_path
        FROM cart c JOIN products p ON p.id = c.product_id
        WHERE c.id = ? AND c.user_id = ?
    ');
    $stmt->bind_param('ii', $cartId, $uid);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
}

if (!$item) {
    $error = 'Item not found in your cart.';
}

// Handle POST confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm']) && $item) {
    $db = getDB();
    $s  = $db->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
    $s->bind_param('ii', $cartId, $uid);
    $s->execute();
    header('Location: ' . BASE_URL . '/pages/cart.php?removed=1');
    exit;
}

include __DIR__ . '/../include/header.php';
?>

<div class="section-header">
  <h1>Remove Item</h1>
  <span>Cart</span>
</div>

<div class="remove-wrap">
  <?php if ($error): ?>
    <div class="remove-card">
      <div class="remove-icon">⚠️</div>
      <h2 style="color:var(--white);margin-bottom:8px">Item Not Found</h2>
      <p><?= h($error) ?></p>
      <a class="btn" href="<?= BASE_URL ?>/pages/cart.php" style="margin-top:24px">Back to Cart</a>
    </div>

  <?php else:
    $imgExists  = !empty($item['image_path']) && file_exists(UPLOAD_DIR . $item['image_path']);
    $lineTotal  = $item['price'] * $item['quantity'];
  ?>
    <div class="remove-card">
      <div class="remove-icon">🗑️</div>
      <h2 style="color:var(--white);margin-bottom:8px">Remove this item?</h2>
      <p style="margin-bottom:32px">This will permanently remove the item from your cart.</p>

      <!-- Item preview -->
      <div class="remove-item-preview">
        <div class="remove-thumb">
          <?php if ($imgExists): ?>
            <img src="<?= UPLOAD_URL . h($item['image_path']) ?>" alt="<?= h($item['name']) ?>">
          <?php else: ?>
            <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="no image" style="width:100%;height:100%;object-fit:cover;opacity:0.4">
          <?php endif; ?>
        </div>
        <div class="remove-item-info">
          <div class="remove-item-name"><?= h($item['name']) ?></div>
          <div class="remove-item-brand"><?= h($item['brand']) ?></div>
          <div class="remove-item-meta">
            <span><?= fmt($item['price']) ?> × <?= $item['quantity'] ?></span>
            <span style="color:var(--accent);font-family:'Bebas Neue',sans-serif;font-size:1.1rem"><?= fmt($lineTotal) ?></span>
          </div>
        </div>
      </div>

      <!-- Action buttons -->
      <form method="POST" style="margin-top:32px">
        <input type="hidden" name="confirm" value="1">
        <div class="remove-actions">
          <button type="submit" class="btn btn-danger">Yes, Remove Item</button>
          <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/cart.php">Cancel</a>
        </div>
      </form>

      <p class="remove-hint">Changed your mind? <a href="<?= BASE_URL ?>/pages/products.php" style="color:var(--accent)">Browse more shoes →</a></p>
    </div>
  <?php endif; ?>
</div>

<style>
.remove-wrap {
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 60px 24px;
  min-height: 70vh;
}

.remove-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  padding: 48px;
  max-width: 520px;
  width: 100%;
  text-align: center;
}

.remove-icon {
  font-size: 3rem;
  margin-bottom: 20px;
}

.remove-item-preview {
  display: flex;
  align-items: center;
  gap: 16px;
  background: var(--bg);
  border: 1px solid var(--border);
  padding: 16px;
  text-align: left;
  margin-top: 8px;
}

.remove-thumb {
  width: 80px;
  height: 80px;
  flex-shrink: 0;
  background: #111;
  overflow: hidden;
  border-radius: 2px;
}

.remove-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.remove-item-info {
  flex: 1;
}

.remove-item-name {
  font-weight: 600;
  margin-bottom: 4px;
}

.remove-item-brand {
  font-size: 0.78rem;
  color: var(--muted);
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.remove-item-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
  color: var(--muted);
}

.remove-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
  flex-wrap: wrap;
}

.btn-danger {
  background: var(--red, #e53e3e);
  color: #fff;
  border: none;
}

.btn-danger:hover {
  background: #c53030;
}

.remove-hint {
  margin-top: 24px;
  font-size: 0.82rem;
  color: var(--muted);
}

@media (max-width: 600px) {
  .remove-card { padding: 28px 20px; }
  .remove-actions { flex-direction: column; }
  .remove-actions .btn { width: 100%; text-align: center; }
}
</style>

<?php include __DIR__ . '/../include/footer.php'; ?>
