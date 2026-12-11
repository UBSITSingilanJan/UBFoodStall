<?php
$page_title = $page_title ?? 'UB Food Stall';
$base = $base ?? '';
$nav = $nav ?? [];
$show_logout = $show_logout ?? false;
$vendor_ui = $vendor_ui ?? false;
$icons = [
    'Dashboard' => 'speedometer2', 'Customer Reviews' => 'star', 'My Stall' => 'shop',
    'View stalls & products' => 'grid', 'Stalls & products' => 'grid',
    'Vendors' => 'people', 'Add Vendor' => 'person-plus',
];
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#8f1830">
    <title><?= e($page_title) ?> | UB Food Stall</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($base) ?>assets/css/theme.css?v=20261206-2">
</head>
<body class="app-body<?= $vendor_ui ? ' vendor-ui' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-light navbar-ub">
    <div class="container">
        <a class="navbar-brand" href="<?= e($base) ?>index.php">
            <span class="brand-mark"><i class="bi bi-egg-fried" aria-hidden="true"></i></span>
            <span>UB <strong>Food Stall</strong><small>Campus food, made easier</small></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <?php foreach ($nav as $label => $link): $active = $current_page === basename($link); ?>
                    <li class="nav-item"><a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e($link) ?>" <?= $active ? 'aria-current="page"' : '' ?>><i class="bi bi-<?= e($icons[$label] ?? 'arrow-right-circle') ?>" aria-hidden="true"></i><span><?= e($label) ?></span></a></li>
                <?php endforeach; ?>
                <?php if ($show_logout): ?>
                    <li class="nav-item"><a class="nav-link nav-logout" href="<?= e($base) ?><?= ($_SESSION['ROLE'] ?? '') === 'admin' ? 'admin/' : (($_SESSION['ROLE'] ?? '') === 'vendor' ? 'vendor/' : 'customer/') ?>logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Sign out</span></a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container app-main">
