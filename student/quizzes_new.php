<?php
// quizzes.php - List of quizzes for students
require_once '../config/database.php';
requireLogin();

if (!hasRole('student')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get filter values
$filter_course = isset($_GET['course_id']) ? $_GET['course_id'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Get student's enrolled courses for filter dropdown
$courses_query = "SELECT c.id, c.title, c.course_code 
                 FROM courses c
                 JOIN enrollments e ON c.id = e.course_id
                 WHERE e.student_id = ? AND e.status = 'enrolled'
                 ORDER BY c.title";
$courses_stmt = $db->prepare($courses_query);
$courses_stmt->execute([$_SESSION['user_id']]);
$enrolled_courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build the query with filters
$query = "SELECT q.*, c.title as course_title, c.course_code,
          (SELECT COUNT(*) FROM quiz_attempts qa 
           WHERE qa.quiz_id = q.id AND qa.student_id = ?) as attempt_count,
          (SELECT qa.score FROM quiz_attempts qa 
           WHERE qa.quiz_id = q.id AND qa.student_id = ? 
           ORDER BY qa.attempt_date DESC LIMIT 1) as last_score
          FROM quizzes q
          JOIN courses c ON q.course_id = c.id
          JOIN enrollments e ON c.id = e.course_id
          WHERE e.student_id = ? AND e.status = 'enrolled'";

$params = [$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']];

if ($filter_course) {
    $query .= " AND q.course_id = ?";
    $params[] = $filter_course;
}

// Add status filter
if ($filter_status == 'completed') {
    $query .= " AND (SELECT COUNT(*) FROM quiz_attempts qa 
                    WHERE qa.quiz_id = q.id AND qa.student_id = ?) > 0";
    $params[] = $_SESSION['user_id'];
} elseif ($filter_status == 'pending') {
    $query .= " AND (SELECT COUNT(*) FROM quiz_attempts qa 
                    WHERE qa.quiz_id = q.id AND qa.student_id = ?) = 0";
    $params[] = $_SESSION['user_id'];
}

$query .= " ORDER BY q.due_date ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process each quiz to determine status
foreach ($quizzes as &$quiz) {
    $due_date = new DateTime($quiz['due_date']);
    $now = new DateTime();

    if ($quiz['attempt_count'] > 0) {
        $quiz['status'] = 'completed';
        $quiz['status_text'] = 'Completed';
        $quiz['status_class'] = 'success';
    } elseif ($now > $due_date) {
        $quiz['status'] = 'overdue';
        $quiz['status_text'] = 'Overdue';
        $quiz['status_class'] = 'danger';
    } else {
        $quiz['status'] = 'pending';
        $quiz['status_text'] = 'Pending';
        $quiz['status_class'] = 'warning';
    }
}
unset($quiz);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Quizzes - University LMS</title>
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
                    <div class="d-flex justify-content-between align-items-center pt-4 pb-2 mb-3 border-bottom">
                        <h2><i class="fas fa-clipboard-list"></i> My Quizzes</h2>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                                <i class="fas fa-filter"></i> Filters
                            </button>
                        </div>
                    </div>

                    <!-- Filter Section -->
                    <div class="collapse mb-4" id="filterCollapse">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-filter"></i> Filter Quizzes</h5>
                            </div>
                            <div class="card-body">
                                <form method="get" class="row g-3">
                                    <div class="col-md-6">
                                        <label for="course_id" class="form-label">Course</label>
                                        <select class="form-select" id="course_id" name="course_id">
                                            <option value="">All Courses</option>
                                            <?php foreach ($enrolled_courses as $course): ?>
                                                <option value="<?= $course['id'] ?>" <?= $filter_course==$course['id']?'selected':'' ?>>
                                                    <?= htmlspecialchars($course['title']) ?> (<?= htmlspecialchars($course['course_code']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="">All Statuses</option>
                                            <option value="pending" <?= $filter_status=='pending'?'selected':'' ?>>Pending</option>
                                            <option value="completed" <?= $filter_status=='completed'?'selected':'' ?>>Completed</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Apply Filters
                                        </button>
                                        <a href="quizzes.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-redo"></i> Reset
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Quizzes List -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <?php if (empty($quizzes)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                                    <h5>No quizzes found</h5>
                                    <p>Try adjusting your filters or check back later for new quizzes.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Quiz Name</th>
                                                <th>Course</th>
                                                <th>Due Date</th>
                                                <th>Status</th>
                                                <th>Score</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($quizzes as $q): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($q['title']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($q['description']); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($q['course_title']); ?> 
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($q['course_code']); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php echo isset($q['due_date']) ? date('M d, Y', strtotime($q['due_date'])) : '-'; ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php 
                                                            if (isset($q['due_date'])) {
                                                                $due_date = new DateTime($q['due_date']);
                                                                $now = new DateTime();
                                                                $interval = $now->diff($due_date);

                                                                if ($now > $due_date) {
                                                                    echo '<span class="text-danger">Overdue</span>';
                                                                } elseif ($interval->days == 0) {
                                                                    echo '<span class="text-warning">Due today</span>';
                                                                } elseif ($interval->days == 1) {
                                                                    echo '<span class="text-warning">Due tomorrow</span>';
                                                                } else {
                                                                    echo $interval->days . ' days left';
                                                                }
                                                            }
                                                            ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $q['status_class']; ?>">
                                                            <?php echo $q['status_text']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($q['attempt_count'] > 0): ?>
                                                            <span class="fw-bold"><?php echo htmlspecialchars($q['last_score']); ?>%</span>
                                                            <br>
                                                            <small class="text-muted"><?php echo $q['attempt_count']; ?> attempt(s)</small>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not attempted</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($q['status'] == 'pending'): ?>
                                                            <a href="take_quiz.php?id=<?php echo $q['id']; ?>" class="btn btn-sm btn-primary">
                                                                <i class="fas fa-play"></i> Start Quiz
                                                            </a>
                                                        <?php elseif ($q['status'] == 'completed'): ?>
                                                            <a href="quiz_results.php?id=<?php echo $q['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-chart-bar"></i> View Results
                                                            </a>
                                                            <?php if (strtotime($q['due_date']) > time()): ?>
                                                                <a href="take_quiz.php?id=<?php echo $q['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                                                    <i class="fas fa-redo"></i> Retake
                                                                </a>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-secondary" disabled>
                                                                <i class="fas fa-lock"></i> Unavailable
                                                            </button>
                                                        <?php endif; ?>
                                                    </td>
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