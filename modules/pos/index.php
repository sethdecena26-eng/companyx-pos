<?php
require_once __DIR__ . '/../../config/app.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'checkout') {
    header('Content-Type: application/json');
    $items   = json_decode($_POST['cart'] ?? '[]', true);
    $payment = (float)($_POST['payment'] ?? 0);
    $method  = in_array($_POST['method'] ?? '', ['cash','digital']) ? $_POST['method'] : 'cash';

    if (empty($items)) { echo json_encode(['success'=>false,'message'=>'Cart is empty.']); exit; }

    $total = array_sum(array_map(fn($i) => $i['price'] * $i['qty'], $items));
    if ($payment < $total) { echo json_encode(['success'=>false,'message'=>'Insufficient payment.']); exit; }

    $saleModel = new Sale();
    $saleItems = array_map(fn($i) => [
        'product_id' => (int)$i['id'],
        'qty'        => (int)$i['qty'],
        'price'      => (float)$i['price'],
    ], $items);

    $purchaseId = $saleModel->create((int)$_SESSION['user_id'], $total, $payment, $method, $saleItems);
    if ($purchaseId) {
        echo json_encode(['success'=>true,'sale_id'=>$purchaseId,'total'=>$total,'payment'=>$payment,'change'=>$payment-$total]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Failed to save transaction.']);
    }
    exit;
}

$pageTitle   = 'POS — Point of Sale';
$currentPage = 'pos';

$product  = new Product();
$products = $product->getForPOS();

require_once __DIR__ . '/../../includes/head.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
?>

<div class="pos-layout">
  <!-- Product Panel -->
  <div class="pos-products">
    <div class="card" style="flex:1;display:flex;flex-direction:column;">
      <div class="card-header" style="flex-shrink:0">
        <div>
          <div class="card-title">Products</div>
          <div class="card-subtitle">Click a product to add to cart</div>
        </div>
        <div class="search-wrap" style="width:220px;">
          <span class="icon">🔍</span>
          <input type="text" id="posSearch" class="form-control" placeholder="Search products…">
        </div>
      </div>
      <div class="product-grid" id="productGrid" style="flex:1;overflow-y:auto;max-height:calc(100vh - 220px);">
        <?php if (empty($products)): ?>
          <div class="empty-state" style="grid-column:1/-1"><div class="icon">📦</div>No products available.</div>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <div class="product-tile <?= $p['quantity'] <= 0 ? 'out-of-stock' : '' ?>"
                 data-id="<?= (int)$p['product_id'] ?>"
                 data-name="<?= e($p['product_name']) ?>"
                 data-price="<?= (float)$p['price'] ?>"
                 data-stock="<?= (int)$p['quantity'] ?>"
                 data-search="<?= strtolower(e($p['product_name']) . ' ' . e($p['category'] ?? '') . ' ' . e($p['size'])) ?>">
              <div class="cat-badge"><?= e($p['category'] ?? 'General') ?></div>
              <div class="p-name"><?= e($p['product_name']) ?></div>
              <div style="font-size:.72rem;color:var(--clr-text-muted);margin-bottom:2px;">Size: <?= e($p['size']) ?></div>
              <div class="p-price">₱<?= number_format($p['price'], 2) ?></div>
              <div class="p-qty"><?= $p['quantity'] > 0 ? $p['quantity'] . ' in stock' : 'Out of stock' ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Cart Panel -->
  <div class="cart-panel">
    <div class="card" style="height:100%;display:flex;flex-direction:column;">
      <div class="card-header" style="flex-shrink:0">
        <div>
          <div class="card-title">🛒 Cart</div>
          <div class="card-subtitle" id="cartCount">0 items</div>
        </div>
        <button class="btn btn-ghost btn-sm" onclick="cartClear()">Clear All</button>
      </div>

      <div class="cart-items" style="flex:1;overflow-y:auto;padding-right:2px;">
        <div id="cartEmpty" class="empty-state">
          <div class="icon">🛒</div>Cart is empty.<br>Click a product to add.
        </div>
        <div id="cartList"></div>
      </div>

      <div style="flex-shrink:0;margin-top:12px;">
        <div class="cart-totals">
          <div class="row total">
            <span>Total</span>
            <span id="cartTotal" style="font-family:var(--font-mono)">₱0.00</span>
          </div>
        </div>
        <div style="margin-top:14px;display:flex;flex-direction:column;gap:10px;">
          <div class="form-group mb-0">
            <label class="form-label">Payment Method</label>
            <select id="paymentMethod" class="form-control">
              <option value="cash">💵 Cash</option>
              <option value="digital">📱 Digital Payment</option>
            </select>
          </div>
          <div class="form-group mb-0">
            <label class="form-label">Amount Paid (₱)</label>
            <input type="number" id="paymentInput" class="form-control" placeholder="0.00" min="0" step="0.01" oninput="computeChange()">
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--clr-bg);border-radius:8px;">
            <span style="font-size:.82rem;font-weight:600;">Change</span>
            <span id="changeAmt" style="font-family:var(--font-mono);font-weight:700;font-size:1rem;">—</span>
          </div>
          <button class="btn btn-success w-100" style="justify-content:center;padding:12px;font-size:.9rem;" onclick="checkout()">
            ✓ Complete Sale
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Receipt Modal -->
<div class="modal-overlay" id="receiptModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">🧾 Sale Receipt</div>
      <button class="modal-close">✕</button>
    </div>
    <div class="modal-body">
      <div class="receipt-box" id="receiptContent"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('receiptModal');cartClear();">New Sale</button>
      <button class="btn btn-primary" onclick="window.print()">🖨 Print</button>
    </div>
  </div>
</div>

<script id="posScript" data-url="<?= APP_URL ?>/modules/pos/index.php">
const cart = {};

function fmt(n) {
  return '₱' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function cartRender() {
  const list  = document.getElementById('cartList');
  const empty = document.getElementById('cartEmpty');
  const items = Object.values(cart);

  if (!items.length) {
    list.innerHTML = '';
    empty.style.display = '';
    document.getElementById('cartTotal').textContent = '₱0.00';
    document.getElementById('cartCount').textContent = '0 items';
    computeChange();
    updateTileBadges();
    return;
  }

  empty.style.display = 'none';
  list.innerHTML = items.map(item => `
    <div class="cart-item">
      <div class="cart-item-info">
        <div class="ci-name">${item.name}</div>
        <div class="ci-price">${fmt(item.price)} each</div>
      </div>
      <div class="qty-control">
        <button type="button" onclick="cartDecrease(${item.id})">−</button>
        <span>${item.qty}</span>
        <button type="button" onclick="cartIncrease(${item.id})">+</button>
      </div>
      <div class="ci-subtotal">${fmt(item.price * item.qty)}</div>
      <button type="button" class="btn-remove" onclick="cartRemove(${item.id})">✕</button>
    </div>
  `).join('');

  const total = items.reduce((s, i) => s + i.price * i.qty, 0);
  document.getElementById('cartTotal').textContent = fmt(total);
  const count = items.reduce((s, i) => s + i.qty, 0);
  document.getElementById('cartCount').textContent = count + ' item' + (count !== 1 ? 's' : '');
  computeChange();
  updateTileBadges();
}

function updateTileBadges() {
  document.querySelectorAll('.product-tile').forEach(tile => {
    const id = parseInt(tile.dataset.id);
    let badge = tile.querySelector('.qty-badge');
    if (cart[id]) {
      if (!badge) { badge = document.createElement('div'); badge.className = 'qty-badge'; tile.appendChild(badge); }
      badge.textContent = cart[id].qty;
    } else { badge && badge.remove(); }
  });
}

function computeChange() {
  const total   = Object.values(cart).reduce((s, i) => s + i.price * i.qty, 0);
  const payment = parseFloat(document.getElementById('paymentInput').value) || 0;
  const el      = document.getElementById('changeAmt');
  if (payment <= 0) { el.textContent = '—'; el.style.color = ''; return; }
  const change  = payment - total;
  el.textContent = fmt(change);
  el.style.color = change >= 0 ? 'var(--clr-success)' : 'var(--clr-danger)';
}

function cartAdd(id, name, price, stock) {
  if (cart[id]) {
    if (cart[id].qty >= stock) { showToast('Not enough stock!', 'warning'); return; }
    cart[id].qty++;
  } else {
    cart[id] = { id, name, price: parseFloat(price), qty: 1, stock: parseInt(stock) };
  }
  cartRender();
}

function cartIncrease(id) {
  if (!cart[id]) return;
  if (cart[id].qty >= cart[id].stock) { showToast('Max stock reached!', 'warning'); return; }
  cart[id].qty++;
  cartRender();
}

function cartDecrease(id) {
  if (!cart[id]) return;
  cart[id].qty--;
  if (cart[id].qty <= 0) delete cart[id];
  cartRender();
}

function cartRemove(id)  { delete cart[id]; cartRender(); }
function cartClear()     { Object.keys(cart).forEach(k => delete cart[k]); document.getElementById('paymentInput').value = ''; cartRender(); }

function checkout() {
  const items   = Object.values(cart);
  const total   = items.reduce((s, i) => s + i.price * i.qty, 0);
  const payment = parseFloat(document.getElementById('paymentInput').value) || 0;
  const method  = document.getElementById('paymentMethod').value;

  if (!items.length)   { showToast('Cart is empty!', 'warning');        return; }
  if (payment <= 0)    { showToast('Enter payment amount!', 'warning'); return; }
  if (payment < total) { showToast('Insufficient payment!', 'danger');  return; }

  const payload = items.map(i => ({ id: i.id, name: i.name, price: i.price, qty: i.qty }));

  fetch(document.getElementById('posScript').dataset.url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=checkout&cart=' + encodeURIComponent(JSON.stringify(payload)) + '&payment=' + payment + '&method=' + method
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      showReceipt(data, payload, method);
      showToast('Sale #' + String(data.sale_id).padStart(4,'0') + ' saved!', 'success');
    } else {
      showToast(data.message || 'Error.', 'danger');
    }
  })
  .catch(() => showToast('Network error.', 'danger'));
}

function showReceipt(data, items, method) {
  const date = new Date().toLocaleString('en-PH');
  const rows = items.map(i =>
    `<div class="r-row"><span>${i.name} ×${i.qty}</span><span>₱${(i.price*i.qty).toFixed(2)}</span></div>`
  ).join('');
  document.getElementById('receiptContent').innerHTML = `
    <div class="r-header">
      <strong>Company X Merch POS</strong><br>
      <small>${date}</small><br>
      <small>Sale #${String(data.sale_id).padStart(4,'0')}</small>
    </div>
    <hr>${rows}<hr>
    <div class="r-row r-total"><span>TOTAL</span><span>₱${data.total.toFixed(2)}</span></div>
    <div class="r-row"><span>Payment (${method})</span><span>₱${data.payment.toFixed(2)}</span></div>
    <div class="r-row"><span>Change</span><span>₱${data.change.toFixed(2)}</span></div>
    <hr><div style="text-align:center;font-size:.72rem;margin-top:8px;">Thank you! 🙏</div>
  `;
  openModal('receiptModal');
}

function showToast(msg, type) {
  let c = document.getElementById('toastContainer');
  if (!c) { c = document.createElement('div'); c.id='toastContainer'; Object.assign(c.style,{position:'fixed',bottom:'24px',right:'24px',display:'flex',flexDirection:'column',gap:'8px',zIndex:'9999'}); document.body.appendChild(c); }
  const colors={success:'#22c55e',danger:'#ef4444',warning:'#f59e0b'};
  const icons={success:'✓',danger:'✕',warning:'⚠'};
  const t=document.createElement('div');
  Object.assign(t.style,{background:'#fff',border:`1px solid ${colors[type]}`,borderLeft:`4px solid ${colors[type]}`,borderRadius:'10px',padding:'12px 16px',boxShadow:'0 4px 16px rgba(0,0,0,.12)',display:'flex',alignItems:'center',gap:'10px',fontSize:'.84rem',fontWeight:'500',minWidth:'220px'});
  t.innerHTML=`<span style="color:${colors[type]};font-weight:700">${icons[type]}</span> ${msg}`;
  c.appendChild(t);
  setTimeout(()=>{t.style.transition='opacity .3s';t.style.opacity='0';setTimeout(()=>t.remove(),300);},3000);
}

document.getElementById('posSearch').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('.product-tile').forEach(tile => {
    tile.style.display = tile.dataset.search.includes(q) ? '' : 'none';
  });
});

document.getElementById('productGrid').addEventListener('click', function(e) {
  const tile = e.target.closest('.product-tile');
  if (!tile || tile.classList.contains('out-of-stock')) return;
  cartAdd(parseInt(tile.dataset.id), tile.dataset.name, parseFloat(tile.dataset.price), parseInt(tile.dataset.stock));
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
