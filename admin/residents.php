<?php
$pageTitle = 'Manage Residents – EcoCollect Admin';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db    = getDB();
$flash = '';

// Delete resident (cannot delete admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    $stmt = $db->prepare("DELETE FROM residents WHERE resident_id = ? AND email != 'admin@garbagesystem.lk'");
    $stmt->bind_param('i', $del_id);
    $stmt->execute();
    $flash = $stmt->affected_rows ? "Resident #$del_id deleted." : "Cannot delete admin or resident not found.";
}

$search = trim($_GET['q'] ?? '');
$where  = '1=1';
if ($search) $where .= " AND (r.full_name LIKE '%" . $db->real_escape_string($search) . "%' OR r.email LIKE '%" . $db->real_escape_string($search) . "%')";

$residents = $db->query("
    SELECT r.resident_id, r.full_name, r.email, r.phone, r.address, r.created_at,
           a.area_name,
           COUNT(pr.request_id) AS total_requests
    FROM residents r
    JOIN areas a ON r.area_id = a.area_id
    LEFT JOIN pickup_requests pr ON r.resident_id = pr.resident_id
    WHERE $where
    GROUP BY r.resident_id
    ORDER BY r.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">

  <aside class="admin-sidebar">
    <div class="sidebar-header"><i class="fas fa-cog"></i> Admin Panel</div>
    <nav class="sidebar-nav">
        <a href="<?= base_url('admin/index.php') ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= base_url('admin/pickups.php') ?>"><i class="fas fa-truck"></i> All Pickups</a>
        <a href="<?= base_url('admin/residents.php') ?>" class="active"><i class="fas fa-users"></i> Residents</a>
        <a href="<?= base_url('admin/schedules.php') ?>"><i class="fas fa-calendar-alt"></i> Schedules</a>
        <a href="<?= base_url('dashboard.php') ?>"><i class="fas fa-home"></i> Back to Site</a>
    </nav>
  </aside>

  <div>
    <div class="page-header">
        <h1><i class="fas fa-users"></i> Residents</h1>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($flash) ?></div>
    <?php endif; ?>

    <!-- Search -->
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-body" style="padding:.8rem 1rem;">
            <form method="GET" action="<?= base_url('admin/residents.php') ?>" style="display:flex;gap:.75rem;align-items:flex-end;">
                <div style="flex:1;">
                    <input type="text" name="q" class="form-control" placeholder="Search by name or email..."
                           value="<?= e($search) ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
                <a href="<?= base_url('admin/residents.php') ?>" class="btn btn-secondary btn-sm">Reset</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-users"></i> Registered Residents
            <span style="margin-left:auto;font-size:.85rem;opacity:.8;"><?= count($residents) ?> record(s)</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($residents)): ?>
                <div class="empty-state"><i class="fas fa-users-slash"></i><h3>No residents found</h3></div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Area</th>
                            <th>Address</th>
                            <th>Requests</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($residents as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= e($r['full_name']) ?></strong></td>
                            <td><?= e($r['email']) ?></td>
                            <td><?= e($r['phone']) ?></td>
                            <td><?= e($r['area_name']) ?></td>
                            <td style="font-size:.82rem;max-width:140px;"><?= e($r['address']) ?></td>
                            <td style="text-align:center;">
                                <a href="<?= base_url('admin/pickups.php') ?>" class="badge badge-confirmed" style="cursor:pointer;">
                                    <?= $r['total_requests'] ?>
                                </a>
                            </td>
                            <td style="font-size:.82rem;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <?php if ($r['email'] !== 'admin@garbagesystem.lk'): ?>
                                <form method="POST" action="<?= base_url('admin/residents.php') ?>" style="display:inline;">
                                    <input type="hidden" name="delete_id" value="<?= $r['resident_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"
                                            data-confirm="Delete resident <?= e($r['full_name']) ?> and all their requests?">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                    <span class="badge badge-confirmed">Admin</span>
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
