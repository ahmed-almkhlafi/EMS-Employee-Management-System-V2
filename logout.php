<?php
require "auth.php";

// التحقق من طلب تسجيل الخروج
if ($_SERVER["REQUEST_METHOD"] == "POST" &&
    hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {

    session_unset();
    session_destroy();

    setcookie(session_name(), "", time() - 3600, session_get_cookie_params()["path"]);

    header("Location: login.php");
    exit;
}

header("Location: index.php");
exit;