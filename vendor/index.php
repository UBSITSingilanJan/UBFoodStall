<?php
	require_once "../includes/helpers.php";
	require_once "../dbconn.php";
	require_once "../classes/vendor.php";
	require_once "../classes/product.php";
	require_once "../classes/inventoryanalyzer.php";

	require_role("vendor");

	$vendor = new Vendor($pdo);
	$products = new Product($pdo);

	$vendor_stalls = $vendor -> find_stalls($_SESSION["Vendor_ID"]);
	$stall = $vendor -> find_stall($_SESSION["Vendor_ID"]);
	if(!$stall){
		session_destroy();
		header("Location: ../index.php");
		exit;
	}
	$stall_id = $stall['Stall_ID'];
	$message = "";
	$type = "success";
    $csrf = csrf_token();

	if($_SERVER["REQUEST_METHOD"] === "POST"){
        if (!verify_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Invalid or expired form token. Please reload the page.'); }
		if(isset($_POST['add_product'])){
			$name = trim((string)($_POST['item_name'] ?? ''));
			$price = filter_var($_POST['item_price'] ?? '', FILTER_VALIDATE_FLOAT);
			$stock = filter_var($_POST['item_stock'] ?? '', FILTER_VALIDATE_INT);

			if($name === '' || preg_match_all('/./us', $name) > 100 || $price === false || !is_finite($price) || $price <= 0 || $price > 99999999.99 || $stock === false || $stock < 0 || $stock > 2147483647){
				$message = "Please enter a name, a price above 0 and a stock of 0 or more.";
				$type = "danger";
			}
			else{
				try { $imagePath = save_product_image($_FILES['item_image'] ?? []); $products -> insert_data($stall_id, $name, $price, $stock, $imagePath); $message = "Product added."; } catch (RuntimeException $ex) { $message = $ex->getMessage(); $type = 'danger'; }
			}
		}
        elseif(isset($_POST['edit_product'])){
            $name = trim($_POST['item_name'] ?? '');
            $price = filter_var($_POST['item_price'] ?? '', FILTER_VALIDATE_FLOAT);
            $stock = filter_var($_POST['item_stock'] ?? '', FILTER_VALIDATE_INT);
            $id = filter_var($_POST['Product_ID'] ?? '', FILTER_VALIDATE_INT);
            if ($name === '' || preg_match_all('/./us', $name) > 100 || $price === false || !is_finite($price) || $price <= 0 || $price > 99999999.99 || $stock === false || $stock < 0 || $stock > 2147483647 || !$id) {
                $message = 'Please enter a valid product name, price and stock.';
                $type = 'danger';
            } else {
                try {
                $imagePath = save_product_image($_FILES['item_image'] ?? []);
                $sql = 'UPDATE product SET productname=:name, price=:price, stock=:stock, status=:status' . ($imagePath ? ', image_path=:image_path' : '') . ' WHERE Product_ID=:id AND Stall_ID=:stall';
                $params = [':name'=>$name, ':price'=>number_format($price,2,'.',''), ':stock'=>$stock, ':status'=>$stock > 0 ? 'Available' : 'Not Available', ':id'=>$id, ':stall'=>$stall_id];
                if ($imagePath) $params[':image_path'] = $imagePath;
                $stmt = $pdo->prepare($sql); $stmt->execute($params); $message = 'Product updated.';
                } catch (RuntimeException $ex) { $message = $ex->getMessage(); $type = 'danger'; }
            }
        }
		elseif(isset($_POST['update_stock'])){
			$stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
            if ($stock === false || $stock < 0 || $stock > 2147483647) { $message = 'Enter a valid stock quantity.'; $type = 'danger'; }
            else { $products -> update_stock((int) ($_POST['Product_ID'] ?? 0), $stall_id, $stock); $message = 'Stock updated.'; }
		}
		elseif(isset($_POST['delete_product'])){
			$products -> delete_data((int) ($_POST['Product_ID'] ?? 0), $stall_id);
			$message = "Product deleted.";
		}
	}

	$inventory = $products -> fetch_by_stall($stall_id);
	$analyzer = new InventoryAnalyzer($inventory);
	$alerts = $analyzer -> getLowStockAlerts();

	$q = $pdo->prepare("SELECT rating, reviews, reviewDate FROM review WHERE Stall_ID = :id ORDER BY reviewDate DESC, Review_ID DESC");
$q->execute([":id" => $stall_id]);
$reviews = $q->fetchAll();
$available = count(array_filter($inventory, fn($p) => $p['status'] === 'Available' && $p['stock'] > 0));
$base = "../";
	$page_title = "Vendor";
	$vendor_ui = true;
	$nav = ["Dashboard" => "index.php", "Customer Reviews" => "reviews.php", "My Stall" => "stall.php"];
	$show_logout = true;
	require "../includes/header.php";
?>
<div class="dashboard-hero"><small><i class="bi bi-shop" aria-hidden="true"></i> VENDOR WORKSPACE</small><h1 class="h3 mb-1">Welcome, <?php echo e($_SESSION["FNAME"]); ?>!</h1>
<form method="get" class="row g-2 align-items-end mt-3 mb-2" style="max-width:560px"><div class="col"><label for="active-stall" class="form-label small mb-1">Manage stall</label><select id="active-stall" name="stall_id" class="form-select" onchange="this.form.submit()">
<?php foreach ($vendor_stalls as $vendor_stall): ?><option value="<?= (int)$vendor_stall['Stall_ID'] ?>" <?= (int)$vendor_stall['Stall_ID']===(int)$stall['Stall_ID']?'selected':'' ?>><?= e($vendor_stall['stallname']) ?> — <?= e($vendor_stall['location']) ?></option><?php endforeach; ?>
</select></div><noscript><div class="col-auto"><button class="btn btn-ub">Switch stall</button></div></noscript></form>
<p class="text-muted"><?php echo e($stall['stallname']); ?> · <?php echo e($stall['location']); ?> · <span class="badge status-<?= $stall['status'] === 'Open' ? 'good' : 'neutral' ?>"><?php echo e($stall['status']); ?></span></p><div class="hero-actions"><a href="#inventory"><i class="bi bi-box-seam" aria-hidden="true"></i> Manage inventory</a></div></div>

<?php alert($message, $type); ?>

<div class="row g-3 mb-4 metric-row">
<?php foreach (["Opening hours" => "Not set", "Items available" => $available . " / " . count($inventory), "Need restock" => count($alerts), "Rating" => $reviews ? number_format(array_sum(array_column($reviews,'rating')) / count($reviews),1) . " / 5" : "No reviews"] as $label => $value): ?>
<div class="col-12 col-sm-6 col-lg-3"><div class="card h-100"><div class="card-body"><span class="metric-icon"><i class="bi bi-<?= ["Opening hours"=>"clock", "Items available"=>"box-seam", "Need restock"=>"exclamation-triangle", "Rating"=>"star-fill"][$label] ?>" aria-hidden="true"></i></span><small><?= e($label) ?></small><div class="fw-bold fs-5" <?= $label === 'Opening hours' ? 'id="stall-hours"' : '' ?>><?= e($value) ?></div></div></div></div>
<?php endforeach; ?></div>
<script>try { const p=JSON.parse(localStorage.getItem('ubfs-stall-settings-<?= (int)$stall_id ?>')||'null'); if(p) document.getElementById('stall-hours').textContent=p.opens+' – '+p.closes+' · '+p.days.join(', '); } catch(e) {}</script>
<h2 class="h5 section-heading"><i class="bi bi-bell" aria-hidden="true"></i> Stock alerts</h2>
<?php if(count($alerts) > 0): ?>
	<?php foreach($inventory as $stockItem): if ($stockItem['stock'] >= 10) continue; $empty = (int)$stockItem['stock'] === 0; ?>
        <div class="alert alert-<?= $empty ? 'danger' : 'warning' ?> py-2"><i class="bi bi-<?= $empty ? 'x-circle' : 'exclamation-triangle' ?>" aria-hidden="true"></i> <?= e($stockItem['productname']) ?> <?= $empty ? 'is out of stock.' : 'is running low! Only '.e($stockItem['stock']).' left.' ?></div>
	<?php endforeach; ?>
<?php else: ?>
	<div class="alert alert-success py-2">All items are sufficiently stocked.</div>
<?php endif; ?>

<div class="card shadow-sm my-4">
	<div class="card-body">
		<h2 class="h5 section-heading"><i class="bi bi-plus-circle" aria-hidden="true"></i> Add a product</h2>
		<form method="post" enctype="multipart/form-data" class="row g-3 align-items-end">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
			<div class="col-md-3">
				<label class="form-label">Item name</label>
				<input class="form-control" type="text" name="item_name" required>
			</div>
			<div class="col-md-2">
				<label class="form-label">Price (₱)</label>
				<input class="form-control" type="number" step="0.01" min="0.01" name="item_price" required>
			</div>
			<div class="col-md-2">
				<label class="form-label">Stock</label>
				<input class="form-control" type="number" min="0" name="item_stock" required>
			</div>
			<div class="col-md-3"><label class="form-label" for="item-image">Food photo</label><input class="form-control" id="item-image" type="file" name="item_image" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG, PNG or WEBP · max 3 MB</small></div>
			<div class="col-md-2">
				<button class="btn btn-ub w-100" name="add_product"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add</button>
			</div>
		</form>
	</div>
</div>

<h2 class="h5 section-heading" id="inventory"><i class="bi bi-boxes" aria-hidden="true"></i> Current inventory <span class="text-muted small">(<?= count($inventory) ?> products)</span></h2>
<div class="table-responsive">
	<table class="table table-striped bg-white align-middle">
		<thead class="table-light">
			<tr><th>Item</th><th class="text-end">Price</th><th>Status</th><th>Stock</th><th>Actions</th></tr>
		</thead>
		<tbody>
			<?php foreach($inventory as $item): ?>
				<tr>
					<td><?php if (!empty($item['image_path'])): ?><img class="inventory-thumb" src="../<?= e($item['image_path']) ?>" alt="<?= e($item['productname']) ?>" loading="lazy"><?php else: ?><span class="small text-muted">No photo</span><?php endif; ?><div><?= e($item['productname']) ?></div></td>
					<td class="text-end">₱<?php echo number_format($item['price'], 2); ?></td>
					<td><span class="badge status-<?= (int)$item['stock'] === 0 ? 'danger' : ($item['status'] !== 'Available' ? 'neutral' : ((int)$item['stock'] < 10 ? 'warning' : 'good')) ?>"><?= (int)$item['stock'] === 0 ? 'Out of stock' : ($item['status'] !== 'Available' ? e($item['status']) : ((int)$item['stock'] < 10 ? 'Low stock' : 'Available')) ?></span></td>
                    <td><?= e($item['stock']) ?></td>
                    <td><div class="inventory-actions">
                        <button type="button" class="btn btn-sm btn-outline-secondary" aria-controls="edit-<?= (int)$item['Product_ID'] ?>" aria-expanded="false" onclick="const r=document.getElementById('edit-<?= (int)$item['Product_ID'] ?>'); r.hidden=!r.hidden; this.setAttribute('aria-expanded',String(!r.hidden)); if(!r.hidden) r.querySelector('input[name=item_name]').focus();"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</button>
                        <form method="post" class="m-0" onsubmit="return window.confirm('Delete this product permanently? This cannot be undone.');">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="Product_ID" value="<?= e($item['Product_ID']) ?>">
                            <button class="btn btn-sm btn-outline-danger" name="delete_product"><i class="bi bi-trash" aria-hidden="true"></i> Delete</button>
                        </form>
                    </div></td>
				</tr>
                <tr id="edit-<?= (int)$item['Product_ID'] ?>" hidden><td colspan="5">
                    <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end p-2">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="Product_ID" value="<?= (int)$item['Product_ID'] ?>">
                        <div class="col-md-3"><label class="form-label">Item name</label><input class="form-control" name="item_name" maxlength="100" required value="<?= e($item['productname']) ?>"></div>
                        <div class="col-md-2"><label class="form-label">Price (₱</label><input class="form-control" type="number" name="item_price" min="0.01" max="99999999.99" step="0.01" required value="<?= e($item['price']) ?>"></div>
                        <div class="col-md-2"><label class="form-label">Stock</label><input class="form-control" type="number" name="item_stock" min="0" max="2147483647" required value="<?= e($item['stock']) ?>"></div>
                        <div class="col-md-3"><label class="form-label">Replace photo</label><input class="form-control" type="file" name="item_image" accept="image/jpeg,image/png,image/webp"></div>
                        <div class="col-md-2 d-flex gap-2"><button class="btn btn-ub" name="edit_product"><i class="bi bi-check-lg" aria-hidden="true"></i> Save changes</button><button type="button" class="btn btn-outline-secondary" onclick="this.form.reset(); const r=this.closest('tr'); r.hidden=true; const b=document.querySelector('[aria-controls='+r.id+']'); b.setAttribute('aria-expanded','false'); b.focus();"><i class="bi bi-x-lg" aria-hidden="true"></i> Cancel</button></div>
                    </form>
                </td></tr>
			<?php endforeach; ?>
			<?php if(count($inventory) == 0): ?>
				<tr><td colspan="5" class="text-center text-muted">No products yet. Add your first one above.</td></tr>
			<?php endif; ?>
		</tbody>
	</table>
</div>
<?php require "../includes/footer.php"; ?>
