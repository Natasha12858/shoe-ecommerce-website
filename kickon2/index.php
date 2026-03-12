<?php
include_once __DIR__ . '/include/db.php';
$pageTitle  = 'Home';
$activePage = 'home';

// Fetch featured products (first 4)
$db   = getDB();
$res  = $db->query('SELECT * FROM products ORDER BY id LIMIT 4');
$featured = $res->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/include/header.php';
?>

<!-- ══ HERO ══ -->
<section class="hero">
  <div class="hero-tag">New Season 2026</div>
  <h1>Step Into <span style="color:var(--accent)">Premium</span> Style</h1>
  <p>Best shoes. Best prices. Discover curated kicks for every stride.</p>
  <div style="display:flex;gap:14px;flex-wrap:wrap">
    <a class="btn" href="<?= BASE_URL ?>/pages/products.php">Shop Now →</a>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/about.php">Our Story</a>
  </div>
  <div class="hero-stats">
    <div class="hero-stat"><div class="hero-stat-num">200+</div><div class="hero-stat-lbl">Styles</div></div>
    <div class="hero-stat"><div class="hero-stat-num">10+</div><div class="hero-stat-lbl">Brands</div></div>
    <div class="hero-stat"><div class="hero-stat-num">Free</div><div class="hero-stat-lbl">Shipping</div></div>
  </div>
</section>

<!-- ══ BRANDS BAR ══ -->
<div class="brands-bar">
  <span class="brands-bar-label">Our Brands</span>
  <svg height="22" viewBox="0 0 640 200" fill="none" xmlns="http://www.w3.org/2000/svg" style="opacity:0.5;flex-shrink:0"><path d="M0 170L498.5 30C516.7 24.5 529.7 21.7 540.4 22.4C558.2 23.5 566.5 33.8 557.3 50.3C549.8 63.8 529.5 79.7 498.5 91.8L154 221L0 170Z" fill="white"/></svg>
  <span class="brand-item">adidas</span>
  <span class="brand-item">PUMA</span>
  <span class="brand-item" style="font-family:'Bebas Neue',sans-serif;font-size:1.5rem;letter-spacing:4px">BATA</span>
  <span class="brand-item" style="font-family:Georgia,serif;font-style:italic">Clarks</span>
  <span class="brand-item" style="font-weight:600;font-size:0.85rem;letter-spacing:4px;text-transform:uppercase">Lux<span style="color:#e8ff00">Step</span></span>
</div>

<!-- ══ PROMO CARDS ══ -->
<div class="promo-grid">
  <div class="promo-card">
    <div>
      <div class="promo-tag">Limited Offer</div>
      <div class="promo-title">FLAT 30–50%<br>OFF NIKE</div>
      <p class="promo-sub">Top Nike styles at unbeatable prices. Limited stock.</p>
    </div>
    <a class="btn btn-sm" href="<?= BASE_URL ?>/pages/products.php" style="width:fit-content;margin-top:20px">Shop Sale →</a>
  </div>
  <div class="promo-card promo-card-dark">
    <div>
      <div class="promo-tag">New Arrivals</div>
      <div class="promo-title">FRESH<br>KICKS</div>
      <p class="promo-sub">Brand new styles just dropped.</p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/pages/products.php" style="width:fit-content;margin-top:20px">Explore Now →</a>
  </div>
  <div class="promo-card">
    <div>
      <div class="promo-tag">Free Delivery</div>
      <div class="promo-title">SHIP<br>ANYWHERE</div>
      <p class="promo-sub">Free shipping on all orders. Easy returns within 30 days.</p>
    </div>
    <a class="btn btn-sm" href="<?= BASE_URL ?>/pages/products.php" style="width:fit-content;margin-top:20px">Shop Now →</a>
  </div>
</div>

<!-- ══ FEATURED PRODUCTS ══ -->
<div class="section-header" style="margin-top:0">
  <h2>Featured</h2>
  <span>Hand-picked for you</span>
</div>
<div class="products-grid">
  <?php foreach ($featured as $p): ?>
  <div class="card">
    <a href="<?= BASE_URL ?>/pages/product-detail.php?id=<?= $p['id'] ?>" style="text-decoration:none;color:inherit">
      <div class="card-img">
        <?php if (!empty($p['image_path']) && file_exists(UPLOAD_DIR . $p['image_path'])): ?>
          <img src="<?= UPLOAD_URL . h($p['image_path']) ?>" alt="<?= h($p['name']) ?>">
        <?php else: ?>
          <img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="<?= h($p['name']) ?>" style="opacity:0.5">
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="card-brand"><?= h($p['brand']) ?></div>
        <h3><?= h($p['name']) ?></h3>
        <div class="card-price"><?= fmt($p['price']) ?></div>
      </div>
    </a>
    <div class="card-footer">
      <button class="btn btn-sm" onclick="addToCart(<?= $p['id'] ?>)">Add to Cart</button>
      <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/pages/product-detail.php?id=<?= $p['id'] ?>">View</a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<div style="text-align:center;padding:40px">
  <a class="btn btn-outline" href="<?= BASE_URL ?>/pages/products.php">View All Products →</a>
</div>

<!-- ══ WHY KICKON ══ -->
<div style="padding:72px 48px;border-top:1px solid var(--border)">
  <div style="display:flex;align-items:baseline;gap:16px;margin-bottom:48px">
    <h2 style="font-family:'Bebas Neue',sans-serif;font-size:3rem;letter-spacing:2px">Why KickOn?</h2>
    <span style="color:var(--muted);font-size:0.85rem">What sets us apart</span>
  </div>
  <div class="why-grid">
    <div class="why-card"><div class="why-icon">👟</div><h3>200+ Styles</h3><p>From formal oxfords to trail runners — we have a shoe for every occasion.</p></div>
    <div class="why-card"><div class="why-icon">✅</div><h3>100% Authentic</h3><p>Every product is sourced from authorised brand distributors.</p></div>
    <div class="why-card"><div class="why-icon">🚚</div><h3>Free Shipping</h3><p>No minimum order. Fast delivery with real-time tracking.</p></div>
    <div class="why-card"><div class="why-icon">↩️</div><h3>Easy Returns</h3><p>Not the right fit? Return within 30 days — no questions asked.</p></div>
  </div>
</div>

<?php include __DIR__ . '/include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
