<?php
require_once '../config/database.php';
requireLogin();
if (!hasRole('admin')) {
    header('Location: ../auth/login.php');
    exit();
}
$database = new Database();
$db = $database->getConnection();
// Handle add course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $title = trim($_POST['title'] ?? '');
    $code = trim($_POST['course_code'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($title && $code) {
        $stmt = $db->prepare("INSERT INTO courses (title, course_code, description) VALUES (?, ?, ?)");
        $stmt->execute([$title, $code, $desc]);
        header("Location: courses.php");
        exit;
    }
}
// Handle edit course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_course'])) {
    $id = intval($_POST['edit_id'] ?? 0);
    $title = trim($_POST['edit_title'] ?? '');
    $code = trim($_POST['edit_course_code'] ?? '');
    $desc = trim($_POST['edit_description'] ?? '');
    if ($id && $title && $code) {
        $stmt = $db->prepare("UPDATE courses SET title=?, course_code=?, description=? WHERE id=?");
        $stmt->execute([$title, $code, $desc, $id]);
        header("Location: courses.php");
        exit;
    }
}
// Handle delete course
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $stmt = $db->prepare("DELETE FROM courses WHERE id=?");
    $stmt->execute([$del_id]);
    header("Location: courses.php");
    exit;
}
// Lấy danh sách khóa học từ database
$courses = $db->query("SELECT id, title, course_code, description FROM courses ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course List - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<?php include '../includes/admin_navbar.php'; ?>
<div class="container-fluid p-0">
    <div class="row g-0 align-items-start">
        <main class="col-md-12 main-content" style="padding-top:56px;">
            <div class="container mt-4">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4><i class="fa fa-book"></i> Course List</h4>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCourseModal"><i class="fa fa-plus"></i> Add Course</button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($courses)): ?>
                            <div class="text-center text-muted py-4">No courses found.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Title</th>
                                            <th>Course Code</th>
                                            <th>Description</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($courses as $c): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($c['title']); ?></td>
                                            <td><?php echo htmlspecialchars($c['course_code']); ?></td>
                                            <td><?php echo htmlspecialchars($c['description']); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCourseModal<?php echo $c['id']; ?>"><i class="fa fa-edit"></i> Edit</button>
                                                <a href="courses.php?delete_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this course?');"><i class="fa fa-trash"></i> Delete</a>
                                            </td>
                                        </tr>
                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editCourseModal<?php echo $c['id']; ?>" tabindex="-1" aria-labelledby="editCourseModalLabel<?php echo $c['id']; ?>" aria-hidden="true">
                                          <div class="modal-dialog">
                                            <div class="modal-content">
                                              <form method="post">
                                                <input type="hidden" name="edit_id" value="<?php echo $c['id']; ?>">
                                                <div class="modal-header">
                                                  <h5 class="modal-title" id="editCourseModalLabel<?php echo $c['id']; ?>">Edit Course</h5>
                                                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                  <div class="mb-3">
                                                    <label for="edit_title_<?php echo $c['id']; ?>" class="form-label">Title</label>
                                                    <input type="text" class="form-control" id="edit_title_<?php echo $c['id']; ?>" name="edit_title" value="<?php echo htmlspecialchars($c['title']); ?>" required>
                                                  </div>
                                                  <div class="mb-3">
                                                    <label for="edit_course_code_<?php echo $c['id']; ?>" class="form-label">Course Code</label>
                                                    <input type="text" class="form-control" id="edit_course_code_<?php echo $c['id']; ?>" name="edit_course_code" value="<?php echo htmlspecialchars($c['course_code']); ?>" required>
                                                  </div>
                                                  <div class="mb-3">
                                                    <label for="edit_description_<?php echo $c['id']; ?>" class="form-label">Description</label>
                                                    <textarea class="form-control" id="edit_description_<?php echo $c['id']; ?>" name="edit_description" rows="2"><?php echo htmlspecialchars($c['description']); ?></textarea>
                                                  </div>
                                                </div>
                                                <div class="modal-footer">
                                                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                  <button type="submit" class="btn btn-primary" name="edit_course">Save Changes</button>
                                                </div>
                                              </form>
                                            </div>
                                          </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- Add Modal -->
            <div class="modal fade" id="addCourseModal" tabindex="-1" aria-labelledby="addCourseModalLabel" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="post">
                    <div class="modal-header">
                      <h5 class="modal-title" id="addCourseModalLabel">Add Course</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                      <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                      </div>
                      <div class="mb-3">
                        <label for="course_code" class="form-label">Course Code</label>
                        <input type="text" class="form-control" id="course_code" name="course_code" required>
                      </div>
                      <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-primary" name="add_course">Add Course</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
