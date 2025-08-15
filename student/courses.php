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

// Xử lý đăng ký khóa học
if (isset($_POST['register_course'])) {
    $course_id = (int)$_POST['course_id'];
    $student_id = $_SESSION['user_id']; // hoặc $_SESSION['student_id'] tùy session bạn lưu

    // Kiểm tra xem đã đăng ký khóa học này chưa
    $stmt = $db->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
    $stmt->execute([$student_id, $course_id]);

    if (!$stmt->fetch()) {
        // Chưa đăng ký, tiến hành thêm mới
        $stmt = $db->prepare("INSERT INTO enrollments (student_id, course_id, status, enrollment_date) VALUES (?, ?, 'enrolled', NOW())");
        $stmt->execute([$student_id, $course_id]);
        $message = "You have successfully enrolled in the course!";
    } else {
        // Đã đăng ký rồi
        $message = "You are already enrolled in this course!";
    }
}

// Lấy danh sách tất cả khóa học
$stmt = $db->query("SELECT c.*, u.first_name, u.last_name FROM courses c LEFT JOIN users u ON c.instructor_id = u.id ORDER BY c.created_at DESC");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách khóa học đã đăng ký
$stmt = $db->prepare("SELECT course_id FROM enrollments WHERE student_id = ? AND status = 'enrolled'");
$stmt->execute([$user_id]); // nếu $user_id là ID sinh viên hiện tại
$enrolled_ids = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'course_id');

// Lấy thông tin chi tiết các khóa học đã đăng ký
$stmt = $db->prepare("SELECT c.*, e.enrollment_date FROM courses c
    JOIN enrollments e ON c.id = e.course_id
    WHERE e.student_id = ? AND e.status = 'enrolled'");
$stmt->execute([$user_id]);
$my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Browse Courses</title>
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/student_navbar.php'; ?>
    <div class="container mt-4">
        <h1 class="dashboard-title mb-4"><i class="fas fa-book"></i> Browse Courses</h1>
        <?php if (!empty($message)): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <div class="card">
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Code</th>
                            <th>Instructor</th>
                            <th>Created</th>
                            <th>Action</th>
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
                                <?php if (in_array($course['id'], $enrolled_ids)): ?>
                                <span class="badge bg-success">Enrolled</span>
                                <?php else: ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                    <button type="submit" name="register_course"
                                        class="btn btn-sm btn-warning">Register</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($courses)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No courses available.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0"><i class="fas fa-check"></i> Your Enrolled Courses</h6>
            </div>
            <div class="card-body">
                <ul class="list-group">
                    <?php foreach ($my_courses as $course): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?php echo htmlspecialchars($course['title']); ?>
                        <span
                            class="badge bg-info"><?php echo date('d/m/Y', strtotime($course['enrollment_date'])); ?></span>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($my_courses)): ?>
                    <li class="list-group-item text-muted">You have not enrolled in any courses.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</body>

</html>