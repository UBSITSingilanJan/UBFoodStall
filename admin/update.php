<?php
	require_once "../includes/helpers.php";
	require_once "../dbconn.php";
	require_once "../classes/vendor.php";

	require_role("admin");

	$conn = new Vendor($pdo);
	$message = "";

	$id = (int) ($_GET['id'] ?? $_POST['Vendor_ID'] ?? 0);
	$stall_id = (int) ($_GET['stall_id'] ?? $_POST['Stall_ID'] ?? 0);
	$row = $conn -> show_update_data($id, $stall_id);

	if(!$row){
		header("Location: index.php");
		exit;
	}

	if(isset($_POST['update_vendor'])){
        if (!verify_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Invalid form token.'); }
		$firstname = trim((string)($_POST['firstname'] ?? ''));
		$lastname = trim((string)($_POST['lastname'] ?? ''));
		$contact = trim((string)($_POST['contact'] ?? ''));
		$email = trim((string)($_POST['email'] ?? ''));
		$password = (string)($_POST['password'] ?? '');
		$location = trim((string)($_POST['location'] ?? ''));
		$stallname = trim((string)($_POST['stallname'] ?? ''));

        if ($firstname === '' || $lastname === '' || strlen($firstname) > 50 || strlen($lastname) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || !preg_match('/^[0-9+()\-\s]{7,20}$/', $contact) || $stallname === '' || strlen($stallname) > 80 || !in_array($location, ["FGB Building", "RCB Building", "Legacy Building"], true)) {
            $message = 'Please enter valid vendor and stall details.';
        }
		elseif($password !== "" && strlen($password) < 8){
			$message = "Password must be at least 8 characters (or leave it blank to keep the current one).";
		}
		elseif($conn -> email_exists($email, $id)){
			$message = "That email is already registered.";
		}
		else{
			$conn -> update_data($id, (int)$row["Stall_ID"], $firstname, $lastname, $contact, $email, $password, "Vendor", $location, $stallname);

			header("Location: index.php?saved=1");
			exit;
		}
		
		$row = array_merge($row, $_POST);
	}

	$base = "../";
	$page_title = "Update Vendor";
	$nav = ["Vendors" => "index.php"];
	$show_logout = true;
	require "../includes/header.php";
?>
<div class="row justify-content-center">
	<div class="col-md-7">
		<div class="card shadow-sm"><div class="card-body p-4">
			<h1 class="h4 text-ub mb-3">Update Vendor</h1>
			<?php alert($message); ?>
			<form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
				<input type="hidden" name="Vendor_ID" value="<?php echo e($id); ?>">
                <input type="hidden" name="Stall_ID" value="<?php echo e($row['Stall_ID']); ?>">
				<h2 class="h6 text-muted">Vendor information</h2>
				<div class="row g-3 mb-4">
					<div class="col-md-6"><input class="form-control" type="text" name="firstname" placeholder="First name" value="<?php echo e($row['firstname']); ?>" required></div>
					<div class="col-md-6"><input class="form-control" type="text" name="lastname" placeholder="Last name" value="<?php echo e($row['lastname']); ?>" required></div>
					<div class="col-md-6"><input class="form-control" type="tel" name="contact" placeholder="Contact number" value="<?php echo e($row['contact']); ?>" required></div>
					<div class="col-md-6"><input class="form-control" type="email" name="email" placeholder="Email" value="<?php echo e($row['email']); ?>" required></div>
					<div class="col-12"><input class="form-control" type="password" name="password" placeholder="New password (min. 8 chars, or leave blank to keep current)" minlength="8"></div>
				</div>
				<h2 class="h6 text-muted">Stall information</h2>
				<div class="row g-3 mb-4">
					<div class="col-md-6"><input class="form-control" type="text" name="stallname" placeholder="Stall name" value="<?php echo e($row['stallname']); ?>" required></div>
					<div class="col-md-6"><select class="form-select" name="location" required><option value="">Select location</option><?php foreach (["FGB Building", "RCB Building", "Legacy Building"] as $locationOption): ?><option value="<?= e($locationOption) ?>" <?= ($row['location'] ?? '') === $locationOption ? 'selected' : '' ?>><?= e($locationOption) ?></option><?php endforeach; ?></select></div>
				</div>
				<div class="d-flex justify-content-between">
					<a href="index.php">Cancel</a>
					<button class="btn btn-ub" name="update_vendor">Update</button>
				</div>
			</form>
		</div></div>
	</div>
</div>
<?php require "../includes/footer.php"; ?>
