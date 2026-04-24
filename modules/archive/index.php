<?php
require_once __DIR__ . '/../../config/app.php';
requireAdmin();

$pageTitle   = 'Archive';
$currentPage = 'archive';

$archive = new Archive();

// Check if archive table exists
$tableReady = $archive->countAll() !== false;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']     ?? '';
    $archiveId = (int)($_POST['archive_id'] ?? 0);

    if ($action === 'restore' && $archiveId) {
        if ($archive->restore($archiveId)) {
            flash('success', 'Record restored successfully.');
        } else {
            flash('error', 'Restore failed. The original ID may conflict with an existing record.');
        }
        redirect(APP_URL . '/modules/archive/index.php');
    }

    if ($action === 'permanent_delete' && $archiveId) {
        $archive->permanentDelete($archiveId);
        flash('success', 'Record permanently deleted.');
        redirect(APP_URL . '/modules/archive/index.php');
    }

    if ($action === 'purge_all') {
        $type = $_POST['type'] ?? '';
        $all  = $archive->getAll($type ?: null);
        foreach ($all as $row) {
            $archive->permanentDelete($row['archive_id']);
        }
        flash('success', 'Archive purged.');
        redirect(APP_URL . '/modules/archive/index.php');
    }
}

$filterType = $_GET['type'] ?? '';
if (!in_array($filterType, ['product','supplier','staff'])) $filterType = '';

$records  = $archive->getAll($filterType ?: null);
$countAll = $archive->countAll();

$counts = ['product' => 0, 'supplier' => 0, 'staff' => 0];
foreach ($archive->getAll() as $r) $counts[$r['record_type']]++;

require_once __DIR__ . '/../../includes/head.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
?>

<?php if ($msg = flash('success')): ?><div class="alert alert-success">✓ <?= e($msg) ?></div><?php endif; ?>
<?php if ($msg = flash('error')):   ?><div class="alert alert-danger">⚠ <?= e($msg) ?></div><?php endif; ?>

<?php if (!$tableReady): ?>
<!-- Archive table not created yet -->
<div class="page-header">
  <div><h1>🗂️ Archive</h1><p>Deleted records are stored here.</p></div>
</div>
<div class="card">
  <div class="card-header"><div class="card-title">⚠️ Archive Table Not Found</div></div>
  <div class="modal-body" style="padding:24px;">
    <div class="alert alert-warning" style="margin-bottom:16px;">
      ⚠️ The <strong>archive</strong> table does not exist in your database yet.
    </div>
    <p style="margin-bottom:12px;font-size:.9rem;">Run this SQL in <strong>phpMyAdmin → companyx_pos → SQL tab</strong>:</p>
    <pre style="background:var(--clr-bg);padding:16px;border-radius:10px;font-family:var(--font-mono);font-size:.82rem;line-height:1.7;border:1px solid var(--clr-border);overflow-x:auto;">CREATE TABLE IF NOT EXISTS archive (
  archive_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  record_type  ENUM('product','supplier','staff') NOT NULL,
  original_id  INT UNSIGNED NOT NULL,
  record_data  JSON NOT NULL,
  deleted_by   INT UNSIGNED NULL,
  deleted_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (deleted_by) REFERENCES staff(staff_id) ON DELETE SET NULL
);</pre>
    <p style="margin-top:14px;font-size:.85rem;color:var(--clr-text-muted)">After running the SQL, refresh this page and the Archive will be ready.</p>
    <a href="?" class="btn btn-primary" style="margin-top:14px;">🔄 Refresh</a>
  </div>
</div>
<?php else: ?>

<div class="page-header">
  <div>
    <h1>🗂️ Archive</h1>
    <p>Deleted records are stored here. You can restore or permanently delete them.</p>
  </div>
  <?php if ($countAll > 0): ?>
    <form method="POST" onsubmit="return confirm('Permanently delete ALL archived records? This cannot be undone.')">
      <input type="hidden" name="action" value="purge_all">
      <input type="hidden" name="type" value="<?= e($filterType) ?>">
      <button type="submit" class="btn btn-danger">🗑 Purge <?= $filterType ? ucfirst($filterType).'s' : 'All' ?></button>
    </form>
  <?php endif; ?>
</div>

<!-- Summary Cards -->
<div class="stat-grid" style="margin-bottom:20px;">
  <div class="stat-card">
    <div class="stat-icon orange">🗂️</div>
    <div class="stat-info">
      <div class="label">Total Archived</div>
      <div class="value"><?= $countAll ?></div>
      <div class="sub">All record types</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">🏷️</div>
    <div class="stat-info">
      <div class="label">Products</div>
      <div class="value"><?= $counts['product'] ?></div>
      <div class="sub"><a href="?type=product" style="color:var(--clr-accent)">Filter →</a></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon cyan">🚛</div>
    <div class="stat-info">
      <div class="label">Suppliers</div>
      <div class="value"><?= $counts['supplier'] ?></div>
      <div class="sub"><a href="?type=supplier" style="color:var(--clr-accent)">Filter →</a></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple">👥</div>
    <div class="stat-info">
      <div class="label">Staff</div>
      <div class="value"><?= $counts['staff'] ?></div>
      <div class="sub"><a href="?type=staff" style="color:var(--clr-accent)">Filter →</a></div>
    </div>
  </div>
</div>

<!-- Filter Tabs + Table -->
<div class="card">
  <div class="card-header">
    <div class="d-flex gap-8" style="flex-wrap:wrap;">
      <a href="?"             class="btn <?= $filterType===''         ? 'btn-primary' : 'btn-ghost' ?> btn-sm">All (<?= $countAll ?>)</a>
      <a href="?type=product" class="btn <?= $filterType==='product'  ? 'btn-primary' : 'btn-ghost' ?> btn-sm">🏷️ Products (<?= $counts['product'] ?>)</a>
      <a href="?type=supplier"class="btn <?= $filterType==='supplier' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">🚛 Suppliers (<?= $counts['supplier'] ?>)</a>
      <a href="?type=staff"   class="btn <?= $filterType==='staff'    ? 'btn-primary' : 'btn-ghost' ?> btn-sm">👥 Staff (<?= $counts['staff'] ?>)</a>
    </div>
    <div class="search-wrap" style="width:220px">
      <span class="icon">🔍</span>
      <input type="text" id="archSearch" class="form-control" placeholder="Search…">
    </div>
  </div>

  <div class="table-wrapper">
    <?php if (empty($records)): ?>
      <div class="empty-state" style="padding:60px 20px">
        <div class="icon">🗂️</div>
        <?= $filterType ? 'No archived ' . $filterType . 's.' : 'Archive is empty. Deleted records will appear here.' ?>
      </div>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>#</th><th>Type</th><th>Record Name</th><th>Details</th><th>Deleted By</th><th>Deleted At</th><th>Actions</th></tr>
        </thead>
        <tbody id="archBody">
          <?php foreach ($records as $i => $row):
            $data = json_decode($row['record_data'], true);
            $recordName = '—'; $details = '';

            if ($row['record_type'] === 'product') {
              $recordName = $data['product_name'] ?? '—';
              $details    = ($data['category'] ?? '') . ' · ' . ($data['size'] ?? '') . ' · ₱' . number_format($data['price'] ?? 0, 2);
            } elseif ($row['record_type'] === 'supplier') {
              $recordName = $data['name'] ?? '—';
              $details    = $data['contact'] ?? '';
            } elseif ($row['record_type'] === 'staff') {
              $recordName = ($data['SFN'] ?? '') . ' ' . ($data['SLN'] ?? '');
              $details    = ($data['username'] ?? '') . ' · ' . ucfirst($data['role'] ?? '');
            }

            $typeColors = ['product'=>'badge-blue','supplier'=>'badge-cyan','staff'=>'badge-purple'];
          ?>
            <tr>
              <td class="text-muted"><?= $i+1 ?></td>
              <td><span class="badge <?= $typeColors[$row['record_type']] ?? 'badge-gray' ?>"><?= ucfirst($row['record_type']) ?></span></td>
              <td style="font-weight:600"><?= e($recordName) ?></td>
              <td class="text-muted" style="font-size:.8rem"><?= e($details) ?></td>
              <td style="font-size:.82rem"><?= e($row['deleted_by_name'] ?? '—') ?></td>
              <td class="text-muted" style="font-size:.8rem"><?= date('M d, Y h:i A', strtotime($row['deleted_at'])) ?></td>
              <td>
                <div class="d-flex gap-8">
                  <button class="btn btn-ghost btn-sm"
                    onclick="viewRecord(<?= htmlspecialchars(json_encode(['type'=>$row['record_type'],'name'=>$recordName,'data'=>$data]),ENT_QUOTES) ?>)">
                    👁 View
                  </button>
                  <form method="POST" onsubmit="return confirm('Restore this record back to the system?')">
                    <input type="hidden" name="action" value="restore">
                    <input type="hidden" name="archive_id" value="<?= $row['archive_id'] ?>">
                    <button type="submit" class="btn btn-success btn-sm">↩ Restore</button>
                  </form>
                  <form method="POST" onsubmit="return confirm('PERMANENTLY delete this? Cannot be undone.')">
                    <input type="hidden" name="action" value="permanent_delete">
                    <input type="hidden" name="archive_id" value="<?= $row['archive_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- View Record Modal -->
<div class="modal-overlay" id="viewRecordModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="viewRecordTitle">Archived Record</div>
      <button class="modal-close">✕</button>
    </div>
    <div class="modal-body" id="viewRecordBody"></div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('viewRecordModal')">Close</button>
    </div>
  </div>
</div>

<script>
document.getElementById('archSearch').addEventListener('input', function() {
  filterTable('archSearch', 'archBody');
});

function viewRecord(obj) {
  document.getElementById('viewRecordTitle').textContent =
    '🗂️ ' + obj.type.charAt(0).toUpperCase() + obj.type.slice(1) + ': ' + obj.name;

  const data = obj.data;
  let html = '<div style="display:flex;flex-direction:column;gap:8px;">';
  for (const [key, val] of Object.entries(data)) {
    if (key === 'password') continue;
    html += `
      <div style="display:flex;justify-content:space-between;padding:8px 12px;background:var(--clr-bg);border-radius:8px;font-size:.84rem;">
        <span style="font-weight:600;color:var(--clr-text-muted);text-transform:uppercase;font-size:.72rem;letter-spacing:.05em;">${key}</span>
        <span style="font-weight:500">${(val !== null && val !== '') ? val : '<span style="color:var(--clr-text-muted)">—</span>'}</span>
      </div>`;
  }
  html += '</div>';
  document.getElementById('viewRecordBody').innerHTML = html;
  openModal('viewRecordModal');
}
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
