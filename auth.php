<?php
// تشغيل الجلسة
session_name("EMS_V2");
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// منع تخزين الصفحات المحمية
header("Cache-Control: no-store");

// إنشاء رمز الحماية
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}