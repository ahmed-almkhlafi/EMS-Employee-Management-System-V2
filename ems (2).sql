-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- مضيف: 127.0.0.1
-- وقت الجيل: 29 ديسمبر 2026 الساعة 18:45
-- إصدار الخادم: 10.11.16-MariaDB
-- نسخة PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- قاعدة بيانات: `ems`
--

-- --------------------------------------------------------

--
-- بنية الجدول `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `departments`
--

INSERT INTO `departments` (`id`, `name`) VALUES
(7, 'الادارة'),
(2, 'المحاسبة'),
(4, 'الموارد البشرية'),
(3, 'تقنية المعلومات'),
(6, 'مبيعات');

-- --------------------------------------------------------

--
-- بنية الجدول `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `job` varchar(50) DEFAULT NULL,
  `qualification` varchar(50) DEFAULT NULL,
  `specialty` varchar(100) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `contract` varchar(30) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `grade` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `employees`
--

INSERT INTO `employees` (`id`, `name`, `phone`, `department`, `job`, `qualification`, `specialty`, `hire_date`, `contract`, `salary`, `grade`) VALUES
(1, 'أحمد محمد عبدالله المخلافي', '770000001', 'تقنية المعلومات', 'محلل نظم', 'بكالوريوس', 'نظم المعلومات الإدارية', '2022-01-15', 'دائم', 180000.00, 95),
(2, 'محمد خالد أحمد العامري', '770000002', 'المحاسبة', 'محاسب مالي', 'بكالوريوس', 'المحاسبة', '2021-06-10', 'دائم', 150000.00, 85),
(4, 'خالد صالح أحمد الحكيمي', '770000004', 'الموارد البشرية', 'مسؤول موظفين', 'بكالوريوس', 'إدارة الأعمال', '2023-09-01', 'مؤقت', 120000.00, 75),
(5, 'عمر حسين علي القباطي', '770000005', 'تقنية المعلومات', 'مبرمج', 'دبلوم', 'تقنية المعلومات', '2024-02-12', 'مؤقت', 100000.00, 65),
(6, 'علي إبراهيم محمد الشرعبي', '770000006', 'المحاسبة', 'مساعد محاسب', 'دبلوم', 'المحاسبة', '2025-07-01', 'متدرب', 80000.00, 82),
(7, 'عبدالرحمن ياسر أحمد الحبيشي', '770000007', 'تقنية المعلومات', 'مهندس شبكات', 'بكالوريوس', 'هندسة الشبكات', '2021-11-15', 'دائم', 170000.00, 92),
(9, 'سارة محمد عبدالله القدسي', '770000009', 'الموارد البشرية', 'أخصائية موارد بشرية', 'بكالوريوس', 'الموارد البشرية', '2022-08-20', 'دائم', 160000.00, 94),
(10, 'مريم أحمد صالح الأهدل', '770000010', 'المحاسبة', 'مراجعة حسابات', 'ماجستير', 'المحاسبة والتمويل', '2020-12-05', 'دائم', 220000.00, 94),
(12, 'نور خالد محمد المعافري', '770000012', 'الموارد البشرية', 'مساعدة إدارية', 'ثانوية', 'الثانوية العامة', '2026-01-10', 'متدرب', 70000.00, 60),
(14, 'احمد وهيب احمد العامري', '785264633', 'المحاسبة', 'المحاسب', 'بكالوريوس', 'نظم المعلومات الادارية', '2026-12-07', 'دائم', 300000.00, 87),
(15, 'احمد عبدالكريم محمد المخلافي', '735884653', 'الادارة', 'المدير التنفيذي', 'ماجستير', 'نظم المعلومات الادارية', '2022-10-12', 'دائم', 550000.00, 93),
(16, 'حمزة توفيق الشرعبي', '735547621', 'مبيعات', 'مدير المبيعات', 'بكالوريوس', 'نظم المعلومات الادارية', '2023-01-17', 'مؤقت', 200000.00, 85);

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `username`, `password`) VALUES
(1, 'ali', '1');

--
-- Indexes for dumped tables
--

--
-- فهارس للجدول `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- فهارس للجدول `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`);

--
-- فهارس للجدول `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
