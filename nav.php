<?php
$navUser = current_user();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$navRole = $navUser['role'] ?? '';
$branchLabel = $navUser['branch_name'] ?? '';
function nav_link(string $file, string $label, string $current, string $icon = '•'): string {
    $active = basename($file) === $current ? ' active' : '';
    return '<a class="side-link'.$active.'" href="'.e($file).'" title="'.e($label).'" aria-label="'.e($label).'"><span class="nav-icon" aria-hidden="true">'.e($icon).'</span><span class="nav-label">'.e($label).'</span></a>';
}
?>
<header class="topbar">
  <a class="brand" href="index.php">Uzima Borehole Drilling System</a>
  <div class="top-user"><span><?=e($navUser['username'] ?? '')?> · <?=e(str_replace('_',' ',$navRole))?><?= $branchLabel ? ' · '.e($branchLabel) : '' ?></span><a href="logout.php">Logout</a></div>
  <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="true" aria-controls="side-navigation" title="Collapse navigation">
    <span class="toggle-glyph" aria-hidden="true">☰</span>
  </button>
</header>
<div class="app-shell" id="app-shell">
  <aside class="sidebar" id="side-navigation">
    <div class="sidebar-heading"><span class="nav-label">NAVIGATION</span><span class="nav-icon" aria-hidden="true">☷</span></div>
    <?=nav_link('index.php','Dashboard',$currentPage,'⌂')?>
    <?php if ($navRole === 'Admin'): ?>
      <div class="nav-group <?=in_array($currentPage,['users.php','branches.php'],true)?'open':''?>">
        <a class="side-link group-link <?=in_array($currentPage,['users.php','branches.php'],true)?'active':''?>" href="users.php" title="User Management and Login" aria-label="User Management and Login"><span class="nav-icon" aria-hidden="true">♙</span><span class="nav-label">User Management and Login</span><span class="group-chevron" aria-hidden="true">⌄</span></a>
        <div class="sub-links"><?=nav_link('users.php','User Accounts',$currentPage,'◦')?><?=nav_link('branches.php','Branch Management',$currentPage,'◦')?></div>
      </div>
    <?php endif; ?>
    <?php if (in_array($navRole,['Admin','Branch_Staff'],true)): ?>
      <?=nav_link('clients.php','Client Registration',$currentPage,'♧')?>
      <?=nav_link('services.php','Service Registration',$currentPage,'⚒')?>
      <div class="nav-group <?=in_array($currentPage,['billing.php','admin_rates.php'],true)?'open':''?>">
        <a class="side-link group-link <?=in_array($currentPage,['billing.php','admin_rates.php'],true)?'active':''?>" href="billing.php" title="Billing and Computation" aria-label="Billing and Computation"><span class="nav-icon" aria-hidden="true">▤</span><span class="nav-label">Billing and Computation</span><span class="group-chevron" aria-hidden="true">⌄</span></a>
        <div class="sub-links">
          <?=nav_link('billing.php','Create / View Bills',$currentPage,'◦')?>
          <?php if ($navRole === 'Admin') echo nav_link('admin_rates.php','Admin Rates Maintenance',$currentPage,'◦'); ?>
        </div>
      </div>
      <?=nav_link('payments.php','Payment Recording',$currentPage,'▣')?>
      <?php if ($navRole === 'Branch_Staff') echo nav_link('client_balances.php','Client Balance Statements',$currentPage,'≡'); ?>
    <?php endif; ?>
    <?php if (in_array($navRole,['Admin','Management'],true)): ?>
      <?=nav_link('reports.php',$navRole==='Management'?'Consolidated Reports':'Reporting',$currentPage,'▥')?>
    <?php endif; ?>
    <div class="sidebar-bottom"><small class="nav-label">Uzima Borehole System</small><span class="nav-icon" aria-hidden="true">U</span></div>
  </aside>
  <main class="main-content" id="main-content">
