<?php
include_once __DIR__ . '/../include/db.php';
$pageTitle  = 'Shop';
$activePage = 'products';

// Search / filter
$search = trim($_GET['q'] ?? '');
$brand  = trim($_GET['brand'] ?? '');
$gender  = trim($_GET['gender'] ?? '');
$sort   = $_GET['sort'] ?? 'id';

$db     = getDB();
$where  = [];
$params = [];
$types  = '';
if ($search) { $where[] = '(name LIKE ? OR brand LIKE ?)'; $like = "%$search%"; $params[] = $like; $params[] = $like; $types .= 'ss'; }
if ($brand)  { $where[] = 'brand = ?'; $params[] = $brand; $types .= 's'; }
if ($gender) { $where[] = 'gender = ?'; $params[] = $gender;$types .= 's'; }
$sql = 'SELECT * FROM products' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
$sql .= match($sort) { 'price_asc'=>' ORDER BY price ASC', 'price_desc'=>' ORDER BY price DESC', 'name'=>' ORDER BY name ASC', default=>' ORDER BY id ASC' };

$stmt = $db->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// All brands for filter dropdown
$brands = $db->query('SELECT DISTINCT brand FROM products ORDER BY brand')->fetch_all(MYSQLI_ASSOC);

include_once __DIR__ .'/../include/header.php';
?>

<div class="section-header">
  <h1>All Shoes</h1>
  <span><?= count($products) ?> styles</span>
</div>

<!-- Filter Bar -->
<div style="padding:20px 48px;border-bottom:1px solid var(--border);display:flex;gap:12px;flex-wrap:wrap;align-items:center;background:var(--card-bg)">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;width:100%">
    <input name="q" value="<?= h($search) ?>" placeholder="Search shoes..." style="background:var(--black);border:1px solid var(--border);color:var(--white);padding:10px 16px;font-family:'DM Sans',sans-serif;font-size:0.9rem;outline:none;width:220px">
    <select name="brand" style="background:var(--black);border:1px solid var(--border);color:var(--white);padding:10px 16px;font-family:'DM Sans',sans-serif;font-size:0.9rem;outline:none">
      <option value="">All Brands</option>
      <?php foreach ($brands as $b): ?>
        <option value="<?= h($b['brand']) ?>" <?= $brand===$b['brand']?'selected':'' ?>><?= h($b['brand']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="gender">
    <option value="">All</option>
    <option value="men" <?= $gender==='men'?'selected':'' ?>>Men</option>
    <option value="women" <?= $gender==='women'?'selected':'' ?>>Women</option>
   </select>
    <select name="sort" style="background:var(--black);border:1px solid var(--border);color:var(--white);padding:10px 16px;font-family:'DM Sans',sans-serif;font-size:0.9rem;outline:none">
      <option value="id"         <?= $sort==='id'?'selected':'' ?>>Default</option>
      <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price: Low → High</option>
      <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High → Low</option>
      <option value="name"       <?= $sort==='name'?'selected':'' ?>>Name A–Z</option>
    </select>
    <button class="btn btn-sm" type="submit">Filter</button>
    <?php if ($search || $brand||$gender||$sort): ?>
      <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-outline btn-sm">Clear</a>
    <?php endif; ?>
  </form>
</div>

<?php if (empty($products)): ?>
  <div class="empty-state">
    <div class="empty-icon">🔍</div>
    <h3 style="color:var(--white);margin-bottom:8px">No products found</h3>
    <p>Try a different search or filter.</p>
    <a href="<?= BASE_URL ?>/pages/products.php" class="btn" style="margin-top:24px">View All</a>
  </div>
<?php else: ?>
<div class="products-grid">
  <?php foreach ($products as $p): ?>
  <div class="card">
    <a href="<?= BASE_URL ?>/pages/product-detail.php?id=<?= $p['id'] ?>" style="text-decoration:none;color:inherit">
      <div class="card-img">
        <?php if (!empty($p['image_path']) && file_exists(UPLOAD_DIR . $p['image_path'])): ?>
          <img src="<?= UPLOAD_URL . h($p['image_path']) ?>" alt="<?= h($p['name']) ?>">
        <?php else: ?>
          <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="no image" style="opacity:0.4">
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="card-brand"><?= h($p['brand']) ?><?= h($p['gender']) ?></div>
        <h3><?= h($p['name']) ?></h3>
        <div class="card-price"><?= fmt($p['price']) ?></div>
        <!-- COLOR -->
    <label>Color</label>
    <select>
      <option>Black</option>
      <option>White</option>
      <option>Red</option>
      <option>Blue</option>
    </select>

    <!-- SIZE -->
    <label style="margin-top:6px;">Size</label>
    <select>
      <option value ="6">6</option>
      <option value ="7">7</option>
      <option value ="8">8</option>
      <option value ="9">9</option>
      
    </select>
      </div>
    </a>
    <div class="card-footer">
      <button class="btn btn-sm" onclick="addToCart(<?= $p['id'] ?>)">Add to Cart</button>
      <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/pages/product-detail.php?id=<?= $p['id'] ?>">View</a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include_once __DIR__ . '/../include/footer.php'; ?>
<script>
  function addToCart(productId){
    fetch('/kickon2/pages/add_to_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + encodeURIComponent(productId)
    })
    .then(res => res.text())
    .then(data => {
        alert(data); // DEBUG
        if(data.trim()==='login'){
            window.location.href='/kickon2/pages/login.php';
        }
        if(data.trim()==='ok'){
            alert('Added to cart ✅');
        }
    });
}
var BASE_URL='<?= BASE_URL ?>';
</script>