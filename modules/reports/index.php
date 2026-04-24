<?php
require_once __DIR__ . '/../../config/app.php';
requireLogin();

$pageTitle   = 'Reports';
$currentPage = 'reports';

$saleModel = new Sale();
$today = date('Y-m-d');
$from  = $_GET['from'] ?? $today;
$to    = $_GET['to']   ?? $today;
if ($from > $to) $from = $to;

$dailySummary = $saleModel->getDaily($from, $to);
$transactions = ($from === $to) ? $saleModel->getAllForReport($from) : [];
$todayTotal   = $saleModel->getTodayTotal();
$todayCount   = $saleModel->getTodayCount();

require_once __DIR__ . '/../../includes/head.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
?>

<div class="page-header">
  <div><h1>Sales Records</h1><p>Daily sales summary and transaction history</p></div>
</div>

<div class="stat-grid" style="margin-bottom:20px;">
  <div class="stat-card">
    <div class="stat-icon blue">💰</div>
    <div class="stat-info">
      <div class="label">Today's Revenue</div>
      <div class="value text-mono">₱<?= number_format($todayTotal, 2) ?></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">🧾</div>
    <div class="stat-info">
      <div class="label">Transactions Today</div>
      <div class="value"><?= $todayCount ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:20px;">
  <form method="GET" class="d-flex gap-12 align-center" style="flex-wrap:wrap;">
    <div class="form-group mb-0">
      <label class="form-label">From</label>
      <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
    </div>
    <div class="form-group mb-0">
      <label class="form-label">To</label>
      <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
    </div>
    <div style="align-self:flex-end;padding-bottom:1px;">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="?" class="btn btn-ghost">Reset</a>
    </div>
  </form>
</div>

<div class="card" style="margin-bottom:20px;">
  <div class="card-header">
    <div class="card-title">Daily Sales Summary</div>
    <div class="card-subtitle"><?= e($from) ?> to <?= e($to) ?></div>
  </div>
  <div class="table-wrapper">
    <?php if (empty($dailySummary)): ?>
      <div class="empty-state"><div class="icon">📊</div>No sales data for selected period.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>Date</th><th>Transactions</th><th>Items Sold</th><th>Revenue</th><th>Cashier</th></tr>
        </thead>
        <tbody>
          <?php $grandTotal = 0; ?>
          <?php foreach ($dailySummary as $row): $grandTotal += $row['total_revenue']; ?>
            <tr>
              <td style="font-weight:600"><?= date('M d, Y', strtotime($row['sale_date'])) ?></td>
              <td><span class="badge badge-blue"><?= $row['total_transactions'] ?></span></td>
              <td><?= $row['total_items_sold'] ?></td>
              <td class="text-mono" style="font-weight:700;color:var(--clr-success)">₱<?= number_format($row['total_revenue'],2) ?></td>
              <td><?= e($row['cashier']) ?></td>
            </tr>
          <?php endforeach; ?>
          <tr style="background:var(--clr-bg);">
            <td colspan="3" style="font-weight:700;text-align:right">Grand Total</td>
            <td class="text-mono" style="font-weight:800;color:var(--clr-accent)">₱<?= number_format($grandTotal,2) ?></td>
            <td></td>
          </tr>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php if ($from === $to): ?>
<div class="card">
  <div class="card-header">
    <div class="card-title">Transactions — <?= date('F d, Y', strtotime($from)) ?></div>
  </div>
  <div class="table-wrapper">
    <?php if (empty($transactions)): ?>
      <div class="empty-state"><div class="icon">🧾</div>No transactions on this date.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>Sale #</th><th>Cashier (SFN SLN)</th><th>Total</th><th>Payment Method</th><th>Amount Paid</th><th>Change</th><th>Time</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): ?>
            <tr>
              <td><span class="badge badge-purple">#<?= str_pad($t['purchase_id'],4,'0',STR_PAD_LEFT) ?></span></td>
              <td style="font-weight:600"><?= e($t['cashier']) ?></td>
              <td class="text-mono" style="font-weight:700">₱<?= number_format($t['total_amount'],2) ?></td>
              <td><span class="badge <?= $t['payment_method']==='cash' ? 'badge-green' : 'badge-blue' ?>"><?= ucfirst($t['payment_method'] ?? 'cash') ?></span></td>
              <td class="text-mono">₱<?= number_format($t['amount_paid'],2) ?></td>
              <td class="text-mono">₱<?= number_format($t['change_amount'],2) ?></td>
              <td class="text-muted"><?= date('h:i A', strtotime($t['purchase_date'])) ?></td>
              <td><button class="btn btn-ghost btn-sm" onclick="viewSaleItems(<?= $t['purchase_id'] ?>)">👁 View</button></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Sale Items Modal -->
<div class="modal-overlay" id="saleItemsModal">
  <div class="modal modal-lg">
    <div class="modal-header"><div class="modal-title">🧾 Transaction Details</div><button class="modal-close">✕</button></div>
    <div class="modal-body" id="saleItemsBody"><div class="empty-state">Loading…</div></div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('saleItemsModal')">Close</button></div>
  </div>
</div>

<script>
function viewSaleItems(id) {
  openModal('saleItemsModal');
  document.getElementById('saleItemsBody').innerHTML = '<div class="empty-state">Loading…</div>';
  fetch('<?= APP_URL ?>/modules/reports/get_sale_items.php?id=' + id)
    .then(r => r.json())
    .then(items => {
      if (!items.length) { document.getElementById('saleItemsBody').innerHTML = '<div class="empty-state">No items.</div>'; return; }
      let total = 0;
      let html = '<table><thead><tr><th>Product</th><th>Category</th><th>Size</th><th>Unit Price</th><th>Qty</th><th>Subtotal</th></tr></thead><tbody>';
      items.forEach(i => {
        const sub = i.quantity * i.price;
        total += sub;
        html += `<tr>
          <td style="font-weight:600">${i.product_name}</td>
          <td>${i.category || '—'}</td>
          <td>${i.size}</td>
          <td class="text-mono">₱${parseFloat(i.price).toFixed(2)}</td>
          <td>${i.quantity}</td>
          <td class="text-mono" style="font-weight:700">₱${sub.toFixed(2)}</td>
        </tr>`;
      });
      html += `</tbody><tfoot><tr style="background:var(--clr-bg)">
        <td colspan="5" style="text-align:right;font-weight:700">Total</td>
        <td class="text-mono" style="font-weight:800;color:var(--clr-accent)">₱${total.toFixed(2)}</td>
      </tr></tfoot></table>`;
      document.getElementById('saleItemsBody').innerHTML = html;
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
