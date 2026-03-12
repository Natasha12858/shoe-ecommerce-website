<?php
require_once __DIR__ . '/../include/db.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/pages/products.php'); exit; }

$db   = getDB();
$stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
if (!$p) { header('Location: ' . BASE_URL . '/pages/products.php'); exit; }

$pageTitle  = $p['name'];
$activePage = 'products';
$imgExists  = !empty($p['image_path']) && file_exists(UPLOAD_DIR . $p['image_path']);
$imgFullPath = $imgExists ? (UPLOAD_URL . $p['image_path']) : (BASE_URL . '/assets/img/placeholder.svg');
$imgFilePath = $imgExists ? ('uploads/products/' . $p['image_path']) : 'No image uploaded';

include __DIR__ . '/../include/header.php';
?>

<div class="product-box">
  <!-- Image Panel -->
  <div class="product-img-panel">
    <?php if ($imgExists): ?>
      <img src="<?= h($imgFullPath) ?>" alt="<?= h($p['name']) ?>" style="width:100%;height:100%;object-fit:cover">
    <?php else: ?>
      <div style="text-align:center;padding:40px">
        <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="no image" style="width:280px;opacity:0.35">
        <p style="color:var(--muted);font-size:0.75rem;letter-spacing:2px;text-transform:uppercase;margin-top:20px">No Image Available</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- Info Panel -->
  <div class="product-info">
    <div class="p-brand"><?= h($p['brand']) ?></div>
    <h1 class="p-name"><?= h($p['name']) ?></h1>
    <p class="p-desc"><?= h($p['description']) ?></p>
    <div class="p-price"><?= fmt($p['price']) ?></div>

    <!-- Image path info box -->
    <div class="p-path">
      <div style="margin-bottom:6px;font-size:0.65rem;letter-spacing:3px;text-transform:uppercase;color:var(--muted)">Image Path</div>
      <?php if ($imgExists): ?>
        <span><?= h($imgFilePath) ?></span><br>
        <span style="color:var(--accent)"><?= h($imgFullPath) ?></span>
      <?php else: ?>
        <span>No image uploaded for this product.</span>
        <a href="<?= BASE_URL ?>/pages/admin-products.php?edit=<?= $p['id'] ?>" style="color:var(--accent);margin-left:8px;font-size:0.72rem">Upload →</a>
      <?php endif; ?>
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <button class="btn" onclick="addToCart(<?= $p['id'] ?>)">Add to Cart</button>
      <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/products.php">← Back to Shop</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
