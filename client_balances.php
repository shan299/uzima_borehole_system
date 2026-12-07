<?php
require_once __DIR__ . '/auth.php'; require_role(['Branch_Staff']);
$u=current_user();
$q=$pdo->prepare("SELECT c.client_id,c.name,c.telephone,b.bill_id,b.created_at,b.total_payable,b.status,COALESCE(SUM(p.amount_paid),0) paid,(b.total_payable-COALESCE(SUM(p.amount_paid),0)) balance FROM clients c JOIN bills b ON b.client_id=c.client_id LEFT JOIN payments p ON p.bill_id=b.bill_id WHERE c.branch_id=? GROUP BY b.bill_id ORDER BY c.name,b.created_at DESC");
$q->execute([(int)$u['branch_id']]); $rows=$q->fetchAll();
page_header('Client Balance Statements'); show_flash();
?>
<h1>Client Balance Statements</h1>
<p class="muted">This statement is limited to clients registered under your assigned branch.</p>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Client</th><th>Telephone</th><th>Bill</th><th>Date</th><th>Total (KES)</th><th>Paid (KES)</th><th>Balance (KES)</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?=e($r['name'])?></td><td><?=e($r['telephone'])?></td><td>#<?=e($r['bill_id'])?></td><td><?=e(date('d M Y',strtotime($r['created_at'])))?></td><td><?=money($r['total_payable'])?></td><td><?=money($r['paid'])?></td><td><strong><?=money(max(0,(float)$r['balance']))?></strong></td><td><?=e($r['status'])?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="8">No client bills are available for this branch.</td></tr><?php endif; ?></tbody></table></div><button class="btn secondary no-print" onclick="window.print()">Print statements</button></section>
<?php page_footer(); ?>
