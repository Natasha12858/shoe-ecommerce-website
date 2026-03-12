<?php
require_once __DIR__ . '/../include/db.php';
requireLogin();

$user = currentUser();
$uid  = (int)$_SESSION['user_id'];
$db   = getDB();

$stmt = $db->prepare('SELECT c.id,c.quantity,p.id AS pid,p.name,p.brand,p.price,p.image_path FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=? ORDER BY c.added_at DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$cartData = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($cartData)) {
    $_SESSION['flash'][] = ['type'=>'info','msg'=>'Your cart is empty.'];
    header('Location: ' . BASE_URL . '/pages/cart.php'); exit;
}

$total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartData));
$grandTotal = $total;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $address = trim($_POST['address'] ?? '');
    $mobile  = trim($_POST['mobile']  ?? '');
    $pin     = trim($_POST['pin']     ?? '');
    $payment = $_POST['payment'] ?? 'cod';

    if (!$name || !$address || !$mobile) { $error = 'Please fill all delivery details.'; }
    if (!$error && $payment === 'card') {
        if (empty(trim($_POST['card_num'] ?? ''))) $error = 'Please enter your card number.';
        elseif (empty(trim($_POST['card_exp'] ?? ''))) $error = 'Please enter card expiry.';
        elseif (empty(trim($_POST['card_cvv'] ?? ''))) $error = 'Please enter CVV.';
    }
    if (!$error && $payment === 'upi'        && empty(trim($_POST['upi_id']       ?? ''))) $error = 'Please enter your UPI ID.';
    if (!$error && $payment === 'netbanking' && empty(trim($_POST['nb_bank']       ?? ''))) $error = 'Please select your bank.';
    if (!$error && $payment === 'wallet'     && empty(trim($_POST['wallet_choice'] ?? ''))) $error = 'Please select a wallet.';
    if (!$error && $payment === 'emi'        && empty(trim($_POST['emi_plan']      ?? ''))) $error = 'Please choose an EMI plan.';

    if (!$error) {
        $code = 'KO-' . strtoupper(substr(uniqid(), 5, 6));
        $fullAddr = $address . ($pin ? ', ' . $pin : '');
        $payLabels = [
            'cod'        => 'Cash on Delivery',
            'card'       => 'Credit/Debit Card',
            'upi'        => 'UPI — ' . ($_POST['upi_id'] ?? ''),
            'netbanking' => 'Net Banking — ' . ($_POST['nb_bank'] ?? ''),
            'wallet'     => 'Wallet — ' . ($_POST['wallet_choice'] ?? ''),
            'emi'        => 'EMI — ' . ($_POST['emi_plan'] ?? ''),
        ];
        $payLabel = $payLabels[$payment] ?? $payment;
        $db->begin_transaction();
        try {
            $ins = $db->prepare('INSERT INTO orders (order_code,user_id,total,payment_method,address) VALUES (?,?,?,?,?)');
            $ins->bind_param('sidss', $code, $uid, $grandTotal, $payLabel, $fullAddr);
            $ins->execute();
            $orderId = $db->insert_id;
            $iins = $db->prepare('INSERT INTO order_items (order_id,product_id,quantity,unit_price) VALUES (?,?,?,?)');
            foreach ($cartData as $item) { $iins->bind_param('iiid', $orderId, $item['pid'], $item['quantity'], $item['price']); $iins->execute(); }
            $del = $db->prepare('DELETE FROM cart WHERE user_id=?'); $del->bind_param('i', $uid); $del->execute();
            $db->commit();
            $_SESSION['flash'][] = ['type'=>'success','msg'=>'🎉 Order ' . $code . ' placed! Track it anytime.'];
            header('Location: ' . BASE_URL . '/pages/orders.php'); exit;
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Order failed. Please try again.';
        }
    }
}

$pageTitle  = 'Checkout';
$activePage = 'cart';
include __DIR__ . '/../include/header.php';
?>

<style>
.co-progress{display:flex;align-items:center;padding:24px 48px;border-bottom:1px solid var(--border)}
.co-step{display:flex;align-items:center;gap:10px;font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted)}
.co-step.active{color:var(--accent)}.co-step.done{color:var(--green)}
.co-step-num{width:28px;height:28px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;flex-shrink:0}
.co-step.active .co-step-num{border-color:var(--accent);background:var(--accent);color:var(--black)}
.co-step.done .co-step-num{border-color:var(--green);background:var(--green);color:var(--black)}
.co-sep{flex:1;height:1px;background:var(--border);margin:0 16px;max-width:60px}
.wallet-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:16px}
.wallet-opt{background:var(--card-bg);border:2px solid var(--border);padding:14px 10px;cursor:pointer;text-align:center;transition:all 0.2s}
.wallet-opt:hover{border-color:var(--muted)}.wallet-opt.selected{border-color:var(--accent);background:rgba(232,255,0,0.05)}
.wallet-opt .w-icon{font-size:1.6rem;margin-bottom:6px}
.wallet-opt .w-name{font-size:0.72rem;letter-spacing:1px;color:var(--muted);text-transform:uppercase}
.wallet-opt.selected .w-name{color:var(--accent)}
.bank-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:16px}
.bank-opt{background:var(--card-bg);border:2px solid var(--border);padding:12px 16px;cursor:pointer;display:flex;align-items:center;gap:10px;font-size:0.85rem;transition:all 0.2s}
.bank-opt:hover{border-color:var(--muted)}.bank-opt.selected{border-color:var(--accent);background:rgba(232,255,0,0.04)}
.upi-apps{display:flex;gap:10px;margin-top:12px;flex-wrap:wrap}
.upi-app{display:flex;align-items:center;gap:6px;background:var(--card-bg);border:1px solid var(--border);padding:8px 14px;cursor:pointer;font-size:0.78rem;transition:all 0.2s}
.upi-app:hover{border-color:var(--accent);color:var(--accent)}
.pay-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.92);z-index:1000;align-items:center;justify-content:center;flex-direction:column;gap:24px}
.pay-overlay.show{display:flex}
.pay-overlay-card{background:var(--card-bg);border:1px solid var(--border);padding:48px;max-width:400px;width:90%;text-align:center}
.pay-loader{width:60px;height:60px;border:3px solid rgba(232,255,0,0.2);border-top-color:var(--accent);border-radius:50%;animation:spin 0.8s linear infinite;margin:0 auto 24px}
.pay-overlay h3{font-family:'Bebas Neue',sans-serif;font-size:1.8rem;letter-spacing:2px;margin-bottom:8px}
.pay-overlay p{color:var(--muted);font-size:0.85rem}
.emi-table{width:100%;margin-top:16px;border-collapse:collapse}
.emi-table td,.emi-table th{padding:10px 14px;border-bottom:1px solid var(--border);font-size:0.82rem}
.emi-table th{font-size:0.68rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted)}
.emi-row{cursor:pointer;transition:background 0.15s}.emi-row:hover{background:rgba(232,255,0,0.04)}
.emi-row.selected{background:rgba(232,255,0,0.08)}.emi-row td:first-child{color:var(--accent);font-weight:600}
.emi-free{color:var(--green);font-size:0.72rem}
.coupon-row{display:flex;gap:8px;margin-bottom:16px}
.coupon-row input{flex:1;background:var(--card-bg);border:1px solid var(--border);color:var(--white);padding:10px 14px;font-family:'DM Sans',sans-serif;font-size:0.88rem;outline:none}
.coupon-row input:focus{border-color:var(--accent)}
.coupon-row button{background:transparent;border:1px solid var(--accent);color:var(--accent);padding:10px 18px;cursor:pointer;font-size:0.75rem;letter-spacing:1px;font-weight:700;text-transform:uppercase;transition:all 0.2s}
.coupon-row button:hover{background:var(--accent);color:var(--black)}
.coupon-msg{font-size:0.78rem;margin-bottom:12px}.coupon-ok{color:var(--green)}.coupon-err{color:var(--red)}
.secure-badge{display:flex;align-items:center;gap:8px;font-size:0.72rem;color:var(--muted);letter-spacing:1px;margin-top:16px;justify-content:center}
@media(max-width:900px){
  .co-progress{padding:16px 20px}.co-sep{max-width:24px;margin:0 8px}
  .co-step-label{display:none}.bank-grid{grid-template-columns:1fr}
}
</style>

<div class="pay-overlay" id="pay-overlay">
  <div class="pay-overlay-card">
    <div class="pay-loader"></div>
    <h3 id="overlay-title">Processing</h3>
    <p id="overlay-msg">Please wait, do not close this window...</p>
  </div>
</div>

<div class="co-progress">
  <div class="co-step done"><div class="co-step-num">✓</div><span class="co-step-label">Cart</span></div>
  <div class="co-sep"></div>
  <div class="co-step active"><div class="co-step-num">2</div><span class="co-step-label">Checkout</span></div>
  <div class="co-sep"></div>
  <div class="co-step"><div class="co-step-num">3</div><span class="co-step-label">Confirmation</span></div>
</div>

<?php if ($error): ?>
<div class="flash flash-error" style="padding:12px 48px"><?= h($error) ?></div>
<?php endif; ?>

<form method="POST" id="checkout-form" onsubmit="return handleSubmit(event)">
<input type="hidden" name="payment" id="payment-hidden" value="cod">
<div class="checkout-wrap">

  <div class="checkout-form">
    <h2>Checkout</h2>
    <p>Fill in your delivery details and choose payment.</p>

    <div class="checkout-section-title">1. Delivery Details</div>
    <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?= h($user['first_name'].' '.$user['last_name']) ?>" required></div>
    <div class="form-group"><label>Delivery Address</label><input type="text" name="address" value="<?= h($user['address'] ?? '') ?>" placeholder="123, MG Road, Mumbai" required></div>
    <div class="form-row">
      <div class="form-group"><label>Mobile</label><input type="text" name="mobile" value="<?= h($user['mobile'] ?? '') ?>" placeholder="+91 98765 43210" required></div>
      <div class="form-group"><label>Pincode</label><input type="text" name="pin" placeholder="400001" maxlength="6" id="pin-input"></div>
    </div>

    <div class="checkout-section-title">2. Payment Method</div>
    <div class="payment-options">
      <div class="pay-opt selected" data-pay="cod" onclick="selectPayment(this)"><div class="pay-icon">💵</div><div><div class="pay-label">Cash on Delivery</div><div class="pay-sub">Pay when you receive</div></div><div class="pay-check">✓</div></div>
      <div class="pay-opt" data-pay="card" onclick="selectPayment(this)"><div class="pay-icon">💳</div><div><div class="pay-label">Credit / Debit Card</div><div class="pay-sub">Visa, Mastercard, RuPay</div></div><div class="pay-check"></div></div>
      <div class="pay-opt" data-pay="upi" onclick="selectPayment(this)"><div class="pay-icon">📱</div><div><div class="pay-label">UPI</div><div class="pay-sub">GPay, PhonePe, Paytm</div></div><div class="pay-check"></div></div>
      <div class="pay-opt" data-pay="netbanking" onclick="selectPayment(this)"><div class="pay-icon">🏦</div><div><div class="pay-label">Net Banking</div><div class="pay-sub">All major banks</div></div><div class="pay-check"></div></div>
      <div class="pay-opt" data-pay="wallet" onclick="selectPayment(this)"><div class="pay-icon">👜</div><div><div class="pay-label">Wallets</div><div class="pay-sub">Paytm, Amazon Pay & more</div></div><div class="pay-check"></div></div>
      <div class="pay-opt" data-pay="emi" onclick="selectPayment(this)"><div class="pay-icon">📅</div><div><div class="pay-label">EMI</div><div class="pay-sub">No-cost EMI available</div></div><div class="pay-check"></div></div>
    </div>

    <!-- COD -->
    <div class="extra-field show" id="cf-cod">
      <div style="background:rgba(100,220,100,0.06);border:1px solid rgba(100,220,100,0.25);padding:14px 18px;font-size:0.85rem;color:var(--green)">
        ✓ Pay cash at the time of delivery. No extra charges.
      </div>
    </div>

    <!-- Card -->
    <div class="extra-field card-fields-box" id="cf-card">
      <div class="form-group" style="margin-bottom:16px"><label>Card Number</label><input type="text" name="card_num" id="card-num" placeholder="1234  5678  9012  3456" maxlength="19"></div>
      <div class="form-row">
        <div class="form-group" style="margin-bottom:0"><label>Expiry</label><input type="text" name="card_exp" id="card-exp" placeholder="MM / YY" maxlength="7"></div>
        <div class="form-group" style="margin-bottom:0"><label>CVV</label><input type="password" name="card_cvv" placeholder="•••" maxlength="4"></div>
      </div>
      <p style="font-size:0.7rem;color:var(--muted);margin-top:12px;letter-spacing:1px">VISA · MASTERCARD · RUPAY · AMEX ACCEPTED</p>
    </div>

    <!-- UPI -->
    <div class="extra-field" id="cf-upi">
      <div class="form-group" style="margin-bottom:12px"><label>UPI ID</label><input type="text" name="upi_id" id="upi-id-input" placeholder="yourname@upi"></div>
      <div style="font-size:0.72rem;color:var(--muted);letter-spacing:1px;margin-bottom:10px">OR QUICK PAY VIA</div>
      <div class="upi-apps">
        <div class="upi-app" onclick="fillUpiApp('GPay')"><span>🟢</span> GPay</div>
        <div class="upi-app" onclick="fillUpiApp('PhonePe')"><span>💜</span> PhonePe</div>
        <div class="upi-app" onclick="fillUpiApp('Paytm')"><span>🔵</span> Paytm</div>
        <div class="upi-app" onclick="fillUpiApp('BHIM')"><span>🟠</span> BHIM</div>
      </div>
    </div>

    <!-- Net Banking -->
    <div class="extra-field" id="cf-nb">
      <input type="hidden" name="nb_bank" id="nb-bank-val">
      <div class="bank-grid">
        <div class="bank-opt" onclick="selectBank(this,'State Bank of India')"><span>🏛️</span> State Bank of India</div>
        <div class="bank-opt" onclick="selectBank(this,'HDFC Bank')"><span>🏦</span> HDFC Bank</div>
        <div class="bank-opt" onclick="selectBank(this,'ICICI Bank')"><span>🏦</span> ICICI Bank</div>
        <div class="bank-opt" onclick="selectBank(this,'Axis Bank')"><span>🏦</span> Axis Bank</div>
        <div class="bank-opt" onclick="selectBank(this,'Kotak Mahindra')"><span>🏦</span> Kotak Mahindra</div>
        <div class="bank-opt" onclick="selectBank(this,'Punjab National Bank')"><span>🏛️</span> Punjab National Bank</div>
      </div>
    </div>

    <!-- Wallet -->
    <div class="extra-field" id="cf-wallet">
      <input type="hidden" name="wallet_choice" id="wallet-choice-val">
      <div class="wallet-grid">
        <div class="wallet-opt" onclick="selectWalletOpt(this,'Paytm')"><div class="w-icon">🔵</div><div class="w-name">Paytm</div></div>
        <div class="wallet-opt" onclick="selectWalletOpt(this,'Amazon Pay')"><div class="w-icon">🛒</div><div class="w-name">Amazon Pay</div></div>
        <div class="wallet-opt" onclick="selectWalletOpt(this,'Mobikwik')"><div class="w-icon">💜</div><div class="w-name">Mobikwik</div></div>
        <div class="wallet-opt" onclick="selectWalletOpt(this,'Freecharge')"><div class="w-icon">🟠</div><div class="w-name">Freecharge</div></div>
        <div class="wallet-opt" onclick="selectWalletOpt(this,'Airtel Money')"><div class="w-icon">🔴</div><div class="w-name">Airtel Money</div></div>
        <div class="wallet-opt" onclick="selectWalletOpt(this,'Ola Money')"><div class="w-icon">⚫</div><div class="w-name">Ola Money</div></div>
      </div>
    </div>

    <!-- EMI -->
    <div class="extra-field" id="cf-emi">
      <input type="hidden" name="emi_plan" id="emi-plan-val">
      <?php
        $emiPlans = [
          ['m'=>3,  'l'=>'3 Months',  'free'=>true,  'r'=>0,   'per'=>ceil($grandTotal/3)],
          ['m'=>6,  'l'=>'6 Months',  'free'=>true,  'r'=>0,   'per'=>ceil($grandTotal/6)],
          ['m'=>9,  'l'=>'9 Months',  'free'=>false, 'r'=>1.5, 'per'=>ceil($grandTotal*1.015/9)],
          ['m'=>12, 'l'=>'12 Months', 'free'=>false, 'r'=>1.2, 'per'=>ceil($grandTotal*1.012/12)],
          ['m'=>18, 'l'=>'18 Months', 'free'=>false, 'r'=>1.1, 'per'=>ceil($grandTotal*1.011/18)],
          ['m'=>24, 'l'=>'24 Months', 'free'=>false, 'r'=>1.0, 'per'=>ceil($grandTotal/24)],
        ];
      ?>
      <table class="emi-table">
        <thead><tr><th>Tenure</th><th>Monthly EMI</th><th>Type</th></tr></thead>
        <tbody>
          <?php foreach ($emiPlans as $p): ?>
          <tr class="emi-row" onclick="selectEmiPlan(this,'<?= $p['l'] ?>')">
            <td><?= $p['l'] ?></td>
            <td>₹<?= number_format($p['per']) ?>/mo</td>
            <td><?= $p['free'] ? '<span class="emi-free">No Cost EMI</span>' : '<span style="color:var(--muted)">'.$p['r'].'%/mo</span>' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p style="font-size:0.72rem;color:var(--muted);margin-top:10px;letter-spacing:1px">EMI via registered credit card or bank.</p>
    </div>

    <div class="secure-badge"><span style="color:var(--green)">🔒</span> 256-bit SSL Encrypted &amp; Secure Checkout</div>
    <button class="btn btn-full" type="submit" id="submit-btn" style="margin-top:20px;font-size:1rem;padding:18px">Confirm &amp; Place Order →</button>
  </div>

  <!-- Summary -->
  <div class="checkout-sidebar">
    <h3>Order Summary</h3>
    <?php foreach ($cartData as $item):
      $imgE = !empty($item['image_path']) && file_exists(UPLOAD_DIR . $item['image_path']); ?>
    <div class="co-item">
      <div class="co-item-img">
        <?php if ($imgE): ?><img src="<?= UPLOAD_URL . h($item['image_path']) ?>" alt="<?= h($item['name']) ?>">
        <?php else: ?><img src="<?= BASE_URL ?>/assets/img/placeholder.svg" alt="" style="width:100%;height:100%;object-fit:cover;opacity:0.4"><?php endif; ?>
      </div>
      <div style="flex:1"><div style="font-weight:600;font-size:0.9rem"><?= h($item['name']) ?></div><div style="font-size:0.75rem;color:var(--muted)"><?= h($item['brand']) ?> · Qty: <?= $item['quantity'] ?></div></div>
      <div style="font-family:'Bebas Neue',sans-serif;font-size:1.1rem;color:var(--accent)"><?= fmt($item['price'] * $item['quantity']) ?></div>
    </div>
    <?php endforeach; ?>

    <div style="margin-top:20px">
      <div style="font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-bottom:10px">Have a Coupon?</div>
      <div class="coupon-row">
        <input type="text" id="coupon-input" placeholder="e.g. KICKON10">
        <button type="button" onclick="applyCoupon()">Apply</button>
      </div>
      <div class="coupon-msg" id="coupon-msg"></div>
    </div>

    <div class="summary-row" style="margin-top:4px"><span>Subtotal</span><span><?= fmt($total) ?></span></div>
    <div class="summary-row" id="discount-row" style="display:none;color:var(--green)"><span>Discount 🎉</span><span id="discount-val">-₹0</span></div>
    <div class="summary-row"><span>Shipping</span><span style="color:var(--green)">Free</span></div>
    <div class="summary-total"><span>Total</span><span id="grand-total-display"><?= fmt($grandTotal) ?></span></div>

    <a class="btn btn-outline btn-full" href="<?= BASE_URL ?>/pages/cart.php" style="margin-top:8px;text-align:center">← Edit Cart</a>

    <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:10px">
      <div style="display:flex;align-items:center;gap:10px;font-size:0.8rem;color:var(--muted)"><span>🚚</span> Free delivery on all orders</div>
      <div style="display:flex;align-items:center;gap:10px;font-size:0.8rem;color:var(--muted)"><span>↩️</span> 30-day easy returns</div>
      <div style="display:flex;align-items:center;gap:10px;font-size:0.8rem;color:var(--muted)"><span>✅</span> 100% authentic products</div>
      <div style="display:flex;align-items:center;gap:10px;font-size:0.8rem;color:var(--muted)"><span>🔒</span> Secure encrypted payment</div>
    </div>
  </div>

</div>
</form>

<?php include __DIR__ . '/../include/footer.php'; ?>
<script>
var BASE_URL   = '<?= BASE_URL ?>';
var grandTotal = <?= $grandTotal ?>;
var COUPONS    = {'KICKON10':10,'SAVE20':20,'NEWUSER':15};

function selectPayment(el) {
  document.querySelectorAll('.pay-opt').forEach(function(o){o.classList.remove('selected');var c=o.querySelector('.pay-check');if(c)c.textContent='';});
  el.classList.add('selected');
  var c=el.querySelector('.pay-check');if(c)c.textContent='✓';
  document.getElementById('payment-hidden').value=el.dataset.pay;
  document.querySelectorAll('.extra-field').forEach(function(f){f.classList.remove('show');});
  var map={cod:'cf-cod',card:'cf-card',upi:'cf-upi',netbanking:'cf-nb',wallet:'cf-wallet',emi:'cf-emi'};
  var f=document.getElementById(map[el.dataset.pay]);if(f)f.classList.add('show');
}

function fillUpiApp(app) {
  var m={GPay:'yourname@okicici',PhonePe:'yourname@ybl',Paytm:'yourname@paytm',BHIM:'yourname@upi'};
  document.getElementById('upi-id-input').value=m[app]||'';
  document.getElementById('upi-id-input').focus();
  showToast('Enter your '+app+' UPI ID above');
}

function selectBank(el,name) {
  document.querySelectorAll('.bank-opt').forEach(function(b){b.classList.remove('selected');});
  el.classList.add('selected');
  document.getElementById('nb-bank-val').value=name;
}

function selectWalletOpt(el,name) {
  document.querySelectorAll('.wallet-opt').forEach(function(w){w.classList.remove('selected');});
  el.classList.add('selected');
  document.getElementById('wallet-choice-val').value=name;
}

function selectEmiPlan(row,plan) {
  document.querySelectorAll('.emi-row').forEach(function(r){r.classList.remove('selected');});
  row.classList.add('selected');
  document.getElementById('emi-plan-val').value=plan;
}

function applyCoupon() {
  var code=document.getElementById('coupon-input').value.trim().toUpperCase();
  var msg=document.getElementById('coupon-msg');
  var dRow=document.getElementById('discount-row');
  var dVal=document.getElementById('discount-val');
  var gt=document.getElementById('grand-total-display');
  if(!code){msg.textContent='Enter a coupon code.';msg.className='coupon-msg coupon-err';return;}
  if(COUPONS[code]!==undefined){
    var pct=COUPONS[code],disc=Math.round(grandTotal*pct/100),newT=grandTotal-disc;
    dRow.style.display='flex';dVal.textContent='-₹'+disc.toLocaleString('en-IN');
    gt.textContent='₹'+newT.toLocaleString('en-IN');
    msg.textContent='🎉 Coupon applied! You save ₹'+disc+' ('+pct+'% off)';
    msg.className='coupon-msg coupon-ok';
  } else {
    dRow.style.display='none';gt.textContent='₹'+grandTotal.toLocaleString('en-IN');
    msg.textContent='Invalid code. Try KICKON10 or SAVE20';msg.className='coupon-msg coupon-err';
  }
}

var overlayMessages={
  cod:['Confirming your order...','Setting up delivery...'],
  card:['Connecting to gateway...','Verifying card...','Authorizing transaction...'],
  upi:['Sending UPI request...','Waiting for confirmation...'],
  netbanking:['Redirecting to bank...','Securing connection...','Processing payment...'],
  wallet:['Connecting to wallet...','Debiting balance...'],
  emi:['Processing EMI...','Verifying details...','Setting up installments...']
};

function handleSubmit(e) {
  var pay=document.getElementById('payment-hidden').value;
  var overlay=document.getElementById('pay-overlay');
  var msgs=overlayMessages[pay]||['Processing...'];
  var labels={cod:'Confirming Order',card:'Securing Payment',upi:'Verifying UPI',netbanking:'Connecting Bank',wallet:'Processing Wallet',emi:'Setting Up EMI'};
  document.getElementById('overlay-title').textContent=labels[pay]||'Processing';
  document.getElementById('overlay-msg').textContent=msgs[0];
  overlay.classList.add('show');
  var i=1,interval=setInterval(function(){if(i<msgs.length)document.getElementById('overlay-msg').textContent=msgs[i++];},1200);
  setTimeout(function(){clearInterval(interval);document.getElementById('checkout-form').submit();},msgs.length*1200+500);
  return false;
}

var cn=document.getElementById('card-num');
if(cn)cn.addEventListener('input',function(){var v=this.value.replace(/\D/g,'').substring(0,16);this.value=v.replace(/(.{4})/g,'$1  ').trim();});
var ce=document.getElementById('card-exp');
if(ce)ce.addEventListener('input',function(){var v=this.value.replace(/\D/g,'').substring(0,4);if(v.length>=3)v=v.substring(0,2)+' / '+v.substring(2);this.value=v;});
var pi=document.getElementById('pin-input');
if(pi)pi.addEventListener('input',function(){this.value=this.value.replace(/\D/g,'').substring(0,6);});
document.getElementById('coupon-input').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();applyCoupon();}});
</script>
