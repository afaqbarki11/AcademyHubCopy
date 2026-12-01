
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$announcement_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $announcement_id = filter_input(INPUT_POST, 'announcement_id', FILTER_VALIDATE_INT);
}

if (!$announcement_id || $announcement_id <= 0) {
    die("Invalid announcement ID.");
}

$announcement_query = mysqli_prepare($conn, "
    SELECT *
    FROM announcements
    WHERE id = ?
");

mysqli_stmt_bind_param($announcement_query, "i", $announcement_id);
mysqli_stmt_execute($announcement_query);

$announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($announcement_query));

if (!$announcement) {
    die("Announcement not found.");
}

$title = $announcement['title'];
$message = $announcement['message'];
$target_role = $announcement['target_role'];

$success_message = "";
$error_message = "";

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

        $update_query = mysqli_prepare($conn, "
            UPDATE announcements
            SET title = ?, message = ?, target_role = ?
            WHERE id = ?
        ");

        mysqli_stmt_bind_param(
            $update_query,
            "sssi",
            $title,
            $message,
            $target_role,
            $announcement_id
        );

        mysqli_stmt_execute($update_query);

        header("Location: view.php?updated=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Announcement</title>

    <link rel="stylesheet" href="../assets/css/student.css">

    <style>
        .student-form {
            display: block;
        }

        .student-form label {
            display: block;
            margin: 12px 0 6px;
        }

        .student-form input,
        .student-form select,
        .student-form textarea {
            width: 100%;
            display: block;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="student-container">

    <h2 class="form-title">Edit Announcement</h2>

    <?php if ($error_message !== ""): ?>
        <p class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
        </p>
    <?php endif; ?>

    <form method="POST" class="student-form">
        <?php echo csrf_input(); ?>

        <input
            type="hidden"
            name="announcement_id"
            value="<?php echo $announcement_id; ?>"
        >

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
            Update Announcement
        </button>

    </form>

    <br>

    <a href="view.php" class="back-button">
        Cancel
    </a>

</div>

</body>
</html>
