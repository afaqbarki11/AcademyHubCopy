
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['admin', 'student', 'teacher'], true)
) {
    header("Location: login.php");
    exit();
}

require_once "config/db_connect.php";

$message = "";
$message_type = "";

$user_id = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {

        $message = "Please fill in all fields.";
        $message_type = "error";

    } elseif (strlen($new_password) < 8) {

        $message = "New password must be at least 8 characters long.";
        $message_type = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "New password and confirm password do not match.";
        $message_type = "error";

    } elseif ($current_password === $new_password) {

        $message = "New password must be different from current password.";
        $message_type = "error";

    } else {

        $stmt = mysqli_prepare($conn, "
            SELECT password
            FROM users
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if ($user && password_verify($current_password, $user['password'])) {

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $update_stmt = mysqli_prepare($conn, "
                UPDATE users
                SET password = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $update_stmt,
                "si",
                $hashed_password,
                $user_id
            );

            if (mysqli_stmt_execute($update_stmt)) {

                $message = "Your password has been changed successfully.";
                $message_type = "success";

            } else {

                $message = "Unable to change password. Please try again.";
                $message_type = "error";

            }

            mysqli_stmt_close($update_stmt);

        } else {

            $message = "Current password is incorrect.";
            $message_type = "error";

        }
    }
}

$dashboard_link = $_SESSION['role'] . "/dashboard.php";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AcademyHub - Change Password</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <h2>Change Password</h2>

    <?php if (!empty($message)) { ?>

        <p style="color: <?php echo $message_type === 'success' ? 'green' : 'red'; ?>; margin-bottom: 15px;">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php } ?>

    <form method="POST" action="">
        <?php echo csrf_input(); ?>

        <label>Current Password:</label>

        <input
            type="password"
            name="current_password"
            placeholder="Enter current password"
            required
        >

        <br><br>

        <label>New Password:</label>

        <input
            type="password"
            name="new_password"
            placeholder="Enter new password"
            minlength="8"
            required
        >

        <br><br>

        <label>Confirm New Password:</label>

        <input
            type="password"
            name="confirm_password"
            placeholder="Confirm new password"
            minlength="8"
            required
        >

        <br><br>

        <button type="submit">
            Change Password
        </button>

    </form>

    <p style="margin-top: 20px;">
        <a href="<?php echo htmlspecialchars($dashboard_link); ?>">
            Back to Dashboard
        </a>
    </p>

</body>
</html>
