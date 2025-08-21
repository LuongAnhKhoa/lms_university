<?php
// grades.php - Student grade report
require_once '../config/database.php';
requireLogin();

if (!hasRole('student')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get grades for enrolled courses
$query = "SELECT c.title as course_title, c.course_code, e.final_grade
          FROM courses c
          JOIN enrollments e ON c.id = e.course_id
          WHERE e.student_id = ? AND e.status = 'enrolled'";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng điểm của tôi - University LMS</title>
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
        .dashboard-layout {
            display: flex;
            flex-direction: row;
            min-height: calc(100vh - 56px);
        }
        .student-sidebar {
            width: 240px;
            min-width: 240px;
            max-width: 240px;
            background: #fff;
            border-right: 1px solid #e9ecef;
            overflow-y: auto;
            height: calc(100vh - 56px);
            position: fixed;
            top: 56px;
            left: 0;
            z-index: 100;
        }
        .main-content {
            flex: 1;
            margin-left: 300px;
            padding: 32px 32px 32px 32px;
            background: #f8f9fa;
            min-height: calc(100vh - 56px);
            box-sizing: border-box;
        }
        @media (max-width: 991px) {
            .dashboard-layout {
                flex-direction: column;
            }
            .student-sidebar {
                position: relative;
                width: 100%;
                min-width: 0;
                max-width: 100%;
                height: auto;
                top: 0;
                border-right: none;
            }
            .main-content {
                margin-left: 0;
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/student_navbar.php'; ?>
    <div class="container-fluid">
        <div class="dashboard-layout">
            <div class="student-sidebar">
                <?php include '../includes/student_sidebar.php'; ?>
            </div>
            <div class="main-content">
                <main class="px-md-4">
                    <div class="pt-4 pb-2 mb-3 border-bottom">
                        <h2><i class="fas fa-graduation-cap"></i> My Grade Report</h2>
                    </div>
                    <div class="card mb-4">
                        <div class="card-body">
                            <?php if (empty($grades)): ?>
                                <div class="text-center text-muted py-4">No grades available for any course.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Course</th>
                                                <th>Code</th>
                                                <th>Final Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($grades as $g): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($g['course_title']); ?></td>
                                                    <td><?php echo htmlspecialchars($g['course_code']); ?></td>
                                                    <td><?php echo $g['final_grade'] !== null ? htmlspecialchars($g['final_grade']) : '<span class=\'text-muted\'>Not available</span>'; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
