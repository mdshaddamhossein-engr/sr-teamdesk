<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/auth.php';
redirect_by_role();

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (!app_csrf_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        $statement = mysqli_prepare($con, 'SELECT u.user_id, u.employee_id, u.name, u.password_hash, u.role, u.status, e.status AS employee_status FROM users u LEFT JOIN employees e ON e.employee_id = u.employee_id WHERE u.email = ? LIMIT 1');
        if ($statement) {
            mysqli_stmt_bind_param($statement, 's', $email);
            mysqli_stmt_execute($statement);
            mysqli_stmt_bind_result($statement, $userId, $employeeId, $name, $passwordHash, $role, $accountStatus, $employeeStatus);
            if (mysqli_stmt_fetch($statement)
                && $accountStatus === 'active'
                && ($role === 'super_admin' || $employeeStatus === 'active')
                && password_verify($password, $passwordHash)) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$userId;
                $_SESSION['employee_id'] = $employeeId === null ? null : (int)$employeeId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;
                mysqli_stmt_close($statement);
                redirect_by_role();
            }
            mysqli_stmt_close($statement);
        }
        $error = 'Email or password is incorrect, or this account is inactive.';
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · SR TeamDesk</title><link rel="stylesheet" href="css/app.css"></head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR TeamDesk<small>PEOPLE OPERATIONS</small></span></a><a class="top-action" href="index.php">Public overview</a></header>
<main class="page-shell form-page auth-page"><div class="breadcrumbs"><a href="index.php">Overview</a><span>/</span><span>Sign in</span></div><section class="card form-card auth-card"><div class="card-heading"><div><span class="eyebrow">SECURE ACCESS</span><h2>Welcome back</h2></div><span class="step-pill">TEAMDESK</span></div><p class="auth-copy">Sign in with your work email. Your role opens the right workspace.</p><?php if (isset($_GET['registered'])): ?><div class="notice success" role="status">Your employee account is ready. Sign in to open your workspace.</div><?php endif; ?>
<?php if ($error !== ''): ?><div class="notice error" role="alert"><?php echo app_escape($error); ?></div><?php endif; ?>
<form method="post" class="employee-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><div class="field-grid"><label class="field field-wide"><span>Work email</span><input type="email" name="email" value="<?php echo app_escape($email); ?>" autocomplete="username" required></label><label class="field field-wide"><span>Password</span><span class="password-field"><input id="loginPassword" type="password" name="password" autocomplete="current-password" required><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="loginPassword" onclick="var p=document.getElementById('loginPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show);this.setAttribute('aria-label',show?'Hide password':'Show password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label></div><div class="form-footer"><a class="text-link" href="register.php">New employee? Create an account</a><button class="button button-primary" type="submit">Sign in</button></div></form></section></main>
<footer class="site-footer"><span>SR TeamDesk · Employee management</span><span>Role-based workspace access</span></footer></body></html>
