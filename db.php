<?php
// الاتصال بقاعدة البيانات
$conn = mysqli_connect("localhost", "root", "", "ems");

if (!$conn) {
    die("فشل الاتصال بقاعدة البيانات");
}
// دعم اللغة العربية
mysqli_set_charset($conn, "utf8mb4");