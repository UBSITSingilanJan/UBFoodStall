<?php
	require_once "includes/helpers.php";
	require_once "dbconn.php";
	require_once "classes/customer.php";

	$customer = new Customer($pdo);
	$message = "";
    $csrf = csrf_token();

	$departments = ["BSIT", "SON", "SOE", "Others"];
	$user_types = ["Student", "Instructor", "Staff"];

	if(isset($_POST['register_btn'])){
        if (!verify_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Invalid form token. Please reload the page.'); }
		$firstname = trim((string)($_POST['firstname'] ?? ''));
		$lastname = trim((string)($_POST['lastname'] ?? ''));
		$email = trim((string)($_POST['email'] ?? ''));
		$department = (string)($_POST['department'] ?? '');
		$year_level = filter_var($_POST['year_level'] ?? '', FILTER_VALIDATE_INT);
		$user_type = (string)($_POST['user_type'] ?? '');
		$password = (string)($_POST['password'] ?? '');

		if($firstname === '' || $lastname === '' || strlen($firstname) > 50 || strlen($lastname) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254){
            $message = 'Enter a valid name and email address.';
        }
        elseif(!in_array($department, $departments, true) || !in_array($user_type, $user_types, true)){
			$message = "Please choose a valid department and user type.";
		}
		elseif($year_level === false || $year_level < 1 || $year_level > 9){
			$message = "Year level must be between 1 and 9.";
		}
		elseif(strlen($password) < 8){
			$message = "Password must be at least 8 characters.";
		}
		elseif($customer -> email_exists($email)){
			$message = "That email is already registered.";
		}
		else{
			$customer -> insert_data($firstname, $lastname, $email, $department, $year_level, $user_type, $password, "Customer");

			header("Location: index.php?registered=1");
			exit;
		}
	}

	$base = "";
	$page_title = "Register";
	require "includes/header.php";
?>
<div class="row justify-content-center">
	<div class="col-md-6">
		<div class="card shadow-sm">
			<div class="card-body p-4">
				<div class="auth-heading"><span class="auth-mark">UB</span><h1 class="h3 text-ub mb-2">Create an account</h1><p class="text-muted mb-4">Register to explore campus food stalls.</p></div>
				<?php alert($message); ?>
				<form method="post">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
					<div class="row g-3">
						<div class="col-md-6">
							<label class="form-label">First name</label>
							<input class="form-control" type="text" name="firstname" value="<?php echo e($_POST['firstname'] ?? ''); ?>" required>
						</div>
						<div class="col-md-6">
							<label class="form-label">Last name</label>
							<input class="form-control" type="text" name="lastname" value="<?php echo e($_POST['lastname'] ?? ''); ?>" required>
						</div>
						<div class="col-12">
							<label class="form-label">Email</label>
							<input class="form-control" type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
						</div>
						<div class="col-md-6">
							<label class="form-label">Department</label>
							<select class="form-select" name="department">
								<?php foreach($departments as $d): ?>
									<option value="<?php echo e($d); ?>"><?php echo e($d); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-6">
							<label class="form-label">Year level</label>
							<input class="form-control" type="number" name="year_level" min="1" max="9" value="<?php echo e($_POST['year_level'] ?? '1'); ?>" required>
						</div>
						<div class="col-12">
							<label class="form-label">I am a</label>
							<select class="form-select" name="user_type">
								<?php foreach($user_types as $t): ?>
									<option value="<?php echo e($t); ?>"><?php echo e($t); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12">
							<label class="form-label">Password</label>
							<input class="form-control" type="password" name="password" placeholder="At least 8 characters" minlength="8" required>
						</div>
					</div>
					<div class="d-flex justify-content-between align-items-center mt-4">
						<a href="index.php">Cancel</a>
						<button class="btn btn-ub" name="register_btn">Register</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
<?php require "includes/footer.php"; ?>
