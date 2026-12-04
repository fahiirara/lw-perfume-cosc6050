<?php
require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$role        = getUserRole();
$userName    = $_SESSION['userName'] ?? '';
$logoLink    = ($role === 'Admin') ? $basePath . 'admin/dashboard.php' : $basePath . 'index.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>L&amp;W Luxury &amp; Woods</title>
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="navbar-container">
        <a href="<?= $logoLink ?>" class="navbar-logo">L&amp;W</a>

        <nav class="navbar-menu">
            <?php if ($role === 'Admin'): ?>
                <a href="<?= $basePath ?>admin/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">DASHBOARD</a>
                <a href="<?= $basePath ?>admin/products.php" class="<?= ($currentPage === 'products.php' || $currentPage === 'product_form.php') ? 'active' : '' ?>">PRODUCTS</a>
                <a href="<?= $basePath ?>admin/brands.php" class="<?= $currentPage === 'brands.php' ? 'active' : '' ?>">BRANDS</a>
                <a href="<?= $basePath ?>admin/transactions.php" class="<?= $currentPage === 'transactions.php' ? 'active' : '' ?>">TRANSACTIONS</a>
            <?php elseif ($role === 'Member'): ?>
                <a href="<?= $basePath ?>index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">HOME</a>
                <a href="<?= $basePath ?>catalog.php" class="<?= ($currentPage === 'catalog.php' || $currentPage === 'product_detail.php') ? 'active' : '' ?>">CATALOG</a>
                <a href="<?= $basePath ?>history.php" class="<?= $currentPage === 'history.php' ? 'active' : '' ?>">HISTORY</a>
            <?php else: ?>
                <a href="<?= $basePath ?>index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">HOME</a>
                <a href="<?= $basePath ?>catalog.php" class="<?= ($currentPage === 'catalog.php' || $currentPage === 'product_detail.php') ? 'active' : '' ?>">CATALOG</a>
            <?php endif; ?>
        </nav>

        <div class="navbar-actions">
            <?php if ($role === 'Member'): ?>
                <span class="user-greeting">Hi, <?= htmlspecialchars($userName) ?></span>
                <a href="<?= $basePath ?>cart.php" class="cart-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>" title="Shopping Cart">&#128722;</a>
                <a href="<?= $basePath ?>logout.php" class="nav-link-plain">LOGOUT</a>
            <?php elseif ($role === 'Admin'): ?>
                <span class="user-greeting">Admin: <?= htmlspecialchars($userName) ?></span>
                <a href="<?= $basePath ?>logout.php" class="nav-link-plain">LOGOUT</a>
            <?php else: ?>
                <a href="<?= $basePath ?>login.php" class="nav-link-plain <?= $currentPage === 'login.php' ? 'active' : '' ?>">LOGIN</a>
                <a href="<?= $basePath ?>register.php" class="btn-maroon-sm">REGISTER</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="main-content">