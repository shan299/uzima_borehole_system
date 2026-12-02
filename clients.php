<?php
require_once __DIR__ . '/auth.php'; require_role(['Admin','Branch_Staff']); verify_csrf();
$u=current_user(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try {
  $branch=(int)($_POST['branch_id'] ?? $u['branch_id']);
  if($u['role']==='Branch_Staff') $branch=(int)$u['branch_id'];
  $data=[trim($_POST['name']??''),trim($_POST['address']??''),trim($_POST['telephone']??''),$_POST['category']??'',trim($_POST['borehole_location']??''),$branch];
  if(in_array('',array_slice($data,0,5),true) || !preg_match('/^[0-9+()\\-\\s]{7,30}$/',$data[2])) throw new Exception('Complete all fields and enter a valid telephone number.');
  $q=$pdo->prepare("SELECT client_id FROM clients WHERE telephone=?"); $q->execute([$data[2]]);
  if($q->fetch()) throw new Exception('A client with this telephone number is already registered.');
  if(!in_array($data[3],['Industrial','Commercial','Domestic'],true)) throw new Exception('Choose a valid client category.');
  $q=$pdo->prepare("INSERT INTO clients(name,address,telephone,category,borehole_location,branch_id) VALUES(?,?,?,?,?,?)"); $q->execute($data);
  flash('Client registered successfully.'); redirect('clients.php');
 } catch(Throwable $e){$error=$e->getMessage();}
}
$branches=$pdo->query("SELECT * FROM branches ORDER BY branch_name")->fetchAll();
$search=trim($_GET['q']??''); $sql="SELECT c.*,b.branch_name FROM clients c JOIN branches b ON b.branch_id=c.branch_id WHERE (c.name LIKE ? OR c.telephone LIKE ?)";
$params=["%$search%","%$search%"];
if($u['role']==='Branch_Staff'){ $sql.=" AND c.branch_id=?"; $params[]=$u['branch_id'];}
$sql.=" ORDER BY c.created_at DESC LIMIT 250"; $q=$pdo->prepare($sql);$q->execute($params);$rows=$q->fetchAll();
page_header('Client Registration'); show_flash();
?>
<h1>Client Registration</h1><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form method="post" class="panel grid-form" data-validate><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label>Client name<input name="name" required maxlength="160"></label><label>Address<input name="address" required></label>
<label>Telephone<input name="telephone" required maxlength="30" pattern="[0-9+()\\-\\s]{7,30}"></label>
<label>Category<select name="category" required><option value="">Select category</option><?php foreach(['Industrial','Commercial','Domestic'] as $v):?><option><?=e($v)?></option><?php endforeach;?></select></label>
<label>Borehole location<input name="borehole_location" required></label>
<label>Branch<select name="branch_id" <?= $u['role']==='Branch_Staff'?'disabled':''?> required><?php foreach($branches as $b):?><option value="<?=$b['branch_id']?>" <?=((int)$b['branch_id']===(int)($u['branch_id']??0))?'selected':''?>><?=e($b['branch_name'])?></option><?php endforeach;?></select><?php if($u['role']==='Branch_Staff'):?><input type="hidden" name="branch_id" value="<?=e($u['branch_id'])?>"><?php endif;?></label>
<div class="span-all"><button class="btn">Save client</button></div></form>
<section class="panel"><div class="section-head"><h2>Client directory</h2><form method="get" class="inline-form"><input name="q" placeholder="Search name or telephone" value="<?=e($search)?>"><button class="btn secondary">Search</button></form></div>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Telephone</th><th>Category</th><th>Borehole location</th><th>Branch</th><th>Registered</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><?=e($r['name'])?></td><td><?=e($r['telephone'])?></td><td><?=e($r['category'])?></td><td><?=e($r['borehole_location'])?></td><td><?=e($r['branch_name'])?></td><td><?=e($r['created_at'])?></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="6">No clients found.</td></tr><?php endif;?></tbody></table></div></section>
<?php page_footer(); ?>
