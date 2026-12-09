<?php
require_once __DIR__ . '/dbcon.php';

$error = '';
$departments = array();
$departmentResult = mysqli_query($con, 'SELECT department_id, name FROM department ORDER BY name');
if ($departmentResult) {
    while ($row = mysqli_fetch_assoc($departmentResult)) {
        $departments[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $departmentId = trim(isset($_POST['department_id']) ? $_POST['department_id'] : '');
    $phone = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
    $address = trim(isset($_POST['address']) ? $_POST['address'] : '');
    $imagePath = '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $departmentId === '' || $phone === '' || $address === '') {
        $error = 'Please complete every field with a valid email address.';
    } elseif (!isset($_FILES['img']) || $_FILES['img']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'Please choose an employee photo.';
    } elseif ($_FILES['img']['error'] !== UPLOAD_ERR_OK || $_FILES['img']['size'] > 3 * 1024 * 1024) {
        $error = 'The photo could not be uploaded. Please choose an image under 3 MB.';
    } else {
        $imageInfo = @getimagesize($_FILES['img']['tmp_name']);
        $allowedTypes = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
        if (!$imageInfo || !isset($allowedTypes[$imageInfo[2]])) {
            $error = 'Use a JPG, PNG, GIF, or WebP image.';
        } else {
            $uploadDirectory = __DIR__ . '/uploads';
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
                $error = 'The photo folder could not be created.';
            } else {
                $fileName = bin2hex(random_bytes(12)) . '.' . $allowedTypes[$imageInfo[2]];
                if (!move_uploaded_file($_FILES['img']['tmp_name'], $uploadDirectory . '/' . $fileName)) {
                    $error = 'The photo could not be saved. Please try again.';
                } else {
                    $imagePath = 'uploads/' . $fileName;
                }
            }
        }
    }

    if ($error === '') {
        $statement = mysqli_prepare($con, 'INSERT INTO employees (name, email, department_id, phone_number, address, img_url) VALUES (?, ?, ?, ?, ?, ?)');
        if ($statement) {
            mysqli_stmt_bind_param($statement, 'ssssss', $name, $email, $departmentId, $phone, $address, $imagePath);
            if (mysqli_stmt_execute($statement)) {
                header('Location: login.php?success=1');
                exit;
            }
            if ($imagePath !== '' && is_file(__DIR__ . '/' . $imagePath)) {
                unlink(__DIR__ . '/' . $imagePath);
            }
            $error = 'Employee could not be saved. Please check the information and try again.';
            mysqli_stmt_close($statement);
        } else {
            $error = 'The registration form is temporarily unavailable.';
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register employee · SR StaffDesk</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">SR</span><span>SR StaffDesk<small>EMPLOYEE MANAGEMENT</small></span></a>
    <nav class="topnav" aria-label="Main navigation">
        <a href="index.php">Overview</a><a class="active" href="login.php">Add employee</a><a href="select.php">Employees</a><a href="department.php">Departments</a>
    </nav>
    <a class="top-action" href="select.php">View directory <span aria-hidden="true">↗</span></a>
</header>
<main class="page-shell form-page">
    <div class="breadcrumbs"><a href="index.php">Overview</a><span>/</span><span>New employee</span></div>
    <section class="form-layout">
        <aside class="form-intro">
            <span class="eyebrow">PEOPLE OPERATIONS</span>
            <h1>Bring someone<br>new on board.</h1>
            <p>Keep your team directory up to date. Add the employee’s contact details and department below.</p>
            <div class="intro-note"><span class="note-icon">✦</span><span><strong>A little more human.</strong><br>Clear details make it easier for the whole team to connect.</span></div>
            <div class="intro-decoration" aria-hidden="true"><span></span><span></span><span></span></div>
        </aside>
        <section class="card form-card">
            <div class="card-heading"><div><span class="eyebrow">EMPLOYEE DETAILS</span><h2>Registration form</h2></div><span class="step-pill">NEW PROFILE</span></div>
            <?php if (isset($_GET['success'])): ?><div class="notice success" role="status">Employee registered successfully. <a href="select.php">View directory</a></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="notice error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="employee-form">
                <div class="field-grid">
                    <label class="field field-wide"><span>Full name</span><input type="text" name="name" placeholder="e.g. Ayesha Rahman" value="<?php echo e(isset($name) ? $name : ''); ?>" autocomplete="name" required></label>
                    <label class="field"><span>Email address</span><input type="email" name="email" placeholder="name@company.com" value="<?php echo e(isset($email) ? $email : ''); ?>" autocomplete="email" required></label>
                    <label class="field"><span>Phone number</span><input type="tel" name="phone" placeholder="01XXXXXXXXX" value="<?php echo e(isset($phone) ? $phone : ''); ?>" autocomplete="tel" required></label>
                    <label class="field"><span>Department</span><select name="department_id" required><option value="">Choose a department</option><?php foreach ($departments as $department): ?><option value="<?php echo e($department['department_id']); ?>" <?php echo (isset($departmentId) && $departmentId === $department['department_id']) ? 'selected' : ''; ?>><?php echo e($department['name']); ?></option><?php endforeach; ?></select></label>
                    <label class="field"><span>Address</span><input type="text" name="address" placeholder="City or office address" value="<?php echo e(isset($address) ? $address : ''); ?>" autocomplete="street-address" required></label>
                    <label class="field field-wide"><span>Profile photo <small>JPG, PNG, GIF or WebP · up to 3 MB</small></span><input class="file-input" type="file" name="img" accept="image/jpeg,image/png,image/gif,image/webp" required></label>
                </div>
                <div class="form-footer"><span>Fields marked above are required.</span><button class="button button-primary" type="submit">Save employee <span aria-hidden="true">→</span></button></div>
            </form>
        </section>
    </section>
</main>
<footer class="site-footer"><span>SR StaffDesk · Employee management</span><span>Designed, Developed &amp; Maintained by SR StarSoft</span></footer>
</body>
</html>
