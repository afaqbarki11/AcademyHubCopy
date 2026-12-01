
<?php
session_start();

require_once "config/db_connect.php";

$message = "";
$success = false;
$token = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
} else {
    $token = $_GET['token'] ?? '';
}

$valid_token = false;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $token_hash = hash('sha256', $token);

    $stmt = mysqli_prepare($conn, "
        SELECT user_id
        FROM password_resets
        WHERE token_hash = ?
        AND expires_at > NOW()
    ");

    mysqli_stmt_bind_param($stmt, "s", $token_hash);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $reset_record = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $valid_token = $reset_record !== null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$valid_token) {

        $message = "This password reset link is invalid or expired.";

    } else {

        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {

            $message = "Password must be at least 8 characters long.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } else {

            $new_password = password_hash($password, PASSWORD_DEFAULT);

            mysqli_begin_transaction($conn);

            try {

                $check_stmt = mysqli_prepare($conn, "
                    SELECT user_id
                    FROM password_resets
                    WHERE token_hash = ?
                    AND expires_at > NOW()
                    FOR UPDATE
                ");

                mysqli_stmt_bind_param(
                    $check_stmt,
                    "s",
                    $token_hash
                );

                mysqli_stmt_execute($check_stmt);

                $check_result = mysqli_stmt_get_result($check_stmt);

                $record = mysqli_fetch_assoc($check_result);

                mysqli_stmt_close($check_stmt);

                if (!$record) {

                    throw new Exception("Invalid or expired reset link.");

                }

                $user_id = $record['user_id'];

                $update_stmt = mysqli_prepare($conn, "
                    UPDATE users
                    SET password = ?
                    WHERE id = ?
                ");

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "si",
                    $new_password,
                    $user_id
                );

                mysqli_stmt_execute($update_stmt);

                mysqli_stmt_close($update_stmt);

                // Delete used reset token
                $delete_stmt = mysqli_prepare($conn, "
                    DELETE FROM password_resets
                    WHERE token_hash = ?
                ");

                mysqli_stmt_bind_param(
                    $delete_stmt,
                    "s",
                    $token_hash
                );

                mysqli_stmt_execute($delete_stmt);
                mysqli_stmt_close($delete_stmt);

                mysqli_commit($conn);

                $success = true;
                $valid_token = false;

                $message = "Your password has been reset successfully.";

            } catch (Exception $e) {

                mysqli_rollback($conn);

                $message = "Unable to reset password. Please try again.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Reset Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <div class="auth-shell">
        <div class="auth-brand">
            <div class="auth-logo">A</div>
            <div>
                <h1>AcademyHub</h1>
                <p>Account Recovery</p>
            </div>
        </div>

        <div class="auth-card">
            <div class="auth-header">
                <h2>Reset Password</h2>
                <p>Create a strong new password of at least 8 characters.</p>
            </div>

            <?php if (!empty($message)) { ?>
                <div class="auth-alert <?php echo $success ? 'auth-alert-success' : 'auth-alert-error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <?php if ($success) { ?>
                <a href="login.php" class="back-login-btn">Back to Login</a>
            <?php } elseif ($valid_token) { ?>
                <form method="POST" action="" class="auth-form">
                    <?php echo csrf_input(); ?>

                    <input
                        type="hidden"
                        name="token"
                        value="<?php echo htmlspecialchars($token); ?>"
                    >

                    <div class="form-group">
                        <label for="password">New Password:</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter new password"
                            minlength="8"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password:</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            minlength="8"
                            required
                        >
                    </div>

                    <button type="submit" class="auth-submit">
                        Reset Password
                    </button>
                </form>
            <?php } else { ?>
                <?php if (empty($message)) { ?>
                    <div class="auth-alert auth-alert-error">Invalid or expired password reset link.</div>
                <?php } ?>
                <a href="forgot_password.php" class="back-login-btn">Request a New Reset Link</a>
            <?php } ?>
        </div>
    </div>

</body>
</html>
