<?php
require_once __DIR__ . '/auth.php'; require_role(['Admin','Branch_Staff']); verify_csrf();
$error='';
function setting_value(PDO $pdo,string $key,float $default=0): float {
 $q=$pdo->prepare("SELECT setting_value FROM settings WHERE setting_key=?");$q->execute([$key]);$v=$q->fetchColumn();return $v===false?$default:(float)$v;
}
function lookup_one(PDO $pdo,string $sql,array $params,string $field): float { $q=$pdo->prepare($sql);$q->execute($params);$v=$q->fetchColumn();return $v===false?0.0:(float)$v; }
function calculate_charges(PDO $pdo,array $r): array {
 $category=$r['category'];
 $survey=lookup_one($pdo,"SELECT survey_fee FROM client_fees WHERE category=?",[$category],'survey_fee');
 $authority=lookup_one($pdo,"SELECT local_authority_fee FROM client_fees WHERE category=?",[$category],'local_authority_fee');
 $drillName=['Symmetric'=>'Symmetric drilling','Core'=>'Core drilling','Geo-technical'=>'Geo-Technical drilling'][$r['drilling_type']]??'';
 $drill=lookup_one($pdo,"SELECT down_payment_fee FROM drilling_types WHERE name=? AND is_active=1",[$drillName],'down_payment_fee');
 $pumpName=['Submersible electric'=>'Submersible electric pump','Solar'=>'Solar pump','Hand pump'=>'Hand pump'][$r['pump_type']]??'';
 $pump=lookup_one($pdo,"SELECT cost FROM pump_types WHERE name=? AND is_active=1",[$pumpName],'cost');
 $q=$pdo->prepare("SELECT cost_per_meter FROM depth_bands WHERE min_m<=? AND (max_m IS NULL OR max_m>=?) ORDER BY min_m DESC LIMIT 1");$q->execute([(int)ceil((float)$r['depth_metres']),(int)ceil((float)$r['depth_metres'])]);$depthRate=$q->fetchColumn();$depth=($depthRate===false?0:(float)$depthRate)*(float)$r['depth_metres'];
 $tank=0.0;if((int)$r['tank_capacity_litres']>0){$q=$pdo->prepare("SELECT cost FROM tank_rates WHERE min_litres<=? AND (max_litres IS NULL OR max_litres>=?) AND is_active=1 ORDER BY min_litres DESC LIMIT 1");$q->execute([(int)$r['tank_capacity_litres'],(int)$r['tank_capacity_litres']]);$v=$q->fetchColumn();$tank=$v===false?0.0:(float)$v;}
 $pipe=0.0;if((float)$r['pipe_length_metres']>0 && trim((string)$r['pipe_type'])!==''){$pipeRate=lookup_one($pdo,"SELECT rate_per_meter FROM plumbing_rates WHERE pipe_type=? AND diameter_in=? AND is_active=1",[$r['pipe_type'],$r['pipe_diameter_inches']],'rate_per_meter');$pipe=$pipeRate*(float)$r['pipe_length_metres'];}
 $outlet=setting_value($pdo,'outlet_rate',0)*(int)$r['outlets_count'];
 $plumbing=$pipe+$outlet;$subtotal=$survey+$authority+$drill+$pump+$depth+$tank+$plumbing;$tax=round($subtotal*(setting_value($pdo,'tax_rate',16)/100),2);
 return ['survey'=>$survey,'authority'=>$authority,'drill'=>$drill,'pump'=>$pump,'depth'=>$depth,'tank'=>$tank,'plumbing'=>$plumbing,'pipe_rate'=>$pipe,'outlet_rate'=>setting_value($pdo,'outlet_rate',0),'subtotal'=>$subtotal,'tax'=>$tax,'total'=>$subtotal+$tax];
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['create_bill'])){
 try{
  $rid=(int)$_POST['request_id'];
  $q=$pdo->prepare("SELECT sr.*,c.client_id,c.category,c.name,c.branch_id FROM service_requests sr JOIN clients c ON c.client_id=sr.client_id WHERE sr.request_id=? AND sr.status='Pending'");$q->execute([$rid]);$r=$q->fetch();
  if(!$r)throw new Exception('Request not found, already billed, or not pending.');
  if(!can_access_branch((int)$r['branch_id']))throw new Exception('You cannot bill a client from another branch.');
  $charges=calculate_charges($pdo,$r);
  $items=[];$add=function($desc,$total,$qty=1)use(&$items){if((float)$total>0)$items[]=[$desc,(float)$total,(float)$qty,(float)$total];};
  $add('Survey fee',$charges['survey']);$add('Local authority fee',$charges['authority']);
  $add('Drilling downpayment - '.$r['drilling_type'],$charges['drill']);$add('Pump installation - '.$r['pump_type'],$charges['pump']);
  $add('Borehole depth charge',$charges['depth']);$add('Tank installation',$charges['tank']);
  if($charges['pipe_rate']>0)$add('Plumbing pipe '.$r['pipe_type'].' '.$r['pipe_diameter_inches'].' inch',$charges['pipe_rate']);
  if($charges['outlet_rate']>0 && (int)$r['outlets_count']>0)$add('Plumbing outlets',$charges['outlet_rate']*(int)$r['outlets_count']);
  $subtotal=$charges['subtotal'];$tax=$charges['tax'];$total=$charges['total'];
  $pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO bills(request_id,client_id,survey_fee,local_auth_fee,drilling_fee,pump_fee,depth_charge,tank_fee,plumbing_charge,subtotal_amount,tax_amount,total_payable) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
  $q->execute([$rid,$r['client_id'],$charges['survey'],$charges['authority'],$charges['drill'],$charges['pump'],$charges['depth'],$charges['tank'],$charges['plumbing'],$subtotal,$tax,$total]);$billId=(int)$pdo->lastInsertId();
  $qi=$pdo->prepare("INSERT INTO bill_items(bill_id,item_description,unit_price,quantity,total_price) VALUES(?,?,?,?,?)");
  foreach($items as $it)$qi->execute([$billId,$it[0],$it[1],$it[2],$it[3]]);
  $pdo->prepare("UPDATE service_requests SET status='Billed' WHERE request_id=?")->execute([$rid]);
  $pdo->commit();redirect('billing.php?bill='.$billId);
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$requestSql="SELECT sr.request_id,sr.request_date,sr.drilling_type,c.name,c.category,c.branch_id FROM service_requests sr JOIN clients c ON c.client_id=sr.client_id WHERE sr.status='Pending'";
$requestParams=[];
if(current_user()['role']==='Branch_Staff'){$requestSql.=" AND c.branch_id=?";$requestParams[]=(int)current_user()['branch_id'];}
$requestSql.=" ORDER BY sr.request_date";
$requestStmt=$pdo->prepare($requestSql);$requestStmt->execute($requestParams);$requests=$requestStmt->fetchAll();
$billId=(int)($_GET['bill']??0);$bill=null;$items=[];
if($billId){$q=$pdo->prepare("SELECT b.*,c.name,c.telephone,c.address,sr.request_id FROM bills b JOIN clients c ON c.client_id=b.client_id JOIN service_requests sr ON sr.request_id=b.request_id WHERE b.bill_id=?");$q->execute([$billId]);$bill=$q->fetch();if($bill && !can_access_branch((int)($pdo->query("SELECT branch_id FROM clients WHERE client_id=".(int)$bill['client_id'])->fetchColumn()))) { $bill=null; } if($bill){$q=$pdo->prepare("SELECT * FROM bill_items WHERE bill_id=?");$q->execute([$billId]);$items=$q->fetchAll();}}
$recentSql="SELECT b.bill_id,b.total_payable,b.tax_amount,b.status,b.created_at,c.name FROM bills b JOIN clients c ON c.client_id=b.client_id";
$recentParams=[];
if(current_user()['role']==='Branch_Staff'){$recentSql.=" WHERE c.branch_id=?";$recentParams[]=(int)current_user()['branch_id'];}
$recentSql.=" ORDER BY b.bill_id DESC LIMIT 30";
$recentStmt=$pdo->prepare($recentSql);$recentStmt->execute($recentParams);$recent=$recentStmt->fetchAll();
page_header('Billing and Computation');show_flash();?>
<h1>Billing and Computation</h1><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<?php if($bill):?><section class="panel printable"><div class="section-head"><div><h2>Invoice #<?=e($bill['bill_id'])?></h2><p><?=e($bill['created_at'])?></p></div><button class="btn no-print" onclick="window.print()">Print invoice</button></div><p><strong>Client:</strong> <?=e($bill['name'])?> · <?=e($bill['telephone'])?><br><strong>Address:</strong> <?=e($bill['address'])?></p><table><thead><tr><th>Description</th><th>Unit rate</th><th>Quantity</th><th>Total</th></tr></thead><tbody><?php foreach($items as $it):?><tr><td><?=e($it['item_description'])?></td><td><?=money($it['unit_price'])?></td><td><?=e($it['quantity'])?></td><td><?=money($it['total_price'])?></td></tr><?php endforeach;?></tbody></table><div class="totals"><p>Subtotal: <strong><?=money($bill['subtotal_amount'])?></strong></p><p>VAT (<?=e(setting_value($pdo,'tax_rate',16))?>%): <strong><?=money($bill['tax_amount'])?></strong></p><h2>Total payable: <?=money($bill['total_payable'])?></h2></div></section><?php endif;?>
<section class="panel"><h2>Generate bill from pending request</h2><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><select name="request_id" required><option value="">Select pending request</option><?php foreach($requests as $r):?><option value="<?=$r['request_id']?>">#<?=$r['request_id']?> · <?=e($r['name'])?> · <?=e($r['drilling_type'])?> · <?=e($r['request_date'])?></option><?php endforeach;?></select><button class="btn" name="create_bill" value="1">Calculate and issue bill</button></form><p class="muted">Charges are calculated from the current rate table. Each issued invoice stores a price snapshot; later rate changes do not change it.</p></section>
<section class="panel"><h2>Recent bills</h2><div class="table-wrap"><table><thead><tr><th>Bill</th><th>Client</th><th>Date</th><th>Tax</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($recent as $b):?><tr><td>#<?=e($b['bill_id'])?></td><td><?=e($b['name'])?></td><td><?=e($b['created_at'])?></td><td><?=money($b['tax_amount'])?></td><td><?=money($b['total_payable'])?></td><td><?=e($b['status'])?></td><td><a href="billing.php?bill=<?=$b['bill_id']?>">View</a></td></tr><?php endforeach;?></tbody></table></div></section>
<?php page_footer(); ?>
