<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();

// منع الموظف العادي من الوصول إلى لوحة التحكم
if ($_SESSION['role'] === 'employee') {
    header("Location: tasks.php");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$userId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'dashboard';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Navbar -->
            <nav class="top-navbar">
                <!-- Right Side (Title) -->
                <div>
                    <h4 class="mb-0">لوحة التحكم</h4>
                    <small class="text-muted">نظرة شاملة على أداء النظام</small>
                </div>

                <!-- Left Side (User & Notify) -->
                <div class="d-flex align-items-center gap-3">
                    <div class="dropdown">
                        <button class="btn btn-light rounded-circle position-relative" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" style="display:none;">0</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 notification-list" style="width: 300px; max-height: 400px; overflow-y: auto;">
                            <!-- Loaded via JS -->
                        </ul>
                    </div>
                    
                    <!-- USER DROPDOWN (Added) -->
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-dark" data-bs-toggle="dropdown">
                            <div class="text-end">
                                <div class="fw-bold"><?php echo htmlspecialchars($username); ?></div>
                                <small class="text-muted"><?php echo translateRole($role); ?></small>
                            </div>
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                <?php echo strtoupper(substr($username,0,1)); ?>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><h6 class="dropdown-header">حسابي</h6></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i> الملف الشخصي</a></li>
                            <!-- Settings removed -->
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> تسجيل خروج</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <!-- Stats Row 1 (Top 4) -->
            <div class="row g-3 mb-2">
                <!-- 1. Under Procedure (Orange) -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-orange">
                        <div class="icon-box"><i class="fas fa-clock"></i></div>
                        <div class="content text-end">
                            <p>تحت الإجراء</p>
                            <h2 id="inProgressTasks">-</h2>
                            <small>قيد التنفيذ حالياً</small>
                        </div>
                    </div>
                </div>

                <!-- 2. Completed (Green) -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-green">
                        <div class="icon-box"><i class="fas fa-check-circle"></i></div>
                        <div class="content text-end">
                            <p>المهام المكتملة</p>
                            <h2 id="completedTasks">-</h2>
                            <small><span id="completionRate">0</span>% معدل الإنجاز</small>
                        </div>
                    </div>
                </div>

                <!-- 3. Total Tasks (Blue) -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-blue">
                        <div class="icon-box"><i class="fas fa-list"></i></div>
                        <div class="content text-end">
                            <p>إجمالي المهام</p>
                            <h2 id="totalTasks">-</h2>
                            <small>جميع المهام في النظام</small>
                        </div>
                    </div>
                </div>

                <!-- 4. Active Users (Purple) -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-purple">
                        <div class="icon-box"><i class="fas fa-users"></i></div>
                        <div class="content text-end">
                            <p>عدد المنفذين</p>
                            <h2 id="totalUsers">-</h2>
                            <small>الموظفين النشطين</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Row 2 (Red Late - Right Aligned) -->
            <div class="row mb-2">
                <div class="col-12 col-md-6 col-xl-3"> <!-- Just one column, strictly -->
                    <div class="stat-card-solid bg-red">
                        <div class="icon-box"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="content text-end">
                            <p>متأخرة</p>
                            <h2 id="overdueTasks">-</h2>
                            <small>تحتاج متابعة فورية</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Breakdown Section -->
            <div class="breakdown-card">
                <div class="breakdown-header">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i> نتائج المهام</h5>
                </div>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>في انتظار الموافقة</span>
                            <h4 id="pendingApprovalTasks">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>مكتملة</span>
                            <h4 id="completedTasksBreakdown">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>تحت الإجراء</span>
                            <h4 id="inProgressTasksBreakdown">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>تحت الإنشاء (Todo)</span>
                            <h4 id="todoTasks">0</h4>
                        </div>
                    </div>
                    
                    <!-- Row 2 of Breakdown -->
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>منفذين قيد العمل</span>
                            <h4 id="totalAssigneesBreakdown">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>مطلوبة</span>
                            <h4 id="assignedTasks">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>متعثرة</span>
                            <h4 id="overdueTasksBreakdown">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>مرفوضة</span>
                            <h4 id="rejectedTasks">0</h4>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            fetch('../backend/api/stats.php')
                .then(response => response.json())
                .then(data => {
                    // Top Cards
                    document.getElementById('totalTasks').textContent = data.totalTasks;
                    document.getElementById('completedTasks').textContent = data.completedTasks;
                    document.getElementById('inProgressTasks').textContent = data.inProgressTasks;
                    document.getElementById('overdueTasks').textContent = data.overdueTasks;
                    document.getElementById('totalUsers').textContent = data.totalUsers;
                    if(document.getElementById('completionRate')) {
                        document.getElementById('completionRate').textContent = data.completionRate;
                    }

                    // Breakdown
                    document.getElementById('todoTasks').textContent = data.tasksBreakdown.todo;
                    document.getElementById('inProgressTasksBreakdown').textContent = data.tasksBreakdown.in_progress;
                    document.getElementById('completedTasksBreakdown').textContent = data.tasksBreakdown.done;
                    document.getElementById('pendingApprovalTasks').textContent = data.tasksBreakdown.review;
                    document.getElementById('overdueTasksBreakdown').textContent = data.overdueTasks;
                    
                    // Specific fields mapping
                    document.getElementById('assignedTasks').textContent = data.totalTasks; // Mapping 'Required' to Total for now
                    // Assignees
                    document.getElementById('totalAssigneesBreakdown').textContent = data.totalUsers; // Mapping Users to Assignees
                })
                .catch(e => console.error(e));
        });
    </script>
</body>
</html>
