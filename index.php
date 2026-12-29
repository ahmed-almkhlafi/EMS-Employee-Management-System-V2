
<?php
require "auth.php";
include "db.php";

// إحصائيات الموظفين
$result = mysqli_query($conn, "SELECT COUNT(*) AS total, SUM(salary) AS salaries, AVG(grade) AS average FROM employees");
$data = mysqli_fetch_assoc($result);

$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM departments");
$count = mysqli_fetch_assoc($result)["total"];

$stats = [
    ["إجمالي الموظفين", $data["total"], "fa-users"],
    ["الأقسام الإدارية", $count, "fa-building"],
    ["إجمالي الرواتب", number_format($data["salaries"] ?? 0)." ريال", "fa-wallet"],
    ["متوسط الأداء", round($data["average"] ?? 0, 1)."%", "fa-chart-line"]
];

// توزيع الموظفين
$departments = mysqli_query($conn,
    "SELECT departments.name AS department, COUNT(employees.id) AS total
     FROM departments LEFT JOIN employees
     ON departments.name = employees.department
     GROUP BY departments.id, departments.name
     ORDER BY departments.name");

// تقييم الأداء
$excellent = $veryGood = $good = $weak = 0;
$result = mysqli_query($conn, "SELECT grade FROM employees WHERE grade IS NOT NULL");

while ($row = mysqli_fetch_assoc($result)) {
    $grade = $row["grade"];

    if ($grade >= 90) $excellent++;
    elseif ($grade >= 80) $veryGood++;
    elseif ($grade >= 70) $good++;
    else $weak++;
}

$performance = [
    ["ممتاز", $excellent, "excellent"],
    ["جيد جداً", $veryGood, "very-good"],
    ["جيد", $good, "good"],
    ["يحتاج تحسين", $weak, "weak"]
];

// حساب النسبة
function percentage($number, $total) {
    return $total > 0 ? round($number / $total * 100, 1) : 0;
}

// عرض النصوص بأمان
function show($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$links = [
    ["employees.php", "fa-users", "إدارة الموظفين", "إضافة وتعديل وحذف بيانات الموظفين"],
    ["reports.php", "fa-file-alt", "الكشوفات والتقارير", "إصدار وطباعة التقارير الوظيفية والمالية"]
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | EMS V2.0</title>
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
        <a href="index.php" class="active">
            <i class="fas fa-home"></i> لوحة التحكم
        </a>
        <?php foreach ($links as $link) { ?>
            <a href="<?= $link[0] ?>">
                <i class="fas <?= $link[1] ?>"></i> <?= $link[2] ?>
            </a>
        <?php } ?>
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
            <i class="fas fa-home"></i> النظام / لوحة التحكم
        </div>

        <div class="top-actions">
            <div class="admin">
                <div class="avatar">
                    <?php if (file_exists("uploads/admin.jpg")) { ?>
                        <img src="uploads/admin.jpg" alt="مدير النظام">
                    <?php } else { ?>
                        <i class="fas fa-user-tie"></i>
                    <?php } ?>
                </div>
                <div>
                    <strong>مسؤول النظام</strong>
                    <small><?= show($_SESSION["username"]) ?></small>
                </div>
            </div>

            <a href="settings.php" class="icon-btn" title="الإعدادات" aria-label="الإعدادات">
                <i class="fas fa-cog"></i>
            </a>

            <form action="logout.php" method="POST">
                <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
                <button type="submit" class="icon-btn logout" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
        </div>
    </header>

    <main>

        <div class="page-title">
            <div>
                <span class="eyebrow">DASHBOARD</span>
                <h2>لوحة التحكم</h2>
                <p>مرحباً بك في نظام إدارة شؤون الموظفين</p>
            </div>
            <div class="date-box">
                <i class="fas fa-calendar-alt"></i> <?= date("Y/m/d") ?>
            </div>
        </div>

        <!-- الإحصائيات -->
        <section class="stats">
            <?php foreach ($stats as $item) { ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas <?= $item[2] ?>"></i>
                    </div>
                    <h3><?= $item[0] ?></h3>
                    <strong><?= $item[1] ?></strong>
                </div>
            <?php } ?>
        </section>

        <div class="dashboard-grid">

            <section class="panel">
                <div class="panel-heading">
                    <h2><i class="fas fa-sitemap"></i> توزيع الموظفين</h2>
                    <p>عدد الموظفين في الأقسام الإدارية</p>
                </div>

                <?php while ($row = mysqli_fetch_assoc($departments)) {
                    $percent = percentage($row["total"], $data["total"]);
                ?>
                    <div class="department-row">
                        <div class="department-info">
                            <span><?= show($row["department"]) ?></span>
                            <strong><?= $row["total"] ?> موظف</strong>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                        </div>
                    </div>
                <?php } ?>
            </section>

            <section class="panel">
                <div class="panel-heading">
                    <h2><i class="fas fa-chart-bar"></i> الأداء الوظيفي</h2>
                    <p>توزيع الموظفين حسب درجات الأداء</p>
                </div>

                <?php foreach ($performance as $item) {
                    $percent = percentage($item[1], $data["total"]);
                ?>
                    <div class="performance-row">
                        <div class="department-info">
                            <span><?= $item[0] ?></span>
                            <strong><?= $item[1] ?> موظف (<?= $percent ?>%)</strong>
                        </div>
                        <div class="progress">
                            <div class="progress-bar <?= $item[2] ?>" style="width: <?= $percent ?>%"></div>
                        </div>
                    </div>
                <?php } ?>
            </section>

        </div>

        <!-- الوصول السريع -->
        <section class="panel">
            <div class="panel-heading">
                <h2><i class="fas fa-bolt"></i> الوصول السريع</h2>
                <p>الوصول المباشر إلى وظائف النظام</p>
            </div>

            <div class="form-grid">
                <?php foreach ($links as $link) { ?>
                    <a href="<?= $link[0] ?>" class="quick-link">
                        <div class="quick-icon">
                            <i class="fas <?= $link[1] ?>"></i>
                        </div>
                        <div class="quick-text">
                            <h3><?= $link[2] ?></h3>
                            <p><?= $link[3] ?></p>
                        </div>
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php } ?>
            </div>
        </section>

        <!-- معلومات النظام -->
        <section class="panel">
            <div class="system-info">
                <div class="system-logo">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <span class="eyebrow">ROYAL GOLD EDITION</span>
                    <h3>نظام إدارة شؤون الموظفين</h3>
                    <p>نظام إداري متكامل لتنظيم بيانات الموظفين والأقسام والرواتب وتقييم الأداء وإصدار التقارير.</p>
                    <small>EMS VERSION 2.0</small>
                </div>
            </div>
        </section>

    </main>

    <footer>
        <span>EMS &copy; 2026 | Royal Gold Edition</span>
        <span class="status">
            <i class="fas fa-circle"></i> قاعدة البيانات متصلة
        </span>
    </footer>

</div>

<script>
function toggleMenu(button) {
    let opened = document.getElementById("sidebar").classList.toggle("open");
    button.setAttribute("aria-expanded", opened);
}
</script>

</body>
</html>
