<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/auth.php';
require_employee();
$notice = '';
$error = '';
$employeeId = isset($_SESSION['employee_id']) ? (int)$_SESSION['employee_id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_csrf_valid()) $error = 'Your session expired. Refresh the page and try again.';
    else {
        $phone = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
        $address = trim(isset($_POST['address']) ? $_POST['address'] : '');
        $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $statement = mysqli_prepare($con, 'SELECT password_hash FROM users WHERE user_id=? AND employee_id=? LIMIT 1');
        mysqli_stmt_bind_param($statement, 'ii', $_SESSION['user_id'], $employeeId);
        mysqli_stmt_execute($statement);
        mysqli_stmt_bind_result($statement, $passwordHash);
        $hasAccount = mysqli_stmt_fetch($statement);
        mysqli_stmt_close($statement);
        if (!$hasAccount) $error = 'Your employee profile is not linked to this account.';
        elseif ($newPassword !== '' && (!password_verify($currentPassword, $passwordHash) || strlen($newPassword) < 12 || $newPassword !== $confirmPassword)) $error = 'Check your current password and confirm a new password with at least 12 characters.';
        else {
            mysqli_begin_transaction($con);
            $profileStatement = mysqli_prepare($con, 'UPDATE employees SET phone_number=?,address=? WHERE employee_id=?');
            mysqli_stmt_bind_param($profileStatement, 'ssi', $phone, $address, $employeeId);
            $saved = mysqli_stmt_execute($profileStatement);
            mysqli_stmt_close($profileStatement);
            if ($saved && $newPassword !== '') {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $passwordStatement = mysqli_prepare($con, 'UPDATE users SET password_hash=? WHERE user_id=?');
                mysqli_stmt_bind_param($passwordStatement, 'si', $newHash, $_SESSION['user_id']);
                $saved = mysqli_stmt_execute($passwordStatement);
                mysqli_stmt_close($passwordStatement);
            }
            if ($saved) { mysqli_commit($con); $notice = 'Your profile was updated.'; }
            else { mysqli_rollback($con); $error = 'Your profile could not be updated.'; }
        }
    }
}
$profileStatement = mysqli_prepare($con, 'SELECT name,email,phone_number,address FROM employees WHERE employee_id=? LIMIT 1');
mysqli_stmt_bind_param($profileStatement, 'i', $employeeId);
mysqli_stmt_execute($profileStatement);
mysqli_stmt_bind_result($profileStatement, $name, $email, $phone, $address);
$profileFound = mysqli_stmt_fetch($profileStatement);
mysqli_stmt_close($profileStatement);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>My profile · SR TeamDesk</title><link rel="stylesheet" href="css/app.css"></head><body class="workspace-body"><div class="workspace-layout"><aside class="workspace-sidebar employee-sidebar"><a class="brand" href="employee-dashboard.php"><span class="brand-mark">SR</span><span>SR TeamDesk<small>EMPLOYEE WORKSPACE</small></span></a><div class="sidebar-label">MY WORKSPACE</div><nav class="sidebar-nav" aria-label="Employee workspace"><a class="sidebar-link" href="employee-dashboard.php"><span>⌂</span>My overview</a><a class="sidebar-link active" href="employee-profile.php"><span>♙</span>My profile</a><a class="sidebar-link" href="select.php"><span>◎</span>Team directory</a><a class="sidebar-link" href="department.php"><span>▦</span>Departments</a></nav><div class="sidebar-bottom"><div class="sidebar-user"><span class="user-avatar"><?php echo app_escape(strtoupper(substr($_SESSION['user_name'],0,1))); ?></span><span><strong><?php echo app_escape($_SESSION['user_name']); ?></strong><small>Employee workspace</small></span></div><a class="sidebar-signout" href="logout.php">Sign out</a></div></aside><main class="workspace-main"><header class="workspace-topbar"><div><span class="eyebrow">ACCOUNT SETTINGS</span><h1>My profile</h1></div><a class="button button-secondary" href="employee-dashboard.php">Back to workspace</a></header><?php if ($notice): ?><div class="notice success" role="status"><?php echo app_escape($notice); ?></div><?php endif; ?><?php if ($error): ?><div class="notice error" role="alert"><?php echo app_escape($error); ?></div><?php endif; ?><?php if ($profileFound): ?><section class="workspace-card employee-settings-card"><div class="workspace-card-heading"><div><span class="eyebrow">PERSONAL DETAILS</span><h2>Keep your information current</h2></div></div><form method="post" class="employee-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><div class="field-grid"><label class="field"><span>Full name</span><input value="<?php echo app_escape($name); ?>" disabled></label><label class="field"><span>Work email</span><input type="email" value="<?php echo app_escape($email); ?>" disabled></label><label class="field"><span>Phone</span><input name="phone" value="<?php echo app_escape($phone); ?>" autocomplete="tel"></label><label class="field"><span>Address</span><input name="address" value="<?php echo app_escape($address); ?>" autocomplete="street-address"></label><div class="profile-password-heading field-wide"><span class="eyebrow">CHANGE PASSWORD</span><small>Leave password fields blank to keep your current password.</small></div><label class="field field-wide"><span>Current password</span><span class="password-field"><input id="currentPassword" type="password" name="current_password" autocomplete="current-password"><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="currentPassword" onclick="var p=document.getElementById('currentPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label><label class="field"><span>New password</span><span class="password-field"><input id="newPassword" type="password" name="new_password" minlength="12" autocomplete="new-password"><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="newPassword" onclick="var p=document.getElementById('newPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label><label class="field"><span>Confirm new password</span><span class="password-field"><input id="confirmNewPassword" type="password" name="confirm_password" minlength="12" autocomplete="new-password"><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="confirmNewPassword" onclick="var p=document.getElementById('confirmNewPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label></div><div class="form-footer"><span>Your work email and role are managed by an administrator.</span><button class="button button-primary" type="submit">Save profile</button></div></form></section><?php else: ?><section class="workspace-card empty-state">No employee profile is linked to this account. Contact your administrator.</section><?php endif; ?></main></div></body></html>
