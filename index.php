<?php
	require_once "includes/helpers.php";

	
	if(isset($_SESSION["ROLE"])){
		header("Location: " . home_for_role($_SESSION["ROLE"]));
		exit;
	}

	$base = "";
	$page_title = "Login";

	$message = "";
	if(isset($_GET["error"])){
		$message = "Invalid email or password.";
	}
	$success = isset($_GET["registered"]) ? "Account created! You can now log in." : (isset($_GET["reset"]) ? "Password updated! You can now log in with your new password." : "");
    $csrf = csrf_token();

	require "includes/header.php";
?>
<div class="row justify-content-center">
	<div class="col-md-5">
		<div class="card shadow-sm">
			<div class="card-body p-4">
				<div class="auth-heading"><span class="auth-mark">UB</span><h1 class="h3 text-ub mb-2">Welcome back</h1><p class="text-muted mb-4">Sign in to your UB Food Stall account.</p></div>
				<?php alert($message); alert($success, "success"); ?>
				<form method="post" action="login.php">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
					<div class="mb-3">
						<label class="form-label" for="email">Email</label>
						<input class="form-control" type="email" id="email" name="email" placeholder="Email" required>
					</div>
					<div class="mb-3">
						<label class="form-label" for="password">Password</label>
						<input class="form-control" type="password" id="password" name="password" placeholder="Password" required>
					</div>
					<button class="btn btn-ub w-100" name="login_btn">Login</button>
				</form>
				<p class="text-center mt-3 mb-1">No account yet? <a href="register.php">Register</a></p>
				<p class="text-center mb-0"><a class="small" href="forgot_password.php">Forgot password?</a></p>
			</div>
		</div>
	</div>
</div>
<?php require "includes/footer.php"; ?>
