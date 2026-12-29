
<?php
require "auth.php";
include "db.php";

// تقييم الأداء والمكافأة
function evaluate($grade, $salary) {
    if ($grade >= 90) {
        $rating = "ممتاز";
        $rate = 20;
    } elseif ($grade >= 80) {
        $rating = "جيد جداً";
        $rate = 10;
    } elseif ($grade >= 70) {
        $rating = "جيد";
        $rate = 5;
    } else {
        $rating = "يحتاج تحسين";
        $rate = 0;
    }

    return [$rating, round($salary * $rate / 100, 2), $rate];
}

// حساب مدة الخدمة
function service($date) {
    if (empty($date) || $date == "0000-00-00")
        return "غير محدد";

    $start = new DateTime($date);
    $today = new DateTime("today");

    if ($start > $today)
        return "غير محدد";

    $diff = $start->diff($today);
    return $diff->y." سنة و ".$diff->m." شهر";
}

// نوع العقد
function contractType($contract) {
    switch ($contract) {
        case "دائم": return "موظف دائم";
        case "مؤقت": return "موظف مؤقت";
        case "متدرب": return "موظف متدرب";
        default: return "غير محدد";
    }
}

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

// تنسيق المبالغ
function money($value) {
    return number_format($value ?? 0, 2);
}

// إنشاء جداول الكشف الفردي
function reportTable($title, $headers, $values) {
    echo "<div class='document-section'>";
    echo "<h4 class='report-section-title'>".show($title)."</h4>";
    echo "<table class='report-table individual'><tr>";

    foreach ($headers as $item)
        echo "<th>".show($item)."</th>";

    echo "</tr><tr>";

    foreach ($values as $item)
        echo "<td>".show($item)."</td>";

    echo "</tr></table></div>";
}

// تحديد نوع الكشف
$id = max(0, (int)($_GET["id"] ?? 0));
$department = $_GET["department"] ?? "";

// جلب الأقسام
$departments = [];
$result = mysqli_query($conn, "SELECT name FROM departments ORDER BY name");

while ($row = mysqli_fetch_assoc($result))
    $departments[] = $row["name"];

if (!in_array($department, $departments, true))
    $department = "";

$employees = mysqli_query($conn, "SELECT id, name FROM employees ORDER BY name");

// اختيار الكشف
$paper = "landscape";

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    $title = "كشف البيانات الوظيفية والمالية";
    $paper = "portrait";
    $department = "";

} elseif ($department != "") {
    $stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE department=? ORDER BY name");
    mysqli_stmt_bind_param($stmt, "s", $department);

    $title = "كشف موظفي القسم والمستحقات المالية";

} else {
    $stmt = mysqli_prepare($conn, "SELECT * FROM employees ORDER BY department, name");
    $title = "كشف بيانات الموظفين والمستحقات المالية";
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// حساب المستحقات
$rows = [];
$totalSalary = $totalBonus = $total = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $evaluation = evaluate($row["grade"], $row["salary"]);

    $row["rating"] = $evaluation[0];
    $row["bonus"] = $evaluation[1];
    $row["bonusRate"] = $evaluation[2];
    $row["total"] = round($row["salary"] + $row["bonus"], 2);

    $totalSalary += $row["salary"];
    $totalBonus += $row["bonus"];
    $total += $row["total"];

    $rows[] = $row;
}

$count = count($rows);
$reference = "EMS-".date("Ymd-His").($id > 0 ? "-E".$id : "-G");

$scope = "جميع الأقسام الإدارية";

if ($id > 0 && $count > 0)
    $scope = $rows[0]["department"];
elseif ($department != "")
    $scope = $department;

$summary = [
    ["إجمالي الرواتب", $totalSalary, ""],
    ["إجمالي المكافآت", $totalBonus, ""],
    ["إجمالي المستحقات", $total, "financial-total"]
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الكشوفات والتقارير | EMS V2.0</title>
    <link rel="stylesheet" href="fontawesome/css/all.min.css">
    <link rel="stylesheet" href="style.css">

    <style>
        @page {
            size: A4 <?= $paper ?>;
            margin: 10mm;
        }
    </style>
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
        <a href="reports.php" class="active">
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
            <i class="fas fa-file-alt"></i> النظام / الكشوفات والتقارير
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

        <div class="page-title no-print">
            <div>
                <span class="eyebrow">REPORTS CENTER</span>
                <h2>الكشوفات والتقارير</h2>
                <p>إصدار التقارير الوظيفية والمالية وطباعتها</p>
            </div>
        </div>

        <!-- إعداد الكشف -->
        <section class="panel no-print">
            <div class="panel-heading">
                <h2><i class="fas fa-sliders-h"></i> إعداد الكشف</h2>
                <p>حدد الموظف أو القسم المطلوب إصدار كشف له</p>
            </div>

            <form method="GET" class="filter-bar">

                <div class="field">
                    <label>الموظف</label>
                    <select name="id" id="employeeSelect" onchange="changeReportType()">
                        <option value="0">جميع الموظفين</option>
                        <?php while ($row = mysqli_fetch_assoc($employees)) { ?>
                            <option value="<?= $row["id"] ?>" <?= $id == $row["id"] ? "selected" : "" ?>>
                                <?= show($row["name"]) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="field">
                    <label>القسم الإداري</label>
                    <select name="department" id="departmentSelect" <?= $id > 0 ? "disabled" : "" ?>>
                        <option value="">جميع الأقسام</option>
                        <?php foreach ($departments as $item) { ?>
                            <option value="<?= show($item) ?>" <?= $department === $item ? "selected" : "" ?>>
                                <?= show($item) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <button type="submit" class="btn">
                    <i class="fas fa-eye"></i> عرض الكشف
                </button>

                <a href="reports.php" class="btn secondary" title="إعادة ضبط">
                    <i class="fas fa-sync-alt"></i>
                </a>

                <button type="button" class="btn outline" onclick="window.print()" <?= $count == 0 ? "disabled" : "" ?>>
                    <i class="fas fa-print"></i> طباعة / حفظ PDF
                </button>

            </form>
        </section>

        <div class="preview-toolbar no-print">
            <span><i class="fas fa-file-alt"></i> معاينة الكشف قبل الطباعة</span>
            <span>A4 | <?= $id > 0 ? "عمودي" : "أفقي" ?></span>
        </div>

        <!-- ورقة الكشف -->
        <section class="report-paper <?= $paper ?>">

            <div class="document-header">
                <div class="document-identity">
                    <i class="fas fa-layer-group"></i>
                    <div>
                        <h1>EMS<span>.</span></h1>
                        <small>EMPLOYEE MANAGEMENT SYSTEM</small>
                    </div>
                </div>

                <div class="document-authority">
                    <strong>الإدارة العامة</strong>
                    <span>إدارة شؤون الموظفين</span>
                    <small>وثيقة إدارية</small>
                </div>
            </div>

            <div class="document-title">
                <h2><?= show($title) ?></h2>
                <p><?= show($scope) ?></p>
            </div>

            <div class="report-meta">
                <span>تاريخ الإصدار: <?= date("Y/m/d") ?></span>
                <span>عدد الموظفين: <?= $count ?></span>
                <span>مرجع الكشف: <bdi><?= show($reference) ?></bdi></span>
            </div>

            <?php if ($count == 0) { ?>

                <div class="document-empty">
                    <i class="fas fa-folder-open"></i>
                    <p>لا توجد بيانات مطابقة للكشف المطلوب</p>
                </div>

            <?php } elseif ($id == 0) { ?>

                <!-- الملخص المالي -->
                <div class="financial-summary">
                    <?php foreach ($summary as $item) { ?>
                        <div class="<?= $item[2] ?>">
                            <span><?= $item[0] ?></span>
                            <strong><?= money($item[1]) ?></strong>
                            <small>ريال يمني</small>
                        </div>
                    <?php } ?>
                </div>

                <!-- الكشف الجماعي -->
                <div class="report-table-wrap">
                    <table class="report-table collective">

                        <thead>
                            <tr>
                                <?php foreach (["م", "الاسم الرباعي", "القسم", "الوظيفة", "تاريخ التوظيف", "الأداء", "التقييم", "الراتب", "المكافأة", "الإجمالي"] as $item) { ?>
                                    <th><?= $item ?></th>
                                <?php } ?>
                                <th class="no-print">الكشف</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($rows as $i => $row) { ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= show($row["name"]) ?></td>
                                    <td><?= show($row["department"]) ?></td>
                                    <td><?= show($row["job"]) ?></td>
                                    <td><?= show($row["hire_date"]) ?></td>
                                    <td><?= show($row["grade"]) ?>%</td>
                                    <td><?= show($row["rating"]) ?></td>
                                    <td><?= money($row["salary"]) ?></td>
                                    <td><?= money($row["bonus"]) ?></td>
                                    <td class="amount-total"><?= money($row["total"]) ?></td>

                                    <td class="no-print">
                                        <a class="report-link" title="عرض الكشف الفردي" href="reports.php?id=<?= $row["id"] ?>">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>

                        <tfoot>
                            <tr>
                                <th colspan="7">الإجمالي بالريال اليمني</th>
                                <th><?= money($totalSalary) ?></th>
                                <th><?= money($totalBonus) ?></th>
                                <th><?= money($total) ?></th>
                                <th class="no-print"></th>
                            </tr>
                        </tfoot>

                    </table>
                </div>

            <?php } else {
                $row = $rows[0];
            ?>

                <!-- الكشف الفردي -->
                <div class="document-employee">

                    <div class="document-avatar">
                        <?php photo((int)$row["id"], "report-photo", "fa-user-tie"); ?>
                    </div>

                    <div>
                        <small>EMPLOYEE PROFILE</small>
                        <h3><?= show($row["name"]) ?></h3>
                        <p><?= show($row["job"]) ?> | <?= show($row["department"]) ?></p>
                    </div>

                    <div class="document-id">
                        <span>الرقم الوظيفي</span>
                        <strong><?= str_pad($row["id"], 4, "0", STR_PAD_LEFT) ?></strong>
                    </div>
                </div>

                <?php
                reportTable(
                    "01 | البيانات الشخصية",
                    ["الرقم الوظيفي", "الاسم الرباعي", "رقم الهاتف"],
                    [$row["id"], $row["name"], $row["phone"]]
                );

                reportTable(
                    "02 | البيانات الوظيفية",
                    ["القسم الإداري", "المسمى الوظيفي", "نوع العقد"],
                    [$row["department"], $row["job"], contractType($row["contract"])]
                );

                reportTable(
                    "03 | المؤهلات العلمية",
                    ["المؤهل العلمي", "التخصص", "تاريخ التوظيف"],
                    [$row["qualification"], $row["specialty"], $row["hire_date"]]
                );

                reportTable(
                    "04 | الخدمة والأداء الوظيفي",
                    ["مدة الخدمة", "درجة الأداء", "التقييم العام"],
                    [service($row["hire_date"]), $row["grade"]."%", $row["rating"]]
                );

                reportTable(
                    "05 | البيانات المالية",
                    ["الراتب الأساسي", "نسبة المكافأة", "قيمة المكافأة"],
                    [money($row["salary"])." ريال", $row["bonusRate"]."%", money($row["bonus"])." ريال"]
                );
                ?>

                <div class="document-payment">
                    <div>
                        <span>إجمالي المستحقات المالية</span>
                        <small>الراتب الأساسي + المكافأة</small>
                    </div>

                    <div>
                        <strong><?= money($row["total"]) ?></strong>
                        <small>ريال يمني</small>
                    </div>
                </div>

            <?php } ?>

            <!-- الملاحظات والتوقيعات -->
            <?php if ($count > 0) { ?>

                <div class="document-note">
                    <i class="fas fa-info-circle"></i>
                    تم احتساب المكافآت وفق درجات الأداء الوظيفي المسجلة في النظام.
                </div>

                <div class="signatures document-signatures">
                    <?php foreach (["مسؤول شؤون الموظفين", "المسؤول المالي", "المدير العام"] as $item) { ?>
                        <div>
                            <strong><?= $item ?></strong>
                            <p>التوقيع: ........................</p>
                        </div>
                    <?php } ?>
                </div>

            <?php } ?>

            <div class="report-footer document-footer">
                <span>صادر إلكترونياً بواسطة نظام EMS</span>
                <strong>EMS V2.0</strong>
                <span>ROYAL GOLD EDITION</span>
            </div>

        </section>
    </main>

    <footer>
        <span>EMS &copy; 2026 | Royal Gold Edition</span>
        <span class="status"><i class="fas fa-circle"></i> قاعدة البيانات متصلة</span>
    </footer>

</div>

<script>
function toggleMenu(button) {
    let opened = document.getElementById("sidebar").classList.toggle("open");
    button.setAttribute("aria-expanded", opened);
}

function changeReportType() {
    let employee = document.getElementById("employeeSelect");
    let department = document.getElementById("departmentSelect");

    department.disabled = employee.value !== "0";

    if (department.disabled)
        department.value = "";
}
</script>

</body>
</html>
