<?php
require_once __DIR__ . '/dbcon.php';
$departments = array();
$result = mysqli_query($con, 'SELECT d.department_id, d.name, d.manager_id, COUNT(e.employee_id) AS employee_count FROM department d LEFT JOIN employees e ON e.department_id = d.department_id GROUP BY d.department_id, d.name, d.manager_id ORDER BY d.name');
if ($result) { while ($row = mysqli_fetch_assoc($result)) $departments[] = $row; }
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Departments · SR StaffDesk</title><link rel="stylesheet" href="css/app.css"></head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR StaffDesk<small>EMPLOYEE MANAGEMENT</small></span></a><nav class="topnav" aria-label="Main navigation"><a href="index.php">Overview</a><a href="login.php">Add employee</a><a href="select.php">Employees</a><a class="active" href="department.php">Departments</a></nav><a class="top-action" href="select.php">View directory <span aria-hidden="true">↗</span></a></header>
<main class="page-shell"><div class="breadcrumbs"><a href="index.php">Overview</a><span>/</span><span>Departments</span></div>
    <div class="page-heading"><div><span class="eyebrow">HOW YOUR TEAM IS ORGANIZED</span><h1>Departments</h1><p>A quick look at the groups that make up your organization.</p></div><a class="button button-secondary" href="select.php">View employees <span aria-hidden="true">→</span></a></div>
    <section class="department-grid">
    <?php foreach ($departments as $index => $department): ?><article class="card department-card"><div class="department-card-top"><span class="department-icon"><?php echo sprintf('%02d', $index + 1); ?></span><span class="department-tag"><?php echo (int)$department['employee_count']; ?> <?php echo (int)$department['employee_count'] === 1 ? 'person' : 'people'; ?></span></div><h2><?php echo e($department['name']); ?></h2><p>Department ID <strong><?php echo e($department['department_id']); ?></strong></p><div class="manager-line"><span class="manager-avatar">M</span><span><small>MANAGER ID</small><strong><?php echo e($department['manager_id']); ?></strong></span></div></article><?php endforeach; ?>
    <?php if (!$departments): ?><div class="card empty-state">No departments found. Add departments to the database to see them here.</div><?php endif; ?>
    </section>
</main><footer class="site-footer"><span>SR StaffDesk · Employee management</span><span>Designed, Developed &amp; Maintained by SR StarSoft</span></footer>
</body></html>
