<?php
require_once '../config/database.php';
requireLogin();
if (!hasRole('instructor')) {
    header('Location: ../auth/login.php');
    exit();
}
$database = new Database();
$db = $database->getConnection();

$query = "SELECT s.*, a.title as assignment_title, c.title as course_title, u.first_name, u.last_name
          FROM assignment_submissions s
          JOIN assignments a ON s.assignment_id = a.id
          JOIN courses c ON a.course_id = c.id
          JOIN users u ON s.student_id = u.id
          WHERE c.instructor_id = ? AND s.grade IS NULL
          ORDER BY s.submitted_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';
if (isset($_POST['grade']) && isset($_POST['submission_id'])) {
    $grade = trim($_POST['grade']);
    $submission_id = (int)$_POST['submission_id'];
    $stmt = $db->prepare("UPDATE assignment_submissions SET grade = ? WHERE id = ?");
    $stmt->execute([$grade, $submission_id]);
    $message = 'Graded successfully!';
    header('Location: grading.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Grade Submissions</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/instructor_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-clipboard-check"></i> Grade Submissions</h1>
        <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Assignment</th>
                            <th>Submitted At</th>
                            <th>Submission</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($sub['course_title']); ?></td>
                            <td><?php echo htmlspecialchars($sub['assignment_title']); ?></td>
                            <td><?php echo htmlspecialchars($sub['submitted_at']); ?></td>
                            <td>
                                <a href="<?php echo htmlspecialchars($sub['file_path']); ?>" target="_blank"
                                    class="btn btn-sm btn-info">View</a>
                            </td>
                            <td>
                                <form method="post" class="d-flex">
                                    <input type="hidden" name="submission_id" value="<?php echo $sub['id']; ?>">
                                    <input type="text" name="grade" class="form-control form-control-sm me-2"
                                        placeholder="Grade" required>
                                    <button type="submit" name="grade" class="btn btn-success btn-sm">Submit</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($submissions)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No submissions to grade.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>