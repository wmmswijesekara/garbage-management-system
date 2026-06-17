<?php
$pageTitle = 'My Pickups – EcoCollect';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$db  = getDB();
$uid = currentUser()['id'];

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    $stmt = $db->prepare(
        "DELETE FROM pickup_requests WHERE request_id = ? AND resident_id = ? AND status IN ('Pending','Cancelled')"
    );
    $stmt->bind_param('ii', $del_id, $uid);
    $stmt->execute();
    $_SESSION['flash_success'] = $stmt->affected_rows ? 'Request deleted.' : 'Cannot delete this request.';
    header('Location: ' . base_url('my_pickups.php'));
    exit;
}

// Handle cancel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $can_id = (int)$_POST['cancel_id'];
    $stmt = $db->prepare(
        "UPDATE pickup_requests SET status='Cancelled' WHERE request_id = ? AND resident_id = ? AND status = 'Pending'"
    );
    $stmt->bind_param('ii', $can_id, $uid);
    $stmt->execute();
    $_SESSION['flash_success'] = $stmt->affected_rows ? 'Request cancelled.' : 'Only Pending requests can be cancelled.';
    header('Location: ' . base_url('my_pickups.php'));
    exit;
}

$flash = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// Filters
$filterStatus = $_GET['status'] ?? '';
$allowed = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
if (!in_array($filterStatus, $allowed)) $filterStatus = '';

$where = "WHERE pr.resident_id = $uid";
if ($filterStatus) $where .= " AND pr.status = '" . $db->real_escape_string($filterStatus) . "'";

$requests = $db->query("
    SELECT pr.request_id, pr.requested_date, pr.status, pr.notes, pr.created_at,
           wt.type_name,
           cs.collection_day, cs.collection_time,
           a.area_name
    FROM pickup_requests pr
    JOIN waste_types wt          ON pr.waste_type_id = wt.waste_type_id
    JOIN collection_schedules cs ON pr.schedule_id   = cs.schedule_id
    JOIN areas a                 ON cs.area_id        = a.area_id
    $where
    ORDER BY pr.requested_date DESC
")->fetch_all(MYSQLI_ASSOC);

$badgeClass = fn($s) => match($s) {
    'Pending'   => 'badge-pending',
    'Confirmed' => 'badge-confirmed',
    'Completed' => 'badge-completed',
    'Cancelled' => 'badge-cancelled',
    default     => ''
};
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-list-alt"></i> My Pickup Requests</h1>
    <a href="<?= base_url('schedule_pickup.php') ?>" class="btn btn-primary">
        <i class="fas fa-calendar-plus"></i> New Request
    </a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($flash) ?></div>
<?php endif; ?>

<!-- Filter Tabs -->
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <?php
    $tabs = ['' => 'All', 'Pending' => 'Pending', 'Confirmed' => 'Confirmed', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled'];
    foreach ($tabs as $val => $label):
        $active = $filterStatus === $val;
    ?>
    <a href="?status=<?= urlencode($val) ?>"
       class="btn <?= $active ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
        <?= $label ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-truck"></i>
        <?= $filterStatus ? e($filterStatus) . ' Requests' : 'All Requests' ?>
        <span style="margin-left:auto;font-size:.85rem;opacity:.8;"><?= count($requests) ?> record(s)</span>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>No requests found</h3>
                <p><?= $filterStatus ? "No $filterStatus requests." : "You haven't made any pickup requests yet." ?></p>
                <a href="<?= base_url('schedule_pickup.php') ?>" class="btn btn-primary btn-sm" style="margin-top:.75rem;">Schedule Now</a>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pickup Date</th>
                        <th>Waste Type</th>
                        <th>Schedule</th>
                        <th>Area</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= date('d M Y', strtotime($r['requested_date'])) ?></strong></td>
                        <td><?= e($r['type_name']) ?></td>
                        <td><?= e($r['collection_day']) ?> <?= date('g:i A', strtotime($r['collection_time'])) ?></td>
                        <td><?= e($r['area_name']) ?></td>
                        <td><span class="badge <?= $badgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                        <td style="max-width:160px;font-size:.82rem;color:var(--grey-600);">
                            <?= $r['notes'] ? e(mb_strimwidth($r['notes'], 0, 60, '…')) : '–' ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                                <a href="<?= base_url('edit_pickup.php?id=' . $r['request_id']) ?>"
                                   class="btn btn-warning btn-sm"
                                   <?= $r['status'] !== 'Pending' ? 'style="pointer-events:none;opacity:.5;"' : '' ?>>
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($r['status'] === 'Pending'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="cancel_id" value="<?= $r['request_id'] ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm"
                                            data-confirm="Cancel this pickup request?">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <?php if (in_array($r['status'], ['Pending','Cancelled'])): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="delete_id" value="<?= $r['request_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"
                                            data-confirm="Permanently delete this request?">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
