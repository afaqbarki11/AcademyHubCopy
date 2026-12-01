
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$fee_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$fee_id) {
    die("Invalid Fee ID.");
}

if (isset($_POST['update_fee'])) {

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

        $update_query = mysqli_prepare($conn, "
            UPDATE fees
            SET
                student_id = ?,
                amount = ?,
                paid_amount = ?,
                due_date = ?,
                payment_date = ?,
                status = ?,
                remarks = ?
            WHERE id = ?
        ");

        mysqli_stmt_bind_param(
            $update_query,
            "iddssssi",
            $student_id,
            $amount,
            $paid_amount,
            $due_date,
            $payment_date,
            $status,
            $remarks,
            $fee_id
        );

        mysqli_stmt_execute($update_query);

        $success = "Fee updated successfully!";
    }
}

$fee_query = mysqli_prepare($conn, "
    SELECT *
    FROM fees
    WHERE id = ?
");

mysqli_stmt_bind_param($fee_query, "i", $fee_id);
mysqli_stmt_execute($fee_query);

$fee_result = mysqli_stmt_get_result($fee_query);
$fee = mysqli_fetch_assoc($fee_result);

if (!$fee) {
    die("Fee record not found.");
}

$student_query = mysqli_query($conn, "
    SELECT students.id, students.student_code, users.name
    FROM students
    INNER JOIN users ON students.user_id = users.id
    ORDER BY users.name ASC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Fee - AcademyHub</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <?php if (isset($success)) { ?>
            <div class="success-message">
                <?php echo $success; ?>
            </div>
        <?php } ?>

        <?php if (isset($error)) { ?>
            <div class="delete-success-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <h2 class="form-title">Edit Fee</h2>

        <form method="POST" class="student-form">
            <?php echo csrf_input(); ?>

            <label>Select Student:</label>

            <select name="student_id" required>

                <?php while ($student = mysqli_fetch_assoc($student_query)) { ?>

                    <option value="<?php echo $student['id']; ?>"
                        <?php echo (
                            (isset($_POST['student_id']) ? $_POST['student_id'] : $fee['student_id']) == $student['id']
                        ) ? 'selected' : ''; ?>>

                        <?php echo htmlspecialchars($student['name'] . " (" . $student['student_code'] . ")"); ?>

                    </option>

                <?php } ?>

            </select>

            <label>Total Fee Amount:</label>

            <input type="number" name="amount" step="0.01" min="0.01"
                value="<?php echo htmlspecialchars($_POST['amount'] ?? $fee['amount']); ?>" required>

            <label>Paid Amount:</label>

            <input type="number" name="paid_amount" step="0.01" min="0"
                value="<?php echo htmlspecialchars($_POST['paid_amount'] ?? $fee['paid_amount']); ?>" required>

            <label>Due Date:</label>

            <input type="date" name="due_date"
                value="<?php echo htmlspecialchars($_POST['due_date'] ?? $fee['due_date']); ?>" required>

            <label>Payment Date:</label>

            <input type="date" name="payment_date"
                value="<?php echo htmlspecialchars($_POST['payment_date'] ?? $fee['payment_date'] ?? ''); ?>">

            <label>Remarks:</label>

            <textarea name="remarks"><?php echo htmlspecialchars($_POST['remarks'] ?? $fee['remarks'] ?? ''); ?></textarea>

            <button type="submit" name="update_fee">
                Update Fee
            </button>

        </form>

    </div>

</body>
</html>
