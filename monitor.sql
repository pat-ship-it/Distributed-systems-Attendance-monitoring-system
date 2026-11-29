-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 26, 2026 at 10:25 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `monitor`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `AdminID` int(11) NOT NULL,
  `FirstName` varchar(50) NOT NULL,
  `LastName` varchar(50) NOT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Username` varchar(50) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `IsActive` tinyint(1) DEFAULT 1,
  `CreatedAt` datetime DEFAULT current_timestamp(),
  `LastLogin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`AdminID`, `FirstName`, `LastName`, `Email`, `Username`, `PasswordHash`, `IsActive`, `CreatedAt`, `LastLogin`) VALUES
(1, 'System', 'Administrator', 'admin@school.edu', 'admin', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcQMyc9A4q5ZkE1oO5u0y1o1kG1y2u', 1, '2026-10-21 10:59:58', NULL),
(2, 'Acen', 'Patrica', 'acen@gmail.com', '1215', '$2y$10$5azjnK91Tl.o8Ma9fkY3o.rEOCqFtDUx8AgMrLr70s0ZJzkceP.Py', 1, '2026-10-21 11:07:38', '2026-10-21 11:07:45');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `RecordID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `ClassID` int(11) NOT NULL,
  `Date` date NOT NULL,
  `CheckInTime` time DEFAULT NULL,
  `Status` varchar(20) DEFAULT 'Absent',
  `Method` varchar(20) DEFAULT 'Manual',
  `DeviceID` int(11) DEFAULT NULL,
  `SessionCodeID` int(11) DEFAULT NULL,
  `Remarks` varchar(255) DEFAULT NULL,
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`RecordID`, `StudentID`, `ClassID`, `Date`, `CheckInTime`, `Status`, `Method`, `DeviceID`, `SessionCodeID`, `Remarks`, `CreatedAt`) VALUES
(1, 1, 5, '2026-10-21', '10:34:51', 'Present', 'Manual', NULL, 1, NULL, '2026-10-21 11:31:58'),
(4, 1, 1, '2026-10-21', '10:35:46', 'Late', 'SessionCode', NULL, 2, NULL, '2026-10-21 11:35:46');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `LogID` int(11) NOT NULL,
  `Action` varchar(100) DEFAULT NULL,
  `TableAffected` varchar(50) DEFAULT NULL,
  `RecordID` int(11) DEFAULT NULL,
  `OldValue` text DEFAULT NULL,
  `NewValue` text DEFAULT NULL,
  `Timestamp` datetime DEFAULT current_timestamp(),
  `IPAddress` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `ClassID` int(11) NOT NULL,
  `ClassName` varchar(100) NOT NULL,
  `CourseName` varchar(100) NOT NULL,
  `InstructorID` int(11) DEFAULT NULL,
  `RoomNumber` varchar(20) DEFAULT NULL,
  `ScheduleDay` varchar(50) DEFAULT NULL,
  `StartTime` time DEFAULT NULL,
  `EndTime` time DEFAULT NULL,
  `Semester` varchar(20) DEFAULT NULL,
  `AcademicYear` varchar(10) DEFAULT NULL,
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`ClassID`, `ClassName`, `CourseName`, `InstructorID`, `RoomNumber`, `ScheduleDay`, `StartTime`, `EndTime`, `Semester`, `AcademicYear`, `CreatedAt`) VALUES
(1, 'GIT1300', 'Introduction to Programmin', 1, 'Lab II', 'Monday, Tuesday, Wednesday', '08:00:00', '10:00:00', 'Semester I', '2026/2027', '2026-10-21 11:15:45'),
(2, 'GIT1212', 'Basic Computer Skills', 2, 'Lab I', 'Friday', '11:00:00', '13:00:00', 'Semester I', '2026/2027', '2026-10-21 11:20:33'),
(3, 'GIT1213', 'Communication skills', 1, 'Lab I', 'Friday', '14:00:00', '16:00:00', 'Semester I', '2026/2027', '2026-10-21 11:21:47'),
(4, 'GIT3113', 'HCI', 2, 'Lab I', 'Friday', '14:00:00', '16:00:00', 'Semester I', '2026/2027', '2026-10-21 11:23:20'),
(5, 'GIT3118', 'IT Fundamentals', 1, 'Lab I', 'Wednesday', '11:00:00', '13:00:00', 'Semester I', '2026/2027', '2026-10-21 11:29:46');

-- --------------------------------------------------------

--
-- Table structure for table `class_enrollment`
--

CREATE TABLE `class_enrollment` (
  `EnrollmentID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `ClassID` int(11) NOT NULL,
  `EnrollmentDate` date DEFAULT curdate(),
  `Status` varchar(20) DEFAULT 'Enrolled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_enrollment`
--

INSERT INTO `class_enrollment` (`EnrollmentID`, `StudentID`, `ClassID`, `EnrollmentDate`, `Status`) VALUES
(1, 1, 2, '2026-10-21', 'Enrolled'),
(2, 1, 3, '2026-10-21', 'Enrolled'),
(3, 1, 1, '2026-10-21', 'Enrolled'),
(4, 1, 4, '2026-10-21', 'Enrolled'),
(5, 1, 5, '2026-10-21', 'Enrolled');

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `DeviceID` int(11) NOT NULL,
  `DeviceName` varchar(100) NOT NULL,
  `DeviceType` varchar(30) DEFAULT NULL,
  `OSVersion` varchar(30) DEFAULT NULL,
  `AppVersion` varchar(20) DEFAULT NULL,
  `LastSyncAt` datetime DEFAULT NULL,
  `Status` varchar(20) DEFAULT 'Online'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `instructors`
--

CREATE TABLE `instructors` (
  `InstructorID` int(11) NOT NULL,
  `FirstName` varchar(50) NOT NULL,
  `LastName` varchar(50) NOT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Username` varchar(50) DEFAULT NULL,
  `PasswordHash` varchar(255) DEFAULT NULL,
  `LastLogin` datetime DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `Department` varchar(100) DEFAULT NULL,
  `HireDate` date DEFAULT NULL,
  `IsActive` tinyint(1) DEFAULT 1,
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `instructors`
--

INSERT INTO `instructors` (`InstructorID`, `FirstName`, `LastName`, `Email`, `Username`, `PasswordHash`, `LastLogin`, `Phone`, `Department`, `HireDate`, `IsActive`, `CreatedAt`) VALUES
(1, 'Aceng', 'Lydia', 'lydia@gmail.com', '1313', '$2y$10$D3LK5U.98SLaQxCzhBap6eqXUXjOIYKQ0gbARrRaHm36X1kZAP6O.', '2026-10-21 11:34:36', '0781042108', 'Science', NULL, 1, '2026-10-21 11:14:10'),
(2, 'Acen', 'Patrica', 'patrica@gmail.com', '3030', '$2y$10$iJoSkVXB8blHOz8HNd5Z1Oytx/LSfXVHesrZex9L3dQJq78oQGM92', NULL, '0781092108', 'Science', NULL, 1, '2026-10-21 11:25:24');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `NotificationID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `ClassID` int(11) NOT NULL,
  `ParentID` int(11) NOT NULL,
  `AttendanceRecordID` int(11) DEFAULT NULL,
  `Date` datetime DEFAULT current_timestamp(),
  `NotificationType` varchar(30) DEFAULT NULL,
  `NotificationText` text DEFAULT NULL,
  `DeliveryMethod` varchar(20) DEFAULT NULL,
  `DeliveryStatus` varchar(20) DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `parents_guardians`
--

CREATE TABLE `parents_guardians` (
  `ParentID` int(11) NOT NULL,
  `FirstName` varchar(50) NOT NULL,
  `LastName` varchar(50) NOT NULL,
  `Relationship` varchar(30) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Username` varchar(50) DEFAULT NULL,
  `PasswordHash` varchar(255) DEFAULT NULL,
  `LastLogin` datetime DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `AlternatePhone` varchar(20) DEFAULT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `PreferredContactMethod` varchar(20) DEFAULT 'SMS',
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `session_codes`
--

CREATE TABLE `session_codes` (
  `SessionCodeID` int(11) NOT NULL,
  `ClassID` int(11) NOT NULL,
  `Code` varchar(10) NOT NULL,
  `GeneratedAt` datetime DEFAULT current_timestamp(),
  `ExpiresAt` datetime NOT NULL,
  `MaxUses` int(11) DEFAULT 1,
  `IsActive` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `session_codes`
--

INSERT INTO `session_codes` (`SessionCodeID`, `ClassID`, `Code`, `GeneratedAt`, `ExpiresAt`, `MaxUses`, `IsActive`) VALUES
(1, 5, '23CBMD', '2026-10-21 11:30:59', '2026-10-21 11:45:59', 50, 1),
(2, 1, '6C33FE', '2026-10-21 11:35:16', '2026-10-21 11:50:16', 50, 1);

-- --------------------------------------------------------

--
-- Table structure for table `session_code_usage`
--

CREATE TABLE `session_code_usage` (
  `UsageID` int(11) NOT NULL,
  `SessionCodeID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `UsedAt` datetime DEFAULT current_timestamp(),
  `IPAddress` varchar(45) DEFAULT NULL,
  `DeviceInfo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `session_code_usage`
--

INSERT INTO `session_code_usage` (`UsageID`, `SessionCodeID`, `StudentID`, `UsedAt`, `IPAddress`, `DeviceInfo`) VALUES
(1, 1, 1, '2026-10-21 11:31:58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36'),
(2, 2, 1, '2026-10-21 11:35:46', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `StudentID` int(11) NOT NULL,
  `FirstName` varchar(50) NOT NULL,
  `LastName` varchar(50) NOT NULL,
  `DateOfBirth` date DEFAULT NULL,
  `Gender` varchar(10) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Username` varchar(50) DEFAULT NULL,
  `PasswordHash` varchar(255) DEFAULT NULL,
  `LastLogin` datetime DEFAULT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `GradeLevel` varchar(20) DEFAULT NULL,
  `EnrollmentDate` date DEFAULT NULL,
  `IsActive` tinyint(1) DEFAULT 1,
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`StudentID`, `FirstName`, `LastName`, `DateOfBirth`, `Gender`, `Email`, `Username`, `PasswordHash`, `LastLogin`, `Phone`, `Address`, `GradeLevel`, `EnrollmentDate`, `IsActive`, `CreatedAt`) VALUES
(1, 'Achen', 'Mercy', NULL, NULL, 'mercy@gmail.com', '2002', '$2y$10$g0lKqYCoIEnzhP/lyaag2uK.vkTWN3IIuyz80XeU/.6Q9.Y7aQzPm', '2026-10-21 11:18:42', '0781092108', NULL, 'Year One', '2026-10-21', 1, '2026-10-21 11:10:35'),
(2, 'Atim', 'Patience', NULL, NULL, 'pateince@gmail.com', '4234', '$2y$10$jJvkHCrCYd85APEbAeQMj.k0G4Jjp4wjenifDzV/2C47F0x2FFQlq', NULL, '0771092109', NULL, 'Year One', '2026-10-21', 1, '2026-10-21 11:26:27');

-- --------------------------------------------------------

--
-- Table structure for table `student_parent_relationship`
--

CREATE TABLE `student_parent_relationship` (
  `RelationshipID` int(11) NOT NULL,
  `StudentID` int(11) NOT NULL,
  `ParentID` int(11) NOT NULL,
  `IsPrimaryContact` tinyint(1) DEFAULT 0,
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`AdminID`),
  ADD UNIQUE KEY `uq_admins_username` (`Username`),
  ADD UNIQUE KEY `uq_admins_email` (`Email`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`RecordID`),
  ADD UNIQUE KEY `uq_attendance` (`StudentID`,`ClassID`,`Date`),
  ADD KEY `fk_att_class` (`ClassID`),
  ADD KEY `fk_att_device` (`DeviceID`),
  ADD KEY `fk_att_session` (`SessionCodeID`),
  ADD KEY `idx_att_date_class` (`Date`,`ClassID`),
  ADD KEY `idx_att_status` (`Status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`LogID`),
  ADD KEY `idx_audit_table_record` (`TableAffected`,`RecordID`),
  ADD KEY `idx_audit_timestamp` (`Timestamp`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`ClassID`),
  ADD KEY `idx_classes_instructor` (`InstructorID`),
  ADD KEY `idx_classes_semester` (`Semester`,`AcademicYear`);

--
-- Indexes for table `class_enrollment`
--
ALTER TABLE `class_enrollment`
  ADD PRIMARY KEY (`EnrollmentID`),
  ADD UNIQUE KEY `uq_enrollment` (`StudentID`,`ClassID`),
  ADD KEY `fk_enroll_class` (`ClassID`);

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`DeviceID`),
  ADD KEY `idx_devices_status` (`Status`);

--
-- Indexes for table `instructors`
--
ALTER TABLE `instructors`
  ADD PRIMARY KEY (`InstructorID`),
  ADD UNIQUE KEY `uq_instructors_email` (`Email`),
  ADD UNIQUE KEY `uq_instructors_username` (`Username`),
  ADD KEY `idx_instructors_active` (`IsActive`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`NotificationID`),
  ADD KEY `fk_notif_student` (`StudentID`),
  ADD KEY `fk_notif_class` (`ClassID`),
  ADD KEY `fk_notif_parent` (`ParentID`),
  ADD KEY `fk_notif_record` (`AttendanceRecordID`),
  ADD KEY `idx_notif_status` (`DeliveryStatus`),
  ADD KEY `idx_notif_date` (`Date`);

--
-- Indexes for table `parents_guardians`
--
ALTER TABLE `parents_guardians`
  ADD PRIMARY KEY (`ParentID`),
  ADD UNIQUE KEY `uq_parents_username` (`Username`),
  ADD KEY `idx_parents_lastname` (`LastName`);

--
-- Indexes for table `session_codes`
--
ALTER TABLE `session_codes`
  ADD PRIMARY KEY (`SessionCodeID`),
  ADD UNIQUE KEY `uq_session_code` (`Code`),
  ADD KEY `fk_session_class` (`ClassID`),
  ADD KEY `idx_session_active` (`IsActive`,`ExpiresAt`);

--
-- Indexes for table `session_code_usage`
--
ALTER TABLE `session_code_usage`
  ADD PRIMARY KEY (`UsageID`),
  ADD UNIQUE KEY `uq_code_student` (`SessionCodeID`,`StudentID`),
  ADD KEY `fk_usage_student` (`StudentID`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`StudentID`),
  ADD UNIQUE KEY `uq_students_email` (`Email`),
  ADD UNIQUE KEY `uq_students_username` (`Username`),
  ADD KEY `idx_students_lastname` (`LastName`),
  ADD KEY `idx_students_active` (`IsActive`);

--
-- Indexes for table `student_parent_relationship`
--
ALTER TABLE `student_parent_relationship`
  ADD PRIMARY KEY (`RelationshipID`),
  ADD UNIQUE KEY `uq_student_parent` (`StudentID`,`ParentID`),
  ADD KEY `fk_spr_parent` (`ParentID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `AdminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `RecordID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `LogID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `ClassID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `class_enrollment`
--
ALTER TABLE `class_enrollment`
  MODIFY `EnrollmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `DeviceID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `instructors`
--
ALTER TABLE `instructors`
  MODIFY `InstructorID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `NotificationID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `parents_guardians`
--
ALTER TABLE `parents_guardians`
  MODIFY `ParentID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `session_codes`
--
ALTER TABLE `session_codes`
  MODIFY `SessionCodeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `session_code_usage`
--
ALTER TABLE `session_code_usage`
  MODIFY `UsageID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `StudentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_parent_relationship`
--
ALTER TABLE `student_parent_relationship`
  MODIFY `RelationshipID` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD CONSTRAINT `fk_att_class` FOREIGN KEY (`ClassID`) REFERENCES `classes` (`ClassID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_att_device` FOREIGN KEY (`DeviceID`) REFERENCES `devices` (`DeviceID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_att_session` FOREIGN KEY (`SessionCodeID`) REFERENCES `session_codes` (`SessionCodeID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_att_student` FOREIGN KEY (`StudentID`) REFERENCES `students` (`StudentID`) ON DELETE CASCADE;

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `fk_classes_instructor` FOREIGN KEY (`InstructorID`) REFERENCES `instructors` (`InstructorID`) ON DELETE SET NULL;

--
-- Constraints for table `class_enrollment`
--
ALTER TABLE `class_enrollment`
  ADD CONSTRAINT `fk_enroll_class` FOREIGN KEY (`ClassID`) REFERENCES `classes` (`ClassID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_enroll_student` FOREIGN KEY (`StudentID`) REFERENCES `students` (`StudentID`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_class` FOREIGN KEY (`ClassID`) REFERENCES `classes` (`ClassID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notif_parent` FOREIGN KEY (`ParentID`) REFERENCES `parents_guardians` (`ParentID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notif_record` FOREIGN KEY (`AttendanceRecordID`) REFERENCES `attendance_records` (`RecordID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notif_student` FOREIGN KEY (`StudentID`) REFERENCES `students` (`StudentID`) ON DELETE CASCADE;

--
-- Constraints for table `session_codes`
--
ALTER TABLE `session_codes`
  ADD CONSTRAINT `fk_session_class` FOREIGN KEY (`ClassID`) REFERENCES `classes` (`ClassID`) ON DELETE CASCADE;

--
-- Constraints for table `session_code_usage`
--
ALTER TABLE `session_code_usage`
  ADD CONSTRAINT `fk_usage_code` FOREIGN KEY (`SessionCodeID`) REFERENCES `session_codes` (`SessionCodeID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_usage_student` FOREIGN KEY (`StudentID`) REFERENCES `students` (`StudentID`) ON DELETE CASCADE;

--
-- Constraints for table `student_parent_relationship`
--
ALTER TABLE `student_parent_relationship`
  ADD CONSTRAINT `fk_spr_parent` FOREIGN KEY (`ParentID`) REFERENCES `parents_guardians` (`ParentID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_spr_student` FOREIGN KEY (`StudentID`) REFERENCES `students` (`StudentID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
