<?php
require_once __DIR__ . '/dbcon.php';
$employees = array();
$result = mysqli_query($con, 'SELECT e.employee_id, e.name, e.email, e.phone_number, e.address, e.img_url, d.name AS department_name FROM employees e LEFT JOIN department d ON d.department_id = e.department_id ORDER BY e.employee_id DESC');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $employees[] = $row;
    }
}
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function employee_photo($path) {
    if ($path === '') return 'sr-images/sr-no-image.png';
    if (strpos($path, '/') === false) return 'sr-images/' . rawurlencode($path);
    return implode('/', array_map('rawurlencode', explode('/', $path)));
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Employees · SR StaffDesk</title><link rel="stylesheet" href="css/app.css"></head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR StaffDesk<small>EMPLOYEE MANAGEMENT</small></span></a><nav class="topnav" aria-label="Main navigation"><a href="index.php">Overview</a><a href="login.php">Add employee</a><a class="active" href="select.php">Employees</a><a href="department.php">Departments</a></nav><a class="top-action" href="login.php">+ Add employee</a></header>
<main class="page-shell">
    <div class="breadcrumbs"><a href="index.php">Overview</a><span>/</span><span>Employees</span></div>
    <div class="page-heading"><div><span class="eyebrow">YOUR TEAM</span><h1>Employee directory</h1><p>Find the people and details you need, all in one place.</p></div><a class="button button-primary" href="login.php">+ Add employee</a></div>
    <section class="card directory-card">
        <div class="directory-toolbar"><div><strong><?php echo count($employees); ?></strong> team members <span class="subtle">· Updated as your team grows</span></div><label class="search-box"><span aria-hidden="true">⌕</span><input id="employeeSearch" type="search" placeholder="Search people..." aria-label="Search employees"></label></div>
        <div class="table-wrap"><table class="data-table" id="employeeTable"><thead><tr><th>EMPLOYEE</th><th>DEPARTMENT</th><th>PHONE</th><th>EMAIL</th><th>ADDRESS</th></tr></thead><tbody>
        <?php foreach ($employees as $employee): ?><tr>
            <td><div class="person-cell"><img class="avatar" src="<?php echo e(employee_photo($employee['img_url'])); ?>" alt="" onerror="this.src='sr-images/sr-no-image.png'"><span><strong><?php echo e($employee['name']); ?></strong><small>EMP-<?php echo str_pad((string)$employee['employee_id'], 4, '0', STR_PAD_LEFT); ?></small></span></div></td>
            <td><span class="department-tag"><?php echo e($employee['department_name'] !== null ? $employee['department_name'] : 'Unassigned'); ?></span></td><td><?php echo e($employee['phone_number']); ?></td><td><?php echo e($employee['email']); ?></td><td><?php echo e($employee['address']); ?></td>
        </tr><?php endforeach; ?>
        <?php if (!$employees): ?><tr><td class="empty-state" colspan="5">No employees yet. Add your first employee to get started.</td></tr><?php endif; ?>
        </tbody></table></div>
        <div class="empty-state" id="noMatches" hidden>No employees match that search.</div>
    </section>
</main>
<footer class="site-footer"><span>SR StaffDesk · Employee management</span><span>Designed, Developed &amp; Maintained by SR StarSoft</span></footer>
<script>
document.getElementById('employeeSearch').addEventListener('input', function () {
    var query = this.value.toLowerCase();
    var rows = document.querySelectorAll('#employeeTable tbody tr');
    var visible = 0;
    rows.forEach(function (row) { var match = row.textContent.toLowerCase().indexOf(query) !== -1; row.hidden = !match; if (match) visible++; });
    document.getElementById('noMatches').hidden = visible !== 0 || rows.length === 0;
});
</script>
</body></html>
