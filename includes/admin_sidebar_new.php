<div class="sidebar-container" style="position: fixed; top: 56px; left: 0; width: 260px; height: calc(100vh - 56px); background-color: #fff; border-right: 1px solid #e9ecef; z-index: 100; overflow-y: auto; transition: all 0.3s ease;">
    <div class="sidebar-content">
        <div class="sidebar-header px-4 py-3">
            <h5 class="mb-0 text-primary">
                <i class="fas fa-university me-2"></i>
                <span>Admin Panel</span>
            </h5>
        </div>

        <div class="sidebar-menu">
            <ul class="nav nav-pills flex-column mb-auto">
                <li class="nav-item">
                    <a href="../admin/dashboard.php" class="nav-link d-flex align-items-center active">
                        <i class="fa-solid fa-circle-dot me-3 text-primary"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section">
                <div class="section-title px-4 py-2 text-muted small fw-bold text-uppercase">
                    User Management
                </div>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="../admin/users.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-users me-3"></i>
                            <span>All Users</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/students.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-user-graduate me-3"></i>
                            <span>Students</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/instructors.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-chalkboard-teacher me-3"></i>
                            <span>Instructors</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="section-title px-4 py-2 text-muted small fw-bold text-uppercase">
                    Course Management
                </div>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="../admin/courses.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-book me-3"></i>
                            <span>All Courses</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/enrollments.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-user-plus me-3"></i>
                            <span>Enrollments</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/assignment.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-tasks me-3"></i>
                            <span>Assignments</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="section-title px-4 py-2 text-muted small fw-bold text-uppercase">
                    System
                </div>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="../admin/analytics.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-chart-bar me-3"></i>
                            <span>Analytics</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/reports.php" class="nav-link d-flex align-items-center">
                            <span>Reports</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/settings.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-gear me-3"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../admin/system_logs.php" class="nav-link d-flex align-items-center">
                            <i class="fa-solid fa-list me-3"></i>
                            <span>System Logs</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>