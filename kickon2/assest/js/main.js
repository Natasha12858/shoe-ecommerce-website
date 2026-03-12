// ── KickOn main.js ──

// Toast
function showToast(msg) {
  var t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(t._timer);
  t._timer = setTimeout(function(){ t.classList.remove('show'); }, 2800);
}

// Tab switching
function switchTab(paneId, btn) {
  document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('active'); });
  document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
  var pane = document.getElementById(paneId);
  if (pane) pane.classList.add('active');
  if (btn)  btn.classList.add('active');
}

// Order card toggle
function toggleOrder(id) {
  var el = document.getElementById(id);
  if (el) el.classList.toggle('open');
}

// Payment method selection
function selectPayment(el) {
  document.querySelectorAll('.pay-opt[data-pay]').forEach(function(o){
    o.classList.remove('selected');
    var chk = o.querySelector('.pay-check');
    if (chk) chk.textContent = '';
  });
  el.classList.add('selected');
  var chk = el.querySelector('.pay-check');
  if (chk) chk.textContent = '✓';

  var pay = el.dataset.pay;
  document.querySelectorAll('.extra-field').forEach(function(f){ f.classList.remove('show'); });
  var map = {card:'cf-card', upi:'cf-upi', netbanking:'cf-nb', wallet:'cf-wallet', emi:'cf-emi'};
  if (map[pay]) { var f = document.getElementById(map[pay]); if (f) f.classList.add('show'); }
}

function selectWallet(el) {
  document.querySelectorAll('[data-wallet]').forEach(function(w){ w.classList.remove('selected'); });
  el.classList.add('selected');
}

// Card number formatting
var cardNum = document.getElementById('card-num');
if (cardNum) {
  cardNum.addEventListener('input', function(){
    var v = this.value.replace(/\D/g,'').substring(0,16);
    this.value = v.replace(/(.{4})/g,'$1 ').trim();
  });
}
var cardExp = document.getElementById('card-exp');
if (cardExp) {
  cardExp.addEventListener('input', function(){
    var v = this.value.replace(/\D/g,'').substring(0,4);
    if (v.length >= 3) v = v.substring(0,2) + '/' + v.substring(2);
    this.value = v;
  });
}

// Image preview on file input
var imgInput = document.getElementById('product-img-input');
if (imgInput) {
  imgInput.addEventListener('change', function(){
    var file = this.files[0];
    var preview = document.getElementById('img-preview');
    var pathInfo = document.getElementById('img-path-display');
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function(e){
      if (preview) {
        preview.innerHTML = '<img src="' + e.target.result + '" alt="preview">';
      }
      if (pathInfo) {
        pathInfo.innerHTML = 'File: <span>' + file.name + '</span> (' + (file.size/1024).toFixed(1) + ' KB)';
      }
    };
    reader.readAsDataURL(file);
  });
}

// Flash auto-hide
document.querySelectorAll('.flash').forEach(function(el){
  setTimeout(function(){ el.style.opacity='0'; el.style.transition='opacity 0.5s'; setTimeout(function(){ el.remove(); },500); }, 4000);
});

// Tracking Enter key
var trackInput = document.getElementById('track-input');
if (trackInput) {
  trackInput.addEventListener('keydown', function(e){ if(e.key==='Enter') trackOrder(); });
}

// Tracking (AJAX)
function trackOrder() {
  var inp = document.getElementById('track-input');
  var res = document.getElementById('track-result');
  var nf  = document.getElementById('track-notfound');
  if (!inp || !res || !nf) return;

  var code = inp.value.trim().toUpperCase().replace(/^#/,'');
  if (!code) return;

  var fd = new FormData(); fd.append('action','track_order'); fd.append('code', code);
  fetch(BASE_URL + '/api/handler.php', {method:'POST', body:fd})
    .then(r => r.json()).then(data => {
      if (!data.found) {
        res.classList.remove('show');
        nf.style.display = 'block';
        return;
      }
      nf.style.display = 'none';
      var o = data.order;
      var statusText = {delivered:'Delivered', transit:'In Transit', processing:'Processing', cancelled:'Cancelled'};
      var statusCls  = {delivered:'badge-success', transit:'badge-transit', processing:'badge-pending', cancelled:'badge-cancelled'};
      document.getElementById('tr-id').textContent      = '#' + o.order_code;
      document.getElementById('tr-product').textContent = o.products;
      var badge = document.getElementById('tr-badge');
      badge.textContent = statusText[o.status] || o.status;
      badge.className   = 'badge ' + (statusCls[o.status] || 'badge-pending');
      var steps = ['Order Placed','Payment Confirmed','Packed & Dispatched','Out for Delivery','Delivered'];
      var doneCount = {processing:2, transit:3, delivered:5, cancelled:1}[o.status] || 1;
      document.getElementById('tr-stepper').innerHTML = steps.map(function(t, i){
        var done = i < doneCount;
        var curr = i === doneCount-1 && o.status !== 'delivered';
        return '<div class="step'+(done?' done':'')+(curr?' curr':'')+'">'+
          '<div class="step-dot"></div>'+
          '<div class="step-title'+((!done&&!curr)?' dim':'')+'">' + t + '</div>'+
          '<div class="step-date">'+(done ? new Date(o.created_at).toLocaleDateString('en-IN') : 'Pending')+'</div>'+
        '</div>';
      }).join('');
      res.classList.add('show');
    });
}

// Qty update on cart (AJAX)
function updateQty(cartId, val) {
  var fd = new FormData();
  fd.append('action','update_cart_qty'); fd.append('cart_id', cartId); fd.append('qty', val);
  fetch(BASE_URL + '/api/handler.php', {method:'POST', body:fd})
    .then(r => r.json()).then(data => { if (data.success) location.reload(); });
}

// Remove from cart (AJAX)
function removeItem(cartItemId) {
    const res = await fetch('remove_item.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cart_item_id: cartItemId }),
    });

    const data = await res.json();
    if (data.success) {
        document.getElementById(row-$ {cartItemId}).remove();
        document.querySelector('.total').textContent = Total : $${data.newTotal.toFixed(2)};
    } else {
        alert(data.message);
    }
}

// Add to cart (AJAX, from product pages)
function addToCart(productId) {
  var fd = new FormData(); fd.append('action','add_to_cart'); fd.append('product_id', productId);
  fetch(BASE_URL + '/api/handler.php', {method:'POST', body:fd})
    .then(r => r.json()).then(data => {
      showToast(data.message || 'Added to cart!');
      if (data.success) {
        // Update badge
        var b = document.querySelector('.cart-badge');
        if (!b && data.cart_count > 0) {
          var link = document.querySelector('.menu a[href*="cart.php"]');
          if (link) { b = document.createElement('span'); b.className='cart-badge'; link.appendChild(b); }
        }
        if (b && data.cart_count !== undefined) b.textContent = data.cart_count;
      }
    });
}

// Cancel order (AJAX)
function cancelOrder(code) {
  if (!confirm('Cancel order #' + code + '?')) return;
  var fd = new FormData(); fd.append('action','cancel_order'); fd.append('order_code', code);
  fetch(BASE_URL + '/api/handler.php', {method:'POST', body:fd})
    .then(r => r.json()).then(data => { showToast(data.message); if (data.success) location.reload(); });
}
