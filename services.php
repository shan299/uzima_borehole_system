<?php
require_once __DIR__ . '/auth.php'; require_role(['Admin','Branch_Staff']); verify_csrf();
$u=current_user();$error='';
$drillingOptions=$pdo->query("SELECT name,down_payment_fee FROM drilling_types WHERE is_active=1 ORDER BY drilling_type_id")->fetchAll();
$pumpOptions=$pdo->query("SELECT name,cost FROM pump_types WHERE is_active=1 ORDER BY pump_type_id")->fetchAll();
$pipeOptions=$pdo->query("SELECT DISTINCT pipe_type FROM plumbing_rates WHERE is_active=1 ORDER BY pipe_type")->fetchAll(PDO::FETCH_COLUMN);
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $client=(int)($_POST['client_id']??0);$q=$pdo->prepare("SELECT c.* FROM clients c WHERE client_id=?");$q->execute([$client]);$c=$q->fetch();
  if(!$c || !can_access_branch((int)$c['branch_id'])) throw new Exception('Select a client belonging to your branch.');
  $depth=(float)($_POST['depth_metres']??0);$height=(float)($_POST['tank_height_metres']??0);$capacity=(int)($_POST['tank_capacity_litres']??0);$diam=(float)($_POST['pipe_diameter_inches']??0);$length=(float)($_POST['pipe_length_metres']??0);$out=(int)($_POST['outlets_count']??0);
  if(min($depth,$height,$capacity,$diam,$length,$out)<0) throw new Exception('Measurements cannot be negative.');
  $drillMap=['Symmetric drilling'=>'Symmetric','Core drilling'=>'Core','Geo-Technical drilling'=>'Geo-technical'];
  $pumpMap=['Submersible electric pump'=>'Submersible electric','Solar pump'=>'Solar','Hand pump'=>'Hand pump'];
  $drillName=$_POST['drilling_type']??'';$pumpName=$_POST['pump_type']??'';
  if(!isset($drillMap[$drillName]) || !isset($pumpMap[$pumpName])) throw new Exception('Choose a valid active drilling type and pump type.');
  $q=$pdo->prepare("SELECT COUNT(*) FROM drilling_types WHERE name=? AND is_active=1");$q->execute([$drillName]);if(!(int)$q->fetchColumn())throw new Exception('Selected drilling type is inactive.');
  $q=$pdo->prepare("SELECT COUNT(*) FROM pump_types WHERE name=? AND is_active=1");$q->execute([$pumpName]);if(!(int)$q->fetchColumn())throw new Exception('Selected pump type is inactive.');
  $pipe=trim($_POST['pipe_type']??'');if($pipe!==''){$q=$pdo->prepare("SELECT COUNT(*) FROM plumbing_rates WHERE pipe_type=? AND diameter_in=? AND is_active=1");$q->execute([$pipe,$diam]);if(!(int)$q->fetchColumn())throw new Exception('Choose a pipe type and diameter with an active plumbing rate.');}
  $q=$pdo->prepare("INSERT INTO service_requests(client_id,drilling_type,pump_type,depth_metres,tank_height_metres,tank_capacity_litres,pipe_type,pipe_diameter_inches,pipe_length_metres,outlets_count,request_date) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
  $q->execute([$client,$drillMap[$drillName],$pumpMap[$pumpName],$depth,$height,$capacity,$pipe,$diam,$length,$out,$_POST['request_date']]);
  flash('Service request recorded.');redirect('services.php');
 }catch(Throwable $e){$error=$e->getMessage();}
}
$sql="SELECT c.client_id,c.name,c.telephone,c.branch_id FROM clients c";$params=[];
if($u['role']==='Branch_Staff'){$sql.=" WHERE c.branch_id=?";$params[]=$u['branch_id'];}$sql.=" ORDER BY c.name";
$q=$pdo->prepare($sql);$q->execute($params);$clients=$q->fetchAll();
$sql="SELECT sr.*,c.name client_name,c.telephone FROM service_requests sr JOIN clients c ON c.client_id=sr.client_id";$params=[];
if($u['role']==='Branch_Staff'){$sql.=" WHERE c.branch_id=?";$params[]=$u['branch_id'];}$sql.=" ORDER BY sr.request_date DESC,sr.request_id DESC LIMIT 200";
$q=$pdo->prepare($sql);$q->execute($params);$rows=$q->fetchAll();
page_header('Service Registration');show_flash();
?>
<h1>Service Registration</h1><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form method="post" class="panel grid-form" data-validate><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label class="span-all">Client<select name="client_id" required><option value="">Select client</option><?php foreach($clients as $c):?><option value="<?=$c['client_id']?>"><?=e($c['name'].' · '.$c['telephone'])?></option><?php endforeach;?></select></label>
<label>Drilling type<select name="drilling_type" required><?php foreach($drillingOptions as $v):?><option value="<?=e($v['name'])?>"><?=e($v['name'])?> — <?=money($v['down_payment_fee'])?></option><?php endforeach;?></select></label>
<label>Pump type<select name="pump_type" required><?php foreach($pumpOptions as $v):?><option value="<?=e($v['name'])?>"><?=e($v['name'])?> — <?=money($v['cost'])?></option><?php endforeach;?></select></label>
<label>Depth (metres)<input type="number" name="depth_metres" min="0" step="0.01" value="0" required></label>
<label>Tank height above ground (metres)<input type="number" name="tank_height_metres" min="0" step="0.01" value="0" required></label>
<label>Tank capacity (litres)<input type="number" name="tank_capacity_litres" min="0" step="1" value="0" required></label>
<label>Pipe type<select name="pipe_type"><option value="">Not required</option><?php foreach($pipeOptions as $v):?><option><?=e($v)?></option><?php endforeach;?></select></label><label>Pipe diameter (inches)<input type="number" name="pipe_diameter_inches" min="0" step="0.01" value="0"></label>
<label>Pipe length (metres)<input type="number" name="pipe_length_metres" min="0" step="0.01" value="0"></label><label>Number of outlets<input type="number" name="outlets_count" min="0" step="1" value="0"></label>
<label>Request date<input type="date" name="request_date" value="<?=date('Y-m-d')?>" required></label>
<div class="span-all"><button class="btn">Save service request</button></div></form>
<section class="panel"><h2>Service request records</h2><div class="table-wrap"><table><thead><tr><th>ID</th><th>Client</th><th>Drilling</th><th>Pump</th><th>Depth</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['request_id'])?></td><td><?=e($r['client_name'])?></td><td><?=e($r['drilling_type'])?></td><td><?=e($r['pump_type'])?></td><td><?=e($r['depth_metres'])?> m</td><td><?=e($r['request_date'])?></td><td><span class="pill"><?=e($r['status'])?></span></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7">No requests recorded.</td></tr><?php endif;?></tbody></table></div></section>
<?php page_footer(); ?>
