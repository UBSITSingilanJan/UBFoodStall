<?php
require_once "../includes/helpers.php";
require_once "../dbconn.php";

// only a logged in vendor can open this page
if (!isset($_SESSION["Vendor_ID"])) {
    header("Location: ../index.php");
    exit;
}

class VendorReviews {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // all reviews of the vendor's stall, with the customer who wrote each one
    public function getReviews($vendorId) {
        $prep = $this->pdo->prepare("
            SELECT review.Review_ID, review.rating, review.reviews, review.reviewDate,
                   customer.firstname, customer.lastname, customer.department, customer.year_level
            FROM review
            INNER JOIN food_stall ON review.Stall_ID = food_stall.Stall_ID
            LEFT JOIN customer ON review.Customer_ID = customer.Customer_ID
            WHERE food_stall.Vendor_ID = :Vendor_ID
            ORDER BY review.reviewDate DESC, review.Review_ID DESC
        ");
        $prep->execute([":Vendor_ID" => $vendorId]);
        return $prep->fetchAll();
    }
}

$vendorReviews = new VendorReviews($pdo);
$rows = $vendorReviews->getReviews($_SESSION["Vendor_ID"]);
$counts = array_fill(1, 5, 0);
$productRatings = [];
foreach ($rows as $row) {
    $rating = (int)$row['rating'];
    if ($rating < 1 || $rating > 5) continue;
    $counts[$rating]++;
    if (preg_match('/^\[Product #(\d+)\] (.*?): /', $row['reviews'] ?? '', $match)) {
        $id = $match[1];
        if (!isset($productRatings[$id])) $productRatings[$id] = ['name'=>$match[2], 'count'=>0, 'sum'=>0];
        $productRatings[$id]['count']++;
        $productRatings[$id]['sum'] += $rating;
    }
}
$rated = array_sum($counts);
$sum = 0;
foreach ($counts as $star => $count) $sum += $star * $count;
$used = array_keys(array_filter($counts));
$base = '../'; $page_title = 'Customer Reviews'; $vendor_ui = true;
$nav = ['Dashboard'=>'index.php','Customer Reviews'=>'reviews.php','My Stall'=>'stall.php'];
require '../includes/header.php';
?>
<div class="dashboard-hero"><h1 class="h3"><i class="bi bi-star" aria-hidden="true"></i> Customer Reviews</h1><p>Read customer ratings and feedback for your stall.</p></div>
<section class="mb-4" aria-label="Review analytics">
    <div class="row g-3 mb-3">
    <?php foreach (['Average rating'=>$rated ? number_format($sum/$rated, 2).' / 5' : '—', 'Total reviews'=>count($rows), 'Highest rating'=>$rated ? max($used).' / 5' : '—', 'Lowest rating'=>$rated ? min($used).' / 5' : '—'] as $label=>$value): ?>
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-muted small"><?= e($label) ?></div><div class="h4 mb-0 mt-2"><?= e($value) ?></div></div></div></div>
    <?php endforeach; ?>
    </div>
    <div class="row g-3">
        <div class="col-lg-5"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Rating breakdown</h2>
        <?php for ($star=5; $star>=1; $star--): $pct=$rated ? 100*$counts[$star]/$rated : 0; ?>
            <div class="d-flex align-items-center gap-2 mb-2"><span class="text-nowrap"><?= $star ?> <span class="review-stars">★</span></span><div class="progress flex-grow-1" role="progressbar" aria-label="<?= $star ?> star reviews" aria-valuenow="<?= round($pct) ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= $pct ?>%;background:#b7791f"></div></div><span class="small text-nowrap"><?= $counts[$star] ?> (<?= round($pct) ?>%)</span></div>
        <?php endfor; ?>
        </div></div></div>
        <div class="col-lg-7"><div class="card h-100"><div class="card-body"><h2 class="h5 mb-3">Product ratings</h2>
        <?php if (!$productRatings): ?><p class="text-muted">No product-specific ratings yet.</p><?php else: ?>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Product</th><th>Reviews</th><th>Average rating</th></tr></thead><tbody>
        <?php foreach ($productRatings as $id=>$product): ?><tr><td><?= e($product['name']) ?> <small class="text-muted">#<?= e($id) ?></small></td><td><?= $product['count'] ?></td><td><span class="review-stars">★</span> <?= number_format($product['sum']/$product['count'],2) ?> / 5</td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
        <p class="small text-muted mt-2 mb-0">Product summaries include reviews with a stored product reference. Overall statistics include all valid ratings.</p>
        </div></div></div>
    </div>
</section>
<h2 class="h5 mb-3">All customer reviews</h2>
    <div class="table-responsive"><table class="table table-striped align-middle">
        <thead><tr>
            <th>Date</th>
            <th>Customer</th>
            <th>Department</th>
            <th>Year</th>
            <th>Rating</th>
            <th>Review</th>
        </tr></thead><tbody>
        <?php
            if (count($rows) > 0) {
                foreach ($rows as $row) {
        ?>
                    <tr>
                        <td><?php echo $row["reviewDate"]; ?></td>
                        <td><?php echo $row["firstname"] ? htmlspecialchars($row["firstname"] . " " . $row["lastname"]) : "Anonymous"; ?></td>
                        <td><?php echo htmlspecialchars($row["department"] ?? ""); ?></td>
                        <td><?php echo $row["year_level"]; ?></td>
                        <td><span class="review-stars"><?php echo str_repeat("★", max(0,min(5,(int)$row["rating"]))) . str_repeat("☆", 5-max(0,min(5,(int)$row["rating"]))); ?></span> <?php echo (int)$row["rating"]; ?> / 5</td>
                        <td><?php echo htmlspecialchars($row["reviews"]); ?></td>
                    </tr>
        <?php
                }
            } else {
        ?>
                <tr>
                    <td colspan="6">No reviews yet.</td>
                </tr>
        <?php
            }
        ?>
    </tbody></table></div>
<?php require "../includes/footer.php"; ?>