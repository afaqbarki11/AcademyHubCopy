
<?php
session_start();
require_once __DIR__ . '/config/csrf.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit();
}
csrf_validate_post();

session_unset();
session_destroy();

header("Location: login.php");
exit();
?>
