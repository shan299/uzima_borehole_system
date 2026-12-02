<?php
require_once __DIR__ . '/auth.php';
require_role(['Admin']);
verify_csrf();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'create' || $action === 'update') {
            $id = (int)($_POST['user_id'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $role = $_POST['role'] ?? '';
            $branch = ($_POST['branch_id'] ?? '') !== '' ? (int)$_POST['branch_id'] : null;

            if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
                throw new Exception('Username must be 3–60 characters and contain only letters, numbers, dots, underscores or hyphens.');
            }
            if (!in_array($role, ['Admin', 'Branch_Staff', 'Management'], true)) {
                throw new Exception('Select a valid user role.');
            }
            if ($role === 'Branch_Staff' && !$branch) {
                throw new Exception('Branch Staff must be assigned to a branch.');
            }
            if ($role !== 'Branch_Staff') $branch = null;

            if ($action === 'create') {
                if (strlen($password) < 10) throw new Exception('Password must be at least 10 characters.');
                $q = $pdo->prepare('INSERT INTO users (username,password_hash,role,branch_id) VALUES (?,?,?,?)');
                $q->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $branch]);
                flash('User account created successfully.');
            } else {
                if ($id < 1) throw new Exception('Invalid user account.');
                if ($password !== '' && strlen($password) < 10) throw new Exception('A new password must be at least 10 characters.');
                $q = $pdo->prepare('SELECT user_id, role, status FROM users WHERE user_id = ?');
                $q->execute([$id]);
                $existing = $q->fetch();
                if (!$existing) throw new Exception('The account could not be found.');
                if ($id === (int)current_user()['user_id'] && $role !== 'Admin') {
                    throw new Exception('You cannot change your own Administrator role. Another Administrator can update it if required.');
                }

                if ($existing['role'] === 'Admin' && $existing['status'] === 'Active' && ($role !== 'Admin')) {
                    $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='Admin' AND status='Active'")->fetchColumn();
                    if ($count <= 1) throw new Exception('You cannot change the role of the last active Administrator.');
                }

                if ($password !== '') {
                    $q = $pdo->prepare('UPDATE users SET username=?, password_hash=?, role=?, branch_id=? WHERE user_id=?');
                    $q->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $branch, $id]);
                } else {
                    $q = $pdo->prepare('UPDATE users SET username=?, role=?, branch_id=? WHERE user_id=?');
                    $q->execute([$username, $role, $branch, $id]);
                }
                if ((int)current_user()['user_id'] === $id) {
                    $_SESSION['user']['username'] = $username;
                    $_SESSION['user']['role'] = $role;
                    $_SESSION['user']['branch_id'] = $branch;
                }
                flash('User account updated successfully.');
            }
            redirect('users.php');
        }

        if ($action === 'status') {
            $id = (int)($_POST['user_id'] ?? 0);
            $status = ($_POST['status'] ?? '') === 'Active' ? 'Active' : 'Inactive';
            if ($id === (int)current_user()['user_id'] && $status === 'Inactive') {
                throw new Exception('You cannot deactivate your own account.');
            }
            $q = $pdo->prepare('SELECT role,status FROM users WHERE user_id=?');
            $q->execute([$id]);
            $target = $q->fetch();
            if (!$target) throw new Exception('The account could not be found.');
            if ($target['role'] === 'Admin' && $target['status'] === 'Active' && $status === 'Inactive') {
                $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='Admin' AND status='Active'")->fetchColumn();
                if ($count <= 1) throw new Exception('You cannot deactivate the last active Administrator.');
            }
            $pdo->prepare('UPDATE users SET status=? WHERE user_id=?')->execute([$status, $id]);
            flash('Account status updated.');
            redirect('users.php');
        }

        if ($action === 'delete') {
            $id = (int)($_POST['user_id'] ?? 0);
            if ($id < 1) throw new Exception('Invalid user account.');
            if ($id === (int)current_user()['user_id']) throw new Exception('You cannot delete the account you are currently using.');
            $q = $pdo->prepare('SELECT role,status FROM users WHERE user_id=?');
            $q->execute([$id]);
            $target = $q->fetch();
            if (!$target) throw new Exception('The account could not be found.');
            if ($target['role'] === 'Admin' && $target['status'] === 'Active') {
                $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='Admin' AND status='Active'")->fetchColumn();
                if ($count <= 1) throw new Exception('You cannot delete the last active Administrator. Create another active Administrator first.');
            }
            $q = $pdo->prepare('DELETE FROM users WHERE user_id=?');
            $q->execute([$id]);
            flash('User account deleted. Historical payment records have been retained.');
            redirect('users.php');
        }
        throw new Exception('Unknown account action.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') $error = 'That username is already in use. Choose another username.';
        else $error = 'The account change could not be completed. Please check the details and try again.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$branches = $pdo->query('SELECT * FROM branches ORDER BY branch_name')->fetchAll();
$users = $pdo->query('SELECT u.*,b.branch_name FROM users u LEFT JOIN branches b ON b.branch_id=u.branch_id ORDER BY u.user_id')->fetchAll();
page_header('User Management and Login');
show_flash();
?>
<h1>User Management and Login</h1>
<p class="muted">Create, update, deactivate or delete user accounts. Leave the password field blank when updating an account if its password should remain unchanged.</p>
<?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
<form method="post" class="panel grid-form">
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <input type="hidden" name="action" value="create">
  <label>Username<input name="username" required minlength="3" maxlength="60" autocomplete="off"></label>
  <label>Temporary password<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
  <label>Role<select name="role" required><?php foreach (['Admin','Branch_Staff','Management'] as $r): ?><option value="<?=e($r)?>"><?=e($r === 'Branch_Staff' ? 'Branch Staff' : $r)?></option><?php endforeach; ?></select></label>
  <label>Branch (required for Branch Staff)<select name="branch_id"><option value="">Not assigned</option><?php foreach ($branches as $b): ?><option value="<?=$b['branch_id']?>"><?=e($b['branch_name'])?></option><?php endforeach; ?></select></label>
  <div class="span-all"><button class="btn">Create account</button></div>
</form>
<section class="panel">
  <h2>Existing accounts</h2>
  <p class="muted">To change a password, enter a new password in that account's form. A blank password keeps the current password.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Account details</th><th>Role and branch</th><th>Status</th><th>Update account</th><th>Account actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $r): ?>
      <tr>
        <td><strong><?=e($r['username'])?></strong><br><small>Account #<?=e($r['user_id'])?></small></td>
        <td><?=e($r['role'] === 'Branch_Staff' ? 'Branch Staff' : $r['role'])?><br><small><?=e($r['branch_name'] ?? 'No branch assigned')?></small></td>
        <td><?=e($r['status'])?></td>
        <td>
          <form method="post" class="stack-form">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" value="<?=$r['user_id']?>">
            <label>Username<input name="username" value="<?=e($r['username'])?>" required minlength="3" maxlength="60"></label>
            <label>New password <small>(optional)</small><input type="password" name="password" minlength="10" autocomplete="new-password" placeholder="Leave blank to keep current"></label>
            <label>Role<select name="role"><?php foreach (['Admin','Branch_Staff','Management'] as $v): ?><option value="<?=e($v)?>" <?=$r['role']===$v?'selected':''?>><?=e($v === 'Branch_Staff' ? 'Branch Staff' : $v)?></option><?php endforeach; ?></select></label>
            <label>Branch<select name="branch_id"><option value="">Not assigned</option><?php foreach ($branches as $b): ?><option value="<?=$b['branch_id']?>" <?=((int)$r['branch_id']===(int)$b['branch_id'])?'selected':''?>><?=e($b['branch_name'])?></option><?php endforeach; ?></select></label>
            <button class="btn small">Save changes</button>
          </form>
        </td>
        <td>
          <form method="post" class="inline-form">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="user_id" value="<?=$r['user_id']?>">
            <select name="status"><option value="Active" <?=$r['status']==='Active'?'selected':''?>>Active</option><option value="Inactive" <?=$r['status']==='Inactive'?'selected':''?>>Inactive</option></select>
            <button class="btn small secondary">Set status</button>
          </form>
          <?php if ((int)$r['user_id'] !== (int)current_user()['user_id']): ?>
          <form method="post" class="inline-form" onsubmit="return confirm('Delete this user account? This cannot be undone.');">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?=$r['user_id']?>">
            <button class="btn small danger">Delete account</button>
          </form>
          <?php else: ?><small>Current account</small><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_footer(); ?>
