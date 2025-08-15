<?php
require_once '../config/database.php';
requireLogin();

// Chỉ cho phép instructor truy cập
if (!hasRole('instructor')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Lấy danh sách khóa học mà instructor này dạy
$stmt = $db->prepare("SELECT * FROM courses WHERE instructor_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';

if (isset($_POST['create_assignment'])) {
    $title = trim($_POST['title']);
    $course_id = (int)$_POST['course_id'];
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];

    // Kiểm tra dữ liệu bắt buộc
    if ($title && $course_id && $due_date) {
        // Xác nhận course_id thuộc quyền của instructor
        $stmt = $db->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        $course_exists = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($course_exists) {
            // Thêm assignment vào DB
            $stmt = $db->prepare("
                INSERT INTO assignments (title, course_id, description, due_date, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$title, $course_id, $description, $due_date, $_SESSION['user_id']]);

            $message = 'Assignment created successfully!';
        } else {
            $message = 'Invalid course selection!';
        }
    } else {
        $message = 'Please fill in all required fields!';
    }
}

$stmt = $db->prepare("SELECT a.*, c.title as course_title FROM assignments a JOIN courses c ON a.course_id = c.id JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? AND e.status = 'enrolled' ORDER BY a.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create Assignment</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/instructor_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-tasks"></i> Create Assignment</h1>
        <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label for="title" class="form-label">Assignment Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="course_id" class="form-label">Course</label>
                        <select class="form-control" id="course_id" name="course_id" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>">
                                <?php echo htmlspecialchars($course['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description (optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="due_date" class="form-label">Due Date</label>
                        <input type="date" class="form-control" id="due_date" name="due_date" required>
                    </div>
                    <button type="submit" name="create_assignment" class="btn btn-success">Create Assignment</button>
                </form>
            </div>
        </div>
        <div class="mt-4">
            <h2 class="dashboard-title mb-4"><i class="fas fa-clock"></i> Recent Assignments</h2>
            <div class="card">
                <div class="card-body">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Course</th>
                                <th>Due Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_assignments as $assignment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['course_title']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['due_date']); ?></td>
                                <td>
                                    <a href="edit_assignment.php?id=<?php echo $assignment['id']; ?>"
                                        class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete_assignment.php?id=<?php echo $assignment['id']; ?>"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('Are you sure you want to delete this assignment?');">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>