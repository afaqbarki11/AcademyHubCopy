
<?php
date_default_timezone_set('Asia/Karachi');
session_start();

require_once "config/db_connect.php";
require_once "config/email_config.php";

$message = "";

if (isset($_POST['send_link'])) {

    $email = trim($_POST['email']);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $stmt = mysqli_prepare($conn, "
            SELECT id, name, email
            FROM users
            WHERE email = ?
        ");

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if ($user) {

            // Generate secure reset token
            $token = bin2hex(random_bytes(32));
            $token_hash = hash('sha256', $token);

            // Token expires after 1 hour
            $expires_at = date('Y-m-d H:i:s', time() + 3600);

            // Remove previous reset tokens
            $delete_stmt = mysqli_prepare($conn, "
                DELETE FROM password_resets
                WHERE user_id = ?
            ");

            mysqli_stmt_bind_param(
                $delete_stmt,
                "i",
                $user['id']
            );

            mysqli_stmt_execute($delete_stmt);
            mysqli_stmt_close($delete_stmt);

            // Save new token
            $insert_stmt = mysqli_prepare($conn, "
                INSERT INTO password_resets
                (user_id, token_hash, expires_at)
                VALUES (?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $insert_stmt,
                "iss",
                $user['id'],
                $token_hash,
                $expires_at
            );

            if (mysqli_stmt_execute($insert_stmt)) {

                $reset_link = "http://localhost/AcademyHubCopy/reset_password.php?token=" . urlencode($token);

                $email_sent = sendResetEmail(
                    $user['email'],
                    $user['name'],
                    $reset_link
                );

                if (!$email_sent) {
                    error_log("Password reset email could not be sent.");
                }

            }

            mysqli_stmt_close($insert_stmt);
        }

        $message = "If an account exists with this email, a password reset link will be sent.";

    } else {
        $message = "Please enter a valid email address.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Forgot Password</title>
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
                <h2>Forgot Password</h2>
                <p>Enter your registered email address to receive a password reset link.</p>
            </div>

            <?php if (!empty($message)) { ?>
                <div class="auth-alert auth-alert-info">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <form method="POST" action="" class="auth-form">
                <?php echo csrf_input(); ?>

                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        required
                    >
                </div>

                <button type="submit" name="send_link" class="auth-submit">
                    Send Reset Link
                </button>
            </form>

            <div class="auth-footer">
                <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>

</body>
</html>
