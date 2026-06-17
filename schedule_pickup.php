<?php
$pageTitle = 'Schedule Pickup – EcoCollect';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$db  = getDB();
$uid = currentUser()['id'];

// Resident's current area
$resident = $db->query(
    "SELECT r.area_id, a.area_name FROM residents r JOIN areas a ON r.area_id = a.area_id WHERE r.resident_id = $uid"
)->fetch_assoc();

$errors = [];
$values = ['area_id' => $resident['area_id'], 'waste_type_id' => '', 'schedule_id' => '', 'requested_date' => '', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $area_id       = (int)($_POST['area_id']       ?? 0);
    $waste_type_id = (int)($_POST['waste_type_id'] ?? 0);
    $schedule_id   = (int)($_POST['schedule_id']   ?? 0);
    $requested_date = trim($_POST['requested_date'] ?? '');
    $notes          = trim($_POST['notes'] ?? '');

    $values = compact('area_id', 'waste_type_id', 'schedule_id', 'requested_date', 'notes');

    if ($area_id <= 0)        $errors['area_id']       = 'Please select your area.';
    if ($waste_type_id <= 0)  $errors['waste_type_id'] = 'Please select a waste type.';
    if ($schedule_id <= 0)    $errors['schedule_id']   = 'Please select a collection schedule.';
    if (empty($requested_date)) {
        $errors['requested_date'] = 'Please select a pickup date.';
    } elseif (strtotime($requested_date) < strtotime('today')) {
        $errors['requested_date'] = 'Pickup date cannot be in the past.';
    }

    if (empty($errors)) {
        // Verify schedule belongs to the chosen area
        $chk = $db->prepare('SELECT schedule_id FROM collection_schedules WHERE schedule_id = ? AND area_id = ?');
        $chk->bind_param('ii', $schedule_id, $area_id);
        $chk->execute();
        if (!$chk->get_result()->num_rows) {
            $errors['schedule_id'] = 'Invalid schedule selected.';
        }
    }

    if (empty($errors)) {
        $stmt = $db->prepare(
            'INSERT INTO pickup_requests (resident_id, waste_type_id, schedule_id, requested_date, notes) VALUES (?,?,?,?,?)'
        );
        $stmt->bind_param('iiiss', $uid, $waste_type_id, $schedule_id, $requested_date, $notes);
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = 'Pickup request submitted successfully!';
            header('Location: ' . base_url('my_pickups.php'));
            exit;
        } else {
            $errors['general'] = 'Failed to submit request. Please try again.';
        }
    }
}

$areas      = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetch_all(MYSQLI_ASSOC);
$wasteTypes = $db->query('SELECT waste_type_id, type_name, description FROM waste_types ORDER BY type_name')->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <h1><i class="fas fa-calendar-plus"></i> Schedule a Pickup</h1>
    <a href="<?= base_url('my_pickups.php') ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> My Pickups</a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="fas fa-trash"></i> New Pickup Request</div>
    <div class="card-body">
        <form method="POST" action="<?= base_url('schedule_pickup.php') ?>">

            <div class="form-row">
                <!-- Area -->
                <div class="form-group">
                    <label class="form-label">Collection Area <span class="required">*</span></label>
                    <select name="area_id" id="area_id" class="form-control <?= isset($errors['area_id']) ? 'is-invalid' : '' ?>" required>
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

                <!-- Waste Type -->
                <div class="form-group">
                    <label class="form-label">Waste Type <span class="required">*</span></label>
                    <select name="waste_type_id" class="form-control <?= isset($errors['waste_type_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Select waste type --</option>
                        <?php foreach ($wasteTypes as $w): ?>
                            <option value="<?= $w['waste_type_id'] ?>"
                                    title="<?= e($w['description']) ?>"
                                    <?= $values['waste_type_id'] == $w['waste_type_id'] ? 'selected' : '' ?>>
                                <?= e($w['type_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['waste_type_id'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['waste_type_id']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Schedule -->
            <div class="form-group">
                <label class="form-label">Collection Schedule <span class="required">*</span>
                    <span class="form-hint" style="font-weight:400;margin-left:.4rem;">(Select area first to load schedules)</span>
                </label>
                <select name="schedule_id" id="schedule_id" class="form-control <?= isset($errors['schedule_id']) ? 'is-invalid' : '' ?>"
                        <?= $values['area_id'] ? '' : 'disabled' ?> required>
                    <option value="">-- Select area to see schedules --</option>
                </select>
                <?php if (isset($errors['schedule_id'])): ?>
                    <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['schedule_id']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Schedule info box -->
            <div class="schedule-info" id="scheduleInfo" style="display:none;">
                <i class="fas fa-info-circle"></i>
                <span></span>
            </div>

            <!-- Pickup Date -->
            <div class="form-group">
                <label class="form-label">Pickup Date <span class="required">*</span></label>
                <input type="date" name="requested_date" class="form-control <?= isset($errors['requested_date']) ? 'is-invalid' : '' ?>"
                       value="<?= e($values['requested_date']) ?>"
                       min="<?= date('Y-m-d') ?>" required>
                <?php if (isset($errors['requested_date'])): ?>
                    <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['requested_date']) ?></div>
                <?php endif; ?>
                <div class="form-hint">Choose a date that matches your selected collection day.</div>
            </div>

            <!-- Notes -->
            <div class="form-group">
                <label class="form-label">Additional Notes</label>
                <textarea name="notes" class="form-control" placeholder="e.g. Large bags, 3 boxes of cardboard, gate will be open..."><?= e($values['notes']) ?></textarea>
            </div>

            <!-- Waste type reference -->
            <div class="card" style="background:var(--grey-100);box-shadow:none;margin-bottom:1.2rem;">
                <div class="card-header" style="background:var(--grey-600);font-size:.88rem;padding:.6rem 1rem;">
                    <i class="fas fa-info-circle"></i> Waste Type Reference
                </div>
                <div class="card-body" style="padding:.8rem 1rem;">
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:.5rem;">
                        <?php foreach ($wasteTypes as $w): ?>
                        <div style="font-size:.82rem;">
                            <strong style="color:var(--green-dark);"><?= e($w['type_name']) ?>:</strong>
                            <span style="color:var(--grey-600);"><?= e($w['description']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-paper-plane"></i> Submit Request
                </button>
                <a href="<?= base_url('dashboard.php') ?>" class="btn btn-secondary btn-lg">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Pre-select schedule on POST error (JS re-populates after form reload)
window._preSelectSchedule = <?= json_encode((string)$values['schedule_id']) ?>;
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('schedule_id');
    if (sel && window._preSelectSchedule) {
        const observer = new MutationObserver(() => {
            const opt = sel.querySelector(`option[value="${window._preSelectSchedule}"]`);
            if (opt) { opt.selected = true; observer.disconnect(); }
        });
        observer.observe(sel, { childList: true });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
