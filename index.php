<?php
require_once __DIR__ . '/auth.php'; require_login();
page_header('Home'); show_flash();
$u=current_user();
if ($u['role']==='Branch_Staff') {
 $q=$pdo->prepare("SELECT COUNT(*) FROM clients WHERE branch_id=?"); $q->execute([$u['branch_id']]); $clients=$q->fetchColumn();
 $q=$pdo->prepare("SELECT COUNT(*) FROM service_requests sr JOIN clients c ON c.client_id=sr.client_id WHERE c.branch_id=? AND sr.status='Pending'"); $q->execute([$u['branch_id']]); $pending=$q->fetchColumn();
} else {
 $clients=$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
 $pending=$pdo->query("SELECT COUNT(*) FROM service_requests WHERE status='Pending'")->fetchColumn();
}
if ($u['role']==='Branch_Staff') {
 $q=$pdo->prepare("SELECT COUNT(*) FROM bills b JOIN clients c ON c.client_id=b.client_id WHERE c.branch_id=? AND b.status IN ('Unpaid','Partial')"); $q->execute([$u['branch_id']]); $unpaid=$q->fetchColumn();
 $q=$pdo->prepare("SELECT COALESCE(SUM(p.amount_paid),0) FROM payments p JOIN bills b ON b.bill_id=p.bill_id JOIN clients c ON c.client_id=b.client_id WHERE c.branch_id=?"); $q->execute([$u['branch_id']]); $revenue=$q->fetchColumn();
} else {
 $unpaid=$pdo->query("SELECT COUNT(*) FROM bills WHERE status IN ('Unpaid','Partial')")->fetchColumn();
 $revenue=$pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();
}
?>
<h1>Welcome</h1><p class="muted">Welcome, <?=e($u['username'])?>. Use the navigation to manage company records.</p>
<div class="cards">
<div class="stat"><span>Registered clients</span><strong><?=number_format((int)$clients)?></strong></div>
<div class="stat"><span>Pending service requests</span><strong><?=number_format((int)$pending)?></strong></div>
<div class="stat"><span>Unpaid / partial bills</span><strong><?=number_format((int)$unpaid)?></strong></div>
<div class="stat"><span>Payments recorded</span><strong><?=money($revenue)?></strong></div>
</div>
<div class="panel"><h2>Quick actions</h2><div class="actions">
<?php if(in_array($u['role'],['Admin','Branch_Staff'],true)): ?><a class="btn" href="clients.php">Register / find client</a><a class="btn secondary" href="services.php">Record service request</a><?php endif; ?>
<?php if(in_array($u['role'],['Admin','Branch_Staff'],true)): ?><a class="btn" href="billing.php">Create a bill</a><a class="btn secondary" href="payments.php">Record payment</a><?php endif; ?>
<?php if(in_array($u['role'],['Admin','Management'],true)): ?><a class="btn secondary" href="reports.php">Open reports</a><?php endif; ?>
</div></div>
<div class="notice"><strong>Important:</strong> All seeded prices are placeholders set to KES 0.00. An administrator must enter approved company rates before generating bills. The system applies the 16% VAT rate specified in the project requirements.</div>
<?php page_footer(); ?>
