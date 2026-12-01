<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$message = "";
$message_type = "error";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid name and email address.";
    } elseif (strlen($password) < 8) {
        $message = "The password must contain at least 8 characters.";
    } elseif (!hash_equals($password, $confirm_password)) {
        $message = "The passwords do not match.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $check_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_fetch_assoc($check_result)) {
            $message = "A user with this email address already exists.";
            mysqli_stmt_close($check_stmt);
        } else {
            mysqli_stmt_close($check_stmt);

            $insert_stmt = mysqli_prepare($conn, "
                INSERT INTO users (name, email, password, role)
                VALUES (?, ?, ?, 'admin')
            ");
            mysqli_stmt_bind_param(
                $insert_stmt,
                "sss",
                $name,
                $email,
                $hashed_password
            );

            if (mysqli_stmt_execute($insert_stmt)) {
                $new_admin_id = mysqli_insert_id($conn);
                $message = "Admin account created successfully. Admin ID: " . $new_admin_id;
                $message_type = "success";
            } else {
                $message = "Unable to create the Admin account.";
            }

            mysqli_stmt_close($insert_stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Create Admin</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>
<div class="student-container">
    <h2 class="form-title">Create Admin Account</h2>

    <?php if ($message !== ""): ?>
        <div class="<?php echo $message_type === 'success' ? 'success-message' : 'delete-success-message'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="student-form">
        <?php echo csrf_input(); ?>

        <label>Full Name:</label>
        <input type="text" name="name" required autocomplete="name">

        <label>Email:</label>
        <input type="email" name="email" required autocomplete="email">

        <label>Password:</label>
        <input type="password" name="password" minlength="8" required autocomplete="new-password">

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" minlength="8" required autocomplete="new-password">

        <button type="submit">Create Admin</button>
    </form>

    <br>
    <a href="dashboard.php" class="back-button">Back to Dashboard</a>
</div>
</body>
</html>
