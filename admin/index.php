<?php
require_once "../includes/helpers.php";
require_once "../dbconn.php";
require_once "../classes/vendor.php";
require_role("admin");
$conn = new Vendor($pdo);
$rows = $conn->fetch_data();
$vendorCount = count(array_unique(array_column($rows, 'Vendor_ID')));
$stallCount = count($rows);
$base = "../"; $page_title = "Vendor management";
$nav = ["Vendors" => "index.php", "Add Vendor" => "add_vendor.php"];
$show_logout = true;
require "../includes/header.php";
$notice = isset($_GET["deleted"]) ? "Vendor and associated stall records deleted." : (isset($_GET["saved"]) ? "Vendor information saved successfully." : "");
?>
<section class="dashboard-hero"><small>ADMINISTRATION</small><h1>Vendor management</h1><p>Manage campus food vendors, their stalls, and location details from one place.</p><div class="hero-actions"><a href="add_vendor.php"><i class="bi bi-person-plus"></i> Add a vendor</a></div></section>
<?php alert($notice, "success"); ?>
<div class="row g-3 mb-4 metric-row"><div class="col-6 col-lg-4"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-people"></i></span><small>Registered vendors</small><div class="fw-bold"><?= $vendorCount ?></div></div></div></div><div class="col-6 col-lg-4"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-shop"></i></span><small>Managed stalls</small><div class="fw-bold"><?= $stallCount ?></div></div></div></div><div class="col-12 col-lg-4"><div class="card"><div class="card-body"><span class="metric-icon"><i class="bi bi-clipboard-check"></i></span><small>Management status</small><div class="fw-bold fs-6">Database connected</div></div></div></div></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3"><div><h2 class="h5 mb-1">Vendor directory</h2><p class="text-muted small mb-0">Update vendor and stall information or remove an inactive vendor.</p></div><div class="admin-search"><label class="visually-hidden" for="vendorSearch">Search vendors</label><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input class="form-control" id="vendorSearch" type="search" placeholder="Search name, stall, or email..."></div></div></div>
<div class="table-responsive"><table class="table table-hover align-middle" id="vendorTable"><thead><tr><th>Vendor</th><th>Contact</th><th>Stall</th><th>Location</th><th>Actions</th></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><td><strong><?= e($row['firstname'].' '.$row['lastname']) ?></strong><div class="small text-muted">Vendor #<?= (int)$row['Vendor_ID'] ?></div></td><td><div><?= e($row['contact']) ?></div><small class="text-muted"><?= e($row['email']) ?></small></td><td><?= e($row['stallname']) ?></td><td><span class="badge status-neutral"><?= e($row['location']) ?></span></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="update.php?id=<?= (int)$row['Vendor_ID'] ?>&amp;stall_id=<?= (int)$row['Stall_ID'] ?>"><i class="bi bi-pencil"></i> Edit</a> <a class="btn btn-sm btn-outline-danger" href="delete.php?id=<?= (int)$row['Vendor_ID'] ?>"><i class="bi bi-trash"></i> Delete</a></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="5"><div class="empty-state border-0"><span><i class="bi bi-shop"></i></span><h3 class="h6">No vendors added yet</h3><p class="small text-muted">Add your first vendor to get started.</p><a class="btn btn-ub btn-sm" href="add_vendor.php">Add vendor</a></div></td></tr><?php endif; ?>
</tbody></table></div>
<script>
(() => { const input = document.getElementById('vendorSearch'); const rows = document.querySelectorAll('#vendorTable tbody tr'); if (!input) return; input.addEventListener('input', () => { const term = input.value.toLocaleLowerCase().trim(); rows.forEach(row => { row.hidden = !row.textContent.toLocaleLowerCase().includes(term); }); }); })();
</script>
<?php require "../includes/footer.php"; ?>
