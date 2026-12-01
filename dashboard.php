
<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] === 'admin') {

    header("Location: admin/dashboard.php");
    exit();

} elseif ($_SESSION['role'] === 'student') {

    header("Location: student/dashboard.php");
    exit();

} elseif ($_SESSION['role'] === 'teacher') {

    header("Location: teacher/dashboard.php");
    exit();

} else {

    session_unset();
    session_destroy();

    header("Location: login.php");
    exit();
}
?>
