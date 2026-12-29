
<?php
require "auth.php";
include "db.php";

$csrf = $_SESSION["csrf"];
$message = "";
$showForm = isset($_GET["add"]);

// عرض النصوص بأمان
function show($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// عرض الصور
function photo($id, $class, $icon) {
    $path = "uploads/".$id.".jpg";

    if (is_file($path))
        echo '<img src="'.show($path).'" class="'.$class.'" alt="صورة شخصية">';
    else
        echo '<i class="fas '.$icon.'"></i>';
}

// تنفيذ الاستعلامات
function query($sql, $types, ...$values) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt || !mysqli_stmt_bind_param($stmt, $types, ...$values) ||
        !mysqli_stmt_execute($stmt))
        throw new Exception("تعذر تنفيذ الاستعلام");

    return $stmt;
}

// خيارات القوائم
function options($items, $current) {
    foreach ($items as $value => $label) {
        $selected = (string)$value === (string)$current ? "selected" : "";
        echo '<option value="'.show($value).'" '.$selected.'>'.show($label).'</option>';
    }
}

// إشعارات العمليات
function redirectMessage($message) {
    $_SESSION["message"] = $message;
    header("Location: employees.php");
    exit;
}

// جلب الأقسام
$departments = [];
$result = mysqli_query($conn, "SELECT name FROM departments ORDER BY name");

while ($row = mysqli_fetch_assoc($result))
    $departments[] = $row["name"];

$qualifications = ["ثانوية", "دبلوم", "بكالوريوس", "ماجستير", "دكتوراه"];
$contracts = ["دائم", "مؤقت", "متدرب"];

$employee = [
    "id" => 0, "name" => "", "phone" => "",
    "department" => "", "job" => "",
    "qualification" => "", "specialty" => "",
    "hire_date" => "", "contract" => "",
    "salary" => "", "grade" => ""
];

// حماية الطلبات
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    !hash_equals($csrf, $_POST["csrf"] ?? "")) {
    http_response_code(403);
    exit("طلب غير صالح");
}

// حذف موظف
if (isset($_POST["delete"])) {
    $id = (int)$_POST["id"];

    try {
        $stmt = query("DELETE FROM employees WHERE id=?", "i", $id);

        if (mysqli_stmt_affected_rows($stmt) > 0)
            redirectMessage("تم حذف الموظف بنجاح");

        $message = "الموظف غير موجود";

    } catch (Exception $e) {
        $message = "تعذر حذف الموظف";
    }
}

// إضافة وتعديل الموظفين
if (isset($_POST["save"])) {
    $showForm = true;

    foreach ($employee as $key => $value)
        $employee[$key] = trim($_POST[$key] ?? "");

    $id = (int)$employee["id"];
    $name = $employee["name"];
    $phone = $employee["phone"];
    $department = $employee["department"];
    $job = $employee["job"];
    $qualification = $employee["qualification"];
    $specialty = $employee["specialty"];
    $hire_date = $employee["hire_date"];
    $contract = $employee["contract"];
    $salary = (float)$employee["salary"];
    $grade = filter_var($employee["grade"], FILTER_VALIDATE_INT);
    $date = DateTime::createFromFormat("!Y-m-d", $hire_date);

    // التحقق من البيانات
    if ($name == "" || $job == "") {
        $message = "يرجى إدخال الاسم والمسمى الوظيفي";

    } elseif (!in_array($department, $departments, true)) {
        $message = "يرجى اختيار قسم صحيح";

    } elseif (!in_array($qualification, $qualifications, true) ||
              !in_array($contract, $contracts, true)) {
        $message = "يرجى اختيار المؤهل ونوع العقد";

    } elseif (!is_numeric($employee["salary"]) ||
              $salary < 0 || $salary > 99999999.99) {
        $message = "الراتب غير صحيح";

    } elseif ($grade === false || $grade < 0 || $grade > 100) {
        $message = "درجة الأداء غير صحيحة";

    } elseif (!$date || $date->format("Y-m-d") !== $hire_date ||
              $hire_date > date("Y-m-d")) {
        $message = "تاريخ التوظيف غير صحيح";

    } else {
        try {
            if ($id == 0) {
                query("INSERT INTO employees
                    (name, phone, department, job, qualification,
                     specialty, hire_date, contract, salary, grade)
                    VALUES (?,?,?,?,?,?,?,?,?,?)",
                    "ssssssssdi", $name, $phone, $department,
                    $job, $qualification, $specialty, $hire_date,
                    $contract, $salary, $grade);

                redirectMessage("تم إضافة الموظف بنجاح");

            } else {
                query("UPDATE employees SET
                    name=?, phone=?, department=?, job=?,
                    qualification=?, specialty=?, hire_date=?,
                    contract=?, salary=?, grade=? WHERE id=?",
                    "ssssssssdii", $name, $phone, $department,
                    $job, $qualification, $specialty, $hire_date,
                    $contract, $salary, $grade, $id);

                redirectMessage("تم تعديل بيانات الموظف بنجاح");
            }
        } catch (Exception $e) {
            $message = "تعذر حفظ البيانات";
        }
    }
}

// جلب بيانات التعديل
if (isset($_GET["edit"]) && !isset($_POST["save"])) {
    $id = (int)$_GET["edit"];
    $stmt = query("SELECT * FROM employees WHERE id=?", "i", $id);

    if ($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $employee = $row;
        $showForm = true;
    } else {
        $message = "الموظف غير موجود";
    }
}

// البحث والفرز والتصفية
$search = trim($_GET["search"] ?? "");
$filter = $_GET["department"] ?? "";
$sort = $_GET["sort"] ?? "id";
$order = $_GET["order"] ?? "DESC";

$sortOptions = [
    "id" => "رقم الموظف",
    "name" => "اسم الموظف",
    "salary" => "الراتب",
    "grade" => "الأداء",
    "department" => "القسم",
    "hire_date" => "تاريخ التوظيف"
];

if (!isset($sortOptions[$sort])) $sort = "id";
if (!in_array($order, ["ASC", "DESC"], true)) $order = "DESC";
if (!in_array($filter, $departments, true)) $filter = "";

$keyword = "%$search%";

$stmt = query("SELECT * FROM employees
    WHERE (name LIKE ? OR department LIKE ?)
    AND (? = '' OR department = ?)
    ORDER BY $sort $order",
    "ssss", $keyword, $keyword, $filter, $filter);

$result = mysqli_stmt_get_result($stmt);
$count = mysqli_num_rows($result);

$notification = $_SESSION["message"] ?? "";
unset($_SESSION["message"]);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الموظفين | EMS V2.0</title>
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
        <a href="employees.php" class="active">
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
            <button type="button" class="icon-btn menu-toggle" aria-label="القائمة الرئيسية" aria-controls="main-nav" aria-expanded="false" onclick="toggleMenu(this)">
                <i class="fas fa-bars"></i>
            </button>
            <i class="fas fa-users"></i> النظام / إدارة الموظفين
        </div>

        <div class="admin">
            <div class="avatar">
                <?php photo("admin", "admin-photo", "fa-user-tie"); ?>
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
                <span class="eyebrow">EMPLOYEES</span>
                <h2>إدارة الموظفين</h2>
                <p>إدارة السجلات والبيانات الوظيفية</p>
            </div>
            <a href="employees.php?add=1#employee-form" class="btn">
                <i class="fas fa-user-plus"></i> موظف جديد
            </a>
        </div>

        <?php if ($message != "") { ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i> <?= show($message) ?>
            </div>
        <?php } ?>

        <!-- نموذج الإضافة والتعديل -->
        <?php if ($showForm) { ?>

        <section class="panel" id="employee-form">
            <div class="panel-heading">
                <h2>
                    <i class="fas fa-id-card"></i>
                    <?= $employee["id"] == 0 ? "إضافة موظف جديد" : "تعديل بيانات الموظف" ?>
                </h2>
                <p>يرجى إدخال البيانات الوظيفية المطلوبة</p>
            </div>

            <form method="POST" action="employees.php">
                <input type="hidden" name="csrf" value="<?= show($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$employee["id"] ?>">

                <div class="form-section">
                    <i class="fas fa-user"></i> البيانات الشخصية
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>الاسم الرباعي</label>
                        <input type="text" name="name" maxlength="100" value="<?= show($employee["name"]) ?>" placeholder="أدخل الاسم الرباعي" required>
                    </div>

                    <div class="field">
                        <label>رقم الهاتف</label>
                        <input type="tel" name="phone" maxlength="20" value="<?= show($employee["phone"]) ?>" placeholder="77XXXXXXX">
                    </div>
                </div>

                <div class="form-section">
                    <i class="fas fa-briefcase"></i> البيانات الوظيفية
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>القسم الإداري</label>
                        <select name="department" required>
                            <option value="">اختر القسم</option>
                            <?php options(array_combine($departments, $departments), $employee["department"]); ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>المسمى الوظيفي</label>
                        <input type="text" name="job" maxlength="50" value="<?= show($employee["job"]) ?>" placeholder="المسمى الوظيفي" required>
                    </div>

                    <div class="field">
                        <label>المؤهل العلمي</label>
                        <select name="qualification" required>
                            <option value="">اختر المؤهل</option>
                            <?php options(array_combine($qualifications, $qualifications), $employee["qualification"]); ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>التخصص</label>
                        <input type="text" name="specialty" maxlength="100" value="<?= show($employee["specialty"]) ?>" placeholder="التخصص العلمي">
                    </div>

                    <div class="field">
                        <label>تاريخ التوظيف</label>
                        <input type="date" name="hire_date" value="<?= show($employee["hire_date"]) ?>" max="<?= date("Y-m-d") ?>" required>
                    </div>

                    <div class="field">
                        <label>نوع العقد</label>
                        <select name="contract" required>
                            <option value="">اختر نوع العقد</option>
                            <?php options(array_combine($contracts, $contracts), $employee["contract"]); ?>
                        </select>
                    </div>
                </div>

                <div class="form-section">
                    <i class="fas fa-wallet"></i> البيانات المالية والأداء
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label>الراتب الأساسي</label>
                        <input type="number" name="salary" min="0" max="99999999.99" step="0.01" value="<?= show($employee["salary"]) ?>" placeholder="الراتب بالريال اليمني" required>
                    </div>

                    <div class="field">
                        <label>درجة الأداء</label>
                        <select name="grade" required>
                            <option value="">اختر الدرجة</option>
                            <?php for ($i = 0; $i <= 100; $i++) { ?>
                                <option value="<?= $i ?>" <?= (string)$i === (string)$employee["grade"] ? "selected" : "" ?>>
                                    <?= $i ?>%
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" name="save" class="btn">
                        <i class="fas fa-save"></i> حفظ البيانات
                    </button>
                    <a href="employees.php" class="btn secondary">
                        <i class="fas fa-times"></i> إلغاء
                    </a>
                </div>
            </form>
        </section>

        <?php } ?>

        <!-- سجل الموظفين -->
        <section class="panel">
            <div class="panel-heading">
                <h2><i class="fas fa-users"></i> سجل الموظفين</h2>
                <p>البحث والتصفية وإدارة البيانات الوظيفية</p>
            </div>

            <form method="GET" class="filter-bar">
                <div class="field">
                    <label>البحث</label>
                    <input type="text" name="search" value="<?= show($search) ?>" placeholder="الاسم أو القسم">
                </div>

                <div class="field">
                    <label>القسم الإداري</label>
                    <select name="department">
                        <option value="">جميع الأقسام</option>
                        <?php options(array_combine($departments, $departments), $filter); ?>
                    </select>
                </div>

                <div class="field">
                    <label>الفرز حسب</label>
                    <select name="sort">
                        <?php options($sortOptions, $sort); ?>
                    </select>
                </div>

                <div class="field">
                    <label>الترتيب</label>
                    <select name="order">
                        <?php options(["ASC"=>"تصاعدي", "DESC"=>"تنازلي"], $order); ?>
                    </select>
                </div>

                <button class="btn" type="submit">
                    <i class="fas fa-filter"></i> تطبيق
                </button>

                <a href="employees.php" class="btn secondary" title="إعادة ضبط">
                    <i class="fas fa-sync-alt"></i>
                </a>
            </form>

            <p class="results-count">
                <i class="fas fa-list"></i>
                عدد السجلات المعروضة: <?= $count ?>
            </p>

            <!-- جدول الموظفين -->
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <?php foreach (["الرقم", "اسم الموظف", "القسم", "الوظيفة", "الراتب", "الأداء", "العمليات"] as $title) { ?>
                                <th><?= $title ?></th>
                            <?php } ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?= $row["id"] ?></td>
                                <td>
                                    <?php photo((int)$row["id"], "employee-photo", "fa-user-circle employee-icon"); ?>
                                    <?= show($row["name"]) ?>
                                </td>
                                <td><?= show($row["department"]) ?></td>
                                <td><?= show($row["job"]) ?></td>
                                <td><?= number_format($row["salary"]) ?></td>
                                <td><span class="grade"><?= show($row["grade"]) ?>%</span></td>

                                <td>
                                    <div class="table-actions">
                                        <a class="btn small secondary" title="عرض الكشف" href="reports.php?id=<?= $row["id"] ?>">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <a class="btn small" title="تعديل" href="employees.php?edit=<?= $row["id"] ?>#employee-form">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <button type="button" class="btn small danger" title="حذف" data-id="<?= $row["id"] ?>" data-name="<?= show($row["name"]) ?>" onclick="openDelete(this)">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>

                        <?php if ($count == 0) { ?>
                            <tr>
                                <td colspan="7" class="empty">
                                    <i class="fas fa-folder-open"></i> لا توجد بيانات مطابقة
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <footer>
        <span>EMS &copy; 2026 | Royal Gold Edition</span>
        <span class="status"><i class="fas fa-circle"></i> قاعدة البيانات متصلة</span>
    </footer>

</div>

<!-- تأكيد الحذف -->
<div class="modal hidden" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
    <div class="modal-box">
        <div class="modal-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>

        <h3 id="deleteTitle">تأكيد حذف الموظف</h3>
        <p>هل تريد حذف بيانات الموظف التالي؟</p>
        <strong id="deleteName"></strong>
        <p>لا يمكن التراجع عن هذه العملية.</p>

        <form method="POST" action="employees.php">
            <input type="hidden" name="csrf" value="<?= show($csrf) ?>">
            <input type="hidden" name="id" id="deleteId">

            <div class="modal-actions">
                <button type="submit" name="delete" class="btn danger">
                    <i class="fas fa-trash-alt"></i> تأكيد الحذف
                </button>

                <button type="button" class="btn secondary" onclick="closeDelete()">
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($notification != "") { ?>
    <div class="toast" id="notification" role="status">
        <i class="fas fa-check-circle"></i> <?= show($notification) ?>
    </div>
<?php } ?>

<script>
function toggleMenu(button) {
    let opened = document.getElementById("sidebar").classList.toggle("open");
    button.setAttribute("aria-expanded", opened);
}

function openDelete(button) {
    document.getElementById("deleteId").value = button.dataset.id;
    document.getElementById("deleteName").textContent = button.dataset.name;
    document.getElementById("deleteModal").classList.remove("hidden");
}

function closeDelete() {
    document.getElementById("deleteModal").classList.add("hidden");
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") closeDelete();
});

setTimeout(function() {
    let notification = document.getElementById("notification");
    if (notification) notification.remove();
}, 4000);
</script>

</body>
</html>
