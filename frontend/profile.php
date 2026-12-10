<?php
require '../backend/includes/db.php';
require '../backend/includes/auth.php';
// session_start(); // auth.php starts session
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit();
}
$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'employee';

function translateRole($r) {
    switch($r) {
        case 'admin': return 'مدير عام';
        case 'manager': return 'مدير قسم';
        case 'employee': return 'موظف';
        default: return $r;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific tweaks for profile page if needed, but keeping it minimal */
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <?php 
        $currentPage = 'profile'; // Although not in main list, setting it for future use
        include 'includes/sidebar.php'; 
        ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Navbar -->
            <nav class="top-navbar mb-4">
                <div class="d-flex justify-content-between w-100 align-items-center">
                    <div>
                        <h4 class="mb-0">الملف الشخصي</h4>
                        <small class="text-muted">تحديث المعلومات الشخصية</small>
                    </div>
                    
                    <div class="d-flex align-items-center gap-3">
                        <button class="btn btn-light position-relative rounded-circle p-2" onclick="window.location.href='notifications.php'">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge" style="display:none; position:absolute; top:0; right:0; width:10px; height:10px; background:red; border-radius:50%;"></span>
                        </button>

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
                                <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user me-2"></i> الملف الشخصي</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> تسجيل خروج</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="profile-container">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-0">
                        <div class="bg-primary bg-opacity-10 p-3 text-center">
                            <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm mb-2" style="width:70px; height:70px;">
                                <span class="h2 text-primary mb-0"><?php echo strtoupper(substr($username,0,1)); ?></span>
                            </div>
                            <h4 class="fw-bold mb-0"><?php echo htmlspecialchars($username); ?></h4>
                            <small class="text-muted"><?php echo translateRole($role); ?> <span id="deptName"></span></small>
                        </div>
                        
                        <div class="p-4">
                            <form id="profileForm" onsubmit="updateProfile(event)">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted mb-1">اسم المستخدم</label>
                                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($username); ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted mb-1">البريد الإلكتروني</label>
                                        <input type="email" id="email" name="email" class="form-control" placeholder="example@domain.com">
                                    </div>
                                </div>

                                <hr class="my-3 opacity-25">

                                <h6 class="fw-bold mb-2 small text-primary">تغيير كلمة المرور <span class="text-muted fw-normal" style="font-size:0.75em">(اختياري)</span></h6>
                                
                                <div class="mb-2">
                                    <input type="password" id="current_password" name="current_password" class="form-control" placeholder="كلمة المرور الحالية (مطلوبة فقط للتغيير)">
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="كلمة المرور الجديدة">
                                    </div>
                                    <div class="col-md-6">
                                        <input type="password" id="confirm_password" class="form-control" placeholder="تأكيد كلمة المرور">
                                    </div>
                                </div>

                                <div class="mt-4 text-center">
                                    <button type="submit" class="btn btn-primary px-5 btn-sm fw-bold">
                                        <i class="fas fa-save me-2"></i> حفظ التغييرات
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Toast -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="fas fa-check-circle me-2 text-success"></i>
                <strong class="me-auto" id="toastTitle">إشعار</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toastBody">
                تم الحفظ بنجاح
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            fetch('../backend/api/profile.php')
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    const u = res.data;
                    document.getElementById('email').value = u.email || '';
                    if(u.department_name) document.getElementById('deptName').innerText = '- ' + u.department_name;
                }
            });
        });

        function updateProfile(e) {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const currentPass = document.getElementById('current_password').value;
            const newPass = document.getElementById('new_password').value;
            const confirmPass = document.getElementById('confirm_password').value;

            // Validation
            if(newPass) {
                if(!currentPass) {
                     showToast('تنبيه', 'يجب إدخال كلمة المرور الحالية لتغيير كلمة المرور', 'text-danger');
                    document.getElementById('current_password').focus();
                    return;
                }
                if(newPass !== confirmPass) {
                    showToast('خطأ', 'كلمة المرور الجديدة غير متطابقة', 'text-danger');
                    return;
                }
                if(newPass.length < 6) {
                    showToast('تنبيه', 'كلمة المرور يجب أن تكون 6 خانات على الأقل', 'text-warning');
                    return;
                }
            }

            const data = { email: email };
            if(newPass) {
                data.current_password = currentPass;
                data.new_password = newPass;
            }

            fetch('../backend/api/profile.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if(res.success) {
                    showToast('تم بنجاح', 'تم تحديث البيانات بنجاح', 'text-success');
                    document.getElementById('current_password').value = '';
                    document.getElementById('new_password').value = '';
                    document.getElementById('confirm_password').value = '';
                } else {
                    showToast('خطأ', res.error, 'text-danger');
                }
            })
            .catch(err => showToast('خطأ', 'حدث خطأ في الاتصال', 'text-danger'));
        }

        function showToast(title, body, textClass) {
            document.getElementById('toastTitle').innerText = title;
            const bodyEl = document.getElementById('toastBody');
            bodyEl.innerText = body;
            bodyEl.className = 'toast-body ' + textClass; // Reset class
            new bootstrap.Toast(document.getElementById('liveToast')).show();
        }
    </script>
</body>
</html>
