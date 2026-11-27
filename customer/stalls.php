<?php
require_once '../includes/helpers.php'; require_once '../dbconn.php'; require_once '../classes/product.php'; require_role('customer');
$products=new Product($pdo); $stalls=$products->fetch_stalls(); $selected=max(0,(int)($_GET['stall']??0)); $menu=$products->fetch_available($selected);
$base='../'; $page_title='Stalls & products'; $nav=['Dashboard'=>'index.php','Original features (demo)'=>'prototype.php']; $show_logout=false; require '../includes/header.php';
?>
<div class="dashboard-hero"><small>EXPLORE CAMPUS FOOD</small><h1>Stalls & products</h1><p>Browse available meals and share your experience.</p></div>
<div class="stall-grid mb-4"><a class="stall-tile <?= !$selected?'selected':'' ?>" href="stalls.php">All stalls</a><?php foreach($stalls as $s): ?><a class="stall-tile <?= $selected==(int)$s['Stall_ID']?'selected':'' ?>" href="?stall=<?= (int)$s['Stall_ID'] ?>"><?= e($s['stallname']) ?></a><?php endforeach; ?></div>
<h2 class="h5">Available products</h2><div class="stall-grid"><?php foreach($menu as $p): ?><article class="card product-tile"><div class="card-body"><small class="text-muted"><?= e($p['stallname']) ?> · <?= e($p['location']) ?></small><h3 class="h5 mt-2"><?= e($p['productname']) ?></h3><p class="fs-4 fw-bold text-ub">₱<?= number_format($p['price'],2) ?></p><a class="btn btn-ub w-100" href="reviews.php?product=<?= (int)$p['Product_ID'] ?>">View product / Rate ★</a></div></article><?php endforeach; ?></div><?php if(!$menu): ?><p>No available products in this stall.</p><?php endif; require '../includes/footer.php'; ?>
