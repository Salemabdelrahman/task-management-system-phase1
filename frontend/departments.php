<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();
requireRole('admin'); // Only admins can manage/view departments page for now

$username = $_SESSION['username'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأقسام</title>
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
            <!-- Navbar -->
            <nav class="top-navbar">
                <!-- Right Side (Title) -->
                <div>
                    <h4 class="mb-0">إدارة الأقسام</h4>
                    <small class="text-muted">عرض وتعديل أقسام الشركة</small>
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
                    
                    <!-- USER DROPDOWN -->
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
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> تسجيل خروج</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <!-- Departments Grid -->
            <div class="row g-3" id="departmentsGrid">
                <!-- Loaded via JS -->
                <div class="col-12 text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                </div>
            </div>

            <!-- Edit Department Modal -->
            <div class="modal fade" id="editDeptModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">تعديل القسم</h5>
                            <button type="button" class="btn-close ms-0" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="editDeptForm">
                                <input type="hidden" id="editDeptId">
                                <div class="mb-3">
                                    <label class="form-label">اسم القسم</label>
                                    <input type="text" class="form-control" id="editDeptName" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">الوصف</label>
                                    <textarea class="form-control" id="editDeptDesc" rows="3"></textarea>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                                    <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            loadDepartments();

            document.getElementById('editDeptForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const id = document.getElementById('editDeptId').value;
                const name = document.getElementById('editDeptName').value;
                const description = document.getElementById('editDeptDesc').value;

                fetch('../backend/api/departments.php', {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id, name, description})
                }).then(r => r.json()).then(res => {
                    if(res.success) {
                        bootstrap.Modal.getInstance(document.getElementById('editDeptModal')).hide();
                        loadDepartments();
                    } else {
                        alert('حدث خطأ: ' + res.error);
                    }
                });
            });
        });

        function loadDepartments() {
            fetch('../backend/api/departments.php')
                .then(response => response.json())
                .then(data => {
                    const grid = document.getElementById('departmentsGrid');
                    grid.innerHTML = '';
                    
                    const colors = ['bg-orange', 'bg-green', 'bg-blue', 'bg-purple', 'bg-red'];
                    
                    if (data.length === 0) {
                        grid.innerHTML = '<div class="col-12 text-center"><p class="text-muted">لا توجد أقسام.</p></div>';
                        return;
                    }

                    data.forEach((dept, index) => {
                        const colorClass = colors[index % colors.length];
                        const html = `
                            <div class="col-12 col-md-6 col-xl-3">
                                <div class="stat-card-solid ${colorClass} h-100 p-3 position-relative" style="cursor: pointer;" onclick="window.location.href='department_details.php?id=${dept.id}'">
                                    <!-- Dropdown (Absolute Top Left) - Stop propagation to prevent navigation -->
                                    <div class="dropdown position-absolute top-0 end-0 m-2" onclick="event.stopPropagation()">
                                        <button class="btn btn-link text-white p-0" type="button" data-bs-toggle="dropdown" style="font-size: 0.9rem;">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="openEditModal(${dept.id}, '${dept.name.replace(/'/g, "\\'")}', '${(dept.description || '').replace(/'/g, "\\'")}')"><i class="fas fa-edit me-2"></i>تعديل</a></li>
                                            <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteDepartment(${dept.id})"><i class="fas fa-trash me-2"></i>حذف</a></li>
                                        </ul>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center h-100 w-100">
                                        <!-- Content (Right) with padding to avoid overlap -->
                                        <div class="content text-start flex-grow-1 pe-3" style="overflow: hidden; min-width: 0;">
                                            <h5 class="mb-1 text-truncate fw-bold">${dept.name}</h5>
                                            <p class="mb-0 opacity-75 text-truncate" style="font-size: 0.85rem;">${dept.description || 'لا يوجد وصف'}</p>
                                            <hr class="my-2 opacity-25">
                                            <div class="d-flex align-items-center gap-2" style="font-size: 0.8rem;">
                                                <span class="badge bg-white text-dark bg-opacity-25 border-0 px-2 py-1">
                                                    <i class="fas fa-users me-1"></i> ${dept.user_count}
                                                </span>
                                                <small class="opacity-50">#${dept.id}</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        grid.innerHTML += html;
                    });
                })
                .catch(e => console.error(e));
        }

        function openEditModal(id, name, desc) {
            document.getElementById('editDeptId').value = id;
            document.getElementById('editDeptName').value = name;
            document.getElementById('editDeptDesc').value = desc;
            new bootstrap.Modal(document.getElementById('editDeptModal')).show();
        }

        function deleteDepartment(id) {
            if(confirm('هل أنت متأكد من حذف هذا القسم؟ سيتم فك ارتباط جميع الموظفين والمهام المرتبطة به.')) {
                fetch('../backend/api/departments.php', {
                    method: 'DELETE',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: id})
                }).then(r => r.json()).then(res => {
                    if(res.success) {
                        loadDepartments();
                    } else {
                        alert('حدث خطأ: ' + res.error);
                    }
                });
            }
        }
    </script>
</body>
</html>
