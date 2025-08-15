<?php
require_once '../config/database.php';
requireLogin();
if (!hasRole('student')) {
    header('Location: ../auth/login.php');
    exit();
}
$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Lấy danh sách assignment của các khóa học đã đăng ký
$stmt = $db->prepare("SELECT a.*, c.title as course_title FROM assignments a JOIN courses c ON a.course_id = c.id JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? AND e.status = 'enrolled' ORDER BY a.due_date ASC");
$stmt->execute([$user_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý nộp bài
$message = '';
if (isset($_POST['submit_assignment'])) {
    $assignment_id = (int)$_POST['assignment_id'];
    $file_path = '';
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/assignments/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $filename = uniqid() . '_' . basename($_FILES['submission_file']['name']);
        $file_path = $upload_dir . $filename;
        move_uploaded_file($_FILES['submission_file']['tmp_name'], $file_path);
    }
    if ($assignment_id && $file_path) {
        $stmt = $db->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, file_path, submitted_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$assignment_id, $user_id, $file_path]);
        $message = 'Assignment submitted successfully!';
    } else {
        $message = 'Please select a file to submit.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Assignments</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/student_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-tasks"></i> My Assignments</h1>
        <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Course</th>
                            <th>Due Date</th>
                            <th>Submission</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                            <td><?php echo htmlspecialchars($assignment['course_title']); ?></td>
                            <td><?php echo htmlspecialchars($assignment['due_date']); ?></td>
                            <td>
                                <form method="post" enctype="multipart/form-data"
                                    class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="assignment_id" value="<?php echo $assignment['id']; ?>">
                                    <input type="file" name="submission_file" class="form-control form-control-sm"
                                        required>
                                    <button type="submit" name="submit_assignment"
                                        class="btn btn-success btn-sm">Submit</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($assignments)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No assignments found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>