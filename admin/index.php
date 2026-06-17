<?php
$pageTitle = 'Admin Dashboard – EcoCollect';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db = getDB();

$stats = $db->query("
    SELECT
        (SELECT COUNT(*) FROM residents)       AS total_residents,
        (SELECT COUNT(*) FROM pickup_requests) AS total_requests,
        (SELECT COUNT(*) FROM pickup_requests WHERE status='Pending')   AS pending,
        (SELECT COUNT(*) FROM pickup_requests WHERE status='Confirmed') AS confirmed,
        (SELECT COUNT(*) FROM pickup_requests WHERE status='Completed') AS completed,
        (SELECT COUNT(*) FROM pickup_requests WHERE status='Cancelled') AS cancelled
")->fetch_assoc();

$recent = $db->query("
    SELECT pr.request_id, pr.requested_date, pr.status, pr.created_at,
           r.full_name, r.email,
           wt.type_name,
           a.area_name
    FROM pickup_requests pr
    JOIN residents r             ON pr.resident_id   = r.resident_id
    JOIN waste_types wt          ON pr.waste_type_id = wt.waste_type_id
    JOIN collection_schedules cs ON pr.schedule_id   = cs.schedule_id
    JOIN areas a                 ON cs.area_id        = a.area_id
    ORDER BY pr.created_at DESC
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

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

  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <div class="sidebar-header"><i class="fas fa-cog"></i> Admin Panel</div>
    <nav class="sidebar-nav">
        <a href="<?= base_url('admin/index.php') ?>" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= base_url('admin/pickups.php') ?>"><i class="fas fa-truck"></i> All Pickups</a>
        <a href="<?= base_url('admin/residents.php') ?>"><i class="fas fa-users"></i> Residents</a>
        <a href="<?= base_url('admin/schedules.php') ?>"><i class="fas fa-calendar-alt"></i> Schedules</a>
        <a href="<?= base_url('dashboard.php') ?>"><i class="fas fa-home"></i> Back to Site</a>
    </nav>
  </aside>

  <!-- Content -->
  <div>
    <div class="page-header">
        <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['total_residents'] ?></div>
                <div class="stat-label">Total Residents</div>
            </div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon"><i class="fas fa-list"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['total_requests'] ?></div>
                <div class="stat-label">Total Requests</div>
            </div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['pending'] ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-double"></i></div>
            <div class="stat-info">
                <div class="stat-value"><?= $stats['completed'] ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
    </div>

    <!-- Recent Requests Table -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-history"></i> Recent Pickup Requests
            <a href="<?= base_url('admin/pickups.php') ?>" class="btn btn-secondary btn-sm" style="margin-left:auto;">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Resident</th>
                            <th>Area</th>
                            <th>Waste Type</th>
                            <th>Pickup Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent)): ?>
                        <tr><td colspan="7" style="text-align:center;color:var(--grey-600);padding:2rem;">No requests found.</td></tr>
                        <?php else: ?>
                        <?php foreach ($recent as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <strong><?= e($r['full_name']) ?></strong>
                                <div style="font-size:.78rem;color:var(--grey-600);"><?= e($r['email']) ?></div>
                            </td>
                            <td><?= e($r['area_name']) ?></td>
                            <td><?= e($r['type_name']) ?></td>
                            <td><?= date('d M Y', strtotime($r['requested_date'])) ?></td>
                            <td><span class="badge <?= $badgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                            <td>
                                <a href="<?= base_url('admin/pickups.php?update_id=' . $r['request_id']) ?>"
                                   class="btn btn-info btn-sm">
                                    <i class="fas fa-edit"></i> Update
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
