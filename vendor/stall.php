<?php
require_once '../includes/helpers.php'; require_once '../dbconn.php'; require_once '../classes/vendor.php'; require_role('vendor');
$vendor = new Vendor($pdo); $stall = $vendor->find_stall($_SESSION['Vendor_ID']);
if (!$stall) { header('Location: index.php'); exit; }
if (empty($_SESSION['stall_csrf'])) $_SESSION['stall_csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 if (!hash_equals($_SESSION['stall_csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Invalid request'); }
 $status = $_POST['status'] ?? ''; if (!in_array($status,['Open','Closed'],true)) { http_response_code(400); exit('Invalid status'); }
 $q=$pdo->prepare('UPDATE food_stall SET status=:status WHERE Stall_ID=:stall AND Vendor_ID=:vendor');
 $q->execute([':status'=>$status, ':stall'=>$stall['Stall_ID'], ':vendor'=>$_SESSION['Vendor_ID']]);
 header('Location: stall.php?saved=1'); exit;
}
$base='../'; $page_title='My Stall'; $vendor_ui=true; $nav=['Dashboard'=>'index.php','Customer Reviews'=>'reviews.php','My Stall'=>'stall.php']; require '../includes/header.php';
?>
<div class="dashboard-hero"><h1>My Stall</h1><p><?= e($stall['stallname']) ?> · <?= e($stall['location']) ?></p></div>
<?php if(isset($_GET['saved'])) alert('Stall status saved.','success'); ?>
<div class="card mb-4"><div class="card-body"><h2 class="h5">Stall information</h2><p>Stall #<?= e($stall['Stall_ID']) ?> · <?= e($stall['stallname']) ?> · <?= e($stall['location']) ?></p><p class="text-muted">Name and location are managed by the administrator.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['stall_csrf']) ?>"><label for="status" class="form-label">Stall status</label><select id="status" name="status" class="form-select mb-3"><option <?= $stall['status']==='Open'?'selected':'' ?>>Open</option><option <?= $stall['status']==='Closed'?'selected':'' ?>>Closed</option></select><button class="btn btn-ub"><i class="bi bi-check-lg" aria-hidden="true"></i> Save status</button></form></div></div>
<div class="card"><div class="card-body"><h2 class="h5">Opening hours and description</h2><p class="text-muted">These settings are saved in this browser only; the existing database has no fields for them.</p><form id="schedule"><label class="form-label" for="tagline">Short description</label><input id="tagline" maxlength="60" class="form-control mb-3"><div class="row mb-3"><div class="col"><label for="opens">Opens at</label><input id="opens" type="time" required class="form-control" value="08:00"></div><div class="col"><label for="closes">Closes at</label><input id="closes" type="time" required class="form-control" value="17:00"></div></div><fieldset class="mb-3"><legend class="h6">Open on</legend><?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day): ?><label class="me-3"><input type="checkbox" name="day" value="<?= $day ?>" <?= $day!=='Sun'?'checked':'' ?>> <?= $day ?></label><?php endforeach; ?></fieldset><button class="btn btn-ub"><i class="bi bi-clock" aria-hidden="true"></i> Save schedule</button><p id="message" role="status" class="mt-2"></p></form></div></div>
<script>
const key='ubfs-stall-settings-<?= (int)$stall['Stall_ID'] ?>', form=document.getElementById('schedule'), message=document.getElementById('message');
try {const p=JSON.parse(localStorage.getItem(key)||'null'); if(p){for(const k of ['tagline','opens','closes']) document.getElementById(k).value=p[k]; form.querySelectorAll('[name=day]').forEach(x=>x.checked=p.days.includes(x.value));}}catch(e){}
form.addEventListener('submit',e=>{e.preventDefault(); const opens=document.getElementById('opens').value,closes=document.getElementById('closes').value,days=[...form.querySelectorAll('[name=day]:checked')].map(x=>x.value);if(opens>=closes||!days.length){message.textContent='Choose valid hours and at least one day.';return;}try{localStorage.setItem(key,JSON.stringify({opens,closes,days,tagline:document.getElementById('tagline').value}));message.textContent='Schedule saved in this browser.';}catch(e){message.textContent='Unable to save settings.';}});
</script>
<?php require '../includes/footer.php'; ?>
