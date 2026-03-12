<?php
require_once __DIR__ . '/../include/db.php';
// Simple admin check — in production add proper admin role
requireLogin();

$db  = getDB();
$msg = '';
$err = '';

// ── HANDLE ACTIONS ──
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'add' || $action === 'edit') {
    $pid   = (int)($_POST['pid'] ?? 0);
    $name  = trim($_POST['name']  ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 100);

    if (!$name || !$brand || $price <= 0) { $err = 'Name, brand and price are required.'; }
    else {
        $imgPath = null;

        // Handle image upload
        if (!empty($_FILES['image']['name'])) {
            $file     = $_FILES['image'];
            $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed  = ['jpg','jpeg','png','webp'];
            if (!in_array($ext, $allowed)) {
                $err = 'Only JPG, PNG, WEBP images are allowed.';
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                $err = 'Image must be under 3MB.';
            } else {
                $filename = 'product_' . ($pid ?: 'new') . '_' . time() . '.' . $ext;
                if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
                    $imgPath = $filename;
                } else {
                    $err = 'Failed to upload image.';
                }
            }
        }

        if (!$err) {
            if ($action === 'add') {
                $stmt = $db->prepare('INSERT INTO products (name,brand,description,price,stock,image_path) VALUES (?,?,?,?,?,?)');
                $stmt->bind_param('sssdis', $name, $brand, $desc, $price, $stock, $imgPath);
                // Correct bind
                $stmt = $db->prepare('INSERT INTO products (name,brand,description,price,stock,image_path) VALUES (?,?,?,?,?,?)');
                $stmt->bind_param('sssdis', $name, $brand, $desc, $price, $stock, $imgPath);
                $stmt->execute();
                $msg = 'Product "' . $name . '" added! Image path: uploads/products/' . ($imgPath ?? '(none)');
            } else {
                // Keep existing image if no new upload
                if ($imgPath) {
                    $stmt = $db->prepare('UPDATE products SET name=?,brand=?,description=?,price=?,stock=?,image_path=? WHERE id=?');
                    $stmt->bind_param('sssdi si', $name, $brand, $desc, $price, $stock, $imgPath, $pid);
                    $stmt = $db->prepare('UPDATE products SET name=?,brand=?,description=?,price=?,stock=?,image_path=? WHERE id=?');
                    $stmt->bind_param('sssdisi', $name, $brand, $desc, $price, $stock, $imgPath, $pid);
                } else {
                    $stmt = $db->prepare('UPDATE products SET name=?,brand=?,description=?,price=?,stock=? WHERE id=?');
                    $stmt->bind_param('sssdi i', $name, $brand, $desc, $price, $stock, $pid);
                    $stmt = $db->prepare('UPDATE products SET name=?,brand=?,description=?,price=?,stock=? WHERE id=?');
                    $stmt->bind_param('sssdii', $name, $brand, $desc, $price, $stock, $pid);
                }
                $stmt->execute();
                $msg = 'Product updated!' . ($imgPath ? ' New image: uploads/products/' . $imgPath : '');
            }
        }
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    $pid  = (int)$_GET['id'];
    $stmt = $db->prepare('DELETE FROM products WHERE id=?');
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $msg = 'Product deleted.';
}

// Fetch for edit
$editProduct = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM products WHERE id=?');
    $stmt->bind_param('i', (int)$_GET['edit']);
    $stmt->execute();
    $editProduct = $stmt->get_result()->fetch_assoc();
}

// Fetch all products
$products = $db->query('SELECT * FROM products ORDER BY id')->fetch_all(MYSQLI_ASSOC);

$pageTitle  = 'Admin — Products';
$activePage = '';
include __DIR__ . '/../include/header.php';
?>

<div class="section-header">
  <h1>Admin — Products</h1>
  <span><?= count($products) ?> products</span>
</div>

<?php if ($msg): ?><div class="flash flash-success" style="padding:12px 48px"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="flash flash-error"   style="padding:12px 48px"><?= h($err) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 420px;gap:0;min-height:80vh">

  <!-- Product List -->
  <div style="padding:32px 48px;border-right:1px solid var(--border)">
    <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;margin-bottom:24px">All Products</h3>
    <div class="admin-grid">
      <?php foreach ($products as $p):
        $imgE = !empty($p['image_path']) && file_exists(UPLOAD_DIR . $p['image_path']);
      ?>
      <div class="admin-card">
        <div style="display:flex;gap:16px;align-items:flex-start;margin-bottom:14px">
          <div class="admin-img">
            <?php if ($imgE): ?>
              <img src="<?= UPLOAD_URL . h($p['image_path']) ?>" alt="<?= h($p['name']) ?>">
            <?php else: ?>
              <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="no img" style="width:100%;height:100%;opacity:0.3">
            <?php endif; ?>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-weight:600;margin-bottom:2px"><?= h($p['name']) ?></div>
            <div style="font-size:0.7rem;color:var(--muted);letter-spacing:2px;text-transform:uppercase"><?= h($p['brand']) ?></div>
            <div style="font-family:'Bebas Neue',sans-serif;font-size:1.2rem;color:var(--accent);margin-top:4px"><?= fmt($p['price']) ?></div>
          </div>
        </div>
        <!-- Image path display -->
        <div style="font-size:0.7rem;color:var(--muted);margin-bottom:10px;padding:8px;background:#111;border:1px solid var(--border);word-break:break-all">
          <div style="letter-spacing:2px;text-transform:uppercase;margin-bottom:4px">Image Path</div>
          <?php if ($imgE): ?>
            <span style="color:var(--accent)">uploads/products/<?= h($p['image_path']) ?></span>
          <?php else: ?>
            <span>Not set — no image uploaded</span>
          <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px">
          <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
          <a href="<?= BASE_URL ?>/pages/product-detail.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline" target="_blank">View</a>
          <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Add / Edit Form -->
  <div style="padding:32px">
    <h3 style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:2px;margin-bottom:24px">
      <?= $editProduct ? 'Edit Product #' . $editProduct['id'] : 'Add New Product' ?>
    </h3>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
      <?php if ($editProduct): ?>
        <input type="hidden" name="pid" value="<?= $editProduct['id'] ?>">
      <?php endif; ?>

      <div class="form-group">
        <label>Product Name</label>
        <input type="text" name="name" value="<?= h($editProduct['name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Brand</label>
        <input type="text" name="brand" value="<?= h($editProduct['brand'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description"><?= h($editProduct['description'] ?? '') ?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Price (₹)</label>
          <input type="number" name="price" value="<?= h($editProduct['price'] ?? '') ?>" min="1" step="0.01" required>
        </div>
        <div class="form-group">
          <label>Stock</label>
          <input type="number" name="stock" value="<?= h($editProduct['stock'] ?? 100) ?>" min="0">
        </div>
      </div>

      <!-- Image Upload -->
      <div class="form-group">
        <label>Product Image <?= $editProduct ? '(leave blank to keep current)' : '' ?></label>
        <input type="file" name="image" id="product-img-input" accept="image/jpeg,image/png,image/webp">
        <div class="img-preview" id="img-preview">
          <?php if (!empty($editProduct['image_path']) && file_exists(UPLOAD_DIR . $editProduct['image_path'])): ?>
            <img src="<?= UPLOAD_URL . h($editProduct['image_path']) ?>" alt="current image">
          <?php else: ?>
            <span>No image</span>
          <?php endif; ?>
        </div>
        <div class="img-path-info" id="img-path-display">
          <?php if (!empty($editProduct['image_path'])): ?>
            Current path: <span>uploads/products/<?= h($editProduct['image_path']) ?></span>
          <?php else: ?>
            No image uploaded yet. Accepted: JPG, PNG, WEBP · Max 3MB
          <?php endif; ?>
        </div>
      </div>

      <div style="display:flex;gap:12px;margin-top:8px">
        <button class="btn" type="submit"><?= $editProduct ? 'Update Product' : 'Add Product' ?></button>
        <?php if ($editProduct): ?>
          <a href="<?= BASE_URL ?>/pages/admin-products.php" class="btn btn-outline">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
