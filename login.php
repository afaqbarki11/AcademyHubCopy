
<?php
session_start();
require_once "config/db_connect.php";

$error = "";

if (isset($_POST['login'])) {

    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $user = null;
    $stmt = null;

    if ($identifier === '' || $password === '') {
        $error = "Invalid login ID, password or account type!";
    } elseif (!in_array($role, ['admin', 'teacher', 'student'], true)) {
        $error = "Invalid login ID, password or account type!";
    } elseif ($role === 'admin') {
        if (!ctype_digit($identifier)) {
            $error = "Invalid login ID, password or account type!";
        } else {
            $admin_id = (int) $identifier;
            $stmt = mysqli_prepare($conn, "
                SELECT id, name, email, password, role
                FROM users
                WHERE id = ? AND role = 'admin'
            ");
            mysqli_stmt_bind_param($stmt, "i", $admin_id);
        }
    } elseif ($role === 'teacher') {
        $stmt = mysqli_prepare($conn, "
            SELECT users.id, users.name, users.email, users.password, users.role
            FROM users
            INNER JOIN teachers ON teachers.user_id = users.id
            WHERE users.role = 'teacher'
              AND (CAST(teachers.id AS CHAR) = ? OR teachers.teacher_code = ?)
            LIMIT 1
        ");
        mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
    } else {
        $stmt = mysqli_prepare($conn, "
            SELECT users.id, users.name, users.email, users.password, users.role
            FROM users
            INNER JOIN students ON students.user_id = users.id
            WHERE users.role = 'student' AND students.student_code = ?
            LIMIT 1
        ");
        mysqli_stmt_bind_param($stmt, "s", $identifier);
    }

    if ($stmt && $error === '') {
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        csrf_regenerate_token();

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        header("Location: dashboard.php");
        exit();
    } elseif ($error === '') {
        $error = "Invalid login ID, password or account type!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AcademyHub - Login</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <h2>AcademyHub Login</h2>

    <?php if (!empty($error)) { ?>
        <p style="color: red;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php } ?>

    <form action="" method="POST">
        <?php echo csrf_input(); ?>

        <label>Login As:</label>

        <select name="role" required>
            <option value="">Select Account Type</option>
            <option value="admin">Admin</option>
            <option value="student">Student</option>
            <option value="teacher">Teacher</option>
        </select>

        <br><br>

        <label id="identifier-label">Admin ID:</label>
        <input type="text" name="identifier" id="identifier" placeholder="Enter your Admin ID" required autocomplete="username">

        <br><br>

        <label>Password:</label>
        <input type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">

        <br><br>

        <button type="submit" name="login">Login</button>

    </form>

    <p>
        <a href="forgot_password.php">Forgot Password?</a>
    </p>

<script>
const roleSelect = document.querySelector('select[name="role"]');
const identifierInput = document.querySelector('#identifier');
const identifierLabel = document.querySelector('#identifier-label');

const labels = {
    admin: ['Admin ID:', 'Enter your Admin ID'],
    teacher: ['Teacher ID:', 'Enter your Teacher ID'],
    student: ['Student Code:', 'Enter your Student Code']
};

function updateIdentifier() {
    const selected = labels[roleSelect.value];
    if (!selected) return;
    identifierLabel.textContent = selected[0];
    identifierInput.placeholder = selected[1];
}

roleSelect.addEventListener('change', updateIdentifier);
</script>
</body>
</html>
