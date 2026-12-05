<?php
require_once "../includes/helpers.php";
require_once "../dbconn.php";
require_once "../classes/product.php";
require_once "../classes/menuanalyzer.php";
require_role("customer");

$products = new Product($pdo);
$budget = isset($_GET["budget"]) && is_numeric($_GET["budget"]) ? max(0, min(999999.99, (float)$_GET["budget"])) : 100.00;
$stall_id = max(0, (int)($_GET["stall"] ?? 0));
$search = trim((string)($_GET["q"] ?? ''));
$search = function_exists('mb_substr') ? mb_substr($search, 0, 80) : substr($search, 0, 80);
$stalls = $products->fetch_stalls();
$menu = $products->fetch_available($stall_id, $search);
$analyzer = new MenuAnalyzer($menu, $budget);
$cheapest = $analyzer->getCheapestItem();
$most_expensive = $analyzer->getMostExpensiveItem();
$affordable = $analyzer->getAffordableItems();
$base = "../"; $page_title = "Discover food";
$nav = ["Dashboard" => "index.php", "Stalls & products" => "stalls.php"];
$show_logout = true;
require "../includes/header.php";
?>
<section class="dashboard-hero customer-hero">
    <small>CAMPUS FOOD DIRECTORY</small>
    <h1>Find food around campus.</h1>
    <p>Welcome, <?= e($_SESSION["FNAME"] ?? 'there') ?>. Check available menu items, compare prices, and find a nearby stall.</p>
    <div class="hero-actions"><a href="stalls.php"><i class="bi bi-shop"></i> View food stalls</a><a href="#menu"><i class="bi bi-list-ul"></i> See available menu</a></div>
</section>

<section class="card filter-card mb-4" aria-label="Find food">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h2 class="h5 mb-1">Search the menu</h2><p class="text-muted small mb-0">Look up a food item, stall name, or campus location.</p></div><span class="small text-muted"><i class="bi bi-funnel"></i> Filter results</span></div>
        <form method="get" class="row g-3 align-items-end">
            <div class="col-lg-4"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" type="search" maxlength="80" placeholder="Try fried chicken..." value="<?= e($search) ?>"></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label" for="budget">Your budget (₱)</label><input class="form-control" id="budget" type="number" step="0.01" min="0" max="999999.99" name="budget" value="<?= e(number_format($budget,2,'.','')) ?>"></div>
            <div class="col-sm-6 col-lg-3"><label class="form-label" for="stall">Food stall</label><select class="form-select" id="stall" name="stall"><option value="0">All open stalls</option><?php foreach($stalls as $stall): ?><option value="<?= (int)$stall['Stall_ID'] ?>" <?= $stall_id === (int)$stall['Stall_ID'] ? 'selected' : '' ?>><?= e($stall['stallname']) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-2 d-grid"><button class="btn btn-ub"><i class="bi bi-search"></i> Find food</button></div>
        </form>
    </div>
</section>

<div class="row g-3 mb-4 metric-row">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-basket2"></i></span><small>Available items</small><div class="fw-bold"><?= count($menu) ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-wallet2"></i></span><small>Within your budget</small><div class="fw-bold"><?= count($affordable) ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-tags"></i></span><small>Average price</small><div class="fw-bold">₱<?= number_format($analyzer->getAveragePrice(),2) ?></div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-cash-coin"></i></span><small>Cheapest option</small><div class="fw-bold"><?= $cheapest ? '₱'.number_format($cheapest['price'],2) : '—' ?></div></div></div></div>
</div>

<section id="menu">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3"><div><h2 class="h4 mb-1">Available menu items</h2><p class="text-muted mb-0 small">Showing <?= count($menu) ?> <?= count($menu) === 1 ? 'item' : 'items' ?><?= $search !== '' ? ' matching “'.e($search).'”' : '' ?>.</p></div><span class="small text-muted">Budget: <strong class="text-dark">₱<?= number_format($budget,2) ?></strong></span></div>
    <?php if ($menu): ?>
    <div class="row g-3 food-grid">
        <?php foreach ($menu as $item): $fits = (float)$item['price'] <= $budget; ?>
        <div class="col-sm-6 col-xl-3"><article class="card food-card h-100"><div class="food-card-art"><?php if (!empty($item['image_path'])): ?><img src="../<?= e($item['image_path']) ?>" alt="<?= e($item['productname']) ?>" loading="lazy"><?php else: ?><span><i class="bi bi-egg-fried"></i></span><?php endif; ?></div><div class="card-body"><div class="small text-muted mb-1"><?= e($item['stallname']) ?></div><h3 class="h5 mb-2"><?= e($item['productname']) ?></h3><div class="small text-muted mb-2"><?= e($item['location']) ?></div><div class="small mb-2"><?php if ((int)$item['review_count'] > 0): ?><span class="review-stars">★</span> <?= number_format((float)$item['average_rating'],1) ?> <span class="text-muted">(<?= (int)$item['review_count'] ?>)</span><?php else: ?><span class="text-muted">No stall reviews yet</span><?php endif; ?></div><div class="d-flex justify-content-between align-items-center mt-auto"><strong class="food-price">₱<?= number_format($item['price'],2) ?></strong><a class="btn btn-sm btn-outline-danger" href="reviews.php?stall=<?= (int)$item['Stall_ID'] ?>">View stall</a></div></div></article></div>
        <?php endforeach; ?>
    </div>
    <?php else: ?><div class="empty-state"><span><i class="bi bi-search"></i></span><h3 class="h5">No menu items found</h3><p class="text-muted mb-3">Try a different search or choose another stall.</p><a class="btn btn-outline-secondary" href="index.php">Clear filters</a></div><?php endif; ?>
</section>
<?php require "../includes/footer.php"; ?>
