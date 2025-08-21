<?php
// admin/users.php - Quản lý người dùng
include_once '../includes/admin_navbar.php';
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();
// Xử lý thêm user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add' && isset($_POST['username'], $_POST['password'], $_POST['role'])) {
        $username = trim($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];
        $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        if ($stmt->execute([$username, $password, $role])) {
            echo '<script>alert("User added successfully!"); window.location.href="users.php";</script>';
            exit;
        } else {
            echo '<script>alert("Error adding user!");</script>';
        }
    }
    // Sửa user
    if ($_POST['action'] === 'edit' && isset($_POST['id'], $_POST['username'], $_POST['role'])) {
        $id = intval($_POST['id']);
        $username = trim($_POST['username']);
        $role = $_POST['role'];
        $sql = "UPDATE users SET username=?, role=?";
        $params = [$username, $role];
        if (!empty($_POST['password'])) {
            $sql .= ", password=?";
            $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        $sql .= " WHERE id=?";
        $params[] = $id;
        $stmt = $db->prepare($sql);
        if ($stmt->execute($params)) {
            echo '<script>alert("User updated successfully!"); window.location.href="users.php";</script>';
            exit;
        } else {
            echo '<script>alert("Error updating user!");</script>';
        }
    }
    // Xóa user
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("DELETE FROM users WHERE id=?");
        if ($stmt->execute([$id])) {
            echo '<script>alert("User deleted successfully!"); window.location.href="users.php";</script>';
            exit;
        } else {
            echo '<script>alert("Error deleting user!");</script>';
        }
    }
}
// Lấy danh sách user
$users = $db->query("SELECT * FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<?php include '../includes/admin_sidebar.php'; ?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Users - Admin Dashboard</title>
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
            background-color: #343a40 !important;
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

        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-danger {
            color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .btn-outline-danger:hover {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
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

        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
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
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0 align-items-start">
            <main class="col-md-9 main-content order-1" style="padding-top:56px;">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-users"></i> All Users</span>
                    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fa fa-user-plus"></i> Add User
                    </button>
                </div>
                <div class="card-body">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th style="width:60px;">ID</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th style="width:140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><?= htmlspecialchars($u['username']) ?></td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-primary">Admin</span>
                                    <?php elseif ($u['role'] === 'student'): ?>
                                        <span class="badge bg-success">Student</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Instructor</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="showEditUserModal(<?php echo $u['id']; ?>, '<?php echo addslashes($u['username']); ?>', '<?php echo addslashes($u['first_name']); ?>', '<?php echo addslashes($u['last_name']); ?>', '<?php echo addslashes($u['email']); ?>', '<?php echo addslashes($u['role']); ?>')">Edit</button>
                                    <form method="post" action="users.php" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Modal thêm user -->
            <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="post" action="users.php">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header">
                      <h5 class="modal-title" id="addUserModalLabel"><i class="fa fa-user-plus"></i> Add New User</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                      <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                      </div>
                      <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                      </div>
                      <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role" required>
                          <option value="admin">Admin</option>
                          <option value="student">Student</option>
                          <option value="instructor">Instructor</option>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                      <button type="submit" class="btn btn-success">Add User</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            <!-- Single Edit User Modal -->
...existing code...
            </main>
            <nav class="col-md-3 d-none d-md-block sidebar px-0 border-end order-2" style="position:sticky;top:70px;z-index:2;">
                <div class="sidebar-sticky pt-3">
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
                        <li class="nav-item mb-1"><a class="nav-link" href="assignment.php"><i class="fa-solid fa-tasks me-2"></i> Assignments</a></li>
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


            <!-- Single Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="edit_id" id="edit_user_id">
        <div class="modal-header">
          <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="edit_username" class="form-label">Username</label>
            <input type="text" class="form-control" id="edit_username" name="edit_username" required>
          </div>
          <div class="mb-3">
            <label for="edit_first_name" class="form-label">First Name</label>
            <input type="text" class="form-control" id="edit_first_name" name="edit_first_name" required>
          </div>
          <div class="mb-3">
            <label for="edit_last_name" class="form-label">Last Name</label>
            <input type="text" class="form-control" id="edit_last_name" name="edit_last_name" required>
          </div>
          <div class="mb-3">
            <label for="edit_email" class="form-label">Email</label>
            <input type="email" class="form-control" id="edit_email" name="edit_email" required>
          </div>
          <div class="mb-3">
            <label for="edit_role" class="form-label">Role</label>
            <select class="form-select" id="edit_role" name="edit_role" required>
              <option value="student">Student</option>
              <option value="instructor">Instructor</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" name="edit_user">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function showEditUserModal(id, username, first_name, last_name, email, role) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_first_name').value = first_name;
    document.getElementById('edit_last_name').value = last_name;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role').value = role;
    var modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
}
</script>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
