<?php
require_once '../config/database.php';
requireLogin();

// Chỉ cho phép instructor
if (!hasRole('instructor')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Lấy danh sách khóa học của instructor
$stmt = $db->prepare("SELECT * FROM courses WHERE instructor_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';

if (isset($_POST['create_quiz'])) {
    $title = trim($_POST['title']);
    $course_id = (int)$_POST['course_id'];
    $description = trim($_POST['description']);

    if ($title && $course_id) {
        // Kiểm tra khóa học có thuộc instructor không
        $stmt = $db->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        $course_exists = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($course_exists) {
            // Thêm quiz vào DB
            $stmt = $db->prepare("
                INSERT INTO quizzes (title, course_id, description, created_by, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$title, $course_id, $description, $_SESSION['user_id']]);

            $message = 'Quiz created successfully!';
        } else {
            $message = 'Invalid course selection!';
        }
    } else {
        $message = 'Please fill in all required fields!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create Quiz</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/instructor_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-question-circle"></i> Create Quiz</h1>
        <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label for="title" class="form-label">Quiz Title</label>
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
                    <button type="submit" name="create_quiz" class="btn btn-info">Create Quiz</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>