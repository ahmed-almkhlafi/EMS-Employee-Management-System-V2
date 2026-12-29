
<?php
session_name("EMS_V2");
session_start();
include "db.php";

// التحقق من الجلسة
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$error = "";

// تسجيل الدخول
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username=?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && $password === $user["password"]) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];

        header("Location: index.php");
        exit;
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | EMS V2.0</title>
    <link rel="stylesheet" href="fontawesome/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
<section class="login-box">

    <!-- شعار النظام -->
    <div class="login-brand">
        <div class="login-logo">
            <i class="fas fa-layer-group"></i>
        </div>
        <h1>EMS<span>.</span></h1>
        <p>EMPLOYEE MANAGEMENT SYSTEM</p>
        <small>ROYAL GOLD EDITION</small>
    </div>

    <div class="login-heading">
        <h2>تسجيل الدخول</h2>
        <p>مرحباً بك في نظام إدارة شؤون الموظفين</p>
    </div>

    <!-- رسالة الخطأ -->
    <?php if ($error != "") { ?>
        <div class="alert">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error; ?>
        </div>
    <?php } ?>

    <!-- نموذج الدخول -->
    <form method="POST" action="login.php">

        <div class="field">
            <label><i class="fas fa-user"></i> اسم المستخدم</label>
            <input type="text" name="username" placeholder="أدخل اسم المستخدم" autocomplete="username" required>
        </div>

        <div class="field">
            <label><i class="fas fa-lock"></i> كلمة المرور</label>
            <div class="password-field">
                <input type="password" name="password" id="password" placeholder="أدخل كلمة المرور" autocomplete="current-password" required>

                <button type="button" class="password-toggle" aria-label="إظهار كلمة المرور" onclick="togglePassword(this)">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn full">
            <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
        </button>

    </form>

    <div class="login-security">
        <i class="fas fa-shield-alt"></i>
        الدخول للمستخدمين المصرح لهم فقط
    </div>

    <div class="login-footer">
        <p>EMS &copy; 2026</p>
        <small>VERSION 2.0 | ROYAL GOLD</small>
    </div>

</section>

<script>
// إظهار وإخفاء كلمة المرور
function togglePassword(button) {
    let password = document.getElementById("password");

    if (password.type === "password") {
        password.type = "text";
        button.innerHTML = '<i class="fas fa-eye-slash"></i>';
        button.setAttribute("aria-label", "إخفاء كلمة المرور");
    } else {
        password.type = "password";
        button.innerHTML = '<i class="fas fa-eye"></i>';
        button.setAttribute("aria-label", "إظهار كلمة المرور");
    }
}
</script>

</body>
</html>
