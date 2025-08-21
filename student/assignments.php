<?php
// assignments.php - Danh sách bài tập cho sinh viên
require_once '../config/database.php';
requireLogin();
if (!hasRole('student')) {
    header('Location: ../auth/login.php');
    exit();
}
$database = new Database();
$db = $database->getConnection();

// Add some sample assignments for each course if not available
$stmt = $db->prepare("SELECT id FROM courses");
$stmt->execute();
$course_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
foreach ($course_ids as $cid) {
    $check = $db->prepare("SELECT COUNT(*) FROM assignments WHERE course_id = ?");
    $check->execute([$cid]);
    $count = $check->fetchColumn();
    if ($count < 2) {
        // Get instructor_id of the course
        $ins_stmt = $db->prepare("SELECT instructor_id FROM courses WHERE id = ?");
        $ins_stmt->execute([$cid]);
        $instructor_id = $ins_stmt->fetchColumn();
        $samples = [
            ['Chapter 1 Assignment', 'Complete chapter 1 questions', date('Y-m-d', strtotime('+7 days'))],
            ['Chapter 2 Assignment', 'Complete chapter 2 exercises', date('Y-m-d', strtotime('+14 days'))]
        ];
        foreach ($samples as $s) {
            $exist = $db->prepare("SELECT id FROM assignments WHERE course_id = ? AND title = ?");
            $exist->execute([$cid, $s[0]]);
            if (!$exist->fetch()) {
                $add = $db->prepare("INSERT INTO assignments (course_id, title, description, due_date, created_by) VALUES (?, ?, ?, ?, ?)");
                $add->execute([$cid, $s[0], $s[1], $s[2], $instructor_id]);
            }
        }
    }
}

// Lấy danh sách môn học đã đăng ký
$courses = $db->query("SELECT c.id, c.title FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = " . intval($_SESSION['user_id']) . " AND e.status = 'enrolled'")->fetchAll(PDO::FETCH_ASSOC);

// Lấy trạng thái lọc
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Lấy danh sách bài tập theo trạng thái
$query = "SELECT a.*, c.title as course_title FROM assignments a JOIN courses c ON a.course_id = c.id JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? AND e.status = 'enrolled'";
$params = [$_SESSION['user_id']];
if ($status_filter === 'submitted') {
    $query .= " AND a.id IN (SELECT assignment_id FROM submissions WHERE student_id = ? AND status = 'submitted')";
    $params[] = $_SESSION['user_id'];
} elseif ($status_filter === 'graded') {
    $query .= " AND a.id IN (SELECT assignment_id FROM submissions WHERE student_id = ? AND status = 'graded')";
    $params[] = $_SESSION['user_id'];
} elseif ($status_filter === 'pending') {
    $query .= " AND a.id NOT IN (SELECT assignment_id FROM submissions WHERE student_id = ?)";
    $params[] = $_SESSION['user_id'];
}
$query .= " ORDER BY a.due_date ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle submit assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignment_id = intval($_POST['assignment_id'] ?? 0);
    $student_id = $_SESSION['user_id'];
    $file = $_FILES['submission_file'] ?? null;
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    if ($assignment_id && $file && $file['error'] === UPLOAD_ERR_OK && in_array($file['type'], $allowed_types)) {
        $upload_dir = '../uploads/submissions/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $filename = 'assignment_' . $assignment_id . '_student_' . $student_id . '_' . time() . '_' . basename($file['name']);
        $target = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target)) {
            $stmt = $db->prepare("INSERT INTO submissions (assignment_id, student_id, file_path, status, submitted_at) VALUES (?, ?, ?, 'submitted', NOW()) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path), status='submitted', submitted_at=NOW()");
            $stmt->execute([$assignment_id, $student_id, $filename]);
        }
    }
    header("Location: assignments.php");
    exit;
}
// Handle update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_submission'])) {
    $assignment_id = intval($_POST['assignment_id'] ?? 0);
    $student_id = $_SESSION['user_id'];
    $file = $_FILES['edit_submission_file'] ?? null;
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    if ($assignment_id && $file && $file['error'] === UPLOAD_ERR_OK && in_array($file['type'], $allowed_types)) {
        $upload_dir = '../uploads/submissions/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $filename = 'assignment_' . $assignment_id . '_student_' . $student_id . '_' . time() . '_' . basename($file['name']);
        $target = $upload_dir . $filename;
        if (move_uploaded_file($file['tmp_name'], $target)) {
            $stmt = $db->prepare("UPDATE submissions SET file_path=?, submitted_at=NOW() WHERE assignment_id=? AND student_id=? AND status='submitted'");
            $stmt->execute([$filename, $assignment_id, $student_id]);
        }
    }
    header("Location: assignments.php");
    exit;
}
// Handle delete submission
if (isset($_POST['delete_submission'])) {
    $assignment_id = intval($_POST['assignment_id'] ?? 0);
    $student_id = $_SESSION['user_id'];
    $stmt = $db->prepare("DELETE FROM submissions WHERE assignment_id=? AND student_id=? AND status='submitted'");
    $stmt->execute([$assignment_id, $student_id]);
    header("Location: assignments.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments - University LMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .filter-btn.active { background: #1976d2; color: #fff; }
        .status-badge { font-size: 0.95em; }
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
            width: 220px;
            min-width: 220px;
            max-width: 220px;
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
                    <h2><i class="fas fa-tasks"></i> Assignments</h2>
                </div>
                <!-- Status Filter -->
                <div class="mb-3">
                    <a href="?status=all" class="btn filter-btn btn-outline-primary me-2 <?php echo $status_filter=='all'?'active':''; ?>">All</a>
                    <a href="?status=pending" class="btn filter-btn btn-outline-warning me-2 <?php echo $status_filter=='pending'?'active':''; ?>">Pending</a>
                    <a href="?status=submitted" class="btn filter-btn btn-outline-success me-2 <?php echo $status_filter=='submitted'?'active':''; ?>">Submitted</a>
                    <a href="?status=graded" class="btn filter-btn btn-outline-info <?php echo $status_filter=='graded'?'active':''; ?>">Graded</a>
                </div>
                <div class="card mb-4">
                    <div class="card-body">
                        <?php if (empty($assignments)): ?>
                            <div class="text-center text-muted py-4">No assignments found.</div>
                        <?php else: ?>
                            <!-- Assignment Table -->
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Title</th>
                                            <th>Course</th>
                                            <th>Due Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assignments as $a):
                                            $sub_stmt = $db->prepare("SELECT status FROM submissions WHERE assignment_id = ? AND student_id = ?");
                                            $sub_stmt->execute([$a['id'], $_SESSION['user_id']]);
                                            $sub = $sub_stmt->fetchColumn();
                                            $status = 'Pending';
                                            $badge = 'secondary';
                                            if ($sub === 'submitted') { $status = 'Submitted'; $badge = 'success'; }
                                            elseif ($sub === 'graded') { $status = 'Graded'; $badge = 'info'; }
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($a['title']); ?></td>
                                            <td><?php echo htmlspecialchars($a['course_title']); ?></td>
                                            <td><?php echo isset($a['due_date']) ? date('d/m/Y', strtotime($a['due_date'])) : '-'; ?></td>
                                            <td><span class="badge bg-<?php echo $badge; ?> status-badge"><?php echo $status; ?></span></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="showViewModal('<?php echo addslashes($a['title']); ?>','<?php echo addslashes($a['course_title']); ?>','<?php echo isset($a['due_date']) ? date('d/m/Y', strtotime($a['due_date'])) : '-'; ?>','<?php echo addslashes($a['description']); ?>')">View</button>
                                                <button class="btn btn-sm btn-success" onclick="showSubmitModal(<?php echo $a['id']; ?>)">Submit</button>
                                                <?php
                                                // Kiểm tra nếu đã nộp và chưa chấm thì cho phép sửa
                                                $sub_stmt = $db->prepare("SELECT status FROM submissions WHERE assignment_id = ? AND student_id = ?");
                                                $sub_stmt->execute([$a['id'], $_SESSION['user_id']]);
                                                $sub = $sub_stmt->fetchColumn();
                                                if ($sub === 'submitted') {
                                                ?>
                                                <button class="btn btn-sm btn-warning" onclick="showEditModal(<?php echo $a['id']; ?>)">Edit Submission</button>
                                                <?php } ?>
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
<!-- Single View Modal -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewModalLabel">Assignment Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="viewModalBody">
        <!-- Content will be injected by JS -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<!-- Single Submit Modal -->
<div class="modal fade" id="submitModal" tabindex="-1" aria-labelledby="submitModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="assignment_id" id="modal_assignment_id">
        <div class="modal-header">
          <h5 class="modal-title" id="submitModalLabel">Submit Assignment</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="submission_file_modal" class="form-label">Upload PDF or Word file</label>
            <input type="file" class="form-control" id="submission_file_modal" name="submission_file" accept=".pdf,.doc,.docx" required>
            <small class="text-muted">Accepted formats: PDF, DOC, DOCX</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" name="submit_assignment">Submit</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- Single Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="assignment_id" id="edit_modal_assignment_id">
        <div class="modal-header">
          <h5 class="modal-title" id="editModalLabel">Edit Submission</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="edit_submission_file_modal" class="form-label">Upload new PDF or Word file</label>
            <input type="file" class="form-control" id="edit_submission_file_modal" name="edit_submission_file" accept=".pdf,.doc,.docx">
            <small class="text-muted">Accepted formats: PDF, DOC, DOCX</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" name="edit_submission">Update</button>
          <button type="submit" class="btn btn-danger" name="delete_submission" onclick="return confirm('Are you sure you want to delete this submission?');">Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showViewModal(title, course, due, desc) {
    var body = '<p><strong>Title:</strong> ' + title + '</p>';
    body += '<p><strong>Course:</strong> ' + course + '</p>';
    body += '<p><strong>Due Date:</strong> ' + due + '</p>';
    body += '<p><strong>Description:</strong> ' + desc + '</p>';
    document.getElementById('viewModalBody').innerHTML = body;
    var modal = new bootstrap.Modal(document.getElementById('viewModal'));
    modal.show();
}
function showSubmitModal(id) {
    document.getElementById('modal_assignment_id').value = id;
    var modal = new bootstrap.Modal(document.getElementById('submitModal'));
    modal.show();
}
function showEditModal(id) {
    document.getElementById('edit_modal_assignment_id').value = id;
    var modal = new bootstrap.Modal(document.getElementById('editModal'));
    modal.show();
}
</script>
</body>
</html>
