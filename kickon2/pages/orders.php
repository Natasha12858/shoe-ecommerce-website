<?php
include_once __DIR__ . '/../include/db.php';
requireLogin();

$uid  = (int)$_SESSION['user_id'];
$db   = getDB();

$stmt = $db->prepare('
    SELECT o.id, o.order_code, o.total, o.payment_method, o.status, o.address, o.created_at,
           GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ", ") AS products
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
');
$stmt->bind_param('i', $uid);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Per-order items with images
$orderItems = [];
if ($orders) {
    $ids   = implode(',', array_column($orders, 'id'));
    $items = $db->query("
        SELECT oi.order_id, oi.quantity, oi.unit_price, p.name, p.brand, p.image_path
        FROM order_items oi JOIN products p ON p.id=oi.product_id
        WHERE oi.order_id IN ($ids)
    ")->fetch_all(MYSQLI_ASSOC);
    foreach ($items as $i) $orderItems[$i['order_id']][] = $i;
}

$pageTitle  = 'My Orders';
$activePage = 'orders';
include __DIR__ . '/../include/header.php';
?>

<div class="section-header">
  <h1>My Orders</h1>
  <span><?= count($orders) ?> order<?= count($orders)!==1?'s':'' ?></span>
</div>

<div class="orders-wrap">
<?php if (empty($orders)): ?>
  <div class="empty-state">
    <div class="empty-icon">📦</div>
    <h3 style="color:var(--white);margin-bottom:8px">No orders yet</h3>
    <p>Start shopping to see your orders here!</p>
    <a class="btn" href="<?= BASE_URL ?>/pages/products.php" style="margin-top:24px">Shop Now</a>
  </div>
<?php else: ?>
  <?php foreach ($orders as $idx => $o):
    $cls = ['delivered'=>'badge-success','transit'=>'badge-transit','processing'=>'badge-pending','cancelled'=>'badge-cancelled'][$o['status']] ?? 'badge-pending';
    $lbl = ['delivered'=>'Delivered','transit'=>'In Transit','processing'=>'Processing','cancelled'=>'Cancelled'][$o['status']] ?? $o['status'];
    $date = date('d M Y', strtotime($o['created_at']));
    $items = $orderItems[$o['id']] ?? [];
  ?>
  <div class="order-card">
    <div class="order-card-header" onclick="toggleOrder('ob-<?= $idx ?>')">
      <div>
        <div class="order-card-id">#<?= h($o['order_code']) ?></div>
        <div style="font-size:0.8rem;color:var(--muted);margin-top:4px"><?= $date ?></div>
      </div>
      <div class="order-card-meta">
        <span style="font-family:'Bebas Neue',sans-serif;font-size:1.3rem;color:var(--accent)"><?= fmt($o['total']) ?></span>
        <span class="badge <?= $cls ?>"><?= $lbl ?></span>
        <span style="color:var(--muted);font-size:0.8rem">▼</span>
      </div>
    </div>

    <div class="order-card-body" id="ob-<?= $idx ?>">
      <!-- Items with images -->
      <?php foreach ($items as $item):
        $imgE = !empty($item['image_path']) && file_exists(UPLOAD_DIR . $item['image_path']);
      ?>
      <div class="order-item-row">
        <div class="order-item-thumb">
          <?php if ($imgE): ?>
            <img src="<?= UPLOAD_URL . h($item['image_path']) ?>" alt="<?= h($item['name']) ?>">
          <?php else: ?>
            <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="no img" style="width:100%;height:100%;object-fit:cover;opacity:0.4">
          <?php endif; ?>
        </div>
        <div style="flex:1">
          <div style="font-weight:600"><?= h($item['name']) ?></div>
          <div style="font-size:0.8rem;color:var(--muted)"><?= h($item['brand']) ?> · Qty: <?= $item['quantity'] ?></div>
        </div>
        <div style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:var(--accent)"><?= fmt($item['unit_price'] * $item['quantity']) ?></div>
      </div>
      <?php endforeach; ?>

      <!-- Info box -->
      <div class="pay-info-box">
        <div><div class="pay-info-label">Payment</div><div class="pay-info-val"><?= h($o['payment_method']) ?></div></div>
        <div><div class="pay-info-label">Order Date</div><div class="pay-info-val"><?= $date ?></div></div>
        <div><div class="pay-info-label">Total</div><div class="pay-info-val" style="color:var(--accent);font-family:'Bebas Neue',sans-serif;font-size:1.3rem"><?= fmt($o['total']) ?></div></div>
      </div>
      <?php if (!empty($o['address'])): ?>
      <div style="margin-top:12px;font-size:0.8rem;color:var(--muted)">
        <span style="letter-spacing:2px;text-transform:uppercase;font-size:0.65rem">Delivery to: </span>
        <?= h($o['address']) ?>
      </div>
      <?php endif; ?>

      <!-- Actions -->
      <div style="margin-top:16px;display:flex;gap:12px;flex-wrap:wrap">
        <a class="btn btn-sm" href="<?= BASE_URL ?>/pages/tracking.php?code=<?= urlencode($o['order_code']) ?>">Track Order</a>
        <?php if ($o['status']==='delivered'): ?>
          <button class="btn btn-outline btn-sm" onclick="showToast('Redirecting to returns portal...')">Return / Exchange</button>
        <?php endif; ?>
        <?php if ($o['status']==='processing'): ?>
          <button class="btn btn-danger btn-sm" onclick="cancelOrder('<?= h($o['order_code']) ?>')">Cancel Order</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
