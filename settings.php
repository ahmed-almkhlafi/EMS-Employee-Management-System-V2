
<?php
require "auth.php";
include "db.php";

$message = $error = "";
$csrf = $_SESSION["csrf"];

// تنفيذ الاستعلامات
function query($sql, $types, ...$values) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt || !mysqli_stmt_bind_param($stmt, $types, ...$values) ||
        !mysqli_stmt_execute($stmt))
        throw new Exception("تعذر تنفيذ الاستعلام");

    return $stmt;
}

// عرض النصوص بأمان
function show($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// صورة مسؤول النظام
function adminPhoto() {
    if (is_file("uploads/admin.jpg"))
        echo '<img src="uploads/admin.jpg" class="admin-photo" alt="مسؤول النظام">';
    else
        echo '<i class="fas fa-user-tie"></i>';
}

// تنفيذ العمليات
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!hash_equals($csrf, $_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("طلب غير صالح");
    }

    try {
        switch ($_POST["action"] ?? "") {

            // تعديل الحساب
            case "account":

                $username = trim($_POST["username"]);
                $current = $_POST["current_password"];
                $password = $_POST["new_password"];
                $id = $_SESSION["user_id"];

                $stmt = query("SELECT * FROM users WHERE id=?", "i", $id);
                $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                if (!$user || $current !== $user["password"]) {
                    $error = "كلمة المرور الحالية غير صحيحة";

                } elseif ($username == "") {
                    $error = "أدخل اسم المستخدم";

                } else {
                    if ($password === "") $password = $current;

                    $stmt = query("SELECT id FROM users WHERE username=? AND id<>?",
                        "si", $username, $id);

                    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
                        $error = "اسم المستخدم موجود مسبقاً";
                    } else {
                        query("UPDATE users SET username=?, password=? WHERE id=?",
                            "ssi", $username, $password, $id);

                        $_SESSION["username"] = $username;
                        $message = "تم تحديث بيانات الحساب";
                    }
                }
                break;

            // إضافة قسم
            case "add":

                $name = trim($_POST["name"]);

                if ($name == "") {
                    $error = "أدخل اسم القسم";
                } else {
                    $stmt = query("INSERT IGNORE INTO departments(name) VALUES (?)",
                        "s", $name);

                    if (mysqli_stmt_affected_rows($stmt) > 0)
                        $message = "تم إضافة القسم بنجاح";
                    else
                        $error = "تعذر الإضافة، تحقق من اسم القسم";
                }
                break;

            // تعديل القسم
            case "edit":

                $id = (int)$_POST["id"];
                $name = trim($_POST["name"]);

                $stmt = query("SELECT name FROM departments WHERE id=?", "i", $id);
                $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

                if (!$row || $name == "") {
                    $error = "بيانات القسم غير صحيحة";
                } else {
                    mysqli_begin_transaction($conn);

                    try {
                        query("UPDATE departments SET name=? WHERE id=?",
                            "si", $name, $id);

                        query("UPDATE employees SET department=? WHERE department=?",
                            "ss", $name, $row["name"]);

                        mysqli_commit($conn);
                        $message = "تم تعديل القسم وبيانات موظفيه";

                    } catch (Exception $e) {
                        mysqli_rollback($conn);
                        $error = "تعذر التعديل، تحقق من اسم القسم";
                    }
                }
                break;

            // حذف قسم فارغ
            case "delete":

                $id = (int)$_POST["id"];

                $stmt = query("DELETE FROM departments WHERE id=?
                    AND NOT EXISTS (
                        SELECT 1 FROM employees
                        WHERE employees.department = departments.name
                    )", "i", $id);

                if (mysqli_stmt_affected_rows($stmt) > 0)
                    $message = "تم حذف القسم بنجاح";
                else
                    $error = "لا يمكن حذف القسم أو أنه غير موجود";

                break;
        }

    } catch (Exception $e) {
        $error = "تعذر تنفيذ العملية";
    }

    $_SESSION["settings_message"] = $message;
    $_SESSION["settings_error"] = $error;

    header("Location: settings.php");
    exit;
}

// عرض الإشعارات
$message = $_SESSION["settings_message"] ?? "";
$error = $_SESSION["settings_error"] ?? "";

unset($_SESSION["settings_message"], $_SESSION["settings_error"]);

// جلب الأقسام وعدد الموظفين
$departments = mysqli_query($conn,
    "SELECT departments.id, departments.name, COUNT(employees.id) AS total
     FROM departments LEFT JOIN employees
     ON departments.name = employees.department
     GROUP BY departments.id, departments.name
     ORDER BY departments.name");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات | EMS V2.0</title>
    <link rel="stylesheet" href="fontawesome/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>

<aside class="sidebar collapsible" id="sidebar">
    <div class="brand">
        <i class="fas fa-layer-group"></i>
        <h1>EMS<span>.</span></h1>
        <p>EMPLOYEE MANAGEMENT SYSTEM</p>
    </div>

    <div class="menu-title">القائمة الرئيسية</div>

    <nav id="main-nav">
        <a href="index.php">
            <i class="fas fa-home"></i> لوحة التحكم
        </a>
        <a href="employees.php">
            <i class="fas fa-users"></i> إدارة الموظفين
        </a>
        <a href="reports.php">
            <i class="fas fa-file-alt"></i> الكشوفات والتقارير
        </a>
    </nav>

    <div class="sidebar-bottom">
        <p>ROYAL GOLD EDITION</p>
        <span>VERSION 2.0</span>
    </div>
</aside>

<div class="workspace">

    <header class="topbar">
        <div class="breadcrumb">
            <button type="button" class="icon-btn menu-toggle" onclick="toggleMenu(this)" aria-label="القائمة الرئيسية" aria-controls="main-nav" aria-expanded="false">
                <i class="fas fa-bars"></i>
            </button>
            <i class="fas fa-cog"></i> النظام / الإعدادات
        </div>

        <div class="admin">
            <div class="avatar">
                <?php adminPhoto(); ?>
            </div>
            <div>
                <strong>مسؤول النظام</strong>
                <small><?= show($_SESSION["username"]) ?></small>
            </div>
        </div>
    </header>

    <main>

        <div class="page-title">
            <div>
                <span class="eyebrow">SYSTEM SETTINGS</span>
                <h2>إعدادات النظام</h2>
                <p>إدارة الحساب والأقسام الإدارية</p>
            </div>

            <a href="index.php" class="btn secondary">
                <i class="fas fa-arrow-right"></i> العودة
            </a>
        </div>

        <!-- الإشعارات -->
        <?php if ($message != "") { ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i> <?= show($message) ?>
            </div>
        <?php } ?>

        <?php if ($error != "") { ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i> <?= show($error) ?>
            </div>
        <?php } ?>

        <div class="settings-grid">

            <!-- إدارة الحساب -->
            <section class="panel">
                <div class="panel-heading">
                    <h2><i class="fas fa-user-cog"></i> إدارة الحساب</h2>
                    <p>تعديل بيانات تسجيل الدخول</p>
                </div>

                <div class="account-profile">
                    <div class="account-avatar">
                        <?php adminPhoto(); ?>
                    </div>
                    <h3>مسؤول النظام</h3>
                    <small><?= show($_SESSION["username"]) ?></small>
                </div>

                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="action" value="account">

                    <div class="field settings-field">
                        <label>اسم المستخدم</label>
                        <input type="text" name="username" maxlength="50" value="<?= show($_SESSION["username"]) ?>" required>
                    </div>

                    <div class="field settings-field">
                        <label>كلمة المرور الحالية</label>
                        <div class="password-field">
                            <input type="password" name="current_password" id="currentPassword" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('currentPassword',this)" aria-label="إظهار أو إخفاء كلمة المرور">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="field settings-field">
                        <label>كلمة المرور الجديدة</label>
                        <div class="password-field">
                            <input type="password" name="new_password" id="newPassword" maxlength="255" placeholder="اختياري">
                            <button type="button" class="password-toggle" onclick="togglePassword('newPassword',this)" aria-label="إظهار أو إخفاء كلمة المرور">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <p class="settings-note">
                        اترك كلمة المرور الجديدة فارغة إذا كنت لا تريد تغييرها.
                    </p>

                    <button class="btn full" type="submit">
                        <i class="fas fa-save"></i> حفظ التغييرات
                    </button>
                </form>
            </section>

            <!-- إدارة الأقسام -->
            <section class="panel">
                <div class="panel-heading">
                    <h2><i class="fas fa-building"></i> إدارة أقسام الشركة</h2>
                    <p>إضافة وتعديل وتنظيم الأقسام الإدارية</p>
                </div>

                <form method="POST" class="department-form">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="text" name="name" maxlength="50" placeholder="اسم القسم الجديد" required>

                    <button type="submit" class="btn">
                        <i class="fas fa-plus"></i> إضافة
                    </button>
                </form>

                <div class="department-list">

                    <?php while ($row = mysqli_fetch_assoc($departments)) { ?>

                        <div class="department-item">
                            <div class="department-icon">
                                <i class="fas fa-building"></i>
                            </div>

                            <div class="department-details">
                                <strong><?= show($row["name"]) ?></strong>
                                <small><?= $row["total"] ?> موظف</small>
                            </div>

                            <div class="table-actions">

                                <button type="button" class="btn small outline" title="تعديل القسم" data-id="<?= $row["id"] ?>" data-name="<?= show($row["name"]) ?>" onclick="editDepartment(this)">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <form method="POST" onsubmit="return confirm('هل تريد حذف هذا القسم؟')">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $row["id"] ?>">

                                    <button type="submit" class="btn small danger" title="حذف القسم" <?= $row["total"] > 0 ? "disabled" : "" ?>>
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>

                            </div>
                        </div>

                    <?php } ?>

                </div>

                <div class="settings-warning">
                    <i class="fas fa-info-circle"></i>
                    لا يمكن حذف قسم يحتوي على موظفين.
                    تعديل اسم القسم ينعكس تلقائياً على بيانات موظفيه.
                </div>
            </section>

        </div>

    </main>

    <footer>
        <span>EMS &copy; 2026 | Royal Gold Edition</span>
        <span class="status"><i class="fas fa-circle"></i> قاعدة البيانات متصلة</span>
    </footer>

</div>

<!-- نافذة تعديل القسم -->
<div class="modal hidden" id="editModal">
    <div class="modal-box">

        <div class="modal-icon edit-icon">
            <i class="fas fa-edit"></i>
        </div>

        <h3>تعديل اسم القسم</h3>

        <form method="POST">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">

            <div class="field settings-field">
                <label>اسم القسم</label>
                <input type="text" name="name" id="editName" maxlength="50" required>
            </div>

            <div class="modal-actions">
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> حفظ
                </button>

                <button type="button" class="btn secondary" onclick="closeModal()">
                    إلغاء
                </button>
            </div>
        </form>

    </div>
</div>

<script>
// فتح القائمة
function toggleMenu(button) {
    let opened = document.getElementById("sidebar").classList.toggle("open");
    button.setAttribute("aria-expanded", opened);
}

// إظهار وإخفاء كلمة المرور
function togglePassword(id, button) {
    let input = document.getElementById(id);

    if (input.type === "password") {
        input.type = "text";
        button.innerHTML = '<i class="fas fa-eye-slash"></i>';
    } else {
        input.type = "password";
        button.innerHTML = '<i class="fas fa-eye"></i>';
    }
}

// فتح نافذة التعديل
function editDepartment(button) {
    document.getElementById("editId").value = button.dataset.id;
    document.getElementById("editName").value = button.dataset.name;
    document.getElementById("editModal").classList.remove("hidden");
}

// إغلاق النافذة
function closeModal() {
    document.getElementById("editModal").classList.add("hidden");
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") closeModal();
});
</script>

</body>
</html>
