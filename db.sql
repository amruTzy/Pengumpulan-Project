-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2025 at 10:55 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pp_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `deadline` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `course_id`, `title`, `description`, `deadline`, `created_at`) VALUES
(1, 1, 'ms.project', 'kumpulkan yang kemaren', '2025-12-01 21:00:00', '2025-11-30 08:24:47');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `class_code` varchar(20) NOT NULL,
  `sks` int(11) NOT NULL,
  `day` varchar(20) NOT NULL,
  `semester` int(11) NOT NULL,
  `room` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `course_name`, `class_code`, `sks`, `day`, `semester`, `room`) VALUES
(1, 'Manajemen Proyek Informatika', '07TPLP005', 2, 'Senin', 7, NULL),
(2, 'Arsitektur dan Organisasi Komputer', '07TPLP005', 3, 'Jumat', 7, NULL),
(3, 'Keamanan Komputer', '07TPLP005', 2, 'Selasa', 7, NULL),
(4, 'Jaringan Nirkabel', '07TPLP005', 2, 'Rabu', 7, NULL),
(5, 'Kecakapan Antar Personal', '07TPLP005', 2, 'Selasa', 7, NULL),
(6, 'Testing dan QA Perangkat Lunak', '07TPLP005', 2, 'Senin', 7, NULL),
(7, 'Etika Profesi', '07TPLP005', 2, 'Jumat', 7, NULL),
(8, 'Pemrograman Web II', '07TPLP005', 3, 'Rabu', 7, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lecturer_course`
--

CREATE TABLE `lecturer_course` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lecturer_course`
--

INSERT INTO `lecturer_course` (`id`, `lecturer_id`, `course_id`) VALUES
(1, 1, 1),
(2, 2, 2),
(3, 3, 3),
(4, 4, 4),
(5, 5, 5),
(6, 6, 6),
(7, 7, 7),
(8, 8, 8);

-- --------------------------------------------------------

--
-- Table structure for table `student_course`
--

CREATE TABLE `student_course` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_course`
--

INSERT INTO `student_course` (`id`, `student_id`, `course_id`) VALUES
(1, 9, 1),
(2, 9, 2),
(3, 9, 3),
(4, 9, 4),
(5, 9, 5),
(6, 9, 6),
(7, 9, 7),
(8, 9, 8),
(9, 10, 1),
(10, 10, 2),
(11, 10, 3),
(12, 10, 4),
(13, 10, 5),
(14, 10, 6),
(15, 10, 7),
(16, 10, 8),
(17, 11, 1),
(18, 11, 2),
(19, 11, 3),
(20, 11, 4),
(21, 11, 5),
(22, 11, 6),
(23, 11, 7),
(24, 11, 8),
(25, 12, 1),
(26, 12, 2),
(27, 12, 3),
(28, 12, 4),
(29, 12, 5),
(30, 12, 6),
(31, 12, 7),
(32, 12, 8),
(33, 13, 1),
(34, 13, 2),
(35, 13, 3),
(36, 13, 4),
(37, 13, 5),
(38, 13, 6),
(39, 13, 7),
(40, 13, 8),
(41, 14, 1),
(42, 14, 2),
(43, 14, 3),
(44, 14, 4),
(45, 14, 5),
(46, 14, 6),
(47, 14, 7),
(48, 14, 8),
(49, 15, 1),
(50, 15, 2),
(51, 15, 3),
(52, 15, 4),
(53, 15, 5),
(54, 15, 6),
(55, 15, 7),
(56, 15, 8),
(57, 16, 1),
(58, 16, 2),
(59, 16, 3),
(60, 16, 4),
(61, 16, 5),
(62, 16, 6),
(63, 16, 7),
(64, 16, 8),
(65, 17, 1),
(66, 17, 2),
(67, 17, 3),
(68, 17, 4),
(69, 17, 5),
(70, 17, 6),
(71, 17, 7),
(72, 17, 8),
(73, 18, 1),
(74, 18, 2),
(75, 18, 3),
(76, 18, 4),
(77, 18, 5),
(78, 18, 6),
(79, 18, 7),
(80, 18, 8),
(81, 19, 1),
(82, 19, 2),
(83, 19, 3),
(84, 19, 4),
(85, 19, 5),
(86, 19, 6),
(87, 19, 7),
(88, 19, 8),
(89, 20, 1),
(90, 20, 2),
(91, 20, 3),
(92, 20, 4),
(93, 20, 5),
(94, 20, 6),
(95, 20, 7),
(96, 20, 8);

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

CREATE TABLE `submissions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `submissions`
--

INSERT INTO `submissions` (`id`, `assignment_id`, `student_id`, `file`, `submitted_at`) VALUES
(1, 1, 18, '1764495265_42e82e86_UTS__7_.pdf', '2025-11-30 09:34:25');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','lecturer','admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Hendri Ardiansyah S.Kom., M.Kom.', 'hendri@gmail.com', '$2y$10$oMUWtq.GhL/jqKr9XkvKQu1D/gd.HcQ8phBAjt5RAVZcGW6ZtgJzS', 'lecturer', '2025-11-30 07:20:41'),
(2, 'Suryaningrat S.Kom., M.Kom.', 'suryaningrat@gmail.com', '$2y$10$lVi5j6XuHjXsN5J/8EhMEuYbEaFijpBj94DZ6LZUAC2Qfqi3AoEBa', 'lecturer', '2025-11-30 07:20:41'),
(3, 'Sarman S.Kom., M.Kom.', 'sarman@gmail.com', '$2y$10$wn0sXlF2tTmOKevy0DxNqeRI1QgyqT8bV1MX745D/sE/dr2I3ijfW', 'lecturer', '2025-11-30 07:20:41'),
(4, 'Juli Gunawan S.T., M.Kom.', 'juli@gmail.com', '$2y$10$VkTB.ov2YGg.l3Q4qJ0MbOIXZlLkbZ/hBmuM.4Upwud97DrDxNR.m', 'lecturer', '2025-11-30 07:20:41'),
(5, 'Syndhee Qumaruw Syty S.Kom., M.Kom.', 'syndhee@gmail.com', '$2y$10$cJ3tBoTmqf48vinJtEQyA.IcgdDU3mr1mJpmsMrlEG9rJf8uY.9py', 'lecturer', '2025-11-30 07:20:41'),
(6, 'Septa S.Kom., M.Kom.', 'septa@gmail.com', '$2y$10$wd1/L46ZY1oVV.aEyuQ04OKeA008R/54Q5eDLsZmIFM1YQ6xWdBAG', 'lecturer', '2025-11-30 07:20:41'),
(7, 'Muhammad Yasser Arafat S.Kom., M.Kom.', 'yasser@gmail.com', '$2y$10$lnxWvmutHwPjOc0YKtI80eaQs5Nte0MwWuhZU2cvGmKycyORZKkjG', 'lecturer', '2025-11-30 07:20:41'),
(8, 'Octaviana Anugrah Ade Purnama S.Kom., M.Kom.', 'octaviana@gmail.com', '$2y$10$L020XVc15OyLOlZTW4PRIeugC89NS2UnDf96MXgir/6BKfp3wbPma', 'lecturer', '2025-11-30 07:20:41'),
(9, 'Adji Pradipta', 'adji@gmail.com', '$2y$10$6bAAKaMochFkxeoIwFnQ0eHnlEu/0AjW2lBruV3REQYzCR4mat4yK', 'student', '2025-11-30 07:28:10'),
(10, 'Anggio Marsoni', 'anggio@gmail.com', '$2y$10$3.1OR/JNnUbuXVNVif1yx.eWbVNkJttfbMOz4dGNuRY.RfQ6TLNb6', 'student', '2025-11-30 07:28:10'),
(11, 'Caesar Ariel Ramadhan', 'caesar@gmail.com', '$2y$10$SPUsYdvzwLSrShTBh3GugOBC23dyNtHaQOOdNP4LM2RTwyJ/46L9q', 'student', '2025-11-30 07:28:10'),
(12, 'Dimas Tubagus', 'dimas@gmail.com', '$2y$10$lAItrQ9AqDYy0XJl6AYZQ.YCN5p.xvvb6EVsXPsI4JPXjM3Yds6ma', 'student', '2025-11-30 07:28:10'),
(13, 'Febri Eka Fahriza', 'febri@gmail.com', '$2y$10$9zHopL2wAgFFGL1o8fcOhub1/mUNUv9ZExvtlkaxq0QxzrzRA7W9e', 'student', '2025-11-30 07:28:10'),
(14, 'Fakhri Saepudin', 'fakhri@gmail.com', '$2y$10$qxA28G08zqWehrC3v/4xee.KUO4YwGb68V7vnUYWQ9V48SmzDnhDG', 'student', '2025-11-30 07:28:10'),
(15, 'Falah Nurdiansyah', 'falah@gmail.com', '$2y$10$EJ2wbs7pA92OXcR.x601K.iKh4HlCZT3tM371vynLXMdEBMNa.bw2', 'student', '2025-11-30 07:28:10'),
(16, 'Leadrin Fandayani', 'leadrin@gmail.com', '$2y$10$kE.cuL8hdpi4T8KsFK1qMO/.L14zl6Lzz.Xw/GQxo07KylzAGcRKq', 'student', '2025-11-30 07:28:10'),
(17, 'Mahfud Al Hayat', 'mahfud@gmail.com', '$2y$10$ye67KbTPpCw2Mzsvi7/4YORT2O/M3UrNIVeDW2VTeWJKV0nHJdziq', 'student', '2025-11-30 07:28:10'),
(18, 'Muhamad Tegar Amru', 'tegar@gmail.com', '$2y$10$jIj4uQgPXS8cxo6NA01.Cex8lp1R3Z0iaYsEa7w.TuT.ZPnwlH1RC', 'student', '2025-11-30 07:28:10'),
(19, 'Muhamad Ilyas Faisal', 'ilyas@gmail.com', '$2y$10$dskfvYMXY.0Jc4JQsjaU1eEMz8v1.Y37jEQPTQmolhW6YR7gT9/Xi', 'student', '2025-11-30 07:28:10'),
(20, 'Wafi Simanjuntak', 'wafi@gmail.com', '$2y$10$upjoFO/kpYIODifxugytTeozdorc19MD.9/./83sqlZlKUC7DRleS', 'student', '2025-11-30 07:28:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lecturer_course`
--
ALTER TABLE `lecturer_course`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lecturer_id` (`lecturer_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `student_course`
--
ALTER TABLE `student_course`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `submissions`
--
ALTER TABLE `submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `lecturer_course`
--
ALTER TABLE `lecturer_course`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `student_course`
--
ALTER TABLE `student_course`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT for table `submissions`
--
ALTER TABLE `submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lecturer_course`
--
ALTER TABLE `lecturer_course`
  ADD CONSTRAINT `lecturer_course_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lecturer_course_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_course`
--
ALTER TABLE `student_course`
  ADD CONSTRAINT `student_course_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_course_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `submissions`
--
ALTER TABLE `submissions`
  ADD CONSTRAINT `submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
