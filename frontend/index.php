<?php
require '../backend/includes/db.php';
session_start();

$error = '';

if (isset($_SESSION['user_id'])) {
    // توجيه الموظف العادي إلى صفحة المهام، والمدراء إلى لوحة التحكم
    if ($_SESSION['role'] === 'employee') {
        header("Location: tasks.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password_input = $_POST['password'] ?? '';

    if ($email && $password_input) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password_input, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department_id'] = $user['department_id'];
            
            // توجيه الموظف العادي إلى صفحة المهام، والمدراء إلى لوحة التحكم
            if ($user['role'] === 'employee') {
                header("Location: tasks.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة";
        }
    } else {
        $error = "الرجاء ملء جميع الحقول";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة المهام</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom Premium CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="logo-circle">
            <i class="fas fa-layer-group"></i>
        </div>
        <h2 class="login-title">أهلاً بك مجدداً</h2>
        <p class="login-subtitle">نظام إدارة المهام الذكي</p>

        <?php if ($error): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group mb-3">
                <div class="input-wrapper">
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <input type="email" name="email" class="form-input" placeholder="البريد الإلكتروني" required>
                </div>
            </div>

            <div class="form-group mb-3">
                <div class="input-wrapper">
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" id="password" name="password" class="form-input" placeholder="كلمة المرور" required>
                    <button type="button" class="btn-toggle-pass" onclick="togglePass()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4 text-sm">
                <label class="custom-checkbox d-flex align-items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="rememberMe" style="width:16px; height:16px; cursor:pointer;">
                    <span>تذكرني</span>
                </label>
                <a href="request_reset.php" class="forgot-link text-decoration-none">نسيت كلمة المرور؟</a>
            </div>

            <button type="submit" class="btn-primary w-100">
                دخول للنظام <i class="fas fa-arrow-left me-2"></i>
            </button>
        </form>
    </div>

    <!-- Password Reset Modal moved to bottom -->

    </div>

    <!-- Password Reset Modal - Moved outside login-card/login-page to correct sizing -->


    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function togglePass() {
            var x = document.getElementById("password");
            var icon = document.getElementById("toggleIcon");
            if (x.type === "password") {
                x.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                x.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }


    </script>
</body>
</html>
