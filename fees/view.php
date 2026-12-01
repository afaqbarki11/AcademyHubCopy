
<?php

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$fee_query = mysqli_query($conn, "
    SELECT
        fees.id,
        fees.student_id,
        fees.amount,
        fees.paid_amount,
        fees.due_date,
        fees.payment_date,
        fees.status,
        fees.remarks,
        users.name,
        students.student_code
    FROM fees
    INNER JOIN students ON fees.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    ORDER BY fees.id DESC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcademyHub - Fees</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>
<body>

    <div class="student-container">

        <h2>Fee Management</h2>

        <a href="add.php" class="add-button">+ Add New Fee</a>

        <div class="table-wrapper">

            <table class="student-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Code</th>
                        <th>Student Name</th>
                        <th>Total Fee</th>
                        <th>Paid Amount</th>
                        <th>Remaining</th>
                        <th>Due Date</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($fee_query) > 0) { ?>

                        <?php while ($fee = mysqli_fetch_assoc($fee_query)) { ?>

                            <tr>

                                <td><?php echo $fee['id']; ?></td>

                                <td><?php echo htmlspecialchars($fee['student_code']); ?></td>

                                <td><?php echo htmlspecialchars($fee['name']); ?></td>

                                <td><?php echo number_format($fee['amount'], 2); ?></td>

                                <td><?php echo number_format($fee['paid_amount'], 2); ?></td>

                                <td>
                                    <?php echo number_format($fee['amount'] - $fee['paid_amount'], 2); ?>
                                </td>

                                <td><?php echo htmlspecialchars($fee['due_date']); ?></td>

                                <td><?php echo htmlspecialchars($fee['payment_date'] ?? ''); ?></td>

                                <td><?php echo htmlspecialchars($fee['status']); ?></td>

                                <td><?php echo htmlspecialchars($fee['remarks'] ?? ''); ?></td>

                                <td>
                                    <a href="edit.php?id=<?php echo $fee['id']; ?>" class="edit-button">
                                        Edit
                                    </a>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="11">No fee records found.</td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</body>
</html>
