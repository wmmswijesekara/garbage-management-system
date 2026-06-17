<?php
$pageTitle = 'Login – EcoCollect';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) { header('Location: ' . base_url('dashboard.php')); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT r.resident_id, r.full_name, r.email, r.password_hash,
                    (r.email = "admin@garbagesystem.lk") AS is_admin
             FROM residents r WHERE r.email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row && password_verify($password, $row['password_hash'])) {
            $_SESSION['resident_id']   = $row['resident_id'];
            $_SESSION['resident_name'] = $row['full_name'];
            $_SESSION['resident_email']= $row['email'];
            $_SESSION['is_admin']      = (bool)$row['is_admin'];
            header('Location: ' . base_url('dashboard.php'));
            exit;
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

$flash = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-box">
    <div class="auth-header">
        <div class="logo-icon"><i class="fas fa-sign-in-alt"></i></div>
        <h2>Welcome Back</h2>
        <p>Login to manage your garbage collection requests</p>
    </div>
    <div class="auth-body">
        <?php if ($flash): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($flash) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('login.php') ?>">
            <div class="form-group">
                <label class="form-label">Email Address <span class="required">*</span></label>
                <input type="email" name="email" class="form-control"
                       value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>"
                       placeholder="you@email.com" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password <span class="required">*</span></label>
                <input type="password" name="password" class="form-control"
                       placeholder="Your password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:.75rem;margin-top:.5rem;">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <div style="margin-top:1rem;padding:1rem;background:var(--green-pale);border-radius:8px;font-size:.82rem;color:var(--green-dark);">
            <strong><i class="fas fa-info-circle"></i> Demo Admin:</strong><br>
            Email: <code>admin@garbagesystem.lk</code><br>
            Password: <code>Admin@1234</code>
        </div>
    </div>
    <div class="auth-footer">
        Don't have an account? <a href="<?= base_url('register.php') ?>">Register here</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
