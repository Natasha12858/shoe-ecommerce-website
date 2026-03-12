<?php
require_once __DIR__ . '/../include/db.php';
$pageTitle  = 'Track Order';
$activePage = 'tracking';
$preCode = strtoupper(trim($_GET['code'] ?? ''));
include __DIR__ . '/../include/header.php';
?>

<style>
.tracking-wrap{max-width:720px;margin:0 auto;padding:60px 24px}
.track-hero{text-align:center;margin-bottom:48px}
.track-hero h1{font-family:'Bebas Neue',sans-serif;font-size:clamp(2.5rem,8vw,4rem);letter-spacing:2px;margin-bottom:8px}
.track-hero p{color:var(--muted);font-size:0.95rem}
.tracking-row{display:flex;gap:12px;margin-bottom:48px}
.tracking-row input{flex:1;background:var(--card-bg);border:1px solid var(--border);color:var(--white);padding:16px 20px;font-family:'DM Sans',sans-serif;font-size:1rem;outline:none;transition:border-color 0.2s}
.tracking-row input:focus{border-color:var(--accent)}
.track-result{display:none;animation:fadeIn 0.3s ease}
.track-result.show{display:block}
@keyframes fadeIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}

/* Order header card */
.track-header{background:var(--card-bg);border:1px solid var(--border);padding:24px 28px;margin-bottom:32px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px}
.track-order-id{font-family:'Bebas Neue',sans-serif;font-size:1.6rem;letter-spacing:2px;color:var(--accent)}
.track-meta{display:flex;flex-direction:column;gap:4px}
.track-meta-row{font-size:0.78rem;color:var(--muted);letter-spacing:1px}
.track-meta-row span{color:var(--white)}

/* Stepper */
.stepper{position:relative;padding-left:32px;margin-bottom:32px}
.step{position:relative;padding-bottom:36px;transition:all 0.3s}
.step:last-child{padding-bottom:0}
.step::before{content:'';position:absolute;left:-24px;top:8px;bottom:-28px;width:2px;background:var(--border);transition:background 0.4s}
.step:last-child::before{display:none}
.step.done::before{background:var(--accent)}
.step-dot{position:absolute;left:-32px;top:4px;width:16px;height:16px;border-radius:50%;background:var(--border);border:2px solid var(--border);transition:all 0.3s;z-index:1}
.step.done .step-dot{background:var(--accent);border-color:var(--accent);box-shadow:0 0 0 4px rgba(232,255,0,0.12)}
.step.curr .step-dot{background:var(--black);border-color:var(--accent);box-shadow:0 0 0 6px rgba(232,255,0,0.18);animation:pulse 1.5s infinite}
.step.cancelled .step-dot{background:var(--red);border-color:var(--red);box-shadow:0 0 0 4px rgba(255,85,85,0.12)}
@keyframes pulse{0%,100%{box-shadow:0 0 0 6px rgba(232,255,0,0.18)}50%{box-shadow:0 0 0 10px rgba(232,255,0,0.06)}}
.step-content{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px}
.step-title{font-weight:600;font-size:0.95rem;margin-bottom:4px}
.step-title.dim{color:var(--muted);font-weight:400}
.step-desc{font-size:0.78rem;color:var(--muted)}
.step-date{font-size:0.78rem;color:var(--muted);text-align:right;white-space:nowrap}
.step.done .step-title,.step.curr .step-title{color:var(--white)}
.step.cancelled .step-title{color:var(--red)}

/* ETA card */
.eta-card{background:rgba(232,255,0,0.05);border:1px solid rgba(232,255,0,0.2);padding:16px 20px;display:flex;align-items:center;gap:16px;margin-bottom:24px}
.eta-card .eta-icon{font-size:2rem}
.eta-label{font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--accent);margin-bottom:4px}
.eta-val{font-family:'Bebas Neue',sans-serif;font-size:1.3rem;letter-spacing:1px}

/* Products in order */
.track-products{background:var(--card-bg);border:1px solid var(--border);padding:0;margin-bottom:24px;overflow:hidden}
.track-products-header{padding:14px 20px;border-bottom:1px solid var(--border);font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted)}
.track-product-row{display:flex;align-items:center;gap:12px;padding:14px 20px;border-bottom:1px solid var(--border)}
.track-product-row:last-child{border-bottom:none}
.track-product-dot{width:8px;height:8px;border-radius:50%;background:var(--accent);flex-shrink:0}

/* Help box */
.track-help{border:1px solid var(--border);padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}

/* Recent searches */
.recent-searches{margin-bottom:32px}
.recent-label{font-size:0.7rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-bottom:12px}
.recent-tags{display:flex;gap:8px;flex-wrap:wrap}
.recent-tag{background:var(--card-bg);border:1px solid var(--border);color:var(--muted);padding:6px 14px;font-size:0.78rem;cursor:pointer;letter-spacing:1px;transition:all 0.2s}
.recent-tag:hover{border-color:var(--accent);color:var(--accent)}

@media(max-width:600px){
  .tracking-row{flex-direction:column}
  .track-header{flex-direction:column}
  .eta-card{flex-direction:column;text-align:center}
}
</style>

<div class="tracking-wrap">
  <div class="track-hero">
    <h1>Track Your Order</h1>
    <p>Enter your Order ID to get a real-time status update</p>
  </div>

  <div class="tracking-row">
    <input type="text" id="track-input" placeholder="e.g. KO-A1B2C3" value="<?= h($preCode) ?>">
    <button class="btn" onclick="trackOrder()">Track →</button>
  </div>

  <!-- Recent searches placeholder -->
  <div class="recent-searches" id="recent-searches" style="display:none">
    <div class="recent-label">Recent Searches</div>
    <div class="recent-tags" id="recent-tags"></div>
  </div>

  <!-- Result -->
  <div class="track-result" id="track-result">

    <!-- Header card -->
    <div class="track-header">
      <div>
        <div class="track-order-id" id="tr-id"></div>
        <div class="track-meta" id="tr-meta"></div>
      </div>
      <span class="badge" id="tr-badge"></span>
    </div>

    <!-- ETA (shown for processing/transit) -->
    <div class="eta-card" id="tr-eta" style="display:none">
      <div class="eta-icon">🚚</div>
      <div>
        <div class="eta-label">Estimated Delivery</div>
        <div class="eta-val" id="tr-eta-val"></div>
      </div>
    </div>

    <!-- Items in order -->
    <div class="track-products" id="tr-products">
      <div class="track-products-header">Items in this order</div>
      <div id="tr-products-list"></div>
    </div>

    <!-- Stepper -->
    <div class="stepper" id="tr-stepper"></div>

    <!-- Help -->
    <div class="track-help">
      <div>
        <div style="font-weight:600;margin-bottom:4px">Need help with this order?</div>
        <div style="font-size:0.82rem;color:var(--muted)">Our support team is available 9 AM – 9 PM</div>
      </div>
      <a href="<?= BASE_URL ?>/pages/contact.php" class="btn btn-outline btn-sm">Contact Support →</a>
    </div>
  </div>

  <!-- Not Found -->
  <div id="track-notfound" style="display:none;text-align:center;padding:48px 0">
    <div style="font-size:4rem;margin-bottom:16px">🔍</div>
    <h3 style="color:var(--white);margin-bottom:8px;font-family:'Bebas Neue',sans-serif;font-size:2rem;letter-spacing:2px">Order Not Found</h3>
    <p style="color:var(--muted);margin-bottom:24px">Please check your Order ID and try again.<br>Format: KO-XXXXXX</p>
    <a class="btn" href="<?= BASE_URL ?>/pages/orders.php">View My Orders</a>
  </div>
</div>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>
var BASE_URL = '<?= BASE_URL ?>';
var recentSearches = JSON.parse(localStorage.getItem('ko_recent_searches') || '[]');

function updateRecentUI() {
  if (recentSearches.length === 0) { document.getElementById('recent-searches').style.display='none'; return; }
  document.getElementById('recent-searches').style.display='block';
  document.getElementById('recent-tags').innerHTML = recentSearches.slice(0,5).map(function(c){
    return '<div class="recent-tag" onclick="quickTrack(\''+c+'\')">#'+c+'</div>';
  }).join('');
}

function quickTrack(code) {
  document.getElementById('track-input').value = code;
  trackOrder();
}

function addToRecent(code) {
  recentSearches = [code].concat(recentSearches.filter(function(c){return c!==code;})).slice(0,5);
  try { localStorage.setItem('ko_recent_searches', JSON.stringify(recentSearches)); } catch(e){}
  updateRecentUI();
}

// Status steps config
var STATUS_STEPS = {
  processing: { done: 2, label: 'Processing', cls: 'badge-pending' },
  transit:    { done: 4, label: 'In Transit',  cls: 'badge-transit' },
  delivered:  { done: 5, label: 'Delivered',   cls: 'badge-success' },
  cancelled:  { done: 0, label: 'Cancelled',   cls: 'badge-cancelled' }
};

var STEPS = [
  { title: 'Order Placed',         desc: 'Your order has been received and confirmed' },
  { title: 'Payment Confirmed',    desc: 'Payment verified successfully' },
  { title: 'Packed & Dispatched',  desc: 'Your order has been packed and handed to courier' },
  { title: 'Out for Delivery',     desc: 'Your order is out for delivery today' },
  { title: 'Delivered',            desc: 'Package delivered to your address' }
];

function trackOrder() {
  var inp  = document.getElementById('track-input');
  var res  = document.getElementById('track-result');
  var nf   = document.getElementById('track-notfound');
  var code = inp.value.trim().toUpperCase().replace(/^#/, '');
  if (!code) return;

  // Loading state
  res.classList.remove('show');
  nf.style.display = 'none';

  var fd = new FormData(); fd.append('action','track_order'); fd.append('code', code);
  fetch(BASE_URL + '/api/handler.php', { method:'POST', body:fd })
    .then(function(r){ return r.json(); })
    .then(function(data) {
      if (!data.found) { nf.style.display='block'; return; }

      addToRecent(code);
      var o = data.order;
      var st = STATUS_STEPS[o.status] || STATUS_STEPS.processing;
      var orderDate = new Date(o.created_at);

      // Header
      document.getElementById('tr-id').textContent = '#' + o.order_code;
      document.getElementById('tr-meta').innerHTML =
        '<div class="track-meta-row">Ordered on <span>' + orderDate.toLocaleDateString('en-IN',{day:'numeric',month:'long',year:'numeric'}) + '</span></div>' +
        '<div class="track-meta-row">Products: <span>' + o.products + '</span></div>';

      var badge = document.getElementById('tr-badge');
      badge.textContent = st.label;
      badge.className   = 'badge ' + st.cls;

      // ETA
      var etaEl = document.getElementById('tr-eta');
      if (o.status === 'processing' || o.status === 'transit') {
        var eta = new Date(orderDate);
        eta.setDate(eta.getDate() + (o.status === 'transit' ? 2 : 5));
        document.getElementById('tr-eta-val').textContent = eta.toLocaleDateString('en-IN',{weekday:'long',day:'numeric',month:'long'});
        etaEl.style.display = 'flex';
      } else {
        etaEl.style.display = 'none';
      }

      // Products list
      var productList = document.getElementById('tr-products-list');
      var products = o.products.split(', ');
      productList.innerHTML = products.map(function(p){
        return '<div class="track-product-row"><div class="track-product-dot"></div><div style="font-size:0.9rem">'+p+'</div></div>';
      }).join('');

      // Stepper
      var stepperEl = document.getElementById('tr-stepper');
      if (o.status === 'cancelled') {
        stepperEl.innerHTML =
          '<div class="step cancelled">'+
            '<div class="step-dot"></div>'+
            '<div class="step-content">'+
              '<div><div class="step-title">Order Cancelled</div><div class="step-desc">This order has been cancelled</div></div>'+
              '<div class="step-date">'+orderDate.toLocaleDateString('en-IN')+'</div>'+
            '</div>'+
          '</div>';
      } else {
        var doneCount = st.done;
        stepperEl.innerHTML = STEPS.map(function(step, i) {
          var done = i < doneCount;
          var curr = i === doneCount - 1 && o.status !== 'delivered';
          var cls  = done ? ' done' : (curr ? ' curr' : '');
          var d = new Date(orderDate);
          d.setDate(d.getDate() + i);
          return '<div class="step'+cls+'">'+
            '<div class="step-dot"></div>'+
            '<div class="step-content">'+
              '<div>'+
                '<div class="step-title'+((!done&&!curr)?' dim':'')+'">'+(o.status==='delivered'&&i===4?'✓ ':'')+step.title+'</div>'+
                '<div class="step-desc">'+(done||curr?step.desc:'')+'</div>'+
              '</div>'+
              '<div class="step-date">'+(done ? d.toLocaleDateString('en-IN') : (curr?'Today':'Pending'))+'</div>'+
            '</div>'+
          '</div>';
        }).join('');
      }

      res.classList.add('show');
    })
    .catch(function() {
      nf.style.display = 'block';
    });
}

// Enter key
document.getElementById('track-input').addEventListener('keydown', function(e){ if(e.key==='Enter') trackOrder(); });

// Init
updateRecentUI();
<?php if ($preCode): ?>
window.addEventListener('DOMContentLoaded', function(){ trackOrder(); });
<?php endif; ?>
</script>
