<?php
require_once __DIR__ . '/config.php';

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_POST['csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
            http_response_code(419); exit('Invalid form token. Refresh the page and try again.');
        }
    }
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void {
    if (!current_user()) redirect('login.php');
    $last = (int)($_SESSION['last_activity'] ?? time());
    if (time() - $last > SESSION_TIMEOUT) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
        redirect('login.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}
function require_role(array $roles): void {
    require_login();
    if (!in_array(current_user()['role'], $roles, true)) {
        http_response_code(403); exit('You do not have permission to access this page.');
    }
}
function can_access_branch(int $branchId): bool {
    $u = current_user();
    return $u && ($u['role'] === 'Admin' || $u['role'] === 'Management' || (int)$u['branch_id'] === $branchId);
}
function money($n): string { return 'KES ' . number_format((float)$n, 2); }
function page_header(string $title): void {
    require_login();
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.e($title).' | '.e(APP_NAME).'</title><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/nav.css"><link rel="stylesheet" href="assets/ui.css"></head><body>';
    require __DIR__ . '/nav.php';
}
function page_footer(): void { echo '</main></div><footer>Uzima Borehole Drilling System</footer><script src="assets/app.js"></script><script src="assets/nav.js"></script><script src="assets/ui.js"></script></body></html>'; }
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = [$message,$type]; }
function show_flash(): void {
    if (!empty($_SESSION['flash'])) { [$m,$t] = $_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="alert '.e($t).'">'.e($m).'</div>'; }
}
function branch_scope_sql(string $column='c.branch_id'): array {
    $u=current_user();
    if ($u && $u['role']==='Branch_Staff') return [" AND $column = ?", [(int)$u['branch_id']]];
    return ['',[]];
}
