<?php
require_once __DIR__ . '/auth.php';
if (current_user()) redirect('index.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $stmt=$pdo->prepare("SELECT u.*, b.branch_name FROM users u LEFT JOIN branches b ON b.branch_id=u.branch_id WHERE username=? AND status='Active' LIMIT 1");
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user=$stmt->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user']=$user; $_SESSION['last_activity']=time();
        redirect('index.php');
    }
    $error='Invalid username or password, or the account is inactive.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | Uzima</title><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/ui.css"></head><body class="login-page"><form class="login-card" method="post">
<h1>Uzima Borehole</h1><p>Staff and management sign in</p>
<?php if(isset($_GET['timeout'])): ?><div class="alert warning">You were logged out after 15 minutes of inactivity.</div><?php endif; ?>
<?php if($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label>Username<input name="username" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button class="btn full">Sign in</button>
<small>Initial account: admin / ChangeMe123! — change it after login.</small>
</form><script src="assets/ui.js"></script></body></html>
