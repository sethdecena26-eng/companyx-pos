<?php
require_once __DIR__ . '/../../config/app.php';
requireAdmin();

$pageTitle   = 'Products';
$currentPage = 'products';

$product = new Product();
$archive = new Archive();
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action']       ?? '';
    $name     = trim($_POST['product_name'] ?? '');
    $category = trim($_POST['category']     ?? '');
    $size     = trim($_POST['size']         ?? 'One Size');
    $price    = (float)($_POST['price']     ?? 0);

    if ($action === 'create') {
        if ($name && $price >= 0) {
            $product->create($name, $category, $size, $price);
            flash('success', "Product \"{$name}\" added.");
            redirect(APP_URL . '/modules/products/index.php');
        } else { $error = 'Name and price are required.'; }
    }

    if ($action === 'edit') {
        $id  = (int)($_POST['id']       ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);
        if ($id && $name) {
            $product->update($id, $name, $category, $size, $price, $qty);
            flash('success', 'Product updated.');
            redirect(APP_URL . '/modules/products/index.php');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $row = $product->getById($id);
            if ($row) {
                $archive->archiveRecord('product', $id, $row, (int)$_SESSION['user_id']);
                flash('success', "Product \"{$row['product_name']}\" moved to archive.");
            }
            redirect(APP_URL . '/modules/products/index.php');
        }
    }
}

$products   = $product->getAll();
$categories = $product->getCategories();

require_once __DIR__ . '/../../includes/head.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
?>

<?php if ($msg = flash('success')): ?><div class="alert alert-success">✓ <?= e($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger">⚠ <?= e($error) ?></div><?php endif; ?>

<div class="page-header">
  <div><h1>Products</h1><p>Manage your product catalog</p></div>
  <button class="btn btn-primary" onclick="openModal('addProductModal')">+ Add Product</button>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">All Products (<?= count($products) ?>)</div>
    <div class="search-wrap" style="width:220px">
      <span class="icon">🔍</span>
      <input type="text" id="prodSearch" class="form-control" placeholder="Search…">
    </div>
  </div>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>#</th><th>Product Name</th><th>Category</th><th>Size</th><th>Price</th><th>Stock Qty</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody id="prodBody">
        <?php foreach ($products as $i => $p):
          $qty = $p['quantity'] ?? 0;
          $status = $qty == 0 ? ['Out of Stock','badge-red'] : ($qty <= 5 ? ['Low Stock','badge-orange'] : ['Available','badge-green']);
        ?>
          <tr>
            <td class="text-muted"><?= $i+1 ?></td>
            <td style="font-weight:600"><?= e($p['product_name']) ?></td>
            <td><span class="badge badge-blue"><?= e($p['category'] ?? '—') ?></span></td>
            <td><?= e($p['size']) ?></td>
            <td class="text-mono" style="font-weight:600">₱<?= number_format($p['price'],2) ?></td>
            <td style="font-weight:700;color:<?= $qty <= 5 ? 'var(--clr-warning)' : 'inherit' ?>"><?= $qty ?></td>
            <td><span class="badge <?= $status[1] ?>"><?= $status[0] ?></span></td>
            <td>
              <div class="d-flex gap-8">
                <button class="btn btn-ghost btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($p),ENT_QUOTES) ?>)">✏️ Edit</button>
                <form method="POST" onsubmit="event.preventDefault();confirmArchive(this)">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $p['product_id'] ?>">
                  <button type="submit" class="btn btn-warning btn-sm">🗂 Archive</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addProductModal">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">+ Add Product</div><button class="modal-close">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Product Name *</label>
          <input type="text" name="product_name" class="form-control" placeholder="e.g. Classic T-Shirt" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Category</label>
            <input type="text" name="category" class="form-control" placeholder="e.g. Shirts" list="catList">
            <datalist id="catList">
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['name']) ?>">
              <?php endforeach; ?>
            </datalist>
          </div>
          <div class="form-group">
            <label class="form-label">Size</label>
            <input type="text" name="size" class="form-control" placeholder="e.g. M, One Size" value="One Size">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Price (₱) *</label>
          <input type="number" name="price" class="form-control" placeholder="0.00" step="0.01" min="0" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('addProductModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Product</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editProductModal">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">✏️ Edit Product</div><button class="modal-close">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Product Name *</label>
          <input type="text" name="product_name" id="editName" class="form-control" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Category</label>
            <input type="text" name="category" id="editCat" class="form-control" list="catList">
          </div>
          <div class="form-group">
            <label class="form-label">Size</label>
            <input type="text" name="size" id="editSize" class="form-control">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Price (₱)</label>
            <input type="number" name="price" id="editPrice" class="form-control" step="0.01" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Stock Quantity</label>
            <input type="number" name="quantity" id="editQty" class="form-control" min="0">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('editProductModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Product</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(p) {
  document.getElementById('editId').value    = p.product_id;
  document.getElementById('editName').value  = p.product_name;
  document.getElementById('editCat').value   = p.category  || '';
  document.getElementById('editSize').value  = p.size;
  document.getElementById('editPrice').value = p.price;
  document.getElementById('editQty').value   = p.quantity  || 0;
  openModal('editProductModal');
}
document.getElementById('prodSearch').addEventListener('input', function() { filterTable('prodSearch','prodBody'); });
function confirmArchive(form) {
  if (confirm('Move this product to Archive? It can be restored later.')) form.submit();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
