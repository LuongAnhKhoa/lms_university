<?php
require_once '../config/database.php';
requireLogin();

if (!hasRole('student')) {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get list of enrolled courses

// Handle course registration/unregistration
$register_success = null;
$unregister_success = null;
if (isset($_POST['register_course_id'])) {
    $course_id = intval($_POST['register_course_id']);
    // Check if already enrolled
    $check = $db->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled'");
    $check->execute([$_SESSION['user_id'], $course_id]);
    if (!$check->fetch()) {
        $ins = $db->prepare("INSERT INTO enrollments (student_id, course_id, status, enrollment_date) VALUES (?, ?, 'enrolled', NOW())");
        $register_success = $ins->execute([$_SESSION['user_id'], $course_id]);
    } else {
        $register_success = false;
    }
}
if (isset($_POST['unregister_course_id'])) {
    $course_id = intval($_POST['unregister_course_id']);
    $del = $db->prepare("DELETE FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'enrolled'");
    $unregister_success = $del->execute([$_SESSION['user_id'], $course_id]);
}

// Get list of all courses

// Add some sample courses if there's no data
$stmt = $db->prepare("SELECT COUNT(*) FROM courses");
$stmt->execute();
$course_count = $stmt->fetchColumn();
if ($course_count < 6) {
    // Get any instructor to assign instructor_id
    $ins_stmt = $db->prepare("SELECT id FROM users WHERE role = 'instructor' LIMIT 1");
    $ins_stmt->execute();
    $ins_id = $ins_stmt->fetchColumn();
    if ($ins_id) {
        $samples = [
            ['Basic PHP Programming', 'PHP101', 'Introductory course for web programming with PHP'],
            ['MySQL Database', 'DB201', 'Learn how to design and query MySQL databases'],
            ['Web Interface Design', 'WEB301', 'Learn HTML, CSS, Bootstrap for modern web interfaces'],
            ['Python for Beginners', 'PY101', 'Basic Python course, suitable for programming beginners'],
            ['Advanced JavaScript', 'JS201', 'Advanced JavaScript programming with practical web applications'],
            ['Mobile App Development', 'MOB401', 'Learn about mobile app development with Flutter and React Native']
        ];
        foreach ($samples as $s) {
            $check = $db->prepare("SELECT id FROM courses WHERE course_code = ?");
            $check->execute([$s[1]]);
            if (!$check->fetch()) {
                $add = $db->prepare("INSERT INTO courses (title, course_code, instructor_id, description) VALUES (?, ?, ?, ?)");
                $add->execute([$s[0], $s[1], $ins_id, $s[2]]);
            }
        }
    }
}

$all_courses = [];
$stmt = $db->prepare("SELECT c.*, u.first_name, u.last_name FROM courses c JOIN users u ON c.instructor_id = u.id");
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $all_courses[] = $row;
}

// Get list of enrolled courses
$enrolled_ids = [];
$stmt = $db->prepare("SELECT course_id FROM enrollments WHERE student_id = ? AND status = 'enrolled'");
$stmt->execute([$_SESSION['user_id']]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $enrolled_ids[] = $row['course_id'];
}

// Get details of enrolled courses to display as before
$query = "SELECT c.*, u.first_name, u.last_name, e.enrollment_date
          FROM courses c
          JOIN enrollments e ON c.id = e.course_id
          JOIN users u ON c.instructor_id = u.id
          WHERE e.student_id = ? AND e.status = 'enrolled'";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$enrolled_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - University LMS</title>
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
        .card .card-body {
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px 18px 18px 18px;
        }
        .card-title {
            word-break: break-word;
            text-align: center;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }
        .card .d-flex.justify-content-between.align-items-center {
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 6px;
        }
        .card .btn, .card .badge {
            white-space: nowrap;
        }
        .mb-2, .mb-3, .mb-4 {
            word-break: break-word;
        }
        .card .mb-2 {
            margin-bottom: 0.5rem !important;
        }
        .card .btn {
            min-width: 110px;
        }
        @media (max-width: 767px) {
            .card .card-body {
                min-height: 160px;
                padding: 14px 8px 12px 8px;
            }
            .card-title {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/student_navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/student_sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-book"></i> My Courses
                    </h1>
                </div>
                <?php if ($register_success === true): ?>
                    <div class="alert alert-success">Course registration successful!</div>
                <?php elseif ($register_success === false): ?>
                    <div class="alert alert-danger">You have already registered for this course or an error occurred.</div>
                <?php endif; ?>
                <?php if ($unregister_success === true): ?>
                    <div class="alert alert-warning">Unregistered from course successfully.</div>
                <?php elseif ($unregister_success === false): ?>
                    <div class="alert alert-danger">Unregistration failed.</div>
                <?php endif; ?>


                <?php
                // Gợi ý 3 khóa học ngẫu nhiên chưa đăng ký
                $suggest_courses = array_filter($all_courses, function($c) use ($enrolled_ids) {
                    return !in_array($c['id'], $enrolled_ids);
                });
                shuffle($suggest_courses);
                $suggest_courses = array_slice($suggest_courses, 0, 3);
                ?>

                <?php if (count($suggest_courses) > 0): ?>
                <h4 class="mb-3 mt-4 text-primary"><i class="fas fa-lightbulb"></i> Suggested Courses for You</h4>
                <div class="row mb-4">
                    <?php foreach ($suggest_courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card border-info shadow h-100">
                                <div class="card-body">
                                    <h5 class="card-title mb-1"><?php echo htmlspecialchars($course['title']); ?></h5>
                                    <div class="mb-2 text-muted small">
                                        <?php echo htmlspecialchars($course['course_code'] ?? ''); ?>
                                    </div>
                                    <div class="mb-2">
                                        <span class="fw-bold">Instructor:</span> <?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?>
                                    </div>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="register_course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-info mt-2">Register Now</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="d-flex align-items-center mb-2 mt-4">
                    <h4 class="mb-0 me-3"><i class="fas fa-list"></i> List of All Courses</h4>
                    <button class="btn btn-outline-secondary btn-sm" type="button" id="toggleAllCoursesBtn" onclick="toggleAllCourses()">
                        Show All Courses
                    </button>
                </div>
                <div class="row" id="allCoursesList" style="display:none;">
                    <?php foreach ($all_courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card border-left-primary shadow h-100">
                                <div class="card-body">
                                    <h5 class="card-title mb-1"><?php echo htmlspecialchars($course['title']); ?></h5>
                                    <div class="mb-2 text-muted small">
                                        <?php echo htmlspecialchars($course['course_code'] ?? ''); ?>
                                    </div>
                                    <div class="mb-2">
                                        <span class="fw-bold">Instructor:</span> <?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?>
                                    </div>
                                    <?php if (in_array($course['id'], $enrolled_ids)): ?>
                                        <span class="badge bg-success">Enrolled</span>
                                    <?php else: ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="register_course_id" value="<?php echo $course['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-primary mt-2">Register</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h4 class="mb-3 mt-5"><i class="fas fa-book"></i> Enrolled Courses</h4>
                <div class="row">
                    <?php if (empty($enrolled_courses)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-book fa-3x text-gray-300 mb-3"></i>
                            <p class="text-muted">You haven't enrolled in any courses yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($enrolled_courses as $course): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-left-primary shadow h-100">
                                    <div class="card-body">
                                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($course['title']); ?></h5>
                                        <div class="mb-2 text-muted small">
                                            <?php echo htmlspecialchars($course['course_code'] ?? ''); ?>
                                        </div>
                                        <div class="mb-2">
                                            <span class="fw-bold">Instructor:</span> <?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?>
                                        </div>
                                        <div class="mb-2">
                                            <span class="fw-bold">Enrollment Date:</span> <?php echo isset($course['enrollment_date']) ? date('m/d/Y', strtotime($course['enrollment_date'])) : ''; ?>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <a href="course_view.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-primary mt-2">
                                                <i class="fas fa-arrow-right"></i> View Details
                                            </a>
                                            <form method="post" class="d-inline ms-2" onsubmit="return confirm('Are you sure you want to unregister from this course?');">
                                                <input type="hidden" name="unregister_course_id" value="<?php echo $course['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger mt-2">Unregister</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleAllCourses() {
        var list = document.getElementById('allCoursesList');
        var btn = document.getElementById('toggleAllCoursesBtn');
        if (list.style.display === 'none') {
            list.style.display = '';
            btn.textContent = 'Hide All Courses';
        } else {
            list.style.display = 'none';
            btn.textContent = 'Show All Courses';
        }
    }
    </script>
</body>
</html>
