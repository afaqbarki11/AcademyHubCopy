
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);

define('SMTP_EMAIL', getenv('ACADEMYHUB_SMTP_EMAIL') ?: '');
define('SMTP_PASSWORD', getenv('ACADEMYHUB_SMTP_PASSWORD') ?: '');

require_once __DIR__ . '/../vendor/autoload.php';


function sendResetEmail($recipientEmail, $recipientName, $resetLink)
{
    if (SMTP_EMAIL === '' || SMTP_PASSWORD === '') {
        error_log("Password reset email is unavailable because SMTP credentials are not configured.");
        return false;
    }

    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_EMAIL;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_EMAIL, 'AcademyHub');
        $mail->addAddress($recipientEmail, $recipientName);

        $mail->isHTML(true);

        $mail->Subject = 'AcademyHub - Password Reset';

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
            <h2>Password Reset Request</h2>

            <p>Hello {$safeName},</p>

            <p>Click the button below to reset your AcademyHub password:</p>

            <p>
                <a href='{$safeLink}'
                   style='background:#2563eb;
                   color:white;
                   padding:12px 20px;
                   text-decoration:none;
                   border-radius:6px;'>
                    Reset Password
                </a>
            </p>

            <p>If you did not request this, ignore this email.</p>
        ";

        $mail->AltBody = "Reset your AcademyHub password using this link: " . $resetLink;

        $mail->send();

        return true;
} catch (Exception $e) {
    echo "<p style='color:red;'>Email Error: "
        . htmlspecialchars($mail->ErrorInfo)
        . "</p>";

    error_log("Email sending failed: " . $mail->ErrorInfo);
    return false;
}
}

?>
