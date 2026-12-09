<?php
require_once __DIR__ . '/dbcon.php';
$employeeCount = 0;
$departmentCount = 0;
$latestEmployees = array();
$countResult = mysqli_query($con, 'SELECT COUNT(*) AS total FROM employees');
if ($countResult) $employeeCount = (int)mysqli_fetch_assoc($countResult)['total'];
$departmentResult = mysqli_query($con, 'SELECT COUNT(*) AS total FROM department');
if ($departmentResult) $departmentCount = (int)mysqli_fetch_assoc($departmentResult)['total'];
$latestResult = mysqli_query($con, 'SELECT e.employee_id, e.name, e.email, e.img_url, d.name AS department_name FROM employees e LEFT JOIN department d ON d.department_id = e.department_id ORDER BY e.employee_id DESC LIMIT 4');
if ($latestResult) { while ($row = mysqli_fetch_assoc($latestResult)) $latestEmployees[] = $row; }
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function employee_photo($path) {
    if ($path === '') return 'sr-images/sr-no-image.png';
    if (strpos($path, '/') === false) return 'sr-images/' . rawurlencode($path);
    return implode('/', array_map('rawurlencode', explode('/', $path)));
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Overview · SR StaffDesk</title><link rel="stylesheet" href="css/app.css"></head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR StaffDesk<small>EMPLOYEE MANAGEMENT</small></span></a><nav class="topnav" aria-label="Main navigation"><a class="active" href="index.php">Overview</a><a href="login.php">Add employee</a><a href="select.php">Employees</a><a href="department.php">Departments</a></nav><a class="top-action" href="login.php">+ Add employee</a></header>
<main class="page-shell dashboard-shell">
    <section class="welcome-banner"><div><span class="eyebrow light-eyebrow">YOUR PEOPLE, AT A GLANCE</span><h1>A good team starts<br>with knowing your people.</h1><p>A calm, simple space to keep employee information together.</p><a class="button button-white" href="login.php">Add a team member <span aria-hidden="true">→</span></a></div><div class="banner-art" aria-hidden="true"><span class="art-orbit orbit-one"></span><span class="art-orbit orbit-two"></span><span class="art-leaf">✦</span><span class="art-dot dot-one"></span><span class="art-dot dot-two"></span></div></section>
    <section class="stats-grid" aria-label="Directory summary"><article class="card stat-card"><span class="stat-icon">♧</span><span class="stat-label">TOTAL EMPLOYEES</span><strong><?php echo $employeeCount; ?></strong><span class="stat-foot">People in your directory</span></article><article class="card stat-card"><span class="stat-icon stat-icon-soft">▦</span><span class="stat-label">DEPARTMENTS</span><strong><?php echo $departmentCount; ?></strong><span class="stat-foot">Teams across the organization</span></article><article class="card stat-card stat-action-card"><span class="stat-icon stat-icon-soft">＋</span><span class="stat-label">GROWING YOUR TEAM?</span><strong class="action-stat-title">Add someone new</strong><a class="text-link" href="login.php">Start a registration <span aria-hidden="true">→</span></a></article></section>
    <section class="card recent-card"><div class="section-heading"><div><span class="eyebrow">THE PEOPLE BEHIND THE WORK</span><h2>Recently added</h2></div><a class="text-link" href="select.php">View all employees <span aria-hidden="true">→</span></a></div>
        <?php if ($latestEmployees): ?><div class="recent-list"><?php foreach ($latestEmployees as $employee): ?><a class="recent-person" href="select.php"><img class="avatar" src="<?php echo e(employee_photo($employee['img_url'])); ?>" alt="" onerror="this.src='sr-images/sr-no-image.png'"><span class="recent-person-info"><strong><?php echo e($employee['name']); ?></strong><small><?php echo e($employee['department_name'] !== null ? $employee['department_name'] : 'Unassigned'); ?></small></span><span class="recent-email"><?php echo e($employee['email']); ?></span><span class="recent-arrow" aria-hidden="true">↗</span></a><?php endforeach; ?></div><?php else: ?><div class="empty-state">Your directory is ready for its first team member. <a class="text-link" href="login.php">Add employee →</a></div><?php endif; ?>
    </section>
</main><footer class="site-footer"><span>SR StaffDesk · Employee management</span><span>Designed, Developed &amp; Maintained by SR StarSoft</span></footer>
</body></html>
