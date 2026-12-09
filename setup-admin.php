<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/auth.php';

$error = '';
$adminCountResult = mysqli_query($con, "SELECT COUNT(*) AS total FROM users WHERE role = 'super_admin'");
if (!$adminCountResult) {
    http_response_code(500);
        die('User table not found. Apply the database migration from sr-db.');
}
$adminCount = (int)mysqli_fetch_assoc($adminCountResult)['total'];
if ($adminCount > 0) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (!admin_csrf_is_valid()) {
        $error = 'Your session expired. Reload the page and try again.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
        $error = 'Enter a name, valid email, and password with at least 12 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $statement = mysqli_prepare($con, "INSERT INTO users (employee_id, name, email, password_hash, role, status) VALUES (NULL, ?, ?, ?, 'super_admin', 'active')");
        if ($statement) {
            mysqli_stmt_bind_param($statement, 'sss', $name, $email, $hash);
            if (mysqli_stmt_execute($statement)) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = mysqli_insert_id($con);
                $_SESSION['employee_id'] = null;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = 'super_admin';
                header('Location: admin.php');
                exit;
            }
            $error = 'The admin account could not be created. The email may already be in use.';
            mysqli_stmt_close($statement);
        } else {
            $error = 'Admin setup is temporarily unavailable.';
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Set up super admin · SR TeamDesk</title><link rel="stylesheet" href="css/app.css"></head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR TeamDesk<small>EMPLOYEE MANAGEMENT</small></span></a><a class="top-action" href="login.php">Admin sign in</a></header>
<main class="page-shell form-page"><div class="breadcrumbs"><a href="index.php">Overview</a><span>/</span><span>First super admin</span></div><section class="card form-card auth-card"><div class="card-heading"><div><span class="eyebrow">FIRST TIME SETUP</span><h2>Create the super admin account</h2></div><span class="step-pill">ONE TIME</span></div><p class="auth-copy">This page closes automatically after the first super administrator is created.</p>
<?php if ($error !== ''): ?><div class="notice error" role="alert"><?php echo admin_escape($error); ?></div><?php endif; ?>
<form method="post" class="employee-form"><input type="hidden" name="csrf_token" value="<?php echo admin_escape(admin_csrf_token()); ?>"><div class="field-grid"><label class="field field-wide"><span>Super admin name</span><input name="name" autocomplete="name" required></label><label class="field field-wide"><span>Email address</span><input type="email" name="email" autocomplete="email" required></label><label class="field field-wide"><span>Password <small>At least 12 characters</small></span><span class="password-field"><input id="setupPassword" type="password" name="password" autocomplete="new-password" minlength="12" required><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="setupPassword" onclick="var p=document.getElementById('setupPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show);this.setAttribute('aria-label',show?'Hide password':'Show password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label></div><div class="form-footer"><span>Choose a unique, strong password.</span><button class="button button-primary" type="submit">Create super admin account</button></div></form></section></main>
<footer class="site-footer"><span>SR TeamDesk · Employee management</span><span>Designed, Developed &amp; Maintained by SR StarSoft</span></footer></body></html>
