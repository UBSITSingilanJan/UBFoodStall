<?php
	require_once "includes/helpers.php";
	require_once "dbconn.php";
	require_once "classes/customer.php";
	require_once "classes/vendor.php";

	if(!isset($_POST['login_btn'])){
		header("Location: index.php");
		exit;
	}

	if (!verify_csrf($_POST['csrf'] ?? null)) { header('Location: index.php?error=1'); exit; }

	$email = trim($_POST['email'] ?? '');
	$password = (string)($_POST['password'] ?? '');

    $accountQuery = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $accountQuery->execute([':email' => $email]);
    $account = $accountQuery->fetch();
    if ($account && password_verify($password, $account['password'])) {
        session_regenerate_id(true);
        $role = strtolower($account['role']);
        $_SESSION['ROLE'] = $role;
        $_SESSION['USER_ID'] = (int)$account['User_ID'];
        $_SESSION['FNAME'] = $account['firstname'];
        $_SESSION['LNAME'] = $account['lastname'];
        if ($role === 'admin') {
            $_SESSION['Admin_ID'] = (int)$account['User_ID'];
            header('Location: admin/index.php'); exit;
        }
        if ($role === 'vendor') {
            $_SESSION['Vendor_ID'] = (int)$account['User_ID'];
            $_SESSION['USER_TYPE'] = 'Vendor';
            header('Location: vendor/index.php'); exit;
        }
        $_SESSION['Customer_ID'] = (int)$account['User_ID'];
        $_SESSION['USER_TYPE'] = $account['user_type'];
        header('Location: customer/index.php'); exit;
    }

	header("Location: index.php?error=1");
	exit;
?>
