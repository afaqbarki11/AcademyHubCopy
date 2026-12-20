<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db_connect.php";
require_once "../includes/class_materials.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int) $_SESSION['user_id'];
$teacher_query = mysqli_prepare($conn, "SELECT id FROM teachers WHERE user_id = ?");
mysqli_stmt_bind_param($teacher_query, "i", $user_id);
mysqli_stmt_execute($teacher_query);
$teacher = mysqli_fetch_assoc(mysqli_stmt_get_result($teacher_query));
mysqli_stmt_close($teacher_query);
$teacher_id = (int) ($teacher['id'] ?? 0);

$assigned_classes = [];
if ($teacher_id > 0) {
    $class_query = mysqli_prepare($conn, "
        SELECT DISTINCT classes.id, classes.class_name
        FROM sections
        INNER JOIN classes ON sections.class_id = classes.id
        WHERE sections.teacher_id = ?
        ORDER BY classes.class_name ASC
    ");
    mysqli_stmt_bind_param($class_query, "i", $teacher_id);
    mysqli_stmt_execute($class_query);
    $class_result = mysqli_stmt_get_result($class_query);
    while ($class = mysqli_fetch_assoc($class_result)) {
        $assigned_classes[(int) $class['id']] = $class['class_name'];
    }
    mysqli_stmt_close($class_query);
}

$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$class_input = $request_method === 'POST' ? ($_POST['class_id'] ?? '') : ($_GET['class_id'] ?? '');
$requested_class_id = filter_var($class_input, FILTER_VALIDATE_INT);
$selected_class_id = $requested_class_id && isset($assigned_classes[$requested_class_id])
    ? (int) $requested_class_id
    : null;
$title = '';
$description = '';
$category = 'note';
$success_message = '';
$error_message = '';

if (isset($_SESSION['class_material_success'])) {
    $success_message = (string) $_SESSION['class_material_success'];
    unset($_SESSION['class_material_success']);
}

if ($request_method === 'POST' && isset($_POST['upload_material'])) {
    $title_input = $_POST['title'] ?? '';
    $description_input = $_POST['description'] ?? '';
    $category_input = $_POST['category'] ?? '';
    $title = is_string($title_input) ? trim($title_input) : '';
    $description = is_string($description_input) ? trim($description_input) : '';
    $category = is_string($category_input) ? $category_input : '';
    $target_class_id = filter_var($_POST['class_id'] ?? '', FILTER_VALIDATE_INT);

    if (!$target_class_id || !isset($assigned_classes[$target_class_id])) {
        $error_message = "Select one of your assigned classes.";
    } elseif ($title === '' || strlen($title) > 150) {
        $error_message = "Enter a title of no more than 150 characters.";
    } elseif (!in_array($category, ['note', 'assignment'], true)) {
        $error_message = "Select whether this file is a note or an assignment.";
    } elseif (strlen($description) > 5000) {
        $error_message = "Description cannot exceed 5000 characters.";
    } elseif (!isset($_FILES['material_file']) || !is_array($_FILES['material_file'])) {
        $error_message = "Choose a file to upload.";
    } else {
        $upload = $_FILES['material_file'];
        $upload_error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($upload_error !== UPLOAD_ERR_OK) {
            $error_message = in_array($upload_error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? "The file exceeds the server upload limit."
                : ($upload_error === UPLOAD_ERR_NO_FILE
                    ? "Choose a file to upload."
                    : "The file upload failed. Please try again.");
        } elseif (!isset($upload['tmp_name'], $upload['name']) || !is_string($upload['tmp_name']) || !is_string($upload['name']) || !is_uploaded_file($upload['tmp_name'])) {
            $error_message = "The uploaded file could not be verified.";
        } else {
            $max_file_size = 20 * 1024 * 1024;
            $file_size = filesize($upload['tmp_name']);
            $original_file_name = basename(str_replace('\\', '/', $upload['name']));
            $original_file_name = preg_replace('/[\x00-\x1F\x7F]/', '', $original_file_name);
            $extension = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));
            $mime_type = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

            if ($file_size === false || $file_size < 1 || $file_size > $max_file_size) {
                $error_message = "Choose a file smaller than 20 MB.";
            } elseif (!in_array($extension, class_materials_allowed_extensions(), true)
                || !is_string($mime_type)
                || !class_materials_mime_is_allowed($extension, $mime_type)) {
                $error_message = "Unsupported file type. Use PDF, Word, text, or source-code files.";
            } elseif ($original_file_name === '') {
                $error_message = "The uploaded file must have a valid file name.";
            } else {
                $storage_directory = class_materials_storage_directory();
                if (!is_dir($storage_directory) && !mkdir($storage_directory, 0770, true) && !is_dir($storage_directory)) {
                    $error_message = "Unable to prepare secure file storage.";
                } else {
                    $stored_file_name = bin2hex(random_bytes(16)) . '.' . $extension;
                    $stored_file_path = $storage_directory . DIRECTORY_SEPARATOR . $stored_file_name;

                    if (!move_uploaded_file($upload['tmp_name'], $stored_file_path)) {
                        $error_message = "Unable to store the uploaded file. Please try again.";
                    } else {
                        try {
                            $insert_query = mysqli_prepare($conn, "
                                INSERT INTO class_materials
                                    (class_id, teacher_id, title, description, category, original_file_name, stored_file_name, mime_type, file_size)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            mysqli_stmt_bind_param(
                                $insert_query,
                                "iissssssi",
                                $target_class_id,
                                $teacher_id,
                                $title,
                                $description,
                                $category,
                                $original_file_name,
                                $stored_file_name,
                                $mime_type,
                                $file_size
                            );
                            mysqli_stmt_execute($insert_query);
                            mysqli_stmt_close($insert_query);
                            $_SESSION['class_material_success'] = "File uploaded for " . $assigned_classes[$target_class_id] . ".";
                            header("Location: materials.php?class_id=" . $target_class_id);
                            exit();
                        } catch (mysqli_sql_exception $error) {
                            if (is_file($stored_file_path) && !unlink($stored_file_path)) {
                                error_log("Unable to remove unregistered class material file: " . $stored_file_path);
                            }
                            error_log("Unable to save class material: " . $error->getMessage());
                            $error_message = "Unable to save the uploaded file. Please try again.";
                        }
                    }
                }
            }
        }
    }
}

$materials_query = mysqli_prepare($conn, "
    SELECT class_materials.id, class_materials.title, class_materials.description,
        class_materials.category, class_materials.original_file_name,
        class_materials.file_size, class_materials.uploaded_at, classes.class_name
    FROM class_materials
    INNER JOIN classes ON class_materials.class_id = classes.id
    WHERE class_materials.teacher_id = ?
    ORDER BY class_materials.uploaded_at DESC, class_materials.id DESC
");
mysqli_stmt_bind_param($materials_query, "i", $teacher_id);
mysqli_stmt_execute($materials_query);
$materials = mysqli_stmt_get_result($materials_query);

$page_title = "AcademyHub - Class Materials";
$topbar_title = "Class Materials";
$topbar_subtitle = "Upload notes and assignments for your classes";
$base_path = "../";
$active_nav = "materials";

require_once "../includes/header.php";
?>

<div class="student-container">
    <h2 class="form-title" id="upload-material">Upload Class Material</h2>

    <?php if ($success_message !== ''): ?>
        <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message !== ''): ?>
        <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <form method="POST" class="student-form" enctype="multipart/form-data">
        <?php echo csrf_input(); ?>

        <label for="material-title">Title</label>
        <input id="material-title" type="text" name="title" maxlength="150" value="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" required>

        <label for="material-category">Type</label>
        <select id="material-category" name="category" required>
            <option value="note" <?php echo $category === 'note' ? 'selected' : ''; ?>>Note</option>
            <option value="assignment" <?php echo $category === 'assignment' ? 'selected' : ''; ?>>Assignment</option>
        </select>

        <label for="material-class">Class</label>
        <select id="material-class" name="class_id" required>
            <option value="">Select an assigned class</option>
            <?php foreach ($assigned_classes as $class_id => $class_name): ?>
                <option value="<?php echo $class_id; ?>" <?php echo $selected_class_id === $class_id ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($class_name, ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="material-description">Description (optional)</label>
        <textarea id="material-description" name="description" rows="3" maxlength="5000"><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></textarea>

        <label for="material-file">File</label>
        <input
            id="material-file"
            type="file"
            name="material_file"
            accept=".pdf,.doc,.docx,.txt,.rtf,.cs,.c,.cpp,.h,.java,.py"
            required
        >
        <small>PDF, Word, text, and source-code files up to 20 MB.</small>

        <div class="form-actions">
            <button type="submit" name="upload_material" class="add-button" <?php echo count($assigned_classes) === 0 ? 'disabled' : ''; ?>>Upload Material</button>
        </div>
    </form>

    <h2 class="form-title">My Uploaded Materials</h2>
    <div class="table-wrapper">
        <table class="student-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Class</th>
                    <th>File</th>
                    <th>Uploaded</th>
                    <th>Download</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($materials) > 0): ?>
                    <?php while ($material = mysqli_fetch_assoc($materials)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($material['title']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($material['category'])); ?></td>
                            <td><?php echo htmlspecialchars($material['class_name']); ?></td>
                            <td><?php echo htmlspecialchars($material['original_file_name']); ?></td>
                            <td><?php echo htmlspecialchars($material['uploaded_at']); ?></td>
                            <td><a href="../materials/download.php?id=<?php echo (int) $material['id']; ?>" class="edit-button">Download</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">You have not uploaded any class materials.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
