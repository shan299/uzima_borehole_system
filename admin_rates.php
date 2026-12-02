<?php
require_once __DIR__ . '/auth.php'; require_role(['Admin']); verify_csrf(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){try{
 $kind=$_POST['kind']??'';$id=(int)($_POST['id']??0);$value=(float)($_POST['value']??-1);if($value<0)throw new Exception('Rate cannot be negative.');
 $map=['drilling'=>['drilling_types','drilling_type_id','down_payment_fee'],'pump'=>['pump_types','pump_type_id','cost'],'depth'=>['depth_bands','band_id','cost_per_meter'],'tank'=>['tank_rates','tank_rate_id','cost'],'plumbing'=>['plumbing_rates','plumbing_rate_id','rate_per_meter'],'client_survey'=>['client_fees','category','survey_fee'],'client_authority'=>['client_fees','category','local_authority_fee']];
 if($kind==='setting'){$key=(string)($_POST['id']??'');if(!in_array($key,['tax_rate','outlet_rate'],true))throw new Exception('Invalid setting.');$q=$pdo->prepare("UPDATE settings SET setting_value=? WHERE setting_key=?");$q->execute([(string)$value,$key]);}
 elseif(isset($map[$kind])){[$table,$pk,$col]=$map[$kind];$q=$pdo->prepare("UPDATE `$table` SET `$col`=? WHERE `$pk`=?");$q->execute([$value,$id]);}
 else throw new Exception('Unknown rate category.');flash('Pricing value updated.');redirect('admin_rates.php');
 }catch(Throwable $e){$error=$e->getMessage();}}
$groups=[
 'Drilling down-payments'=>['kind'=>'drilling','rows'=>$pdo->query("SELECT drilling_type_id id,name label,down_payment_fee value FROM drilling_types ORDER BY drilling_type_id")->fetchAll()],
 'Pump costs'=>['kind'=>'pump','rows'=>$pdo->query("SELECT pump_type_id id,name label,cost value FROM pump_types ORDER BY pump_type_id")->fetchAll()],
 'Depth rates per metre'=>['kind'=>'depth','rows'=>$pdo->query("SELECT band_id id,CONCAT(min_m,'–',COALESCE(max_m,'above'),' m') label,cost_per_meter value FROM depth_bands ORDER BY min_m")->fetchAll()],
 'Tank installation rates'=>['kind'=>'tank','rows'=>$pdo->query("SELECT tank_rate_id id,label,cost value FROM tank_rates ORDER BY min_litres")->fetchAll()],
 'Plumbing rates per metre'=>['kind'=>'plumbing','rows'=>$pdo->query("SELECT plumbing_rate_id id,CONCAT(pipe_type,' ',diameter_in,' inch') label,rate_per_meter value FROM plumbing_rates ORDER BY pipe_type,diameter_in")->fetchAll()],
 'Client category survey fees'=>['kind'=>'client_survey','rows'=>$pdo->query("SELECT category id,category label,survey_fee value FROM client_fees")->fetchAll()],
 'Client category local authority fees'=>['kind'=>'client_authority','rows'=>$pdo->query("SELECT category id,category label,local_authority_fee value FROM client_fees")->fetchAll()]
];
$settings=$pdo->query("SELECT setting_key,setting_value,label FROM settings WHERE setting_key IN ('tax_rate','outlet_rate') ORDER BY setting_key")->fetchAll();
page_header('Billing and Computation');show_flash();?>
<h1>Rate and Pricing Maintenance</h1><p class="muted">These are the active pricing tables used by service registration and billing. Values marked as placeholders should be confirmed with the company before final deployment.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<?php foreach($groups as $heading=>$group):?><section class="panel"><h2><?=e($heading)?></h2><div class="table-wrap"><table><thead><tr><th>Item</th><th>Current value (KES)</th><th>Update</th></tr></thead><tbody><?php foreach($group['rows'] as $row):?><tr><td><?=e($row['label'])?></td><td><?=money($row['value'])?></td><td><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="kind" value="<?=e($group['kind'])?>"><input type="hidden" name="id" value="<?=e($row['id'])?>"><input type="number" name="value" min="0" step="0.01" value="<?=e($row['value'])?>" required><button class="btn small">Save</button></form></td></tr><?php endforeach;?></tbody></table></div></section><?php endforeach;?>
<section class="panel"><h2>System billing settings</h2><?php foreach($settings as $row):?><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="kind" value="setting"><input type="hidden" name="id" value="<?=e($row['setting_key'])?>"><label><?=e($row['label'])?><input type="number" name="value" min="0" step="0.01" value="<?=e($row['setting_value'])?>" required></label><button class="btn small">Save</button></form><?php endforeach;?></section>
<?php page_footer();?>
