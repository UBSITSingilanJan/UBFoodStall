<?php
	require_once "includes/helpers.php";
	require_once "dbconn.php";

	if (isset($_SESSION["ROLE"])) {
		header("Location: " . home_for_role($_SESSION["ROLE"]));
		exit;
	}

	$message = "";
	$type = "danger";
	$csrf = csrf_token();

	if (isset($_POST['reset_password_btn'])) {
		if (!verify_csrf($_POST['csrf'] ?? null)) {
			http_response_code(403);
			exit('Invalid form token. Please reload the page.');
		}

		$email = trim((string)($_POST['email'] ?? ''));
		$password = (string)($_POST['password'] ?? '');
		$confirm_password = (string)($_POST['confirm_password'] ?? '');

		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
			$message = "Please enter a valid email address.";
		} elseif (strlen($password) < 8) {
			$message = "Password must be at least 8 characters.";
		} elseif ($password !== $confirm_password) {
			$message = "Passwords do not match.";
		} else {
			$stmt = $pdo->prepare("SELECT User_ID FROM users WHERE email = :email LIMIT 1");
			$stmt->execute([':email' => $email]);
			$user = $stmt->fetch();

			if (!$user) {
				$message = "No account found with that email address.";
			} else {
				$update = $pdo->prepare("UPDATE users SET password = :password WHERE User_ID = :id");
				$update->execute([
					':password' => password_hash($password, PASSWORD_DEFAULT),
					':id' => (int)$user['User_ID'],
				]);
				header("Location: index.php?reset=1");
				exit;
			}
		}
	}

	$base = "";
	$page_title = "Forgot Password";
	require "includes/header.php";
?>
<div class="row justify-content-center">
	<div class="col-md-5">
		<div class="card shadow-sm">
			<div class="card-body p-4">
				<div class="auth-heading">
					<span class="auth-mark">UB</span>
					<h1 class="h3 text-ub mb-2">Reset password</h1>
					<p class="text-muted mb-4">Enter your registered email and choose a new password (min. 8 characters).</p>
				</div>
				<?php alert($message, $type); ?>
				<form method="post">
					<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
					<div class="mb-3">
						<label class="form-label" for="email">Registered email</label>
						<input class="form-control" type="email" id="email" name="email" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required>
					</div>
					<div class="mb-3">
						<label class="form-label" for="password">New password</label>
						<input class="form-control" type="password" id="password" name="password" placeholder="At least 8 characters" minlength="8" required>
					</div>
					<div class="mb-3">
						<label class="form-label" for="confirm_password">Confirm new password</label>
						<input class="form-control" type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" minlength="8" required>
					</div>
					<button class="btn btn-ub w-100" name="reset_password_btn">Reset Password</button>
				</form>
				<p class="text-center mt-3 mb-0"><a href="index.php">Back to login</a></p>
			</div>
		</div>
	</div>
</div>
<?php require "includes/footer.php"; ?>
