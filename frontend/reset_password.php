<?php
require '../backend/includes/db.php';
session_start();

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$validToken = false;

// Verify Token on Load
if ($token) {
    try {
        $stmt = $pdo->prepare("SELECT pr.id, pr.user_id, pr.expires_at 
                              FROM password_resets pr 
                              WHERE pr.token = ? AND pr.status = 'pending'");
        $stmt->execute([$token]);
        $request = $stmt->fetch();

        if ($request) {
            if (strtotime($request['expires_at']) > time()) {
                $validToken = true;
            } else {
                $error = "عذراً، هذا الرابط منتهي الصلاحية.";
            }
        } else {
            $error = "رابط غير صالح أو تم استخدامه مسبقاً.";
        }
    } catch (PDOException $e) {
        $error = "حدث خطأ في النظام.";
    }
} else {
    // Check if submitting form (Post-Redirect-Get pattern or just POST handling)
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $token_post = $_POST['token'] ?? '';

    if ($new_password && $token_post) {
        // Re-verify strictly
        $stmt = $pdo->prepare("SELECT id, user_id FROM password_resets WHERE token = ? AND status = 'pending' AND expires_at > NOW()");
        $stmt->execute([$token_post]);
        $request = $stmt->fetch();

        if ($request) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            
            $pdo->beginTransaction();
            try {
                // Update Password
                $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->execute([$hashed, $request['user_id']]);

                // Mark Token Used
                $mark = $pdo->prepare("UPDATE password_resets SET status = 'approved', resolved_at = NOW() WHERE id = ?");
                $mark->execute([$request['id']]);

                $pdo->commit();
                $success = "تم تغيير كلمة المرور بنجاح! جاري تحويلك لصفحة الدخول...";
                // Header redirect usage or JS redirect
                header("refresh:3;url=index.php");
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "حدث خطأ أثناء التحديث.";
            }
        } else {
            $error = "الرابط غير صالح أو انتهت صلاحيته.";
        }
    } else {
        $error = "الرجاء إدخال كلمة المرور.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
         /* Specific adjustments if style.css is missing some login-card specifics */
         .login-card {
            max-width: 450px;
            margin: 50px auto;
         }
    </style>
</head>
<body class="login-page">
    <div class="login-card">
        <div class="logo-circle">
            <i class="fas fa-lock-open"></i>
        </div>
        
        <h2>إعادة تعيين كلمة المرور</h2>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
            <p>سيتم نقلك لصفحة الدخول خلال لحظات...</p>
        <?php elseif ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
            <a href="request_reset.php" class="btn-primary w-100 text-center text-decoration-none d-block">طلب رابط جديد</a>
        <?php elseif ($validToken): ?>
            <p class="login-subtitle">أدخل كلمة المرور الجديدة أدناه</p>
            <form method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group mb-3">
                    <label class="form-label">كلمة المرور الجديدة</label>
                    <div class="input-wrapper">
                        <div class="input-icon"><i class="fas fa-key"></i></div>
                        <input type="password" name="new_password" class="form-input" required placeholder="********" minlength="6">
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">تأكيد كلمة المرور</label>
                    <div class="input-wrapper">
                        <div class="input-icon"><i class="fas fa-check-double"></i></div>
                        <input type="password" class="form-input" required placeholder="********" oninput="checkMatch(this)">
                    </div>
                </div>

                <button type="submit" class="btn-primary w-100">
                    حفظ التغييرات
                </button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">
                رابط غير صالح أو مفقود.
            </div>
            <a href="request_reset.php" class="btn-primary w-100 text-center text-decoration-none d-block">طلب رابط جديد</a>
        <?php endif; ?>
    </div>

    <script>
        function checkMatch(input) {
            const pass = document.querySelector('input[name="new_password"]').value;
            if (input.value !== pass) {
                input.setCustomValidity('كلمات المرور غير متطابقة');
            } else {
                input.setCustomValidity('');
            }
        }
    </script>
</body>
</html>
