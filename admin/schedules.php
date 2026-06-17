<?php
$pageTitle = 'Manage Schedules – EcoCollect Admin';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$db    = getDB();
$flash = '';
$errors= [];

// Add new schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $area_id        = (int)($_POST['area_id']        ?? 0);
    $collection_day = trim($_POST['collection_day']  ?? '');
    $collection_time= trim($_POST['collection_time'] ?? '');
    $frequency      = trim($_POST['frequency']       ?? '');

    $days  = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    $freqs = ['Weekly','Bi-Weekly','Monthly'];

    if ($area_id <= 0)                    $errors[] = 'Please select an area.';
    if (!in_array($collection_day, $days)) $errors[] = 'Invalid collection day.';
    if (empty($collection_time))           $errors[] = 'Collection time is required.';
    if (!in_array($frequency, $freqs))     $errors[] = 'Invalid frequency.';

    if (empty($errors)) {
        $stmt = $db->prepare('INSERT INTO collection_schedules (area_id, collection_day, collection_time, frequency) VALUES (?,?,?,?)');
        $stmt->bind_param('isss', $area_id, $collection_day, $collection_time, $frequency);
        $stmt->execute();
        $flash = 'Schedule added successfully.';
    }
}

// Delete schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int)$_POST['delete_id'];
    $db->query("DELETE FROM collection_schedules WHERE schedule_id = $del_id");
    $flash = "Schedule #$del_id deleted.";
}

$areas     = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetch_all(MYSQLI_ASSOC);
$schedules = $db->query("
    SELECT cs.schedule_id, cs.collection_day, cs.collection_time, cs.frequency, a.area_name
    FROM collection_schedules cs
    JOIN areas a ON cs.area_id = a.area_id
    ORDER BY a.area_name, FIELD(cs.collection_day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')
")->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">

  <aside class="admin-sidebar">
    <div class="sidebar-header"><i class="fas fa-cog"></i> Admin Panel</div>
    <nav class="sidebar-nav">
        <a href="<?= base_url('admin/index.php') ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= base_url('admin/pickups.php') ?>"><i class="fas fa-truck"></i> All Pickups</a>
        <a href="<?= base_url('admin/residents.php') ?>"><i class="fas fa-users"></i> Residents</a>
        <a href="<?= base_url('admin/schedules.php') ?>" class="active"><i class="fas fa-calendar-alt"></i> Schedules</a>
        <a href="<?= base_url('dashboard.php') ?>"><i class="fas fa-home"></i> Back to Site</a>
    </nav>
  </aside>

  <div>
    <div class="page-header">
        <h1><i class="fas fa-calendar-alt"></i> Collection Schedules</h1>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($flash) ?></div>
    <?php endif; ?>

    <!-- Add Schedule Form -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-header"><i class="fas fa-plus-circle"></i> Add New Schedule</div>
        <div class="card-body">
            <?php foreach ($errors as $err): ?>
                <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= e($err) ?></div>
            <?php endforeach; ?>
            <form method="POST" action="<?= base_url('admin/schedules.php') ?>">
                <input type="hidden" name="action" value="add">
                <div class="form-row" style="grid-template-columns:1fr 1fr 1fr 1fr;">
                    <div class="form-group">
                        <label class="form-label">Area <span class="required">*</span></label>
                        <select name="area_id" class="form-control" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($areas as $a): ?>
                                <option value="<?= $a['area_id'] ?>"><?= e($a['area_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Collection Day <span class="required">*</span></label>
                        <select name="collection_day" class="form-control" required>
                            <option value="">-- Select --</option>
                            <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                                <option value="<?= $d ?>"><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Collection Time <span class="required">*</span></label>
                        <input type="time" name="collection_time" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Frequency <span class="required">*</span></label>
                        <select name="frequency" class="form-control" required>
                            <option value="Weekly">Weekly</option>
                            <option value="Bi-Weekly">Bi-Weekly</option>
                            <option value="Monthly">Monthly</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Schedule
                </button>
            </form>
        </div>
    </div>

    <!-- Schedules Table -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> All Schedules
            <span style="margin-left:auto;font-size:.85rem;opacity:.8;"><?= count($schedules) ?> record(s)</span>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($schedules)): ?>
                <div class="empty-state"><i class="fas fa-calendar-times"></i><h3>No schedules defined</h3></div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>#</th><th>Area</th><th>Collection Day</th><th>Time</th><th>Frequency</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $i => $s): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($s['area_name']) ?></td>
                            <td><?= e($s['collection_day']) ?></td>
                            <td><?= date('g:i A', strtotime($s['collection_time'])) ?></td>
                            <td><?= e($s['frequency']) ?></td>
                            <td>
                                <form method="POST" action="<?= base_url('admin/schedules.php') ?>" style="display:inline;">
                                    <input type="hidden" name="delete_id" value="<?= $s['schedule_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"
                                            data-confirm="Delete this schedule? Existing pickup requests linked to it will also be affected.">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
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
