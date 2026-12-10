<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();
requireRole('admin');

$deptId = $_GET['id'] ?? null;
if (!$deptId) { header("Location: departments.php"); exit(); }

// 1. Fetch Department Info & Manager (Self-Healing)
try {
    $stmt = $pdo->prepare("
        SELECT d.*, u.username as manager_name 
        FROM departments d 
        LEFT JOIN users u ON d.manager_id = u.id 
        WHERE d.id = ?
    ");
    $stmt->execute([$deptId]);
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Unknown column') !== false) {
        $pdo->exec("ALTER TABLE departments ADD COLUMN manager_id INT NULL");
        // Retry
         $stmt = $pdo->prepare("
            SELECT d.*, u.username as manager_name 
            FROM departments d 
            LEFT JOIN users u ON d.manager_id = u.id 
            WHERE d.id = ?
        ");
        $stmt->execute([$deptId]);
    }
}
$department = $stmt->fetch();
if (!$department) die("القسم غير موجود");

// 2. Fetch Users for Management
$userStmt = $pdo->prepare("SELECT * FROM users WHERE department_id = ?");
$userStmt->execute([$deptId]);
$users = $userStmt->fetchAll();
$allUsersStmt = $pdo->query("SELECT id, username, role FROM users"); // For manager selection
$allUsers = $allUsersStmt->fetchAll();

$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل القسم - <?php echo htmlspecialchars($department['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'departments';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <nav class="top-navbar mb-4">
                <div class="d-flex align-items-center gap-3">
                     <a href="departments.php" class="btn btn-light rounded-circle"><i class="fas fa-arrow-right"></i></a>
                    <div>
                        <h4 class="mb-0"><?php echo htmlspecialchars($department['name']); ?></h4>
                        <small class="text-muted">لوحة تحكم وإدارة القسم</small>
                    </div>
                </div>
                 <!-- User Profile -->
                <div class="d-flex align-items-center gap-2">
                    <div class="fw-bold"><?php echo htmlspecialchars($username); ?></div>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                        <?php echo strtoupper(substr($username,0,1)); ?>
                    </div>
                </div>
            </nav>

            <!-- 1. Stats Row (Replicating Dashboard) -->
            <div class="row g-3 mb-3">
                 <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-purple">
                        <div class="icon-box"><i class="fas fa-users"></i></div>
                        <div class="content text-end">
                            <p>عدد المنفذين</p>
                            <h2 id="totalUsers">-</h2>
                            <small>الموظفين بالقسم</small>
                        </div>
                    </div>
                </div>
                <!-- Total Tasks -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-blue">
                        <div class="icon-box"><i class="fas fa-list"></i></div>
                        <div class="content text-end">
                            <p>إجمالي المهام</p>
                            <h2 id="totalTasks">-</h2>
                            <small>جميع مهام القسم</small>
                        </div>
                    </div>
                </div>
                 <!-- Completed -->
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
                 <!-- In Progress -->
                 <div class="col-12 col-md-6 col-xl-3">
                    <div class="stat-card-solid bg-orange">
                        <div class="icon-box"><i class="fas fa-clock"></i></div>
                        <div class="content text-end">
                            <p>تحت الإجراء</p>
                            <h2 id="inProgressTasks">-</h2>
                            <small>فيد التنفيذ حالياً</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Late Tasks Row -->
             <div class="row mb-4">
                <div class="col-12 col-md-6 col-xl-3 ms-auto"> <!-- Align Right -->
                     <div class="stat-card-solid bg-red">
                        <div class="icon-box"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="content text-end">
                            <p>متاخرة</p>
                            <h2 id="overdueTasks">-</h2>
                            <small>تحتاج متابعة فورية</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Breakdown Section -->
            <div class="breakdown-card mb-5">
                <div class="breakdown-header">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i> نتائج مهام القسم</h5>
                </div>
                <div class="row g-3">
                     <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>تحت الإنشاء (Todo)</span>
                            <h4 id="todoTasks">0</h4>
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
                            <span>مكتملة</span>
                            <h4 id="completedTasksBreakdown">0</h4>
                        </div>
                    </div>
                     <div class="col-6 col-md-3">
                        <div class="breakdown-item">
                            <span>في انتظار الموافقة</span>
                            <h4 id="pendingApprovalTasks">0</h4>
                        </div>
                    </div>
                    
                    <!-- Row 2 -->
                    <div class="col-6 col-md-3">
                         <div class="breakdown-item">
                            <span>مرفوضة</span>
                            <h4 id="rejectedTasks">0</h4>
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
                            <span>مطلوبة</span>
                            <h4 id="assignedTasks">0</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                         <div class="breakdown-item">
                            <span>منفذين قيد العمل</span>
                            <h4 id="totalAssigneesBreakdown">0</h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Management Section (Split View) -->
             <div class="row g-4">
                <!-- Manager Card -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                             <h5 class="card-title fw-bold mb-3">مدير القسم</h5>
                             
                             <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded">
                                 <div class="bg-primary text-white p-3 rounded-circle"><i class="fas fa-user-tie fa-lg"></i></div>
                                 <div>
                                     <div class="fw-bold fs-5"><?php echo htmlspecialchars($department['manager_name'] ?? 'غير معين'); ?></div>
                                     <small class="text-muted">المدير الحالي</small>
                                 </div>
                             </div>

                             <form action="../backend/api/update_department_manager.php" method="POST">
                                <input type="hidden" name="department_id" value="<?php echo $deptId; ?>">
                                <label class="form-label fw-bold">تغيير المدير</label>
                                <div class="input-group">
                                    <select name="manager_id" class="form-select">
                                        <option value="">-- اختر من القائمة --</option>
                                        <?php foreach($allUsers as $u): ?>
                                            <option value="<?php echo $u['id']; ?>" <?php echo ($u['id'] == $department['manager_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($u['username']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-primary" type="submit">تحديث</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Employees List -->
                <div class="col-md-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">موظفين القسم</h5>
                            <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addUserModal">
                                <i class="fas fa-plus me-2"></i> إضافة موظف
                            </button>
                        </div>
                         <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>الموظف</th>
                                        <th>الدور</th>
                                        <th>البريد الإلكتروني</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($users)): ?>
                                        <tr><td colspan="4" class="text-center py-5 text-muted">لا يوجد موظفين مسجلين في هذا القسم</td></tr>
                                    <?php else: ?>
                                        <?php foreach($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold" style="width:32px;height:32px;">
                                                        <?php echo strtoupper(substr($user['username'],0,1)); ?>
                                                    </div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></div>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-secondary bg-opacity-10 text-secondary"><?php echo translateRole($user['role']); ?></span></td>
                                            <td class="small text-muted"><?php echo htmlspecialchars($user['email']); ?></td>
                                             <td>
                                                <?php if($user['is_active']): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success">نشط</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger">موقف</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                         </div>
                    </div>
                </div>
             </div>

        </main>
    </div>

     <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة موظف جديد للقسم</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addDeptUserForm">
                        <input type="hidden" name="department_id" value="<?php echo $deptId; ?>">
                        <div class="mb-3"><label class="form-label">اسم المستخدم</label><input type="text" name="username" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">البريد الإلكتروني</label><input type="email" name="email" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">كلمة المرور</label><input type="password" name="password" class="form-control" required></div>
                         <div class="mb-3">
                            <label class="form-label">الدور الوظيفي</label>
                            <select name="role" class="form-select">
                                <option value="employee">موظف</option>
                                <option value="manager">مدير قسم</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" onclick="submitDeptUser()" class="btn btn-primary">حفظ البيانات</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Fetch Stats Filtered by Dept
            fetch(`../backend/api/stats.php?department_id=<?php echo $deptId; ?>`)
            .then(res => res.json())
            .then(data => {
                 document.getElementById('totalTasks').textContent = data.totalTasks;
                 document.getElementById('completedTasks').textContent = data.completedTasks;
                 document.getElementById('inProgressTasks').textContent = data.inProgressTasks;
                 document.getElementById('overdueTasks').textContent = data.overdueTasks;
                 document.getElementById('totalUsers').textContent = data.totalUsers;
                 if(document.getElementById('completionRate')) document.getElementById('completionRate').textContent = data.completionRate;

                 // Breakdown
                 document.getElementById('todoTasks').textContent = data.tasksBreakdown.todo;
                 document.getElementById('inProgressTasksBreakdown').textContent = data.tasksBreakdown.in_progress;
                 document.getElementById('completedTasksBreakdown').textContent = data.tasksBreakdown.done;
                 document.getElementById('pendingApprovalTasks').textContent = data.tasksBreakdown.review;
                 document.getElementById('overdueTasksBreakdown').textContent = data.overdueTasks;
                 document.getElementById('assignedTasks').textContent = data.totalTasks;
                 document.getElementById('totalAssigneesBreakdown').textContent = data.totalUsers;
            });
        });

        function submitDeptUser() {
            const form = document.getElementById('addDeptUserForm');
            const data = new FormData(form);
            
            fetch('../backend/api/users.php', { method: 'POST', body: data })
            .then(r => r.json())
            .then(res => {
                if(res.success) {
                    Swal.fire('تم الإضافة!', 'تم إضافة الموظف للقسم بنجاح', 'success').then(() => location.reload());
                } else {
                    Swal.fire('خطأ', res.error, 'error');
                }
            });
        }
    </script>
</body>
</html>
