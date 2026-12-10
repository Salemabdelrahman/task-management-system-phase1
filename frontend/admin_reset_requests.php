<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
require '../backend/includes/functions.php';

requireLogin();
requireRole('admin');

$role = $_SESSION['role'];
$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلبات استعادة كلمة المرور</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'admin_reset_requests';
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <nav class="top-navbar">
                <div>
                    <h4 class="mb-0">طلبات استعادة كلمة المرور</h4>
                    <small class="text-muted">الموافقة على طلبات إعادة تعيين كلمات المرور</small>
                </div>
                <!-- User Profile (Simplified) -->
                <div class="d-flex align-items-center gap-2">
                    <div class="text-end">
                        <div class="fw-bold"><?php echo htmlspecialchars($username); ?></div>
                    </div>
                </div>
            </nav>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>الموظف</th>
                                    <th>تاريخ الطلب</th>
                                    <th>الحالة</th>
                                    <th class="text-end">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody id="requestsTable">
                                <!-- Loaded via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', loadRequests);

        function loadRequests() {
            fetch('../backend/api/admin_resets.php')
                .then(res => res.json())
                .then(data => {
                    const tbody = document.getElementById('requestsTable');
                    tbody.innerHTML = '';
                    
                    if(data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">لا توجد طلبات معلقة</td></tr>';
                        return;
                    }

                    data.forEach(req => {
                        const html = `
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px">
                                            <i class="fas fa-user text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold">${req.username}</div>
                                            <div class="small text-muted">${req.email}</div>
                                        </div>
                                    </div>
                                </td>
                                <td dir="ltr" class="text-muted">${new Date(req.created_at).toLocaleString()}</td>
                                <td><span class="badge bg-warning bg-opacity-10 text-warning">معلق</span></td>
                                <td class="text-end">
                                    <button onclick="handleRequest(${req.id}, 'approved')" class="btn btn-sm btn-success px-3">
                                        <i class="fas fa-check me-1"></i> قبول
                                    </button>
                                    <button onclick="handleRequest(${req.id}, 'rejected')" class="btn btn-sm btn-outline-danger px-3 ms-1">
                                        <i class="fas fa-times me-1"></i> رفض
                                    </button>
                                </td>
                            </tr>
                        `;
                        tbody.innerHTML += html;
                    });
                });
        }

        function handleRequest(id, status) {
            Swal.fire({
                title: status === 'approved' ? 'قبول الطلب؟' : 'رفض الطلب؟',
                text: status === 'approved' ? 'سيتم إنشاء كلمة مرور مؤقتة (123456) للمستخدم.' : 'سيتم إلغاء الطلب.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: status === 'approved' ? '#10b981' : '#ef4444',
                confirmButtonText: 'نعم، نفذ',
                cancelButtonText: 'إلغاء'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('../backend/api/admin_resets.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({id: id, status: status})
                    })
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            Swal.fire('تم!', 'تم تحديث حالة الطلب بنجاح.', 'success');
                            loadRequests();
                        } else {
                            Swal.fire('خطأ!', data.error, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
