<?php
$pageTitle = 'Register – EcoCollect';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) { header('Location: ' . base_url('dashboard.php')); exit; }

$errors = [];
$values = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => '', 'area_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $area_id   = (int)($_POST['area_id'] ?? 0);
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    $values = compact('full_name', 'email', 'phone', 'address', 'area_id');

    if (empty($full_name))          $errors['full_name'] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (empty($phone))              $errors['phone']   = 'Phone number is required.';
    if (empty($address))            $errors['address'] = 'Address is required.';
    if ($area_id <= 0)              $errors['area_id'] = 'Please select your area.';
    if (strlen($password) < 6)     $errors['password'] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)     $errors['confirm_password'] = 'Passwords do not match.';

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare('SELECT resident_id FROM residents WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors['email'] = 'This email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare(
                'INSERT INTO residents (full_name, email, phone, address, area_id, password_hash) VALUES (?,?,?,?,?,?)'
            );
            $stmt->bind_param('ssssss', $full_name, $email, $phone, $address, $area_id, $hash);
            if ($stmt->execute()) {
                $_SESSION['flash_success'] = 'Registration successful! Please log in.';
                header('Location: ' . base_url('login.php'));
                exit;
            } else {
                $errors['general'] = 'Registration failed. Please try again.';
            }
        }
    }
}

$db    = getDB();
$areas = $db->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-box">
    <div class="auth-header">
        <div class="logo-icon"><i class="fas fa-user-plus"></i></div>
        <h2>Create Account</h2>
        <p>Join EcoCollect and schedule your garbage pickups easily</p>
    </div>
    <div class="auth-body">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('register.php') ?>" novalidate>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($values['full_name']) ?>" placeholder="Your full name" required>
                    <?php if (isset($errors['full_name'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['full_name']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone Number <span class="required">*</span></label>
                    <input type="text" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                           value="<?= e($values['phone']) ?>" placeholder="07X-XXXXXXX" required>
                    <?php if (isset($errors['phone'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['phone']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       value="<?= e($values['email']) ?>" placeholder="you@email.com" required>
                <?php if (isset($errors['email'])): ?>
                    <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Home Address <span class="required">*</span></label>
                <input type="text" name="address" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                       value="<?= e($values['address']) ?>" placeholder="No. 10, Main Street, Colombo" required>
                <?php if (isset($errors['address'])): ?>
                    <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['address']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Collection Area <span class="required">*</span></label>
                <select name="area_id" class="form-control <?= isset($errors['area_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">-- Select your area --</option>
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

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password <span class="required">*</span></label>
                    <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           placeholder="Min. 6 characters" required>
                    <?php if (isset($errors['password'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['password']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password <span class="required">*</span></label>
                    <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                           placeholder="Repeat password" required>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="form-error"><i class="fas fa-exclamation-circle"></i> <?= e($errors['confirm_password']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:.75rem;">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>
    </div>
    <div class="auth-footer">
        Already have an account? <a href="<?= base_url('login.php') ?>">Login here</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
