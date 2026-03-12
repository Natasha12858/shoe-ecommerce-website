<?php
require_once __DIR__ . '/../include/db.php';
$pageTitle  = 'About Us';
$activePage = 'about';
include __DIR__ . '/../include/header.php';
?>

<div class="about-hero">
  <div class="about-hero-text">
    <h2 style="font-family:'Bebas Neue',sans-serif;font-size:clamp(3rem,6vw,5rem);letter-spacing:2px;margin-bottom:20px;line-height:1">
      We Are <span style="color:var(--accent)">KickOn</span>
    </h2>
    <p style="color:var(--muted);line-height:1.8;font-size:1rem;margin-bottom:16px">Founded in 2020 in the heart of Mumbai, KickOn was born from a single obsession — putting the perfect pair of shoes on every foot. We believe footwear is identity, movement, and self-expression all in one.</p>
    <p style="color:var(--muted);line-height:1.8;font-size:1rem;margin-bottom:16px">From premium leather loafers to trail-ready hikers, our curated collection spans every lifestyle. We partner directly with master craftsmen and emerging brands to bring you quality that speaks for itself.</p>
    <a class="btn" href="<?= BASE_URL ?>/pages/products.php" style="margin-top:16px">Explore Collection →</a>
  </div>
  <div class="about-big-text">KICK<br>ON</div>
</div>

<div style="padding:60px 48px 32px;border-bottom:1px solid var(--border)">
  <h2 style="font-family:'Bebas Neue',sans-serif;font-size:2.5rem;letter-spacing:2px;margin-bottom:32px">What We Stand For</h2>
  <div class="values-grid">
    <div class="value-card"><div style="font-size:2.5rem;margin-bottom:16px">🎯</div><h3>Quality First</h3><p>Every product is hand-picked and tested. We reject anything that doesn't meet our strict benchmarks for material, comfort, and durability.</p></div>
    <div class="value-card"><div style="font-size:2.5rem;margin-bottom:16px">🚀</div><h3>Fast Delivery</h3><p>We ship pan-India within 2–4 business days. Our logistics network ensures your kicks arrive on time, every time.</p></div>
    <div class="value-card"><div style="font-size:2.5rem;margin-bottom:16px">♻️</div><h3>Sustainable Style</h3><p>We're committed to eco-conscious sourcing and packaging. Fashion shouldn't cost the planet — so we're doing our part to change that.</p></div>
  </div>
</div>

<div style="padding:60px 48px">
  <h2 style="font-family:'Bebas Neue',sans-serif;font-size:2.5rem;letter-spacing:2px;margin-bottom:32px">Meet the Team</h2>
  <div class="team-grid">
    <div class="team-card"><div class="team-avatar">👨‍💼</div><h4>Arjun Mehta</h4><span>Founder & CEO</span></div>
    <div class="team-card"><div class="team-avatar">👩‍🎨</div><h4>Priya Sharma</h4><span>Head of Design</span></div>
    <div class="team-card"><div class="team-avatar">👨‍💻</div><h4>Rohan Das</h4><span>Tech Lead</span></div>
    <div class="team-card"><div class="team-avatar">👩‍💼</div><h4>Nisha Patel</h4><span>Customer Success</span></div>
  </div>
</div>

<div class="about-stats-bar">
  <div><div class="about-stat-num">50K+</div><div class="about-stat-lbl">Happy Customers</div></div>
  <div><div class="about-stat-num">200+</div><div class="about-stat-lbl">Shoe Styles</div></div>
  <div><div class="about-stat-num">30+</div><div class="about-stat-lbl">Brand Partners</div></div>
  <div><div class="about-stat-num">4.8★</div><div class="about-stat-lbl">Avg. Rating</div></div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>var BASE_URL='<?= BASE_URL ?>';</script>
