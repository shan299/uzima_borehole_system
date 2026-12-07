<?php
require_once __DIR__ . '/auth.php';require_role(['Admin']);verify_csrf();$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$name=trim($_POST['branch_name']??'');$loc=trim($_POST['location']??'');if($name===''||$loc==='')throw new Exception('Enter branch name and location.');$q=$pdo->prepare("INSERT INTO branches(branch_name,location) VALUES(?,?)");$q->execute([$name,$loc]);flash('Branch added.');redirect('branches.php');}catch(Throwable $e){$error=$e->getMessage();}
}
$rows=$pdo->query("SELECT b.*,COUNT(c.client_id) clients FROM branches b LEFT JOIN clients c ON c.branch_id=b.branch_id GROUP BY b.branch_id ORDER BY b.branch_name")->fetchAll();
page_header('User Management and Login');show_flash();?><h1>Branch management</h1><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form method="post" class="panel inline-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label>Branch name<input name="branch_name" required></label><label>Location<input name="location" required></label><button class="btn">Add branch</button></form>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Branch</th><th>Location</th><th>Registered clients</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['branch_name'])?></td><td><?=e($r['location'])?></td><td><?=e($r['clients'])?></td></tr><?php endforeach;?></tbody></table></div></section><?php page_footer();?>
