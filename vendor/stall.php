<?php
require_once '../includes/helpers.php'; require_once '../dbconn.php'; require_once '../classes/vendor.php'; require_role('vendor');
$vendor = new Vendor($pdo); $vendor_stalls = $vendor->find_stalls($_SESSION['Vendor_ID']); $stall = $vendor->find_stall($_SESSION['Vendor_ID']);
if (!$stall) { header('Location: index.php'); exit; }
if (empty($_SESSION['stall_csrf'])) $_SESSION['stall_csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 if (!hash_equals($_SESSION['stall_csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Invalid request'); }
 if (isset($_POST['add_stall'])) {
  $newName = trim((string)($_POST['stallname'] ?? ''));
  $newLocation = (string)($_POST['location'] ?? '');
  $allowedLocations = ['FGB Building', 'RCB Building', 'UB Square', 'Legacy Building'];
  if ($newName === '' || preg_match_all('/./us', $newName) > 80 || !in_array($newLocation, $allowedLocations, true)) {
   header('Location: stall.php?error=invalid'); exit;
  }
  $q = $pdo->prepare('INSERT INTO food_stall (Vendor_ID, location, stallname) VALUES (:vendor, :location, :stallname)');
  $q->execute([':vendor'=>$_SESSION['Vendor_ID'], ':location'=>$newLocation, ':stallname'=>$newName]);
  $newStallId = (int)$pdo->lastInsertId();
  $_SESSION['active_stall_id'] = $newStallId;
  header('Location: stall.php?stall_id='.$newStallId.'&created=1'); exit;
 }
 $status = $_POST['status'] ?? ''; if (!in_array($status,['Open','Closed'],true)) { http_response_code(400); exit('Invalid status'); }
 $q=$pdo->prepare('UPDATE food_stall SET status=:status WHERE Stall_ID=:stall AND Vendor_ID=:vendor');
 $q->execute([':status'=>$status, ':stall'=>$stall['Stall_ID'], ':vendor'=>$_SESSION['Vendor_ID']]);
 header('Location: stall.php?saved=1'); exit;
}
$base='../'; $page_title='My Stall'; $vendor_ui=true; $nav=['Dashboard'=>'index.php','Customer Reviews'=>'reviews.php','My Stall'=>'stall.php']; $show_logout=true; require '../includes/header.php';
?>
<div class="dashboard-hero"><h1>My Stall</h1><p><?= e($stall['stallname']) ?> · <?= e($stall['location']) ?></p>
<form method="get" class="mt-3" style="max-width:560px"><label for="active-stall" class="form-label small">Select a stall to manage</label><div class="d-flex gap-2"><select id="active-stall" name="stall_id" class="form-select" onchange="this.form.submit()"><?php foreach($vendor_stalls as $vendor_stall): ?><option value="<?= (int)$vendor_stall['Stall_ID'] ?>" <?= (int)$vendor_stall['Stall_ID']===(int)$stall['Stall_ID']?'selected':'' ?>><?= e($vendor_stall['stallname']) ?> — <?= e($vendor_stall['location']) ?></option><?php endforeach; ?></select><noscript><button class="btn btn-ub">Switch</button></noscript></div></form></div>
<?php if(isset($_GET['saved'])) alert('Stall status saved.','success'); ?>
<?php if(isset($_GET['created'])) alert('New stall added. You can now manage its products and reviews separately.','success'); ?>
<?php if(isset($_GET['error'])) alert('Enter a stall name (up to 80 characters) and choose one of the listed UB locations.','danger'); ?>
<div class="card mb-4"><div class="card-body"><h2 class="h5">Stall information</h2><p>Stall #<?= e($stall['Stall_ID']) ?> · <?= e($stall['stallname']) ?> · <?= e($stall['location']) ?></p><p class="text-muted">You can update this stall's status or add another stall under your vendor account.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['stall_csrf']) ?>"><label for="status" class="form-label">Stall status</label><select id="status" name="status" class="form-select mb-3"><option <?= $stall['status']==='Open'?'selected':'' ?>>Open</option><option <?= $stall['status']==='Closed'?'selected':'' ?>>Closed</option></select><button class="btn btn-ub"><i class="bi bi-check-lg" aria-hidden="true"></i> Save status</button></form></div></div>
<div class="card mb-4"><div class="card-body"><h2 class="h5">Add another stall</h2><p class="text-muted">Create another stall under your vendor account. Each stall has its own inventory, status, and customer reviews.</p><form method="post" class="row g-3 align-items-end"><input type="hidden" name="csrf" value="<?= e($_SESSION['stall_csrf']) ?>"><div class="col-md-5"><label for="new-stall-name" class="form-label">Stall name</label><input id="new-stall-name" name="stallname" class="form-control" maxlength="80" required></div><div class="col-md-5"><label for="new-stall-location" class="form-label">UB location</label><select id="new-stall-location" name="location" class="form-select" required><option value="">Choose location</option><option>FGB Building</option><option>RCB Building</option><option>UB Square</option><option>Legacy Building</option></select></div><div class="col-md-2"><button class="btn btn-ub w-100" name="add_stall">Add stall</button></div></form></div></div>
<div class="card"><div class="card-body"><h2 class="h5">Opening hours and description</h2><p class="text-muted">These settings are saved in this browser only; the existing database has no fields for them.</p><form id="schedule"><label class="form-label" for="tagline">Short description</label><input id="tagline" maxlength="60" class="form-control mb-3"><div class="row mb-3"><div class="col"><label for="opens">Opens at</label><input id="opens" type="time" required class="form-control" value="08:00"></div><div class="col"><label for="closes">Closes at</label><input id="closes" type="time" required class="form-control" value="17:00"></div></div><fieldset class="mb-3"><legend class="h6">Open on</legend><?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $day): ?><label class="me-3"><input type="checkbox" name="day" value="<?= $day ?>" <?= $day!=='Sun'?'checked':'' ?>> <?= $day ?></label><?php endforeach; ?></fieldset><button class="btn btn-ub"><i class="bi bi-clock" aria-hidden="true"></i> Save schedule</button><p id="message" role="status" class="mt-2"></p></form></div></div>
<script>
const key='ubfs-stall-settings-<?= (int)$stall['Stall_ID'] ?>', form=document.getElementById('schedule'), message=document.getElementById('message');
try {const p=JSON.parse(localStorage.getItem(key)||'null'); if(p){for(const k of ['tagline','opens','closes']) document.getElementById(k).value=p[k]; form.querySelectorAll('[name=day]').forEach(x=>x.checked=p.days.includes(x.value));}}catch(e){}
form.addEventListener('submit',e=>{e.preventDefault(); const opens=document.getElementById('opens').value,closes=document.getElementById('closes').value,days=[...form.querySelectorAll('[name=day]:checked')].map(x=>x.value);if(opens>=closes||!days.length){message.textContent='Choose valid hours and at least one day.';return;}try{localStorage.setItem(key,JSON.stringify({opens,closes,days,tagline:document.getElementById('tagline').value}));message.textContent='Schedule saved in this browser.';}catch(e){message.textContent='Unable to save settings.';}});
</script>
<?php require '../includes/footer.php'; ?>
