<?php
$server = 'localhost';
$user = 'root';
$password = '';
$db = 'employees_department';

$con = mysqli_connect($server, $user, $password, $db);
if (!$con) {
    http_response_code(500);
    die('Database connection failed. Check the settings in dbcon.php and make sure MySQL is running.');
}
mysqli_set_charset($con, 'utf8mb4');
