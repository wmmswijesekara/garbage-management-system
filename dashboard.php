<?php
$pageTitle = 'Dashboard – EcoCollect';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$db   = getDB();
$uid  = currentUser()['id'];

// Stats
$stats = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending')   AS pending,
        SUM(status = 'Confirmed') AS confirmed,
        SUM(status = 'Completed') AS completed
    FROM pickup_requests
    WHERE resident_id = $uid
")->fetch_assoc();

// Recent requests
$recent = $db->query("
    SELECT pr.request_id, pr.requested_date, pr.status, pr.created_at,
           wt.type_name,
           cs.collection_day, cs.collection_time,
           a.area_name
    FROM pickup_requests pr
    JOIN waste_types wt          ON pr.waste_type_id = wt.waste_type_id
    JOIN collection_schedules cs ON pr.schedule_id   = cs.schedule_id
    JOIN areas a                 ON cs.area_id        = a.area_id
    WHERE pr.resident_id = $uid
    ORDER BY pr.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Resident's area collection schedule
$resident = $db->query("
    SELECT r.full_name, r.address, a.area_name, a.area_id
    FROM residents r
    JOIN areas a ON r.area_id = a.area_id
    WHERE r.resident_id = $uid
")->fetch_assoc();

$areaSchedules = $db->query("
    SELECT collection_day, collection_time, frequency
    FROM collection_schedules
    WHERE area_id = {$resident['area_id']}
    ORDER BY FIELD(collection_day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')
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
    <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
    <a href="<?= base_url('schedule_pickup.php') ?>" class="btn btn-primary">
        <i class="fas fa-calendar-plus"></i> New Pickup Request
    </a>
</div>

<div class="alert alert-info" style="margin-bottom:1.5rem;">
    <i class="fas fa-hand-wave"></i>
    <div>Welcome back, <strong><?= e($resident['full_name']) ?></strong>!
        Your collection area: <strong><?= e($resident['area_name']) ?></strong></div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-list"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total'] ?></div>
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
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['confirmed'] ?></div>
            <div class="stat-label">Confirmed</div>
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

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="<?= base_url('schedule_pickup.php') ?>" class="qa-card">
        <i class="fas fa-calendar-plus"></i>
        <span>Schedule Pickup</span>
    </a>
    <a href="<?= base_url('my_pickups.php') ?>" class="qa-card">
        <i class="fas fa-list-alt"></i>
        <span>My Pickups</span>
    </a>
    <a href="<?= base_url('my_pickups.php?status=Pending') ?>" class="qa-card">
        <i class="fas fa-hourglass-half"></i>
        <span>Pending</span>
    </a>
    <a href="<?= base_url('my_pickups.php?status=Completed') ?>" class="qa-card">
        <i class="fas fa-check-double"></i>
        <span>Completed</span>
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">

    <!-- Recent Requests -->
    <div class="card">
        <div class="card-header"><i class="fas fa-history"></i> Recent Pickup Requests</div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($recent)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No requests yet</h3>
                    <p>Schedule your first pickup to get started.</p>
                    <a href="<?= base_url('schedule_pickup.php') ?>" class="btn btn-primary btn-sm" style="margin-top:.75rem;">Schedule Now</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Waste Type</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($r['requested_date'])) ?></td>
                            <td><i class="fas fa-trash" style="color:var(--green-main);margin-right:.3rem;"></i><?= e($r['type_name']) ?></td>
                            <td><span class="badge <?= $badgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding:.75rem 1rem;border-top:1px solid var(--grey-200);">
                <a href="<?= base_url('my_pickups.php') ?>" class="btn btn-outline btn-sm">View All Requests</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Area Schedule -->
    <div class="card">
        <div class="card-header"><i class="fas fa-calendar-alt"></i> Your Area Collection Schedule</div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($areaSchedules)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No schedules found</h3>
                    <p>Contact the admin for area schedule information.</p>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Day</th><th>Time</th><th>Frequency</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($areaSchedules as $s): ?>
                        <tr>
                            <td><i class="fas fa-calendar-day" style="color:var(--green-main);margin-right:.3rem;"></i><?= e($s['collection_day']) ?></td>
                            <td><?= date('g:i A', strtotime($s['collection_time'])) ?></td>
                            <td><?= e($s['frequency']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
