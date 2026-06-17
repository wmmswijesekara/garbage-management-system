<?php
$pageTitle = 'Manage Pickups – EcoCollect Admin';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db = getDB();
$flash = '';

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'], $_POST['new_status'])) {
    $update_id  = (int)$_POST['update_id'];
    $new_status = $_POST['new_status'];
    $allowed    = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
    if (in_array($new_status, $allowed)) {
        $stmt = $db->prepare('UPDATE pickup_requests SET status=? WHERE request_id=?');
        $stmt->bind_param('si', $new_status, $update_id);
        $stmt->execute();
        $flash = "Request #$update_id status updated to $new_status.";
    }
}

// Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    $db->query("DELETE FROM pickup_requests WHERE request_id = $del_id");
    $flash = "Request #$del_id deleted.";
}

// Filters
$filterStatus = $_GET['status'] ?? '';
$filterArea   = (int)($_GET['area_id'] ?? 0);
$allowed = ['Pending','Confirmed','Completed','Cancelled'];
if (!in_array($filterStatus, $allowed)) $filterStatus = '';

$where = '1=1';
if ($filterStatus) $where .= " AND pr.status = '" . $db->real_escape_string($filterStatus) . "'";
if ($filterArea)   $where .= " AND cs.area_id = $filterArea";

$requests = $db->query("
    SELECT pr.request_id, pr.requested_date, pr.status, pr.notes, pr.created_at,
           r.full_name, r.email, r.phone,
           wt.type_name,
           cs.collection_day, cs.collection_time,
           a.area_name
    FROM pickup_requests pr
    JOIN residents r             ON pr.resident_id   = r.resident_id
    JOIN waste_types wt          ON pr.waste_type_id = wt.waste_type_id
    JOIN collection_schedules cs ON pr.schedule_id   = cs.schedule_id
    JOIN areas a                 ON cs.area_id        = a.area_id
    WHERE $where
    ORDER BY pr.requested_date ASC
")->fetch_all(MYSQLI_ASSOC);

$areas = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetch_all(MYSQLI_ASSOC);

$badgeClass = fn($s) => match($s) {
    'Pending'   => 'badge-pending',
    'Confirmed' => 'badge-confirmed',
    'Completed' => 'badge-completed',
    'Cancelled' => 'badge-cancelled',
    default     => ''
};
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">

  <aside class="admin-sidebar">
    <div class="sidebar-header"><i class="fas fa-cog"></i> Admin Panel</div>
    <nav class="sidebar-nav">
        <a href="<?= base_url('admin/index.php') ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= base_url('admin/pickups.php') ?>" class="active"><i class="fas fa-truck"></i> All Pickups</a>
        <a href="<?= base_url('admin/residents.php') ?>"><i class="fas fa-users"></i> Residents</a>
        <a href="<?= base_url('admin/schedules.php') ?>"><i class="fas fa-calendar-alt"></i> Schedules</a>
        <a href="<?= base_url('dashboard.php') ?>"><i class="fas fa-home"></i> Back to Site</a>
    </nav>
  </aside>

  <div>
    <div class="page-header">
        <h1><i class="fas fa-truck"></i> All Pickup Requests</h1>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($flash) ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-body" style="padding:.8rem 1rem;">
            <form method="GET" action="<?= base_url('admin/pickups.php') ?>" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;">
                <div>
                    <label class="form-label" style="margin-bottom:.2rem;">Status</label>
                    <select name="status" class="form-control" style="width:auto;">
                        <option value="">All Statuses</option>
                        <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" style="margin-bottom:.2rem;">Area</label>
                    <select name="area_id" class="form-control" style="width:auto;">
                        <option value="">All Areas</option>
                        <?php foreach ($areas as $a): ?>
                            <option value="<?= $a['area_id'] ?>" <?= $filterArea == $a['area_id'] ? 'selected' : '' ?>>
                                <?= e($a['area_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
                <a href="<?= base_url('admin/pickups.php') ?>" class="btn btn-secondary btn-sm">Reset</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> Requests
            <span style="margin-left:auto;font-size:.85rem;opacity:.8;"><?= count($requests) ?> record(s)</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($requests)): ?>
                <div class="empty-state"><i class="fas fa-inbox"></i><h3>No requests found</h3></div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Resident</th>
                            <th>Area</th>
                            <th>Waste Type</th>
                            <th>Schedule</th>
                            <th>Pickup Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $i => $r): ?>
                        <tr>
                            <td><?= $r['request_id'] ?></td>
                            <td>
                                <strong><?= e($r['full_name']) ?></strong>
                                <div style="font-size:.78rem;color:var(--grey-600);"><?= e($r['phone']) ?></div>
                            </td>
                            <td><?= e($r['area_name']) ?></td>
                            <td><?= e($r['type_name']) ?></td>
                            <td><?= e($r['collection_day']) ?></td>
                            <td><?= date('d M Y', strtotime($r['requested_date'])) ?></td>
                            <td><span class="badge <?= $badgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                            <td>
                                <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                                    <!-- Quick status update -->
                                    <form method="POST" action="<?= base_url('admin/pickups.php') ?>" style="display:flex;gap:.3rem;align-items:center;">
                                        <input type="hidden" name="update_id" value="<?= $r['request_id'] ?>">
                                        <select name="new_status" class="form-control" style="padding:.2rem .4rem;font-size:.8rem;width:auto;">
                                            <?php foreach (['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
                                                <option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-info btn-sm">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                    <!-- Delete -->
                                    <form method="POST" action="<?= base_url('admin/pickups.php') ?>" style="display:inline;">
                                        <input type="hidden" name="delete_id" value="<?= $r['request_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"
                                                data-confirm="Delete request #<?= $r['request_id'] ?>?">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                                <?php if ($r['notes']): ?>
                                    <div style="font-size:.75rem;color:var(--grey-600);margin-top:.3rem;max-width:160px;">
                                        <?= e(mb_strimwidth($r['notes'], 0, 60, '…')) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
