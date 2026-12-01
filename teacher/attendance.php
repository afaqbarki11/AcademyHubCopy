
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";

$user_id = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Teacher');

// Get teacher ID
$teacher_query = mysqli_prepare($conn, "
    SELECT id
    FROM teachers
    WHERE user_id = ?
");

mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);

$teacher_result = mysqli_stmt_get_result($teacher_query);
$teacher = mysqli_fetch_assoc($teacher_result);

$teacher_id = (int) ($teacher['id'] ?? 0);

// Get attendance records for assigned classes
$attendance_query = mysqli_prepare($conn, "
    SELECT
        attendance.id,
        students.student_code,
        users.name,
        classes.class_name,
        attendance.attendance_date,
        attendance.status,
        attendance.remarks
    FROM attendance
    INNER JOIN students ON attendance.student_id = students.id
    INNER JOIN users ON students.user_id = users.id
    INNER JOIN classes ON attendance.class_id = classes.id
    WHERE classes.teacher_id = ?
    ORDER BY attendance.attendance_date DESC, users.name ASC
");

mysqli_stmt_bind_param($attendance_query, "i", $teacher_id);
mysqli_stmt_execute($attendance_query);

$attendance_records = mysqli_stmt_get_result($attendance_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Attendance - AcademyHub</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/student.css">
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>AcademyHub</h2>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>

            <li><a href="classes.php">My Classes</a></li>

            <li><a href="students.php">My Students</a></li>

            <li><a href="attendance.php" class="active">Attendance</a></li>

            <li><a href="exams.php">Exams & Results</a></li>

            <li><a href="announcements.php">Announcements</a></li>

            <li><a href="../change_password.php">Change Password</a></li>

            <li>
                <form action="../logout.php" method="POST" class="logout-form">
                    <?php echo csrf_input(); ?>
                    <button type="submit" class="logout-link">Logout</button>
                </form>
            </li>
        </ul>

    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <div class="topbar">
            <h2>Attendance Records</h2>
            <span>Welcome, <?php echo $name; ?></span>
        </div>

        <div class="dashboard-card">

            <h3>My Students' Attendance</h3>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Code</th>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($attendance_records) > 0): ?>

                            <?php $count = 1; ?>

                            <?php while ($record = mysqli_fetch_assoc($attendance_records)): ?>

                                <tr>
                                    <td><?php echo $count++; ?></td>

                                    <td>
                                        <?php echo htmlspecialchars($record['student_code']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['class_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['attendance_date']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['status']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($record['remarks'] ?? 'N/A'); ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7">No attendance records found.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>
