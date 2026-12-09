<?php
$server = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$db = getenv('DB_NAME') ?: 'sr_teamdesk';

mysqli_report(MYSQLI_REPORT_OFF);
$con = mysqli_connect($server, $user, $password, $db);
if (!$con) {
    http_response_code(500);
    die('Database connection failed. Check the settings in dbcon.php and make sure MySQL is running.');
}
mysqli_set_charset($con, 'utf8mb4');
