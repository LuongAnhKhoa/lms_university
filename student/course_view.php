<?php
// course_view.php - Xem chi tiết khóa học
require_once '../config/database.php';
requireLogin();

if (!hasRole('student')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$course = null;
if ($course_id) {
    $stmt = $db->prepare("SELECT c.*, u.first_name, u.last_name FROM courses c JOIN users u ON c.instructor_id = u.id WHERE c.id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$course) {
    echo '<div class="alert alert-danger m-4">Không tìm thấy khóa học.</div>';
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết khóa học - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <style>
    .navbar {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 1050;
    }
    .container-fluid {
        padding-top: 6px;
    }
    </style>
</head>
<body>
    <?php include '../includes/student_navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/student_sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="pt-4 pb-2 mb-3 border-bottom">
                    <h2><i class="fas fa-book"></i> <?php echo htmlspecialchars($course['title']); ?></h2>
                </div>
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Course code: <?php echo htmlspecialchars($course['course_code']); ?></h5>
                        <p class="card-text"><strong>Instructor:</strong> <?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?></p>
                        <p class="card-text"><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                        <a href="courses.php" class="btn btn-secondary mt-2"><i class="fas fa-arrow-left"></i> Back</a>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
