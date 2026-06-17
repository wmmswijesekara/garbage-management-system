<?php
require_once __DIR__ . '/../includes/auth.php';
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'EcoCollect – Garbage Collection System' ?></title>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script>
        window.APP_BASE_URL = <?= json_encode(base_url()) ?>;
    </script>
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <a href="<?= base_url('index.php') ?>" class="nav-brand">
            <div class="brand-icon"><i class="fas fa-recycle"></i></div>
            <div>
                <span>EcoCollect</span>
                <small class="brand-tag">Smart waste pickup for cleaner neighbourhoods</small>
            </div>
        </a>

        <div class="nav-actions">
            <form class="nav-search" method="GET" action="<?= base_url('index.php') ?>" role="search" aria-label="Search">
                <input name="q" type="search" placeholder="Search addresses, residents..." aria-label="Search" />
                <button type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
            </form>

            <ul class="nav-links">
            <?php if (isLoggedIn()): ?>
                <li><a href="<?= base_url('dashboard.php') ?>" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="<?= base_url('schedule_pickup.php') ?>" class="<?= $currentPage === 'schedule_pickup.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-plus"></i> Schedule</a></li>
                <li><a href="<?= base_url('my_pickups.php') ?>" class="<?= $currentPage === 'my_pickups.php' ? 'active' : '' ?>">
                    <i class="fas fa-list"></i> My Pickups</a></li>
                <?php if (isAdmin()): ?>
                    <li><a href="<?= base_url('admin/index.php') ?>" class="<?= str_starts_with($currentPage, 'admin') ? 'active' : '' ?>">
                        <i class="fas fa-cog"></i> Admin</a></li>
                <?php endif; ?>

                <li class="profile-dropdown">
                    <button class="profile-btn" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-user-circle"></i>
                        <span class="profile-name"><?= e($user['name']) ?></span>
                        <i class="fas fa-caret-down"></i>
                    </button>
                    <div class="profile-menu" role="menu">
                        <a role="menuitem" href="<?= base_url('dashboard.php') ?>">Profile</a>
                        <a role="menuitem" href="<?= base_url('my_pickups.php') ?>">My Pickups</a>
                        <?php if (isAdmin()): ?>
                            <a role="menuitem" href="<?= base_url('admin/index.php') ?>">Admin Panel</a>
                        <?php endif; ?>
                        <a role="menuitem" href="<?= base_url('logout.php') ?>">Logout</a>
                    </div>
                </li>
            <?php else: ?>
                <li><a href="<?= base_url('index.php') ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
                <li><a href="<?= base_url('login.php') ?>" class="btn-nav">Login</a></li>
                <li><a href="<?= base_url('register.php') ?>" class="btn-nav btn-nav-primary">Register</a></li>
            <?php endif; ?>
            </ul>
        </div>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation"><i class="fas fa-bars"></i></button>
    </div>
</nav>

<main class="main-content">
