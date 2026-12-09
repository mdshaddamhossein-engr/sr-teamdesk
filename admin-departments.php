<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/auth.php';
require_super_admin();
$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_csrf_valid()) $error = 'Your session expired. Refresh the page and try again.';
    else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $departmentId = isset($_POST['department_id']) ? (int)$_POST['department_id'] : 0;
        if ($action === 'save') {
            $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
            $managerId = isset($_POST['manager_employee_id']) && $_POST['manager_employee_id'] !== '' ? (int)$_POST['manager_employee_id'] : null;
            if ($name === '') $error = 'Enter a department name.';
            elseif ($managerId !== null) {
                $check = mysqli_prepare($con, "SELECT e.employee_id FROM employees e JOIN users u ON u.employee_id=e.employee_id WHERE e.employee_id=? AND e.department_id=? AND u.role='department_manager' AND e.status='active' LIMIT 1");
                mysqli_stmt_bind_param($check, 'ii', $managerId, $departmentId);
                mysqli_stmt_execute($check);
                mysqli_stmt_store_result($check);
                $validManager = mysqli_stmt_num_rows($check) === 1;
                mysqli_stmt_close($check);
                if (!$validManager) $error = 'The manager must be an active manager in this department.';
            }
            if ($error === '') {
                mysqli_begin_transaction($con);
                if ($departmentId > 0) {
                    if ($managerId !== null) {
                        $clearOtherDepartments = mysqli_prepare($con, 'UPDATE departments SET manager_employee_id=NULL WHERE manager_employee_id=? AND department_id<>?');
                        mysqli_stmt_bind_param($clearOtherDepartments, 'ii', $managerId, $departmentId);
                        mysqli_stmt_execute($clearOtherDepartments);
                        mysqli_stmt_close($clearOtherDepartments);
                    }
                    $statement = mysqli_prepare($con, 'UPDATE departments SET name=?,manager_employee_id=? WHERE department_id=?');
                    mysqli_stmt_bind_param($statement, 'sii', $name, $managerId, $departmentId);
                    $saved = mysqli_stmt_execute($statement);
                } else {
                    $statement = mysqli_prepare($con, 'INSERT INTO departments (name) VALUES (?)');
                    mysqli_stmt_bind_param($statement, 's', $name);
                    $saved = mysqli_stmt_execute($statement);
                }
                if ($saved) mysqli_commit($con); else mysqli_rollback($con);
                $error = $saved ? '' : 'Could not save the department. Department names must be unique.';
                $notice = $saved ? 'Department saved.' : '';
                mysqli_stmt_close($statement);
            }
        } elseif ($action === 'delete' && $departmentId > 0) {
            $statement = mysqli_prepare($con, 'DELETE FROM departments WHERE department_id=?');
            mysqli_stmt_bind_param($statement, 'i', $departmentId);
            if (mysqli_stmt_execute($statement) && mysqli_stmt_affected_rows($statement) === 1) $notice = 'Department removed. Employee profiles are now unassigned.';
            else $error = 'Department could not be removed.';
            mysqli_stmt_close($statement);
        } else $error = 'Invalid department action.';
    }
}
$departments = array();
$result = mysqli_query($con, 'SELECT d.department_id,d.name,d.manager_employee_id,manager.name AS manager_name,COUNT(e.employee_id) AS employee_count FROM departments d LEFT JOIN employees e ON e.department_id=d.department_id LEFT JOIN employees manager ON manager.employee_id=d.manager_employee_id GROUP BY d.department_id,d.name,d.manager_employee_id,manager.name ORDER BY d.name');
if ($result) while ($row = mysqli_fetch_assoc($result)) $departments[] = $row;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Departments · Admin · SR TeamDesk</title><link rel="stylesheet" href="css/app.css"></head><body class="workspace-body"><div class="workspace-layout"><aside class="workspace-sidebar"><a class="brand" href="admin.php"><span class="brand-mark">SR</span><span>SR TeamDesk<small>SUPER ADMIN</small></span></a><div class="sidebar-label">WORKSPACE</div><nav class="sidebar-nav" aria-label="Admin workspace"><a class="sidebar-link" href="admin.php"><span>⌂</span>Dashboard</a><a class="sidebar-link" href="admin-employees.php"><span>♙</span>Employees</a><a class="sidebar-link active" href="admin-departments.php"><span>▦</span>Departments</a><a class="sidebar-link" href="select.php"><span>◎</span>Public directory</a></nav><div class="sidebar-bottom"><div class="sidebar-user"><span class="user-avatar"><?php echo app_escape(strtoupper(substr($_SESSION['user_name'],0,1))); ?></span><span><strong><?php echo app_escape($_SESSION['user_name']); ?></strong><small>Super administrator</small></span></div><a class="sidebar-signout" href="logout.php">Sign out</a></div></aside><main class="workspace-main"><header class="workspace-topbar"><div><span class="eyebrow">ORGANIZATION STRUCTURE</span><h1>Departments</h1></div><a class="button button-primary" href="#add-department">+ Add department</a></header>
<?php if ($notice !== ''): ?><div class="notice success" role="status"><?php echo app_escape($notice); ?></div><?php endif; ?><?php if ($error !== ''): ?><div class="notice error" role="alert"><?php echo app_escape($error); ?></div><?php endif; ?>
<section class="department-admin-grid"><?php foreach ($departments as $department): ?><article class="workspace-card department-admin-card"><div class="department-admin-top"><span class="department-icon">▦</span><span class="department-tag"><?php echo (int)$department['employee_count']; ?> employees</span></div><h2><?php echo app_escape($department['name']); ?></h2><p><?php echo $department['manager_name'] ? 'Managed by ' . app_escape($department['manager_name']) : 'No department manager assigned'; ?></p><details class="department-edit"><summary>Edit department</summary><form method="post" class="admin-edit-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="department_id" value="<?php echo (int)$department['department_id']; ?>"><label class="field"><span>Department name</span><input name="name" value="<?php echo app_escape($department['name']); ?>" required></label><label class="field"><span>Manager</span><select name="manager_employee_id"><option value="">No manager</option><?php $managers = mysqli_query($con, "SELECT e.employee_id,e.name FROM employees e JOIN users u ON u.employee_id=e.employee_id WHERE e.department_id=" . (int)$department['department_id'] . " AND e.status='active' AND u.role='department_manager' ORDER BY e.name"); if ($managers) while ($manager = mysqli_fetch_assoc($managers)): ?><option value="<?php echo (int)$manager['employee_id']; ?>" <?php echo (int)$department['manager_employee_id'] === (int)$manager['employee_id'] ? 'selected' : ''; ?>><?php echo app_escape($manager['name']); ?></option><?php endwhile; ?></select></label><button class="button button-primary" type="submit">Save department</button></form><form method="post" class="delete-form" onsubmit="return confirm('Delete this department? Its employees will become unassigned.')"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="department_id" value="<?php echo (int)$department['department_id']; ?>"><button class="text-danger" type="submit">Delete department</button></form></details></article><?php endforeach; ?><?php if (!$departments): ?><div class="workspace-card empty-state">No departments yet. Add a department to get started.</div><?php endif; ?></section>
<section class="workspace-card add-department-card" id="add-department"><div class="workspace-card-heading"><div><span class="eyebrow">GROW YOUR ORGANIZATION</span><h2>Add a department</h2></div></div><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?php echo app_escape(app_csrf_token()); ?>"><input type="hidden" name="action" value="save"><label class="field"><span>Department name</span><input name="name" placeholder="e.g. Customer Success" required></label><button class="button button-primary" type="submit">Create department</button></form></section></main></div></body></html>
