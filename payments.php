<?php
require_once __DIR__ . '/auth.php'; require_role(['Admin','Branch_Staff']); verify_csrf();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $bill=(int)$_POST['bill_id'];$amount=round((float)$_POST['amount_paid'],2);
  if($amount<=0)throw new Exception('Payment amount must be greater than zero.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT b.*,COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.bill_id=b.bill_id),0) paid FROM bills b WHERE bill_id=? FOR UPDATE");$q->execute([$bill]);$b=$q->fetch();
  if(!$b)throw new Exception('Bill not found.');
  $branchCheck=$pdo->prepare("SELECT branch_id FROM clients WHERE client_id=?");$branchCheck->execute([$b['client_id']]);
  if(!can_access_branch((int)$branchCheck->fetchColumn()))throw new Exception('You cannot record payments for another branch.');
  $balance=round((float)$b['total_payable']-(float)$b['paid'],2);
  if($amount>$balance)throw new Exception('Payment exceeds the outstanding balance of '.money($balance).'.');
  $newBalance=round($balance-$amount,2);
  $q=$pdo->prepare("INSERT INTO payments(bill_id,amount_paid,payment_date,payment_method,reference_no,remaining_balance,recorded_by) VALUES(?,?,?,?,?,?,?)");
  $q->execute([$bill,$amount,$_POST['payment_date'],$_POST['payment_method'],trim($_POST['reference_no']??''),$newBalance,current_user()['user_id']]);
  $status=$newBalance<=0?'Paid': 'Partial';$pdo->prepare("UPDATE bills SET status=? WHERE bill_id=?")->execute([$status,$bill]);
  $pdo->commit();redirect('payments.php?receipt='.(int)$pdo->lastInsertId());
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$billSql="SELECT b.bill_id,b.total_payable,c.name,c.branch_id,COALESCE(SUM(p.amount_paid),0) paid FROM bills b JOIN clients c ON c.client_id=b.client_id LEFT JOIN payments p ON p.bill_id=b.bill_id";
$billParams=[];
if(current_user()['role']==='Branch_Staff'){$billSql.=" WHERE c.branch_id=?";$billParams[]=(int)current_user()['branch_id'];}
$billSql.=" GROUP BY b.bill_id ORDER BY b.bill_id DESC";
$billStmt=$pdo->prepare($billSql);$billStmt->execute($billParams);$bills=$billStmt->fetchAll();
$receipt=(int)($_GET['receipt']??0);$rec=null;if($receipt){$q=$pdo->prepare("SELECT p.*,b.total_payable,c.name,c.telephone,c.branch_id,u.username FROM payments p JOIN bills b ON b.bill_id=p.bill_id JOIN clients c ON c.client_id=b.client_id LEFT JOIN users u ON u.user_id=p.recorded_by WHERE p.payment_id=?");$q->execute([$receipt]);$rec=$q->fetch();if($rec && !can_access_branch((int)$rec['branch_id'])){$rec=null;}}
page_header('Payment Recording');show_flash();?>
<h1>Payment Recording</h1><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<?php if($rec):?><section class="panel printable"><div class="section-head"><h2>Payment receipt #<?=e($rec['payment_id'])?></h2><button class="btn no-print" onclick="window.print()">Print receipt</button></div><p><strong>Client:</strong> <?=e($rec['name'])?> (<?=e($rec['telephone'])?>)</p><p><strong>Bill:</strong> #<?=e($rec['bill_id'])?></p><p><strong>Payment date:</strong> <?=e($rec['payment_date'])?></p><p><strong>Method:</strong> <?=e($rec['payment_method'])?></p><p><strong>Reference:</strong> <?=e($rec['reference_no'])?></p><h2>Amount received: <?=money($rec['amount_paid'])?></h2><p>Remaining balance after payment: <strong><?=money($rec['remaining_balance'])?></strong></p><small>Recorded by <?=e($rec['username'] ?? 'Deleted account')?></small></section><?php endif;?>
<section class="panel"><form method="post" class="grid-form" data-validate><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label class="span-all">Bill<select name="bill_id" required><option value="">Select bill</option><?php foreach($bills as $b):$bal=max(0,(float)$b['total_payable']-(float)$b['paid']);if($bal<=0)continue;?><option value="<?=$b['bill_id']?>">#<?=$b['bill_id']?> · <?=e($b['name'])?> · Balance <?=money($bal)?></option><?php endforeach;?></select></label>
<label>Amount paid (KES)<input type="number" name="amount_paid" min="0.01" step="0.01" required></label><label>Payment date<input type="date" name="payment_date" value="<?=date('Y-m-d')?>" required></label>
<label>Payment method<select name="payment_method" required><?php foreach(['Cash','Bank Transfer','Mobile Money'] as $v):?><option><?=e($v)?></option><?php endforeach;?></select></label><label>Reference number<input name="reference_no" maxlength="100"></label>
<div class="span-all"><button class="btn">Save payment and create receipt</button></div></form></section>
<?php page_footer(); ?>
