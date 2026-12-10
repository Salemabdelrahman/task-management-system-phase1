<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();
if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
    header("Location: dashboard.php");
    exit;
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
    <title>إدارة الموظفين</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .user-card {
            transition: all 0.3s ease;
            border: 1px solid #edf2f7;
            border-radius: 16px;
            background: white;
        }
        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
        }
        .user-avatar-circle {
            width: 54px; height: 54px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            font-weight: bold;
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .bg-admin { background: linear-gradient(135deg, #ef4444, #b91c1c); }
        .bg-manager { background: linear-gradient(135deg, #10b981, #047857); }
        .bg-employee { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        
        .role-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-admin { background: #fee2e2; color: #991b1b; }
        .badge-manager { background: #dcfce7; color: #166534; }
        .badge-employee { background: #dbeafe; color: #1e40af; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'users';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Navbar -->
            <nav class="top-navbar">
                <!-- Right Side (Title) -->
                <div>
                    <h4 class="mb-0">إدارة الموظفين</h4>
                    <small class="text-muted">إدارة حسابات الموظفين والمدراء وتعيين الصلاحيات</small>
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

            <!-- Header Actions -->
            <div class="d-flex justify-content-between align-items-center mb-4 pt-2">
                <div class="d-flex align-items-center gap-3">
                    <?php if(in_array($role, ['admin', 'manager'])): ?>
                    <button class="btn btn-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-user-plus me-2"></i> إضافة موظف جديد
                    </button>
                    <?php endif; ?>
                </div>
                <div class="text-end">
                    <h5 class="fw-bold mb-0">قائمة الموظفين</h5>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar d-flex gap-3 align-items-center flex-wrap mb-4 bg-white p-3 rounded shadow-sm border">
                <div class="flex-grow-1 position-relative">
                    <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" id="searchInput" class="form-control form-control-search ps-5" placeholder="بحث بالاسم أو البريد...">
                </div>
                <?php if($role === 'admin'): ?>
                <div>
                    <select class="form-select" id="deptFilter">
                        <option value="">كل الأقسام</option>
                        <!-- Loaded by JS -->
                    </select>
                </div>
                <div>
                     <select class="form-select" id="roleFilter">
                        <option value="">كل الأدوار</option>
                        <option value="admin">مدير عام</option>
                        <option value="manager">مدير قسم</option>
                        <option value="employee">موظف</option>
                    </select>
                </div>
                <?php endif; ?>
                <div class="d-flex align-items-center gap-2">
                    <small class="text-muted text-nowrap">النتائج:</small>
                    <select class="form-select form-select-sm rounded-pill" id="limitFilter" style="width: 80px;">
                        <option value="3" selected>3</option>
                        <option value="6">6</option>
                        <option value="12">12</option>
                        <option value="15">15</option>
                        <option value="21">21</option>
                        <option value="60">60</option>
                    </select>
                </div>
            </div>

            <!-- Users Grid -->
            <div id="usersContainer">
                <div class="row g-4" id="usersGrid">
                    <!-- Loaded via JS -->
                </div>
            </div>
             <!-- Pagination -->
            <div id="paginationContainer" class="d-flex justify-content-center py-4"></div>

        </main>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة موظف جديد</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm">
                        <div class="mb-3">
                            <label class="form-label">اسم المستخدم</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="text" name="phone" class="form-control" placeholder="اختياري">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">كلمة المرور</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الدور</label>
                                <?php if($role === 'admin'): ?>
                                <select name="role" class="form-select" required>
                                    <option value="employee">موظف</option>
                                    <option value="manager">مدير قسم</option>
                                    <option value="admin">مدير عام</option>
                                </select>
                                <?php else: ?>
                                <input type="hidden" name="role" value="employee">
                                <input type="text" class="form-control" value="موظف" readonly disabled>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">القسم</label>
                            <select name="department_id" id="modalDeptSelect" class="form-select">
                                <option value="">بدون قسم</option>
                                <!-- Loaded via JS -->
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" onclick="submitUser()" class="btn btn-primary">حفظ</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل بيانات الموظف</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm">
                        <input type="hidden" name="id" id="editUserId">
                        <div class="mb-3">
                            <label class="form-label">اسم المستخدم</label>
                            <input type="text" name="username" id="editUsername" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">البريد الإلكتروني</label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="text" name="phone" id="editPhone" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">كلمة المرور الجديدة <small class="text-muted">(اتركه فارغاً إذا كنت لا تريد تغييره)</small></label>
                            <input type="password" name="password" id="editPassword" class="form-control">
                        </div>
                        
                        <?php if($role === 'admin'): ?>
                        <div class="mb-3">
                            <label class="form-label">الدور</label>
                            <select name="role" id="editRole" class="form-select" required>
                                <option value="employee">موظف</option>
                                <option value="manager">مدير قسم</option>
                                <option value="admin">مدير عام</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">القسم</label>
                            <select name="department_id" id="editDeptSelect" class="form-select">
                                <option value="">بدون قسم</option>
                                <!-- Loaded via JS -->
                            </select>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="button" onclick="updateUser()" class="btn btn-primary">حفظ التغييرات</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentPage = 1;
        let limit = 3;
        const isAdmin = <?php echo ($role === 'admin') ? 'true' : 'false'; ?>;
        const isManager = <?php echo ($role === 'manager') ? 'true' : 'false'; ?>;

        document.addEventListener('DOMContentLoaded', function() {
            loadUsers(1);
            loadDepartments();

            // Filter Events
            document.getElementById('searchInput').addEventListener('keyup', () => loadUsers(1));
            if(isAdmin) {
                document.getElementById('deptFilter').addEventListener('change', () => loadUsers(1));
                document.getElementById('roleFilter').addEventListener('change', () => loadUsers(1));
            }
            document.getElementById('limitFilter').addEventListener('change', function() {
                limit = this.value;
                loadUsers(1);
            });
        });

        function loadDepartments() {
            fetch('../backend/api/departments.php')
                .then(res => res.json())
                .then(data => {
                    // Populate Filter
                    const filterSelect = document.getElementById('deptFilter');
                    if(filterSelect) {
                        data.forEach(dept => {
                            filterSelect.innerHTML += `<option value="${dept.id}">${dept.name}</option>`;
                        });
                    }

                    // Populate Modal (Add)
                    const modalAddSelect = document.getElementById('modalDeptSelect');
                    if(modalAddSelect) {
                        data.forEach(dept => {
                            modalAddSelect.innerHTML += `<option value="${dept.id}">${dept.name}</option>`;
                        });
                    }

                    // Populate Modal (Edit)
                    const modalEditSelect = document.getElementById('editDeptSelect');
                    if(modalEditSelect) {
                        data.forEach(dept => {
                            modalEditSelect.innerHTML += `<option value="${dept.id}">${dept.name}</option>`;
                        });
                    }
                });
        }

        function loadUsers(page) {
            currentPage = page;
            let url = `../backend/api/users.php?page=${page}&limit=${limit}`;
            
            const search = document.getElementById('searchInput').value;
            if(search) url += `&search=${search}`;

            if(isAdmin) {
                const dept = document.getElementById('deptFilter').value;
                const role = document.getElementById('roleFilter').value;
                if(dept) url += `&department_id=${dept}`;
                if(role) url += `&role=${role}`;
            }

            fetch(url)
                .then(res => res.json())
                .then(response => {
                    const grid = document.getElementById('usersGrid');
                    grid.innerHTML = '';
                    
                    if(response.data.length === 0) {
                        grid.innerHTML = '<div class="col-12 text-center py-5"><i class="fas fa-users fa-3x text-muted mb-3"></i><h5 class="text-muted">لا يوجد موظفين حالياً</h5></div>';
                    }

                    response.data.forEach(user => {
                        let roleClass = 'employee';
                        let roleBadge = 'badge-employee';
                        if(user.role === 'admin') { roleClass = 'admin'; roleBadge = 'badge-admin'; }
                        if(user.role === 'manager') { roleClass = 'manager'; roleBadge = 'badge-manager'; }

                        const html = `
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="card h-100 user-card p-3">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="user-avatar-circle bg-${roleClass}">
                                            ${user.username.charAt(0).toUpperCase()}
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <h6 class="fw-bold mb-1">${user.username}</h6>
                                                <div class="dropdown">
                                                    <button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="openEditUserModal(${user.id})"><i class="fas fa-edit me-2"></i>تعديل</a></li>
                                                        <?php if($role === 'admin' || $role === 'manager'): ?>
                                                        <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteUser(${user.id})"><i class="fas fa-trash-alt me-2"></i>حذف</a></li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </div>
                                            </div>
                                            <div class="text-muted small mb-1"><i class="fas fa-envelope me-1"></i> ${user.email}</div>
                                            ${user.phone ? `<div class="text-muted small mb-1"><i class="fas fa-phone me-1"></i> ${user.phone}</div>` : ''}
                                            <div class="text-primary small mb-2"><i class="fas fa-building me-1"></i> ${user.department_name || 'بدون قسم'}</div>
                                            
                                            <div class="d-flex justify-content-between align-items-end mt-3">
                                                <span class="role-badge ${roleBadge}">${user.role_display}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        grid.innerHTML += html;
                    });
                    
                    renderPagination(response.pagination);
                });
        }

        function submitUser() {
            const form = document.getElementById('addUserForm');
            const formData = new FormData(form);
            
            fetch('../backend/api/users.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addUserModal'));
                    modal.hide();
                    form.reset();
                    loadUsers(1);
                } else {
                    alert('خطأ: ' + data.error);
                }
            });
        }
        
        function openEditUserModal(id) {
            fetch(`../backend/api/users.php?id=${id}`)
                .then(res => res.json())
                .then(user => {
                    document.getElementById('editUserId').value = user.id;
                    document.getElementById('editUsername').value = user.username;
                    document.getElementById('editEmail').value = user.email;
                    document.getElementById('editPhone').value = user.phone || '';
                    
                    if(isAdmin) {
                        document.getElementById('editRole').value = user.role;
                        document.getElementById('editDeptSelect').value = user.department_id || '';
                    }
                    
                    new bootstrap.Modal(document.getElementById('editUserModal')).show();
                });
        }

        function updateUser() {
            const id = document.getElementById('editUserId').value;
            const username = document.getElementById('editUsername').value;
            const email = document.getElementById('editEmail').value;
            const phone = document.getElementById('editPhone').value;
            const password = document.getElementById('editPassword').value;
            const role = isAdmin ? document.getElementById('editRole').value : null;
            const department_id = isAdmin ? document.getElementById('editDeptSelect').value : null;

            fetch('../backend/api/users.php', {
                method: 'PUT',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id, username, email, phone, password, role, department_id})
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    bootstrap.Modal.getInstance(document.getElementById('editUserModal')).hide();
                    loadUsers(currentPage);
                } else {
                    alert('خطأ: ' + data.error);
                }
            });
        }

        function deleteUser(id) {
            if(!confirm('هل أنت متأكد من حذف هذا المستخدم؟')) return;
            
            fetch('../backend/api/users.php', {
                method: 'DELETE',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) loadUsers(currentPage);
                else alert('فشل الحذف');
            });
        }
        
        function renderPagination(meta) {
            let container = document.getElementById('paginationContainer');
            if (meta.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '<nav><ul class="pagination pagination-sm shadow-sm p-2 bg-white rounded-pill">';
            
            // Previous
            html += `<li class="page-item ${meta.current_page == 1 ? 'disabled' : ''}">
                        <button class="page-link rounded-circle mx-1 border-0" onclick="loadUsers(${meta.current_page - 1})"><i class="fas fa-chevron-right"></i></button>
                     </li>`;
            
            for (let i = 1; i <= meta.total_pages; i++) {
                html += `<li class="page-item ${i == meta.current_page ? 'active' : ''}">
                            <button class="page-link rounded-circle mx-1 border-0 ${i == meta.current_page ? 'shadow-sm' : ''}" onclick="loadUsers(${i})">${i}</button>
                         </li>`;
            }

            // Next
            html += `<li class="page-item ${meta.current_page == meta.total_pages ? 'disabled' : ''}">
                        <button class="page-link rounded-circle mx-1 border-0" onclick="loadUsers(${meta.current_page + 1})"><i class="fas fa-chevron-left"></i></button>
                     </li>`;

            html += '</ul></nav>';
            container.innerHTML = html;
        }
    </script>
</body>
</html>
