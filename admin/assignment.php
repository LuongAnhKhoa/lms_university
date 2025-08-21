<?php
// admin/assignment.php - Assignment List
include_once '../includes/admin_navbar.php'; // Already matches courses.php navbar
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();
$courses = $db->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);
// Mapping Vietnamese to English course names
$course_en = [
    'Toán' => 'Mathematics',
    'Vật lý' => 'Physics',
    'Hóa học' => 'Chemistry',
    'Sinh học' => 'Biology',
    'Tin học' => 'Computer Science',
    'Lịch sử' => 'History',
    'Địa lý' => 'Geography',
    'Tiếng Anh' => 'English',
    'Văn học' => 'Literature',
    // Add more mappings as needed
];
foreach ($courses as &$c) {
    if (isset($course_en[$c['title']])) {
        $c['title'] = $course_en[$c['title']];
    }
}
unset($c);

// Get assignments
$filter_course = isset($_GET['course_id']) ? $_GET['course_id'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

$sql = "SELECT a.*, c.title as course_title FROM assignments a JOIN courses c ON a.course_id = c.id WHERE 1";
if ($filter_course) $sql .= " AND a.course_id = " . intval($filter_course);
if ($filter_status) $sql .= " AND a.status = '" . addslashes($filter_status) . "'";
if ($filter_date) $sql .= " AND a.due_date = '" . addslashes($filter_date) . "'";
$sql .= " ORDER BY a.due_date DESC";
$assignments = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
// Handle add assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_assignment'])) {
    $title = trim($_POST['title'] ?? '');
    $course_id = intval($_POST['course_id'] ?? 0);
    $due_date = $_POST['due_date'] ?? '';
    $status = $_POST['status'] ?? 'open';
    $desc = trim($_POST['description'] ?? '');
    if ($title && $course_id && $due_date) {
        $stmt = $db->prepare("INSERT INTO assignments (title, course_id, due_date, status, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $course_id, $due_date, $status, $desc]);
        header("Location: assignment.php");
        exit;
    }
}

// Handle delete assignment
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $stmt = $db->prepare("DELETE FROM assignments WHERE id = ?");
    $stmt->execute([$del_id]);
    header("Location: assignment.php");
    exit;
}

// Handle edit assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_assignment'])) {
    $edit_id = intval($_POST['edit_id'] ?? 0);
    $title = trim($_POST['edit_title'] ?? '');
    $course_id = intval($_POST['edit_course_id'] ?? 0);
    $due_date = $_POST['edit_due_date'] ?? '';
    $status = $_POST['edit_status'] ?? 'open';
    $desc = trim($_POST['edit_description'] ?? '');
    if ($edit_id && $title && $course_id && $due_date) {
        $stmt = $db->prepare("UPDATE assignments SET title=?, course_id=?, due_date=?, status=?, description=? WHERE id=?");
        $stmt->execute([$title, $course_id, $due_date, $status, $desc, $edit_id]);
        header("Location: assignment.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment List - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1976d2;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --sidebar-width: 260px;
            --sidebar-bg: #ffffff;
            --sidebar-border: #e9ecef;
            --sidebar-hover: #e3f0ff;
            --sidebar-text: #495057;
            --sidebar-active: #1976d2;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-color);
            color: var(--dark-color);
            line-height: 1.6;
        }

        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.08);
            background-color: var(--dark-color) !important;
            color: #fff !important;
            padding: 0.8rem 0;
        }

        .navbar-brand {
            font-weight: 600;
            font-size: 1.2rem;
            color: var(--primary-color) !important;
        }

        .sidebar {
            background-color: var(--sidebar-bg);
            min-height: 100vh;
            border-right: 1px solid var(--sidebar-border);
            padding: 1.5rem 1rem 1rem;
            width: var(--sidebar-width);
            font-size: 1rem;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            overflow-y: auto;
            transition: all 0.3s ease;
        }

        .sidebar-sticky {
            position: relative;
            top: 0;
            height: calc(100vh - 60px);
            padding-top: 1rem;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: var(--sidebar-text);
            font-size: 0.95rem;
            border-radius: 8px;
            margin-bottom: 6px;
            padding: 12px 16px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
        }

        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background-color: var(--sidebar-hover);
            color: var(--sidebar-active);
            font-weight: 500;
        }

        .sidebar .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .sidebar .section-title {
            font-size: 0.85rem;
            color: var(--secondary-color);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 1.5rem;
            margin-bottom: 0.8rem;
            padding: 0 16px;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
            width: calc(100% - var(--sidebar-width));
            transition: all 0.3s ease;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: none;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        .card-header {
            background-color: #fff;
            border-bottom: 1px solid var(--sidebar-border);
            padding: 1rem 1.5rem;
            font-weight: 600;
            border-radius: 12px 12px 0 0 !important;
        }

        .btn {
            border-radius: 6px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #1565c0;
            border-color: #1565c0;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }

        .table {
            border-radius: 8px;
            overflow: hidden;
        }

        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid var(--sidebar-border);
            font-weight: 600;
            color: var(--sidebar-text);
        }

        .filter-bar {
            background: #fff;
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .filter-bar:hover {
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }

        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ced4da;
            padding: 0.6rem 0.9rem;
            transition: all 0.2s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(25, 118, 210, 0.25);
        }

        .badge {
            padding: 0.5em 0.8em;
            font-weight: 500;
            border-radius: 6px;
        }

        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .modal-header {
            border-bottom: 1px solid var(--sidebar-border);
            padding: 1.2rem 1.5rem;
            border-radius: 12px 12px 0 0;
        }

        .modal-footer {
            border-top: 1px solid var(--sidebar-border);
            padding: 1rem 1.5rem;
            border-radius: 0 0 12px 12px;
        }

        @media (max-width: 991px) {
            .sidebar { 
                width: 100%; 
                min-height: auto; 
                padding: 1rem; 
                position: relative;
            }
            .main-content { 
                margin-left: 0; 
                padding: 1rem;
                width: 100%;
            }
        }

        @media (max-width: 767px) {
            .card {
                margin-bottom: 1rem;
            }

            .btn {
                margin-bottom: 0.5rem;
            }

            .filter-bar {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
    <?php include '../includes/admin_sidebar.php'; ?>
    <!-- Sidebar is now above main content -->
        <main class="col-md-9 main-content order-1" style="padding-top:24px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2><i class="fa-solid fa-tasks"></i> Assignment List</h2>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAssignmentModal"><i class="fa fa-plus"></i> Add Assignment</button>
            </div>
            <!-- Filter Bar -->
            <form method="get" class="filter-bar row g-3 align-items-end mb-4">
                <div class="col-md-4">
                    <label for="course_id" class="form-label">Course</label>
                    <select class="form-select" id="course_id" name="course_id">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $filter_course==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="open" <?= $filter_status=='open'?'selected':'' ?>>Open</option>
                        <option value="closed" <?= $filter_status=='closed'?'selected':'' ?>>Closed</option>
                        <option value="graded" <?= $filter_status=='graded'?'selected':'' ?>>Graded</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="date" class="form-label">Due Date</label>
                    <input type="date" class="form-control" id="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-filter"></i> Filter</button>
                </div>
            </form>
            <!-- Assignment Table -->
            <div class="card">
                <div class="card-header">
                    <i class="fa fa-list"></i> All Assignments
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Course</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($assignments) === 0): ?>
                                <tr><td colspan="5" class="text-center text-muted">No assignments found.</td></tr>
                            <?php else: foreach ($assignments as $a): ?>
                            <tr>
                                <td><?= htmlspecialchars($a['title']) ?></td>
                                <td><?php
                                    $ct = $a['course_title'];
                                    echo isset($course_en[$ct]) ? htmlspecialchars($course_en[$ct]) : htmlspecialchars($ct);
                                ?></td>
                                <td><?= htmlspecialchars($a['due_date']) ?></td>
                                <td>
                                    <?php
                                    if (isset($a['status'])) {
                                        if ($a['status'] === 'open') {
                                            echo '<span class="badge bg-success">Open</span>';
                                        } elseif ($a['status'] === 'closed') {
                                            echo '<span class="badge bg-secondary">Closed</span>';
                                        } elseif ($a['status'] === 'graded') {
                                            echo '<span class="badge bg-info text-dark">Graded</span>';
                                        } else {
                                            echo '<span class="badge bg-light text-dark">Unknown</span>';
                                        }
                                    } else {
                                        echo '<span class="badge bg-light text-dark">Unknown</span>';
                                    }
                                    ?>
                                </td>
                                                                <td>
                                                                        <a href="assignment_view.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa fa-eye"></i> View</a>
                                                                        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editAssignmentModal<?= $a['id'] ?>"><i class="fa fa-edit"></i> Edit</button>
                                                                        <a href="assignment.php?delete_id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this assignment?');"><i class="fa fa-trash"></i> Delete</a>
                                                                        <?php if (isset($a['status']) && $a['status'] === 'open'): ?>
                                                                                <a href="assignment_close.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="fa fa-lock"></i> Close</a>
                                                                        <?php endif; ?>
                                                                        <!-- Edit Modal -->
                                                                        <div class="modal fade" id="editAssignmentModal<?= $a['id'] ?>" tabindex="-1" aria-labelledby="editAssignmentModalLabel<?= $a['id'] ?>" aria-hidden="true">
                                                                            <div class="modal-dialog">
                                                                                <div class="modal-content">
                                                                                    <form method="post">
                                                                                        <input type="hidden" name="edit_id" value="<?= $a['id'] ?>">
                                                                                        <div class="modal-header">
                                                                                            <h5 class="modal-title" id="editAssignmentModalLabel<?= $a['id'] ?>">Edit Assignment</h5>
                                                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                                        </div>
                                                                                        <div class="modal-body">
                                                                                            <div class="mb-3">
                                                                                                <label for="edit_title_<?= $a['id'] ?>" class="form-label">Title</label>
                                                                                                <input type="text" class="form-control" id="edit_title_<?= $a['id'] ?>" name="edit_title" value="<?= htmlspecialchars($a['title']) ?>" required>
                                                                                            </div>
                                                                                            <div class="mb-3">
                                                                                                <label for="edit_course_id_<?= $a['id'] ?>" class="form-label">Course</label>
                                                                                                <select class="form-select" id="edit_course_id_<?= $a['id'] ?>" name="edit_course_id" required>
                                                                                                    <?php foreach ($courses as $c): ?>
                                                                                                        <option value="<?= $c['id'] ?>" <?= $a['course_id']==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['title']) ?></option>
                                                                                                    <?php endforeach; ?>
                                                                                                </select>
                                                                                            </div>
                                                                                            <div class="mb-3">
                                                                                                <label for="edit_due_date_<?= $a['id'] ?>" class="form-label">Due Date</label>
                                                                                                <input type="date" class="form-control" id="edit_due_date_<?= $a['id'] ?>" name="edit_due_date" value="<?= htmlspecialchars($a['due_date']) ?>" required>
                                                                                            </div>
                                                                                            <div class="mb-3">
                                                                                                <label for="edit_status_<?= $a['id'] ?>" class="form-label">Status</label>
                                                                                                <select class="form-select" id="edit_status_<?= $a['id'] ?>" name="edit_status">
                                                                                                    <option value="open" <?= $a['status']=='open'?'selected':'' ?>>Open</option>
                                                                                                    <option value="closed" <?= $a['status']=='closed'?'selected':'' ?>>Closed</option>
                                                                                                    <option value="graded" <?= $a['status']=='graded'?'selected':'' ?>>Graded</option>
                                                                                                </select>
                                                                                            </div>
                                                                                            <div class="mb-3">
                                                                                                <label for="edit_description_<?= $a['id'] ?>" class="form-label">Description</label>
                                                                                                <textarea class="form-control" id="edit_description_<?= $a['id'] ?>" name="edit_description" rows="3"><?= htmlspecialchars($a['description']) ?></textarea>
                                                                                            </div>
                                                                                        </div>
                                                                                        <div class="modal-footer">
                                                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                                            <button type="submit" class="btn btn-primary" name="edit_assignment">Save Changes</button>
                                                                                        </div>
                                                                                    </form>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                                            <!-- Add Assignment Modal -->
                                            <div class="modal fade" id="addAssignmentModal" tabindex="-1" aria-labelledby="addAssignmentModalLabel" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="post">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="addAssignmentModalLabel">Add Assignment</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="mb-3">
                                                                    <label for="title" class="form-label">Title</label>
                                                                    <input type="text" class="form-control" id="title" name="title" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="course_id" class="form-label">Course</label>
                                                                    <select class="form-select" id="course_id" name="course_id" required>
                                                                        <option value="">Select Course</option>
                                                                        <?php foreach ($courses as $c): ?>
                                                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="due_date" class="form-label">Due Date</label>
                                                                    <input type="date" class="form-control" id="due_date" name="due_date" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="status" class="form-label">Status</label>
                                                                    <select class="form-select" id="status" name="status">
                                                                        <option value="open">Open</option>
                                                                        <option value="closed">Closed</option>
                                                                        <option value="graded">Graded</option>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="description" class="form-label">Description</label>
                                                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-primary" name="add_assignment">Add Assignment</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                </div>
            </div>
        </main>
        <!-- Sidebar -->
        <nav class="col-md-3 d-none d-md-block sidebar px-0 border-end order-2" style="position:sticky;top:0;z-index:2;">
            <div class="sidebar-sticky pt-3">
                <!-- ...existing sidebar code... -->
                <ul class="nav flex-column mb-2">
                    <li class="nav-item mb-2">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fa-solid fa-circle-dot me-2 text-primary"></i> Dashboard
                        </a>
                    </li>
                </ul>
                <div class="mt-4 mb-2 text-muted fw-bold small">USER MANAGEMENT</div>
                <ul class="nav flex-column mb-3">
                    <li class="nav-item mb-1"><a class="nav-link" href="users.php"><i class="fa-solid fa-users me-2"></i> All Users</a></li>
                    <li class="nav-item mb-1"><a class="nav-link" href="#"><i class="fa-solid fa-user-graduate me-2"></i> Students</a></li>
                    <li class="nav-item mb-1"><a class="nav-link" href="#"><i class="fa-solid fa-chalkboard-teacher me-2"></i> Instructors</a></li>
                </ul>
                <div class="mb-2 text-muted fw-bold small">COURSE MANAGEMENT</div>
                <ul class="nav flex-column mb-3">
                    <li class="nav-item mb-1"><a class="nav-link" href="courses.php"><i class="fa-solid fa-book me-2"></i> All Courses</a></li>
                    <li class="nav-item mb-1"><a class="nav-link" href="#"><i class="fa-solid fa-user-plus me-2"></i> Enrollments</a></li>
                    <li class="nav-item mb-1"><a class="nav-link active" href="assignment.php"><i class="fa-solid fa-tasks me-2"></i> Assignments</a></li>
                </ul>
                <div class="mb-2 text-muted fw-bold small">SYSTEM</div>
                <ul class="nav flex-column">
                    <li class="nav-item mb-1"><a class="nav-link" href="#"><i class="fa-solid fa-chart-bar me-2"></i> Analytics</a></li>
                    <li class="nav-item mb-1"><a class="nav-link" href="#">Reports</a></li>
                    <li class="nav-item mb-1"><a class="nav-link" href="settings.php"><i class="fa-solid fa-gear me-2"></i> Settings</a></li>
                    <li class="nav-item mb-1"><a class="nav-link" href="#"><i class="fa-solid fa-list me-2"></i> System Logs</a></li>
                </ul>
            </div>
        </nav>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
