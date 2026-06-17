<?php
$pageTitle = 'Edit Pickup – EcoCollect';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$db  = getDB();
$uid = currentUser()['id'];
$id  = (int)($_GET['id'] ?? 0);

// Load request – only Pending requests owned by this user can be edited
$stmt = $db->prepare("
    SELECT pr.*, cs.area_id
    FROM pickup_requests pr
    JOIN collection_schedules cs ON pr.schedule_id = cs.schedule_id
    WHERE pr.request_id = ? AND pr.resident_id = ? AND pr.status = 'Pending'
");
$stmt->bind_param('ii', $id, $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    $_SESSION['flash_success'] = 'Request not found or cannot be edited.';
    header('Location: ' . base_url('my_pickups.php'));
    exit;
}

$errors = [];
$values = [
    'area_id'       => $row['area_id'],
    'waste_type_id' => $row['waste_type_id'],
    'schedule_id'   => $row['schedule_id'],
    'requested_date'=> $row['requested_date'],
    'notes'         => $row['notes'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $area_id        = (int)($_POST['area_id']       ?? 0);
    $waste_type_id  = (int)($_POST['waste_type_id'] ?? 0);
    $schedule_id    = (int)($_POST['schedule_id']   ?? 0);
    $requested_date = trim($_POST['requested_date'] ?? '');
    $notes          = trim($_POST['notes'] ?? '');

    $values = compact('area_id', 'waste_type_id', 'schedule_id', 'requested_date', 'notes');

    if ($area_id <= 0)        $errors['area_id']       = 'Please select an area.';
    if ($waste_type_id <= 0)  $errors['waste_type_id'] = 'Please select a waste type.';
    if ($schedule_id <= 0)    $errors['schedule_id']   = 'Please select a schedule.';
    if (empty($requested_date)) {
        $errors['requested_date'] = 'Please select a pickup date.';
    } elseif (strtotime($requested_date) < strtotime('today')) {
        $errors['requested_date'] = 'Pickup date cannot be in the past.';
    }

    if (empty($errors)) {
        $upd = $db->prepare(
            'UPDATE pickup_requests SET waste_type_id=?, schedule_id=?, requested_date=?, notes=? WHERE request_id=? AND resident_id=?'
        );
        $upd->bind_param('iissii', $waste_type_id, $schedule_id, $requested_date, $notes, $id, $uid);
        if ($upd->execute()) {
            $_SESSION['flash_success'] = 'Pickup request updated successfully!';
            header('Location: ' . base_url('my_pickups.php'));
            exit;
        }
        $errors['general'] = 'Update failed. Please try again.';
    }
}

$areas      = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetch_all(MYSQLI_ASSOC);
$wasteTypes = $db->query('SELECT waste_type_id, type_name FROM waste_types ORDER BY type_name')->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-edit"></i> Edit Pickup Request</h1>
    <a href="<?= base_url('my_pickups.php') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    Only <strong>Pending</strong> requests can be edited. Once confirmed by staff, changes are not allowed.
</div>

<div class="card">
    <div class="card-header"><i class="fas fa-edit"></i> Edit Request #<?= $id ?></div>
    <div class="card-body">
        <form method="POST" action="<?= base_url('edit_pickup.php?id=' . $id) ?>">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Collection Area <span class="required">*</span></label>
                    <select name="area_id" id="area_id" class="form-control" required>
                        <option value="">-- Select area --</option>
                        <?php foreach ($areas as $a): ?>
                            <option value="<?= $a['area_id'] ?>" <?= $values['area_id'] == $a['area_id'] ? 'selected' : '' ?>>
                                <?= e($a['area_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['area_id'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['area_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Waste Type <span class="required">*</span></label>
                    <select name="waste_type_id" class="form-control <?= isset($errors['waste_type_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Select waste type --</option>
                        <?php foreach ($wasteTypes as $w): ?>
                            <option value="<?= $w['waste_type_id'] ?>" <?= $values['waste_type_id'] == $w['waste_type_id'] ? 'selected' : '' ?>>
                                <?= e($w['type_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['waste_type_id'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['waste_type_id']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Collection Schedule <span class="required">*</span></label>
                <select name="schedule_id" id="schedule_id" class="form-control <?= isset($errors['schedule_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">-- Loading... --</option>
                </select>
                <?php if (isset($errors['schedule_id'])): ?>
                    <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['schedule_id']) ?></div>
                <?php endif; ?>
            </div>

            <div class="schedule-info" id="scheduleInfo" style="display:none;">
                <i class="fas fa-info-circle"></i><span></span>
            </div>

            <div class="form-group">
                <label class="form-label">Pickup Date <span class="required">*</span></label>
                <input type="date" name="requested_date" class="form-control <?= isset($errors['requested_date']) ? 'is-invalid' : '' ?>"
                       value="<?= e($values['requested_date']) ?>"
                       min="<?= date('Y-m-d') ?>" required>
                <?php if (isset($errors['requested_date'])): ?>
                    <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['requested_date']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Additional Notes</label>
                <textarea name="notes" class="form-control"><?= e($values['notes']) ?></textarea>
            </div>

            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                <a href="<?= base_url('my_pickups.php') ?>" class="btn btn-secondary btn-lg">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
window._preSelectSchedule = <?= json_encode((string)$values['schedule_id']) ?>;
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
