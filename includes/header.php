<?php
	// Expects: $page_title (string), $base ("" or "../"), optional $nav (array of label => link)
	$page_title = $page_title ?? "UB Food Stall";
	$base = $base ?? "";
	$nav = $nav ?? [];
	$show_logout = $show_logout ?? false;
    $vendor_ui = $vendor_ui ?? false;
    $icons = ['Dashboard'=>'house','Customer Reviews'=>'star','My Stall'=>'shop','Logout'=>'box-arrow-right'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo e($page_title); ?> | UB Food Stall</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="<?php echo e($base); ?>assets/css/theme.css?v=20261127-3">
<?php if($vendor_ui): ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"><?php endif; ?>
</head>
<body class="bg-light<?= $vendor_ui ? ' vendor-ui' : '' ?>">
	<nav class="navbar navbar-expand navbar-dark navbar-ub mb-4<?= $vendor_ui ? ' sticky-top' : '' ?>">
		<div class="container">
			<span class="navbar-brand fw-bold">UB Food Stall</span>
			<ul class="navbar-nav ms-auto">
				<?php foreach($nav as $label => $link): ?>
					<li class="nav-item"><a class="nav-link<?= $vendor_ui && basename($_SERVER['SCRIPT_NAME']) === $link ? ' active' : '' ?>" href="<?php echo e($link); ?>" <?= $vendor_ui && basename($_SERVER['SCRIPT_NAME']) === $link ? 'aria-current="page"' : '' ?>><?php if($vendor_ui): ?><i class="bi bi-<?= e($icons[$label] ?? 'arrow-right') ?>" aria-hidden="true"></i> <?php endif; ?><?php echo e($label); ?></a></li>
				<?php endforeach; ?>
				<?php if($show_logout): ?>
					<li class="nav-item"><a class="nav-link" href="logout.php"><?php if($vendor_ui): ?><i class="bi bi-box-arrow-right" aria-hidden="true"></i> <?php endif; ?>Logout</a></li>
				<?php endif; ?>
			</ul>
		</div>
	</nav>
	<div class="container pb-5">
