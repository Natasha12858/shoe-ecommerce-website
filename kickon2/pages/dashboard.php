<?php
include_once __DIR__ . '/../include/db.php';
requireLogin();

$user = currentUser();
$uid  = (int)$_SESSION['user_id'];
$db   = getDB();

// Stats
$ordersRow = $db->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS spent FROM orders WHERE user_id=?');
$ordersRow->bind_param('i', $uid); $ordersRow->execute();
$stats = $ordersRow->get_result()->fetch_assoc();

// Recent orders
$recent = $db->prepare('SELECT o.order_code,o.total,o.payment_method,o.status,o.created_at, GROUP_CONCAT(p.name SEPARATOR ", ") AS products FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id WHERE o.user_id=? GROUP BY o.id ORDER BY o.created_at DESC LIMIT 5');
$recent->bind_param('i', $uid); $recent->execute();
$recentOrders = $recent->get_result()->fetch_all(MYSQLI_ASSOC);

// Profile update
$profileMsg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_profile'])) {
    $fname   = trim($_POST['first_name'] ?? '');
    $lname   = trim($_POST['last_name']  ?? '');
    $mobile  = trim($_POST['mobile']     ?? '');
    $address = trim($_POST['address']    ?? '');
    $upd = $db->prepare('UPDATE users SET first_name=?,last_name=?,mobile=?,address=? WHERE id=?');
    $upd->bind_param('ssssi', $fname, $lname, $mobile, $address, $uid);
    $upd->execute();
    $user = currentUser();
    $profileMsg = 'Profile updated successfully! ✅';
}

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
$activeTab  = $_GET['tab'] ?? 'orders';
include __DIR__ . '/../include/header.php';
?>

<div class="dashboard-wrap">
  <div style="margin-bottom:40px">
    <h1 style="font-family:'Bebas Neue',sans-serif;font-size:2.5rem">My Dashboard</h1>
    <p style="color:var(--muted)">Welcome back, <?= h($user['first_name']) ?>! Here's your activity overview.</p>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Total Orders</div><div class="stat-value"><?= (int)$stats['cnt'] ?></div></div>
    <div class="stat-card"><div class="stat-label">Cart Items</div><div class="stat-value"><?= cartCount() ?></div></div>
    <div class="stat-card"><div class="stat-label">Total Spent</div><div class="stat-value"><?= fmt($stats['spent']) ?></div></div>
  </div>

  <!-- Tabs -->
  <div class="tab-bar">
    <a class="tab-btn <?= $activeTab==='orders'?'active':'' ?>"  href="?tab=orders">Recent Orders</a>
    <a class="tab-btn <?= $activeTab==='account'?'active':'' ?>" href="?tab=account">Account Info</a>
  </div>

  <!-- Tab: Recent Orders -->
  <div class="tab-pane <?= $activeTab==='orders'?'active':'' ?>" id="tab-orders">
    <table class="order-table">
      <thead><tr><th>Order ID</th><th>Products</th><th>Amount</th><th>Payment</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (empty($recentOrders)): ?>
          <tr><td colspan="5" style="color:var(--muted);text-align:center;padding:32px">No orders yet</td></tr>
        <?php else: ?>
          <?php foreach ($recentOrders as $o):
            $cls = ['delivered'=>'badge-success','transit'=>'badge-transit','processing'=>'badge-pending','cancelled'=>'badge-cancelled'][$o['status']] ?? 'badge-pending';
            $lbl = ['delivered'=>'Delivered','transit'=>'In Transit','processing'=>'Processing','cancelled'=>'Cancelled'][$o['status']] ?? $o['status'];
          ?>
          <tr>
            <td>#<?= h($o['order_code']) ?></td>
            <td style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($o['products']) ?></td>
            <td><?= fmt($o['total']) ?></td>
            <td><span style="color:var(--muted);font-size:0.8rem"><?= h($o['payment_method']) ?></span></td>
            <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    <div style="margin-top:20px">
      <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/pages/orders.php">View All Orders →</a>
    </div>
  </div>

  <!-- Tab: Account Info -->
  <div class="tab-pane <?= $activeTab==='account'?'active':'' ?>" id="tab-account">
    <?php if ($profileMsg): ?>
      <div class="flash flash-success" style="margin-bottom:20px;padding:12px 16px;max-width:480px"><?= h($profileMsg) ?></div>
    <?php endif; ?>
    <form method="POST" style="max-width:480px">
      <div class="form-row">
        <div class="form-group"><label>First Name</label><input type="text" name="first_name" value="<?= h($user['first_name']) ?>" required></div>
        <div class="form-group"><label>Last Name</label><input type="text" name="last_name"  value="<?= h($user['last_name'])  ?>" required></div>
      </div>
      <div class="form-group"><label>Email</label><input type="email" value="<?= h($user['email']) ?>" readonly></div>
      <div class="form-group"><label>Mobile</label><input type="text" name="mobile" value="<?= h($user['mobile'] ?? '') ?>"></div>
      <div class="form-group"><label>Default Address</label><input type="text" name="address" value="<?= h($user['address'] ?? '') ?>" placeholder="123, MG Road, Mumbai — 400001"></div>
      <button class="btn btn-sm" type="submit" name="save_profile">Save Changes</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
