<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/auth.php';
if (!empty($_SESSION['user_id'])) redirect_by_role();

$error = '';
$departments = array();
$departmentResult = mysqli_query($con, 'SELECT department_id, name FROM departments ORDER BY name');
if ($departmentResult) while ($row = mysqli_fetch_assoc($departmentResult)) $departments[] = $row;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $email = strtolower(trim(isset($_POST['email']) ? $_POST['email'] : ''));
    $departmentId = isset($_POST['department_id']) && ctype_digit((string)$_POST['department_id']) ? (int)$_POST['department_id'] : 0;
    $phone = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
    $address = trim(isset($_POST['address']) ? $_POST['address'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmation = isset($_POST['password_confirmation']) ? $_POST['password_confirmation'] : '';
    $imagePath = '';

    if (!app_csrf_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $departmentId < 1 || $phone === '' || $address === '') {
        $error = 'Complete all required fields with a valid email address.';
    } elseif (strlen($password) < 8 || $password !== $confirmation) {
        $error = $password !== $confirmation ? 'The passwords do not match.' : 'Use a password with at least 8 characters.';
    } else {
        $emailCheck = mysqli_prepare($con, 'SELECT 1 FROM users WHERE email = ? UNION SELECT 1 FROM employees WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($emailCheck, 'ss', $email, $email);
        mysqli_stmt_execute($emailCheck);
        mysqli_stmt_store_result($emailCheck);
        $emailExists = mysqli_stmt_num_rows($emailCheck) > 0;
        mysqli_stmt_close($emailCheck);
        if ($emailExists) {
            $error = 'An account with this email already exists. Sign in or use another email.';
        }
        $departmentCheck = mysqli_prepare($con, 'SELECT department_id FROM departments WHERE department_id = ? LIMIT 1');
        mysqli_stmt_bind_param($departmentCheck, 'i', $departmentId);
        mysqli_stmt_execute($departmentCheck);
        mysqli_stmt_store_result($departmentCheck);
        $departmentExists = mysqli_stmt_num_rows($departmentCheck) === 1;
        mysqli_stmt_close($departmentCheck);
        if ($error !== '') {
            // Keep the submitted fields and show the validation message.
        } elseif (!$departmentExists) {
            $error = 'Choose an available department.';
        } elseif (isset($_FILES['img']) && $_FILES['img']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['img']['error'] !== UPLOAD_ERR_OK || $_FILES['img']['size'] > 3 * 1024 * 1024) {
                $error = 'Choose a profile photo smaller than 3 MB.';
            } else {
                $imageInfo = @getimagesize($_FILES['img']['tmp_name']);
                $allowedTypes = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
                if (!$imageInfo || !isset($allowedTypes[$imageInfo[2]])) {
                    $error = 'Use a JPG, PNG, GIF, or WebP photo.';
                } else {
                    $uploadDirectory = __DIR__ . '/uploads';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
                        $error = 'The photo folder could not be created.';
                    } else {
                        $fileName = bin2hex(random_bytes(12)) . '.' . $allowedTypes[$imageInfo[2]];
                        if (!move_uploaded_file($_FILES['img']['tmp_name'], $uploadDirectory . '/' . $fileName)) {
                            $error = 'The photo could not be saved.';
                        } else {
                            $imagePath = 'uploads/' . $fileName;
                        }
                    }
                }
            }
        }
    }

    if ($error === '') {
        mysqli_begin_transaction($con);
        $employeeStatement = mysqli_prepare($con, "INSERT INTO employees (name,email,department_id,phone_number,address,img_url,status) VALUES (?,?,?,?,?,?, 'active')");
        if ($employeeStatement) {
            mysqli_stmt_bind_param($employeeStatement, 'ssisss', $name, $email, $departmentId, $phone, $address, $imagePath);
            if (mysqli_stmt_execute($employeeStatement)) {
                $employeeId = mysqli_insert_id($con);
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $userStatement = mysqli_prepare($con, "INSERT INTO users (employee_id,name,email,password_hash,role,status) VALUES (?,?,?,?,'employee','active')");
                if ($userStatement) {
                    mysqli_stmt_bind_param($userStatement, 'isss', $employeeId, $name, $email, $hash);
                    if (mysqli_stmt_execute($userStatement) && mysqli_commit($con)) {
                        mysqli_stmt_close($userStatement);
                        mysqli_stmt_close($employeeStatement);
                        header('Location: login.php?registered=1');
                        exit;
                    }
                    mysqli_stmt_close($userStatement);
                }
            }
            mysqli_stmt_close($employeeStatement);
        }
        mysqli_rollback($con);
        if ($imagePath !== '' && is_file(__DIR__ . '/' . $imagePath)) unlink(__DIR__ . '/' . $imagePath);
        $error = 'That email may already be registered, or the account could not be saved.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Employee registration · SR TeamDesk</title><link rel="stylesheet" href="css/app.css"></head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR TeamDesk<small>EMPLOYEE REGISTRATION</small></span></a><a class="top-action" href="login.php">Sign in</a></header>
<main class="page-shell form-page"><div class="breadcrumbs"><a href="index.php">Overview</a><span>/</span><span>Employee registration</span></div><section class="card form-card registration-card"><div class="card-heading"><div><span class="eyebrow">JOIN THE TEAM</span><h2>Create your employee account</h2></div><span class="step-pill">EMPLOYEE</span></div><p class="auth-copy">Your profile and login are created together. You can sign in as soon as registration is complete.</p>
<?php if ($error !== ''): ?><div class="notice error" role="alert"><?php echo app_escape($error); ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="employee-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><div class="field-grid"><label class="field"><span>Full name</span><input name="name" value="<?php echo app_escape(isset($name) ? $name : ''); ?>" autocomplete="name" required></label><label class="field"><span>Work email</span><input type="email" name="email" value="<?php echo app_escape(isset($email) ? $email : ''); ?>" autocomplete="email" required></label><label class="field"><span>Department</span><select name="department_id" required><option value="">Choose a department</option><?php foreach ($departments as $department): ?><option value="<?php echo app_escape($department['department_id']); ?>" <?php echo isset($departmentId) && $departmentId === $department['department_id'] ? 'selected' : ''; ?>><?php echo app_escape($department['name']); ?></option><?php endforeach; ?></select></label><label class="field"><span>Phone</span><input type="tel" name="phone" value="<?php echo app_escape(isset($phone) ? $phone : ''); ?>" autocomplete="tel" required></label><label class="field field-wide"><span>Address</span><input name="address" value="<?php echo app_escape(isset($address) ? $address : ''); ?>" autocomplete="street-address" required></label><label class="field field-wide"><span>Profile photo <small>Optional · max 3 MB</small></span><input class="file-input" type="file" name="img" accept="image/jpeg,image/png,image/gif,image/webp"></label><label class="field field-wide"><span>Password <small>At least 8 characters</small></span><span class="password-field"><input id="registerPassword" type="password" name="password" autocomplete="new-password" minlength="8" required><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="registerPassword" onclick="var p=document.getElementById('registerPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show);this.setAttribute('aria-label',show?'Hide password':'Show password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label><label class="field field-wide"><span>Confirm password</span><span class="password-field"><input id="confirmPassword" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="confirmPassword" onclick="var p=document.getElementById('confirmPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show);this.setAttribute('aria-label',show?'Hide password':'Show password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label></div><div class="form-footer"><span>Your login role will be employee.</span><button class="button button-primary" type="submit">Create account</button></div></form></section></main>
<footer class="site-footer"><span>SR TeamDesk · Employee management</span><span>Secure employee access</span></footer></body></html>
