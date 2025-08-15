<?php
require_once '../config/database.php';
requireLogin();
if (!hasRole('instructor')) {
    header('Location: ../auth/login.php');
    exit();
}
$database = new Database();
$db = $database->getConnection();

$message = '';
if (isset($_POST['create_course'])) {
    $title = trim($_POST['title']);
    $code = trim($_POST['course_code']);
    $semester = trim($_POST['semester']);
    $year = trim($_POST['year']);
    if ($title && $code && $semester && $year) {
        $stmt = $db->prepare("INSERT INTO courses (title, course_code, semester, year, instructor_id, status, created_at) VALUES (?, ?, ?, ?, ?, 'active', NOW())");
        $stmt->execute([$title, $code, $semester, $year, $_SESSION['user_id']]);
        $message = 'Course created successfully!';
    } else {
        $message = 'Please fill in all required fields!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create Course</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/instructor_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-book"></i> Create Course</h1>
        <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label for="title" class="form-label">Course Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="course_code" class="form-label">Course Code</label>
                        <input type="text" class="form-control" id="course_code" name="course_code" required>
                    </div>
                    <div class="mb-3">
                        <label for="semester" class="form-label">Semester</label>
                        <input type="text" class="form-control" id="semester" name="semester" required>
                    </div>
                    <div class="mb-3">
                        <label for="year" class="form-label">Year</label>
                        <input type="number" class="form-control" id="year" name="year" required>
                    </div>
                    <button type="submit" name="create_course" class="btn btn-primary">Create Course</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>