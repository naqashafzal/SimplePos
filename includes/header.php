<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <link rel="manifest" href="manifest.json">
    <?php
    // Ensure functions are loaded or fetch directly if needed
    if (function_exists('getSetting')) {
        $currencySymbol = getSetting('currency_symbol') ?: '$';
    } else {
        $currencySymbol = '$';
    }
    ?>
    <script>
        const CURRENCY_SYMBOL = "<?= $currencySymbol ?>";
        const STORE_NAME = "<?= htmlspecialchars(getSetting('store_name') ?? 'POS System') ?>";
        const STORE_ADDRESS = "<?= htmlspecialchars(getSetting('store_address') ?? '') ?>";
        const STORE_CONTACT = "<?= htmlspecialchars(getSetting('store_contact') ?? '') ?>";
        const STORE_LOGO = "<?= htmlspecialchars(getSetting('store_logo') ?? '') ?>";
        
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js')
                .then(() => console.log('Service Worker Registered'))
                .catch((err) => console.log('Service Worker Failed', err));
        }
    </script>
</head>
<body>

<div class="sidebar">
<div class="sidebar-header" style="display: flex; align-items: center; gap: 10px; padding: 15px;">
    <?php 
    $headerLogo = getSetting('store_logo');
    $headerName = getSetting('store_name') ?? 'POS System';
    ?>
    <?php if ($headerLogo): ?>
        <img src="<?= htmlspecialchars($headerLogo) ?>" alt="Logo" style="height: 30px; width: auto; border-radius: 4px;">
    <?php else: ?>
        <i class="fas fa-cash-register"></i>
    <?php endif; ?>
    <span style="font-size: 1.1rem; font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($headerName) ?></span>
</div>
    <nav class="sidebar-nav">
        <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="pos.php" class="<?= basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i> POS Terminal
        </a>
        <a href="sales.php" class="<?= basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : '' ?>">
            <i class="fas fa-history"></i> Sales History
        </a>
        <a href="products.php" class="<?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
            <i class="fas fa-box"></i> Products & Stock
        </a>
        <a href="categories.php" class="<?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Categories
        </a>
        <a href="suppliers.php" class="<?= basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : '' ?>">
            <i class="fas fa-truck"></i> Suppliers
        </a>
        <a href="reports.php" class="<?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i> Reports
        </a>
        <a href="settings.php" class="<?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">
            <i class="fas fa-cogs"></i> Settings
        </a>
        <a href="logout.php" class="btn-danger" style="margin-top: 20px; text-align: center; justify-content: center;">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>

<div class="main-content">
    <header>
        <div style="display: flex; align-items: center;">
            <button id="sidebarToggle" style="margin-right: 15px;">
                <i class="fas fa-bars"></i>
            </button>
            <h2><?= isset($pageTitle) ? $pageTitle : 'Dashboard' ?></h2>
        </div>
        <div class="user-info">
            <span><?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin' ?></span>
        </div>
    </header>
    <div class="content">
