<?php
require '../backend/includes/db.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $new_password = $_POST['new_password'] ?? '';

    if ($email && $new_password) {
        // 1. Check if user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // 2. Update password directly (Self-Service for Local)
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed, $user['id']])) {
                $success = "تم تغيير كلمة المرور بنجاح! يمكنك الآن تسجيل الدخول.";
            } else {
                $error = "حدث خطأ أثناء تحديث كلمة المرور.";
            }
        } else {
            $error = "البريد الإلكتروني غير مسجل لدينا.";
        }
    } else {
        $error = "الرجاء ملء جميع الحقول.";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة كلمة المرور</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts: Cairo -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom Premium CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #2eddb3; /* Greenish Teal from image */
            --primary-hover: #25bb98;
            --text-color: #1a1a1a;
            /* --bg-color: #f0f2f5; Removed to use original bg */
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Cairo', sans-serif;
        }

        /* Body styles now handled by .login-page in style.css */
        
        .login-card {
            background: white !important; /* Force white background as per requested design */
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 450px;
            text-align: center;
            border: none; /* Remove border from glass effect if present */
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background-color: #0d6efd; /* Blue from image */
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 32px;
            box-shadow: 0 4px 10px rgba(13, 110, 253, 0.3);
        }

        h2 {
            color: #1a202c;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        p.subtitle {
            color: #718096;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: right;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px 12px 40px; /* Space for icon on left */
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s;
            color: #2d3748;
        }

        .input-group input:focus {
            border-color: var(--primary-color);
        }

        .input-group i {
            position: absolute;
            left: 15px;
            color: #2d3748; /* Dark icon color */
        }

        .btn-submit {
            background-color: var(--primary-color);
            color: #000; /* Dark text on green button as per image */
            font-weight: 700;
            border: none;
            width: 100%;
            padding: 15px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
            margin-bottom: 20px;
            transition: background 0.3s;
            box-shadow: 0 4px 12px rgba(46, 221, 179, 0.3);
        }

        .btn-submit:hover {
            background-color: var(--primary-hover);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            color: #6c5ce7; /* Purple/Blue link per image */
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
        }

        .back-link i {
            margin-left: 8px; /* Arrow space */
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Alerts */
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: right;
        }
        .alert-danger {
            background-color: #fff5f5;
            color: #c53030;
            border: 1px solid #feb2b2;
        }
        .alert-success {
            background-color: #f0fff4;
            color: #2f855a;
            border: 1px solid #9ae6b4;
        }

    </style>
</head>
<body class="login-page">
    <div class="login-card">
        <!-- Key Icon -->
        <div class="icon-circle">
            <i class="fas fa-key"></i>
        </div>

        <!-- Title -->
        <h2>استعادة كلمة المرور</h2>
        <p class="subtitle">أدخل بريدك الإلكتروني وكلمة المرور الجديدة</p>

        <!-- Messages -->
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <div><?php echo htmlspecialchars($error); ?></div>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <div><?php echo htmlspecialchars($success); ?></div>
        </div>
        <a href="index.php" class="btn-submit" style="display:block; text-decoration:none; line-height: 1.5;">عودة لتسجيل الدخول</a>
        <?php else: ?>

        <!-- Form -->
        <form method="POST">
            <!-- Email -->
            <div class="form-group">
                <label class="form-label">البريد الإلكتروني</label>
                <div class="input-group">
                    <input type="email" name="email" required placeholder="name@company.com">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            <!-- New Password -->
            <div class="form-group">
                <label class="form-label">كلمة المرور الجديدة</label>
                <div class="input-group">
                    <input type="password" name="new_password" required placeholder="********">
                    <i class="fas fa-lock"></i>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn-submit">
                تحديث كلمة المرور
            </button>
            
            <!-- Back Link -->
            <div>
                <a href="index.php" class="back-link">
                    <i class="fas fa-arrow-right"></i>
                     العودة لتسجيل الدخول
                </a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>
