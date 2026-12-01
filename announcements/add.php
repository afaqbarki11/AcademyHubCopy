
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success_message = "";
$error_message = "";

$title = "";
$message = "";
$target_role = "all";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $target_role = $_POST['target_role'] ?? 'all';

    if ($title === "" || $message === "") {

        $error_message = "Please fill in all required fields.";

    } elseif (strlen($title) > 150) {

        $error_message = "Title cannot exceed 150 characters.";

    } elseif (!in_array($target_role, ['all', 'teacher', 'student'], true)) {

        $error_message = "Invalid target audience.";

    } else {

        $posted_by = $_SESSION['user_id'];

        $insert_query = mysqli_prepare($conn, "
            INSERT INTO announcements
            (title, message, posted_by, target_role)
            VALUES (?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $insert_query,
            "ssis",
            $title,
            $message,
            $posted_by,
            $target_role
        );

        mysqli_stmt_execute($insert_query);

        $success_message = "Announcement added successfully!";

        $title = "";
        $message = "";
        $target_role = "all";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Announcement</title>

    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Add Announcement</h2>

    <?php if ($success_message !== ""): ?>
        <p class="success-message">
            <?php echo htmlspecialchars($success_message); ?>
        </p>
    <?php endif; ?>

    <?php if ($error_message !== ""): ?>
        <p class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
        </p>
    <?php endif; ?>

    <form method="POST" class="student-form">
        <?php echo csrf_input(); ?>

        <label>Announcement Title</label>
        <input
            type="text"
            name="title"
            maxlength="150"
            value="<?php echo htmlspecialchars($title); ?>"
            required
        >

        <label>Announcement Message</label>
        <textarea
            name="message"
            rows="6"
            required
        ><?php echo htmlspecialchars($message); ?></textarea>

        <label>Target Audience</label>
        <select name="target_role" required>

            <option value="all" <?php echo $target_role === 'all' ? 'selected' : ''; ?>>
                Everyone
            </option>

            <option value="teacher" <?php echo $target_role === 'teacher' ? 'selected' : ''; ?>>
                Teachers
            </option>

            <option value="student" <?php echo $target_role === 'student' ? 'selected' : ''; ?>>
                Students
            </option>

        </select>

        <button type="submit" class="add-button">
            Add Announcement
        </button>

    </form>

    <br>

    <a href="view.php" class="back-button">
        View Announcements
    </a>

    <br><br>

    <a href="../admin/dashboard.php" class="back-button">
        Back to Dashboard
    </a>

</div>

</body>
</html>
