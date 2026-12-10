<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة كلمة المرور - نظام إدارة المهام</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="logo-circle">
            <i class="fas fa-key"></i>
        </div>
        <h2 class="login-title">نسيت كلمة المرور؟</h2>
        <p class="login-subtitle">أدخل بريدك الإلكتروني وسنرسل لك رابطاً لإعادة تعيين كلمة المرور.</p>

        <form id="resetForm">
            <div class="form-group mb-3">
                <div class="input-wrapper">
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <input type="email" id="email" class="form-input" placeholder="البريد الإلكتروني" required>
                </div>
            </div>

            <button type="submit" class="btn-primary w-100 mb-3">
                إرسال الرابط <i class="fas fa-paper-plane me-2"></i>
            </button>
            
            <div class="text-center">
                <a href="index.php" class="forgot-link text-decoration-none small">
                    <i class="fas fa-arrow-right me-1"></i> العودة لتسجيل الدخول
                </a>
            </div>
        </form>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
            btn.disabled = true;

            const formData = new FormData();
            formData.append('email', email);

            fetch('../backend/api/auth_reset.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'تم الإرسال بنجاح',
                        text: 'راجع بريدك الإلكتروني. تم إرسال رابط إعادة تعيين كلمة المرور.',
                        confirmButtonColor: '#4de1c1',
                        background: '#000851',
                        color: '#fff'
                    }).then(() => {
                        // Optionally stay or go home
                        // window.location.href = 'index.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ',
                        text: data.error || 'حدث خطأ ما',
                        confirmButtonColor: '#ff4444',
                        background: '#000851',
                        color: '#fff'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ',
                    text: 'حدث خطأ غير متوقع',
                    confirmButtonColor: '#ff4444',
                    background: '#000851',
                    color: '#fff'
                });
            })
            .finally(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });
    </script>
</body>
</html>
