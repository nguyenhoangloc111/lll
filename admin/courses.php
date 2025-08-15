<?php

require_once '../config/database.php';
requireLogin();
if (!hasRole('admin')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Xử lý thêm mới
if (isset($_POST['add_course'])) {
    $stmt = $db->prepare("INSERT INTO courses (title, course_code, instructor_id, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([
        $_POST['title'],
        $_POST['course_code'],
        $_POST['instructor_id']
    ]);
    header('Location: courses.php');
    exit();
}

// Xử lý sửa
if (isset($_POST['edit_course'])) {
    $stmt = $db->prepare("UPDATE courses SET title = ?, course_code = ?, instructor_id = ? WHERE id = ?");
    $stmt->execute([
        $_POST['title'],
        $_POST['course_code'],
        $_POST['instructor_id'],
        $_POST['course_id']
    ]);
    header('Location: courses.php');
    exit();
}

// Xử lý xóa
if (isset($_GET['delete_id'])) {
    $stmt = $db->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$_GET['delete_id']]);
    header('Location: courses.php');
    exit();
}

// Lấy danh sách khóa học
$stmt = $db->query("SELECT c.*, u.first_name, u.last_name FROM courses c LEFT JOIN users u ON c.instructor_id = u.id ORDER BY c.created_at DESC");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách giảng viên
$instructors = $db->query("SELECT id, first_name, last_name FROM users WHERE role = 'instructor'")->fetchAll(PDO::FETCH_ASSOC);

// Nếu sửa, lấy dữ liệu khóa học
$edit_course = null;
if (isset($_GET['edit_id'])) {
    $stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_course = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Course Management - Admin</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/admin_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-book"></i> Course Management</h1>
        <div class="card mb-4">
            <div class="card-body">
                <!-- Form thêm/sửa -->
                <form method="post" class="row g-3">
                    <input type="hidden" name="course_id" value="<?php echo $edit_course['id'] ?? ''; ?>">
                    <div class="col-md-4">
                        <input type="text" name="title" class="form-control" placeholder="Course Title" required
                            value="<?php echo $edit_course['title'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="course_code" class="form-control" placeholder="Course Code" required
                            value="<?php echo $edit_course['course_code'] ?? ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="instructor_id" class="form-control" required>
                            <option value="">Select Instructor</option>
                            <?php foreach ($instructors as $ins): ?>
                            <option value="<?php echo $ins['id']; ?>"
                                <?php if (($edit_course['instructor_id'] ?? '') == $ins['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($ins['first_name'] . ' ' . $ins['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <?php if ($edit_course): ?>
                        <button type="submit" name="edit_course" class="btn btn-primary w-100">Update</button>
                        <a href="courses.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                        <?php else: ?>
                        <button type="submit" name="add_course" class="btn btn-success w-100">Add</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Code</th>
                            <th>Instructor</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['title']); ?></td>
                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['created_at']); ?></td>
                            <td>
                                <a href="courses.php?edit_id=<?php echo $course['id']; ?>"
                                    class="btn btn-sm btn-primary">Edit</a>
                                <a href="courses.php?delete_id=<?php echo $course['id']; ?>"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirm('Delete this course?');">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($courses)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No courses found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>