
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$success = "";

$student_query = mysqli_query($conn, "
    SELECT students.id, students.student_code, users.name
    FROM students
    INNER JOIN users ON students.user_id = users.id
    ORDER BY users.name ASC
");

if (isset($_POST['add_fee'])) {

    $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
    $amount = (float) $_POST['amount'];
    $paid_amount = (float) $_POST['paid_amount'];
    $due_date = $_POST['due_date'];
    $payment_date = !empty($_POST['payment_date']) ? $_POST['payment_date'] : null;
    $remarks = trim($_POST['remarks']);

    if (!$student_id || $amount <= 0 || $paid_amount < 0 || $paid_amount > $amount) {
        $error = "Please enter valid fee details.";
    } else {

        if ($paid_amount == 0) {
            $status = "Pending";
        } elseif ($paid_amount < $amount) {
            $status = "Partial";
        } else {
            $status = "Paid";
        }

        $insert_query = mysqli_prepare($conn, "
            INSERT INTO fees
            (student_id, amount, paid_amount, due_date, payment_date, status, remarks)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $insert_query,
            "iddssss",
            $student_id,
            $amount,
            $paid_amount,
            $due_date,
            $payment_date,
            $status,
            $remarks
        );

        mysqli_stmt_execute($insert_query);

        $success = "Fee added successfully!";
    }
}
$page_title = "AcademyHub - Add Fee";
$topbar_title = "Add Fee Record";
$topbar_subtitle = "Issue a new fee entry for a student";
$base_path = "../";
$active_nav = "fees_add";

require_once "../includes/header.php";
?>

    <div class="student-container">
        <h2 class="form-title">Add New Fee</h2>

        <?php if ($success) { ?>
            <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
        <?php } ?>

        <?php if (isset($error)) { ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>

        <form method="POST" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Select Student:</label>
            <select name="student_id" required>
                <option value="">Select Student</option>
                <?php while ($student = mysqli_fetch_assoc($student_query)) { ?>
                    <option value="<?php echo $student['id']; ?>"
                        <?php echo (isset($_POST['student_id']) && $_POST['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($student['name'] . " (" . $student['student_code'] . ")"); ?>
                    </option>
                <?php } ?>
            </select>

            <label>Total Fee Amount:</label>
            <input type="number" name="amount" step="0.01" min="0.01"
                   value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required>

            <label>Paid Amount:</label>
            <input type="number" name="paid_amount" step="0.01" min="0"
                   value="<?php echo htmlspecialchars($_POST['paid_amount'] ?? '0'); ?>" required>

            <label>Due Date:</label>
            <input type="date" name="due_date"
                   value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>" required>

            <label>Payment Date:</label>
            <input type="date" name="payment_date"
                   value="<?php echo htmlspecialchars($_POST['payment_date'] ?? ''); ?>">

            <label>Remarks:</label>
            <textarea name="remarks"><?php echo htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>

            <div class="form-actions">
                <button type="submit" name="add_fee">Add Fee</button>
                <a href="view.php" class="back-button">Back to Fees</a>
            </div>
        </form>
    </div>

<?php require_once "../includes/footer.php"; ?>
