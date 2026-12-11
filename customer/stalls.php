<?php
require_once '../includes/helpers.php';
require_once '../dbconn.php';
require_once '../classes/product.php';
require_role('customer');
$products = new Product($pdo);
$stalls = $products->fetch_stalls();
$selected = max(0,(int)($_GET['stall'] ?? 0));
$search = trim((string)($_GET['q'] ?? '')); $search = function_exists('mb_substr') ? mb_substr($search,0,80) : substr($search,0,80);
$menu = $products->fetch_available($selected,$search);
$base='../'; $page_title='Stalls & products';
$nav=['Dashboard'=>'index.php','Stalls & products'=>'stalls.php']; $show_logout=true;
require '../includes/header.php';
?>
<section class="dashboard-hero"><small>EXPLORE THE UNIVERSITY OF BAGUIO</small><h1>Campus food stalls</h1><p>Discover what's available, compare prices, and leave a review after trying a product.</p></section>
<form method="get" class="card filter-card mb-4"><div class="card-body row g-2 align-items-end"><div class="col-md-9"><label for="stall-search" class="form-label">Search stalls or foods</label><input id="stall-search" class="form-control" type="search" name="q" maxlength="80" value="<?= e($search) ?>" placeholder="Search siomai, rice meals, or stall name"></div><input type="hidden" name="stall" value="<?= (int)$selected ?>"><div class="col-md-3 d-grid"><button class="btn btn-ub"><i class="bi bi-search"></i> Search</button></div></div></form>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 mb-0">Browse by stall</h2><span class="small text-muted"><?= count($stalls) ?> open <?= count($stalls)===1?'stall':'stalls' ?></span></div>
<div class="stall-grid mb-4"><?php if($selected): ?><a class="stall-tile" href="stalls.php"><i class="bi bi-grid me-2"></i>All stalls</a><?php endif; ?><?php foreach($stalls as $stall): ?><a class="stall-tile <?= $selected===(int)$stall['Stall_ID']?'selected':'' ?>" href="?stall=<?= (int)$stall['Stall_ID'] ?>"><i class="bi bi-shop me-2"></i><?= e($stall['stallname']) ?></a><?php endforeach; ?></div>
<div class="d-flex justify-content-between align-items-end gap-2 mb-3"><div><h2 class="h4 mb-1">Available menu</h2><p class="text-muted small mb-0">Only products with available stock from open stalls are shown.</p></div><span class="badge rounded-pill text-bg-light border px-3 py-2"><?= count($menu) ?> items</span></div>
<?php if($menu): ?><div class="row g-3 food-grid"><?php foreach($menu as $item): ?><div class="col-sm-6 col-xl-4"><article class="card food-card h-100"><div class="food-card-art"><?php if (!empty($item['image_path'])): ?><img src="../<?= e($item['image_path']) ?>" alt="<?= e($item['productname']) ?>" loading="lazy"><?php else: ?><span><i class="bi bi-egg-fried"></i></span><?php endif; ?><small>Menu item</small></div><div class="card-body"><div class="small text-muted mb-1"><?= e($item['stallname']) ?> · <?= e($item['location']) ?></div><div class="small mb-2"><?php if ((int)$item['review_count'] > 0): ?><span class="review-stars">★</span> <?= number_format((float)$item['average_rating'],1) ?> <span class="text-muted">(<?= (int)$item['review_count'] ?> reviews)</span><?php else: ?><span class="text-muted">No reviews yet</span><?php endif; ?></div><h3 class="h5 mb-2"><?= e($item['productname']) ?></h3><div class="d-flex justify-content-between align-items-center mt-auto"><strong class="food-price">₱<?= number_format($item['price'],2) ?></strong><a class="btn btn-sm btn-ub" href="reviews.php?stall=<?= (int)$item['Stall_ID'] ?>">Review stall <i class="bi bi-arrow-right"></i></a></div></div></article></div><?php endforeach; ?></div><?php else: ?><div class="empty-state"><span><i class="bi bi-shop-window"></i></span><h3 class="h5">No available products here yet</h3><p class="text-muted">Choose another stall or check back later.</p><a class="btn btn-outline-secondary" href="stalls.php">View all stalls</a></div><?php endif; ?>
<?php require '../includes/footer.php'; ?>
