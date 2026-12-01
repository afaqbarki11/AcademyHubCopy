
<?php
session_start();
require_once "config/db_connect.php";

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: dashboard.php");
    exit();
}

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
                SELECT id, name, email, password, role, is_head_admin
                FROM users
                WHERE id = ? AND role = 'admin'
            ");
            mysqli_stmt_bind_param($stmt, "i", $admin_id);
        }
    } elseif ($role === 'teacher') {
        $stmt = mysqli_prepare($conn, "
            SELECT users.id, users.name, users.email, users.password, users.role, users.is_head_admin,
                   teachers.teacher_code AS login_id
            FROM users
            INNER JOIN teachers ON teachers.user_id = users.id
            WHERE users.role = 'teacher'
              AND (CAST(teachers.id AS CHAR) = ? OR teachers.teacher_code = ?)
            LIMIT 1
        ");
        mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
    } else {
        $stmt = mysqli_prepare($conn, "
            SELECT users.id, users.name, users.email, users.password, users.role, users.is_head_admin,
                   students.student_code AS login_id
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

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['is_head_admin'] = ($user['role'] === 'admin' && (int) ($user['is_head_admin'] ?? 0) === 1) ? 1 : 0;
        $_SESSION['profile_id'] = $user['login_id'] ?? (string) $user['id'];

        header("Location: dashboard.php");
        exit();
    } elseif ($error === '') {
        $error = "Invalid login ID, password or account type!";
    }
}

$selected_role = $_POST['role'] ?? ($_GET['role'] ?? '');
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

    <div class="auth-shell">
        <div class="auth-brand">
            <div class="auth-logo">A</div>
            <div>
                <h1>AcademyHub</h1>
                <p>Academic Management Portal</p>
            </div>
        </div>

        <div class="auth-card">
            <div class="auth-header">
                <h2>Welcome back</h2>
                <p>Sign in with your portal ID and password to continue.</p>
            </div>

            <?php if (!empty($error)) { ?>
                <div class="auth-alert auth-alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php } ?>

            <form action="" method="POST" class="auth-form">
                <?php echo csrf_input(); ?>

                <div class="form-group">
                    <label for="role-select">Account Type</label>
                    <select name="role" id="role-select" required>
                        <option value="">Select Account Type</option>
                        <option value="admin" <?php echo $selected_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="teacher" <?php echo $selected_role === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                        <option value="student" <?php echo $selected_role === 'student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="identifier" id="identifier-label">Admin ID:</label>
                    <input type="text" name="identifier" id="identifier" placeholder="Enter your Admin ID" value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" name="password" id="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>

                <button type="submit" name="login" class="auth-submit">Sign In</button>
            </form>

            <div class="auth-footer">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>
        </div>
    </div>

<script>
const roleSelect = document.querySelector('#role-select');
const identifierInput = document.querySelector('#identifier');
const identifierLabel = document.querySelector('#identifier-label');

const labels = {
    admin: ['Admin ID:', 'Enter your Admin ID (e.g. 1)'],
    teacher: ['Teacher ID / Code:', 'Enter your Teacher ID or Code'],
    student: ['Student Code:', 'Enter your Student Code']
};

function updateIdentifier() {
    const selected = labels[roleSelect.value];
    if (!selected) return;
    identifierLabel.textContent = selected[0];
    identifierInput.placeholder = selected[1];
}

roleSelect.addEventListener('change', updateIdentifier);
updateIdentifier();
</script>
</body>
</html>
