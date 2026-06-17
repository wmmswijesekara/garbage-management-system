<?php
$pageTitle = 'EcoCollect – Smart Garbage Collection';
require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    header('Location: ' . base_url('dashboard.php'));
    exit;
}
?>

<section class="hero">
    <h1><i class="fas fa-recycle"></i> EcoCollect</h1>
    <p>Smart Waste Collection Scheduling System. Schedule your garbage pickups online and keep your community clean.</p>
    <div class="hero-actions">
        <a href="<?= base_url('register.php') ?>" class="btn btn-lg" style="background:#fff;color:var(--green-dark);font-weight:700;">
            <i class="fas fa-user-plus"></i> Get Started
        </a>
        <a href="<?= base_url('login.php') ?>" class="btn btn-lg btn-outline" style="border-color:#fff;color:#fff;">
            <i class="fas fa-sign-in-alt"></i> Login
        </a>
    </div>
</section>

<div class="features-grid">
    <div class="feature-card">
        <div class="icon"><i class="fas fa-calendar-check"></i></div>
        <h3>Easy Scheduling</h3>
        <p>Book your garbage collection pickup in just a few clicks from the comfort of your home.</p>
    </div>
    <div class="feature-card">
        <div class="icon"><i class="fas fa-recycle"></i></div>
        <h3>Multiple Waste Types</h3>
        <p>Schedule pickups for general, organic, recyclable, hazardous, and bulky waste separately.</p>
    </div>
    <div class="feature-card">
        <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
        <h3>Area-Based Service</h3>
        <p>View collection schedules specific to your area and choose the most convenient time.</p>
    </div>
    <div class="feature-card">
        <div class="icon"><i class="fas fa-bell"></i></div>
        <h3>Track Your Requests</h3>
        <p>Monitor the status of your pickup requests – Pending, Confirmed, or Completed.</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-info-circle"></i> How It Works
    </div>
    <div class="card-body">
        <div class="features-grid" style="margin-bottom:0;">
            <div style="text-align:center;padding:1rem;">
                <div style="font-size:2.5rem;color:var(--green-main);margin-bottom:.6rem;">1</div>
                <h4 style="margin-bottom:.4rem;color:var(--green-dark);">Register</h4>
                <p style="font-size:.88rem;color:var(--grey-600);">Create your account with your area details.</p>
            </div>
            <div style="text-align:center;padding:1rem;">
                <div style="font-size:2.5rem;color:var(--green-main);margin-bottom:.6rem;">2</div>
                <h4 style="margin-bottom:.4rem;color:var(--green-dark);">Select Schedule</h4>
                <p style="font-size:.88rem;color:var(--grey-600);">Pick a collection day and waste type.</p>
            </div>
            <div style="text-align:center;padding:1rem;">
                <div style="font-size:2.5rem;color:var(--green-main);margin-bottom:.6rem;">3</div>
                <h4 style="margin-bottom:.4rem;color:var(--green-dark);">Book Pickup</h4>
                <p style="font-size:.88rem;color:var(--grey-600);">Submit your request and receive confirmation.</p>
            </div>
            <div style="text-align:center;padding:1rem;">
                <div style="font-size:2.5rem;color:var(--green-main);margin-bottom:.6rem;">4</div>
                <h4 style="margin-bottom:.4rem;color:var(--green-dark);">Done!</h4>
                <p style="font-size:.88rem;color:var(--grey-600);">Collectors arrive on your scheduled date.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
