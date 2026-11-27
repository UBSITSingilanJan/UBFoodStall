<?php
require_once '../includes/helpers.php';
require_once '../dbconn.php';
require_role('customer');
$_SESSION['review_csrf'] ??= bin2hex(random_bytes(32));
$message = '';
$selected = max(0,(int)($_GET['product'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $id = filter_var($_POST['product'] ?? null, FILTER_VALIDATE_INT);
    $selected = (int)$id;
    $comment = trim((string)($_POST['comment'] ?? ''));
    if (!hash_equals($_SESSION['review_csrf'], (string)($_POST['csrf'] ?? '')) || !$id || $rating < 1 || $rating > 5 || $comment === '' || strlen($comment) > 700) {
        $message = 'Please select a product, choose 1–5 stars and enter a comment (up to 700 bytes).';
    } else {
        $q = $pdo->prepare('SELECT p.productname,p.Stall_ID,s.Vendor_ID FROM product p JOIN food_stall s ON s.Stall_ID=p.Stall_ID WHERE p.Product_ID=?');
        $q->execute([$id]); $product = $q->fetch();
        if ($product) {
            // Existing review schema has no Product_ID; retain product name and ID in review text.
            $q = $pdo->prepare('INSERT INTO review (Customer_ID,Stall_ID,Vendor_ID,rating,reviews,reviewDate) VALUES (?,?,?,?,?,CURRENT_DATE)');
            $q->execute([$_SESSION['Customer_ID'],$product['Stall_ID'],$product['Vendor_ID'],$rating,'[Product #'.$id.'] '.$product['productname'].': '.$comment]);
            header('Location: reviews.php?product='.$id.'&saved=1'); exit;
        }
        $message = 'Product no longer exists.';
    }
}
$items = $pdo->query('SELECT p.Product_ID,p.productname,s.stallname FROM product p JOIN food_stall s ON s.Stall_ID=p.Stall_ID ORDER BY s.stallname,p.productname')->fetchAll();
$rows = $pdo->query('SELECT r.rating,r.reviews,r.reviewDate,s.stallname FROM review r JOIN food_stall s ON s.Stall_ID=r.Stall_ID ORDER BY r.reviewDate DESC,r.Review_ID DESC')->fetchAll();
if (!$selected) { header('Location: stalls.php'); exit; }
$chosen = null; foreach ($items as $item) { if ((int)$item['Product_ID'] === $selected) $chosen = $item; }
if (!$chosen) { header('Location: stalls.php'); exit; }
$rows = array_filter($rows, fn($row) => strpos($row['reviews'], '[Product #'.$selected.'] ') === 0);
$base='../'; $page_title='Product reviews'; $nav=['Dashboard'=>'index.php','Stalls & products'=>'stalls.php']; $show_logout=false; require '../includes/header.php';
?>
<div class="dashboard-hero"><small>PRODUCT DETAILS & REVIEWS</small><h1><?= e($chosen['productname']) ?></h1><p><?= e($chosen['stallname']) ?></p></div>
<?php alert($message); if(isset($_GET['saved'])) alert('Your review was posted.','success'); ?>
<div class="card mb-4"><div class="card-body"><form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['review_csrf']) ?>">
<input type="hidden" name="product" value="<?= $selected ?>">
<fieldset class="mb-3"><legend class="fs-6">Your rating</legend><div class="star-picker"><?php for($i=5;$i>=1;$i--): ?><input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required><label for="star<?= $i ?>" title="<?= $i ?> stars" aria-label="<?= $i ?> stars">★</label><?php endfor; ?></div></fieldset>
<label for="comment" class="form-label">Review</label><textarea id="comment" name="comment" class="form-control mb-3" maxlength="700" required rows="4"></textarea><button class="btn btn-ub">Submit review</button></form></div></div>
<h2 class="h5">Customer feedback</h2>
<?php if(!$rows): ?><p>No reviews yet.</p><?php endif; foreach($rows as $row): $n=max(0,min(5,(int)$row['rating'])); ?><div class="card mb-2"><div class="card-body"><strong><?= e($row['stallname']) ?></strong> <span class="review-stars"><?= str_repeat('★',$n).str_repeat('☆',5-$n) ?></span> <?= $n ?>/5 <small class="text-muted"><?= e($row['reviewDate']) ?></small><p class="mb-0"><?= e($row['reviews']) ?></p></div></div><?php endforeach; ?>
<?php require '../includes/footer.php'; ?>
