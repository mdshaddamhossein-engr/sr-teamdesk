<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/auth.php';
require_super_admin();
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_csrf_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $employeeId = isset($_POST['employee_id']) ? (int)$_POST['employee_id'] : 0;
        if ($action === 'update' && $employeeId > 0) {
            $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
            $email = strtolower(trim(isset($_POST['email']) ? $_POST['email'] : ''));
            $phone = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
            $address = trim(isset($_POST['address']) ? $_POST['address'] : '');
            $departmentId = isset($_POST['department_id']) && $_POST['department_id'] !== '' ? (int)$_POST['department_id'] : null;
            $status = isset($_POST['status']) ? $_POST['status'] : '';
            $role = isset($_POST['role']) ? $_POST['role'] : 'employee';
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($status, array('active','inactive'), true) || !in_array($role, array('employee','department_manager'), true)) {
                $error = 'Check the employee details and selected access settings.';
            } else {
                mysqli_begin_transaction($con);
                $statement = mysqli_prepare($con, 'UPDATE employees SET name=?,email=?,department_id=?,phone_number=?,address=?,status=? WHERE employee_id=?');
                $departmentValue = $departmentId;
                mysqli_stmt_bind_param($statement, 'ssisssi', $name, $email, $departmentValue, $phone, $address, $status, $employeeId);
                $saved = mysqli_stmt_execute($statement);
                mysqli_stmt_close($statement);
                if ($saved) {
                    if ($role === 'department_manager' && $status === 'active' && $departmentValue !== null) {
                        $clearManagers = mysqli_prepare($con, 'UPDATE departments SET manager_employee_id=NULL WHERE manager_employee_id=? AND department_id<>?');
                        mysqli_stmt_bind_param($clearManagers, 'ii', $employeeId, $departmentValue);
                    } else {
                        $clearManagers = mysqli_prepare($con, 'UPDATE departments SET manager_employee_id=NULL WHERE manager_employee_id=?');
                        mysqli_stmt_bind_param($clearManagers, 'i', $employeeId);
                    }
                    mysqli_stmt_execute($clearManagers);
                    mysqli_stmt_close($clearManagers);
                    $account = mysqli_prepare($con, 'UPDATE users SET name=?,email=?,role=?,status=? WHERE employee_id=?');
                    mysqli_stmt_bind_param($account, 'ssssi', $name, $email, $role, $status, $employeeId);
                    $saved = mysqli_stmt_execute($account);
                    mysqli_stmt_close($account);
                    if ($saved) {
                        mysqli_commit($con);
                        $notice = 'Employee profile and access settings saved.';
                    } else {
                        mysqli_rollback($con);
                        $error = 'The email address is already used by another account.';
                    }
                } else {
                    mysqli_rollback($con);
                    $error = 'The profile could not be saved. Check for an email already in use.';
                }
            }
        } elseif ($action === 'create_login' && $employeeId > 0) {
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $role = isset($_POST['role']) ? $_POST['role'] : 'employee';
            if (strlen($password) < 12 || !in_array($role, array('employee','department_manager'), true)) {
                $error = 'Choose a valid role and a password with at least 12 characters.';
            } else {
                $profileStatement = mysqli_prepare($con, 'SELECT e.name,e.email,e.status FROM employees e LEFT JOIN users u ON u.employee_id=e.employee_id WHERE e.employee_id=? AND u.user_id IS NULL LIMIT 1');
                mysqli_stmt_bind_param($profileStatement, 'i', $employeeId);
                mysqli_stmt_execute($profileStatement);
                mysqli_stmt_bind_result($profileStatement, $profileName, $profileEmail, $profileStatus);
                if (mysqli_stmt_fetch($profileStatement)) {
                    mysqli_stmt_close($profileStatement);
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $account = mysqli_prepare($con, 'INSERT INTO users (employee_id,name,email,password_hash,role,status) VALUES (?,?,?,?,?,?)');
                    mysqli_stmt_bind_param($account, 'isssss', $employeeId, $profileName, $profileEmail, $hash, $role, $profileStatus);
                    if (mysqli_stmt_execute($account)) $notice = 'Employee login created.';
                    else $error = 'A login already exists for this email.';
                    mysqli_stmt_close($account);
                } else {
                    mysqli_stmt_close($profileStatement);
                    $error = 'This profile already has a login or could not be found.';
                }
            }
        } elseif ($action === 'delete' && $employeeId > 0) {
            $statement = mysqli_prepare($con, 'DELETE FROM employees WHERE employee_id=?');
            mysqli_stmt_bind_param($statement, 'i', $employeeId);
            if (mysqli_stmt_execute($statement) && mysqli_stmt_affected_rows($statement) === 1) $notice = 'Employee profile and linked login removed.';
            else $error = 'The employee profile could not be removed.';
            mysqli_stmt_close($statement);
        } else {
            $error = 'Invalid employee action.';
        }
    }
}

$departments = array();
$departmentResult = mysqli_query($con, 'SELECT department_id,name FROM departments ORDER BY name');
if ($departmentResult) while ($row = mysqli_fetch_assoc($departmentResult)) $departments[] = $row;
$employees = array();
$employeeResult = mysqli_query($con, 'SELECT e.employee_id,e.name,e.email,e.department_id,e.phone_number,e.address,e.status,d.name AS department_name,u.user_id,u.role AS account_role FROM employees e LEFT JOIN departments d ON d.department_id=e.department_id LEFT JOIN users u ON u.employee_id=e.employee_id ORDER BY e.name');
if ($employeeResult) while ($row = mysqli_fetch_assoc($employeeResult)) $employees[] = $row;
$unlinked = array();
foreach ($employees as $employee) if (empty($employee['user_id'])) $unlinked[] = $employee;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Employees · Admin · SR TeamDesk</title><link rel="stylesheet" href="css/app.css"></head><body class="workspace-body"><div class="workspace-layout"><aside class="workspace-sidebar"><a class="brand" href="admin.php"><span class="brand-mark">SR</span><span>SR TeamDesk<small>SUPER ADMIN</small></span></a><div class="sidebar-label">WORKSPACE</div><nav class="sidebar-nav" aria-label="Admin workspace"><a class="sidebar-link" href="admin.php"><span>⌂</span>Dashboard</a><a class="sidebar-link active" href="admin-employees.php"><span>♙</span>Employees</a><a class="sidebar-link" href="admin-departments.php"><span>▦</span>Departments</a><a class="sidebar-link" href="select.php"><span>◎</span>Public directory</a></nav><div class="sidebar-bottom"><div class="sidebar-user"><span class="user-avatar"><?php echo app_escape(strtoupper(substr($_SESSION['user_name'],0,1))); ?></span><span><strong><?php echo app_escape($_SESSION['user_name']); ?></strong><small>Super administrator</small></span></div><a class="sidebar-signout" href="logout.php">Sign out</a></div></aside><main class="workspace-main"><header class="workspace-topbar"><div><span class="eyebrow">PEOPLE OPERATIONS</span><h1>Employees</h1></div><a class="button button-primary" href="register.php">+ Register employee</a></header>
<?php if ($notice !== ''): ?><div class="notice success" role="status"><?php echo app_escape($notice); ?></div><?php endif; ?><?php if ($error !== ''): ?><div class="notice error" role="alert"><?php echo app_escape($error); ?></div><?php endif; ?>
<section class="workspace-card"><div class="workspace-card-heading"><div><span class="eyebrow">EMPLOYEE DIRECTORY</span><h2><?php echo count($employees); ?> employee profiles</h2></div><label class="search-box"><span aria-hidden="true">⌕</span><input id="employeeSearch" type="search" placeholder="Search employees..." aria-label="Search employees"></label></div><div class="table-wrap"><table class="data-table admin-table" id="employeeTable"><thead><tr><th>EMPLOYEE</th><th>DEPARTMENT</th><th>ROLE</th><th>STATUS</th><th>PROFILE ACTIONS</th></tr></thead><tbody><?php foreach ($employees as $employee): ?><tr><td><strong><?php echo app_escape($employee['name']); ?></strong><small class="table-subline"><?php echo app_escape($employee['email']); ?></small></td><td><?php echo app_escape($employee['department_name'] ?: 'Unassigned'); ?></td><td><?php echo !empty($employee['user_id']) ? ($employee['account_role'] === 'department_manager' ? 'Manager' : 'Employee') : 'No login'; ?></td><td><span class="status-pill status-<?php echo app_escape($employee['status']); ?>"><?php echo ucfirst(app_escape($employee['status'])); ?></span></td><td><details class="row-actions"><summary>Edit</summary><form method="post" class="admin-edit-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="employee_id" value="<?php echo (int)$employee['employee_id']; ?>"><label class="field"><span>Full name</span><input name="name" value="<?php echo app_escape($employee['name']); ?>" required></label><label class="field"><span>Email</span><input type="email" name="email" value="<?php echo app_escape($employee['email']); ?>" required></label><label class="field"><span>Phone</span><input name="phone" value="<?php echo app_escape($employee['phone_number']); ?>"></label><label class="field"><span>Address</span><input name="address" value="<?php echo app_escape($employee['address']); ?>"></label><label class="field"><span>Department</span><select name="department_id"><option value="">Unassigned</option><?php foreach ($departments as $department): ?><option value="<?php echo (int)$department['department_id']; ?>" <?php echo (int)$employee['department_id'] === (int)$department['department_id'] ? 'selected' : ''; ?>><?php echo app_escape($department['name']); ?></option><?php endforeach; ?></select></label><?php if (!empty($employee['user_id'])): ?><label class="field"><span>Role</span><select name="role"><option value="employee" <?php echo $employee['account_role'] === 'employee' ? 'selected' : ''; ?>>Employee</option><option value="department_manager" <?php echo $employee['account_role'] === 'department_manager' ? 'selected' : ''; ?>>Department manager</option></select></label><?php else: ?><input type="hidden" name="role" value="employee"><p class="subtle">Create a login below to enable employee access.</p><?php endif; ?><label class="field"><span>Profile status</span><select name="status"><option value="active" <?php echo $employee['status'] === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo $employee['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></label><button class="button button-primary" type="submit">Save employee</button></form><form method="post" class="delete-form" onsubmit="return confirm('Remove this employee profile and its login?')"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="employee_id" value="<?php echo (int)$employee['employee_id']; ?>"><button class="text-danger" type="submit">Remove profile</button></form></details></td></tr><?php endforeach; ?><?php if (!$employees): ?><tr><td class="empty-state" colspan="5">No employee profiles are registered yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php if ($unlinked): ?><section class="workspace-card" id="legacy-logins"><div class="workspace-card-heading"><div><span class="eyebrow">EXISTING PROFILES</span><h2>Create login access</h2></div><span class="step-pill"><?php echo count($unlinked); ?> WITHOUT LOGIN</span></div><p class="auth-copy">Link an account to a legacy employee profile so the employee can sign in.</p><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><input type="hidden" name="action" value="create_login"><label class="field"><span>Employee</span><select name="employee_id" required><?php foreach ($unlinked as $employee): ?><option value="<?php echo (int)$employee['employee_id']; ?>"><?php echo app_escape($employee['name'] . ' · ' . $employee['email']); ?></option><?php endforeach; ?></select></label><label class="field"><span>Role</span><select name="role"><option value="employee">Employee</option><option value="department_manager">Department manager</option></select></label><label class="field"><span>Temporary password <small>Minimum 12 characters</small></span><span class="password-field"><input id="legacyPassword" type="password" name="password" minlength="12" required><button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="legacyPassword" onclick="var p=document.getElementById('legacyPassword');var show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show);this.setAttribute('aria-label',show?'Hide password':'Show password')"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16"/></svg></button></span></label><button class="button button-primary" type="submit">Create login</button></form></section><?php endif; ?>
<section class="workspace-card" id="new-employee"><div class="workspace-card-heading"><div><span class="eyebrow">NEW TO THE ORGANIZATION</span><h2>Employee registration</h2></div><a class="text-link" href="register.php">Open registration page →</a></div><p class="auth-copy">Employees can create their own profile and secure login. New accounts become active immediately.</p></section></main></div><script>document.getElementById('employeeSearch').addEventListener('input',function(){var q=this.value.toLowerCase();document.querySelectorAll('#employeeTable tbody tr').forEach(function(row){row.hidden=row.textContent.toLowerCase().indexOf(q)===-1;});});</script></body></html>
