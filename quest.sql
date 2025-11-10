-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               11.8.2-MariaDB - mariadb.org binary distribution
-- Server OS:                    Win64
-- HeidiSQL Version:             12.10.0.7000
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for question2
CREATE DATABASE IF NOT EXISTS `question2` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `question2`;

-- Dumping structure for table question2.alumni_survey_responses
CREATE TABLE IF NOT EXISTS `alumni_survey_responses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'Foreign Key เชื่อมไปยัง users.user_id',
  `gender` varchar(50) DEFAULT NULL,
  `age_group` varchar(100) DEFAULT NULL,
  `work_status` varchar(100) DEFAULT NULL,
  `work_type` varchar(100) DEFAULT NULL,
  `work_type_other` varchar(255) DEFAULT NULL,
  `factor_1` tinyint(1) DEFAULT NULL COMMENT 'ความทันสมัยของเนื้อหารายวิชา',
  `factor_2` tinyint(1) DEFAULT NULL COMMENT 'เนื้อหาวิชาที่เรียนตรงกับความต้องการของตลาดแรงงาน',
  `factor_3` tinyint(1) DEFAULT NULL COMMENT 'โครงสร้างหลักสูตรสามารถศึกษาให้จบได้ภายในระยะเวลาที่กำหนด',
  `factor_4` tinyint(1) DEFAULT NULL COMMENT 'ความทันสมัยของเทคโนโลยีและเครื่องมือที่ใช้ในการเรียนการสอน',
  `factor_5` tinyint(1) DEFAULT NULL COMMENT 'เมื่อสำเร็จการศึกษาสามารถบูรณาการความรู้ทางทฤษฎีและปฏิบัติ',
  `factor_6` tinyint(1) DEFAULT NULL COMMENT 'หลักสูตรมีส่วนช่วยพัฒนา/ขัดเกลาให้ท่านเป็นคนดี มีคุณธรรม มีวินัย และมีความรับผิดชอบ',
  `factor_7` tinyint(1) DEFAULT NULL COMMENT 'หลักสูตรยังเป็นที่ต้องการของตลาดแรงงาน',
  `teacher_1` tinyint(1) DEFAULT NULL COMMENT 'อาจารย์เน้นการเรียนการสอนที่ให้นักศึกษาได้ฝึกปฏิบัติจริง',
  `teacher_2` tinyint(1) DEFAULT NULL COMMENT 'อาจารย์มีประสบการณ์ ความรู้ในเนื้อหาวิชาที่สอนเป็นอย่างดี สามารถถ่ายทอดความรู้ให้แก่ผู้เรียน',
  `teacher_3` tinyint(1) DEFAULT NULL COMMENT 'มีจรรยาบรรณในวิชาชีพ และการมีบุคลิกภาพเป็นแบบอย่างแก่นักศึกษา',
  `teacher_4` tinyint(1) DEFAULT NULL COMMENT 'อาจารย์ให้คำปรึกษาด้านวิชาการและการพัฒนาบัณฑิตศึกษาได้อย่างเหมาะสม',
  `service_1` tinyint(1) DEFAULT NULL COMMENT 'ห้องเรียนมีอุปกรณ์เหมาะสม เอื้อต่อการเรียนรู้ และเพียงพอต่อการเรียน',
  `service_2` tinyint(1) DEFAULT NULL COMMENT 'ห้องปฏิบัติการมีอุปกรณ์เหมาะสม เอื้อต่อการเรียนรู้ และเพียงพอต่อการเรียน',
  `service_3` tinyint(1) DEFAULT NULL COMMENT 'ระบบบริการสารสนเทศเหมาะสม เอื้อต่อการเรียนรู้',
  `soft_skills` text DEFAULT NULL,
  `soft_skills_other` varchar(255) DEFAULT NULL,
  `knowledge_skills` text DEFAULT NULL,
  `knowledge_skills_other` varchar(255) DEFAULT NULL,
  `additional_comments` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_alumni_response_to_user` (`user_id`),
  CONSTRAINT `fk_alumni_response_to_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table question2.alumni_survey_responses: ~0 rows (approximately)

-- Dumping structure for table question2.company_survey_responses
CREATE TABLE IF NOT EXISTS `company_survey_responses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'Foreign Key เชื่อมไปยัง users.user_id',
  `gender` varchar(50) DEFAULT NULL,
  `age_range` varchar(50) DEFAULT NULL,
  `education_level` varchar(100) DEFAULT NULL,
  `career` varchar(100) DEFAULT NULL,
  `career_other` varchar(255) DEFAULT NULL,
  `student_strengths` text DEFAULT NULL COMMENT 'เก็บข้อมูลจุดเด่นนักศึกษาแบบคั่นด้วยจุลภาค',
  `student_strengths_other` varchar(255) DEFAULT NULL,
  `factor_1` tinyint(1) DEFAULT NULL COMMENT 'ความทันสมัยของเนื้อหารายวิชา',
  `factor_2` tinyint(1) DEFAULT NULL COMMENT 'เนื้อหาวิชาที่เรียนตรงกับความต้องการของตลาดแรงงาน',
  `factor_3` tinyint(1) DEFAULT NULL COMMENT 'การบูรณาการความรู้ทางทฤษฎีและปฏิบัติ',
  `factor_4` tinyint(1) DEFAULT NULL COMMENT 'ความทันสมัยของเทคโนโลยีและเครื่องมือที่ใช้ในการเรียนการสอน',
  `course_1` tinyint(1) DEFAULT NULL COMMENT 'นักศึกษามีความรู้ความสามารถตรงตามมาตรฐานวิชาชีพ',
  `course_2` tinyint(1) DEFAULT NULL COMMENT 'นักศึกษาสามารถนำความรู้ไปประยุกต์ใช้ในการทำงานได้จริง',
  `required_soft_skills` text DEFAULT NULL COMMENT 'เก็บข้อมูล Soft skills ที่ต้องการแบบคั่นด้วยจุลภาค',
  `required_soft_skills_other` varchar(255) DEFAULT NULL,
  `additional_expectations` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_company_response_to_user` (`user_id`),
  CONSTRAINT `fk_company_response_to_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table question2.company_survey_responses: ~0 rows (approximately)

-- Dumping structure for table question2.student_survey_responses
CREATE TABLE IF NOT EXISTS `student_survey_responses` (
  `response_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'Foreign Key เชื่อมไปยัง users.user_id',
  `gender` varchar(20) NOT NULL,
  `education_level` varchar(50) NOT NULL,
  `previous_school` varchar(255) NOT NULL,
  `province` varchar(255) NOT NULL,
  `factor_1` tinyint(3) unsigned NOT NULL COMMENT 'ชื่อเสียงของมหาวิทยาลัย',
  `factor_2` tinyint(3) unsigned DEFAULT NULL COMMENT 'ที่ตั้งของมหาวิทยาลัย',
  `factor_3` tinyint(3) unsigned DEFAULT NULL COMMENT 'การประชาสัมพันธ์จากมหาวิทยาลัย คณะ หลักสูตร',
  `factor_4` tinyint(3) unsigned DEFAULT NULL COMMENT 'หลักสูตรมีความทันสมัย',
  `factor_5` tinyint(3) unsigned DEFAULT NULL COMMENT 'การจัดการเรียนการสอนได้มาตรฐาน',
  `factor_6` tinyint(3) unsigned DEFAULT NULL COMMENT 'จำนวนผู้สำเร็จการศึกษาได้งานทำสูง',
  `factor_7` tinyint(3) unsigned DEFAULT NULL COMMENT 'ค่าใช้จ่ายในการศึกษามีความเหมาะสม',
  `factor_8` tinyint(3) unsigned DEFAULT NULL COMMENT 'การให้โควตา',
  `factor_9` tinyint(3) unsigned DEFAULT NULL COMMENT 'มีบุคคลที่ประทับใจ (Idol) เป็นศิษย์เก่า',
  `factor_10` tinyint(3) unsigned DEFAULT NULL COMMENT 'ได้รับคำแนะนำจากผู้ปกครอง/เพื่อน/รุ่นพี่/ครูแนะแนว',
  `course_1` tinyint(3) unsigned DEFAULT NULL COMMENT 'หลักสูตรมีความสอดคล้องกับความต้องการของตลาดแรงงาน',
  `course_2` tinyint(3) unsigned DEFAULT NULL COMMENT 'มีกิจกรรมเสริมหลักสูตรฯ ที่เป็นประโยชน์ต่อนักศึกษา',
  `course_3` tinyint(3) unsigned DEFAULT NULL COMMENT 'มีกิจกรรมการเรียนการสอนที่ส่งเสริมนักศึกษาด้านคุณธรรมจริยธรรม และทักษะที่จำเป็นต่อการเรียนรู้',
  `teacher_1` tinyint(3) unsigned DEFAULT NULL COMMENT 'อาจารย์มีประสบการณ์ ความรู้ในเนื้อหาวิชาที่สอนเป็นอย่างดี',
  `teacher_2` tinyint(3) unsigned DEFAULT NULL COMMENT 'สามารถถ่ายทอดความรู้ และใช้สื่ออุปกรณ์การสอนได้อย่างเหมาะสม',
  `teacher_3` tinyint(3) unsigned DEFAULT NULL COMMENT 'อาจารย์เน้นการเรียนการสอนที่ให้นักศึกษาได้ฝึกปฏิบัติจริง',
  `service_1` tinyint(3) unsigned DEFAULT NULL COMMENT 'มีอาคารเรียน ห้องเรียน ห้องปฏิบัติการ เพียงพอ',
  `service_2` tinyint(3) unsigned DEFAULT NULL COMMENT 'มีสภาพแวดล้อม อาคารสถานที่ ที่เหมาะสมต่อการเรียนรู้',
  `service_3` tinyint(3) unsigned DEFAULT NULL COMMENT 'มีเครื่องคอมพิวเตอร์ที่ใช้ในการจัดการเรียนการสอนและการสืบค้นข้อมูลได้อย่างทั่วถึงและมีประสิทธิภาพ',
  `service_4` tinyint(3) unsigned DEFAULT NULL COMMENT 'การให้บริการระบบเครือข่ายอินเทอร์เน็ตและระบบ Wi-Fi ได้อย่างทั่วถึงและมีประสิทธิภาพ',
  `service_5` tinyint(3) unsigned DEFAULT NULL COMMENT 'ความทันสมัยของอุปกรณ์ในห้องปฏิบัติการ',
  `skill_1` tinyint(3) unsigned DEFAULT NULL COMMENT 'การเขียนโปรแกรม (Programming)',
  `skill_2` tinyint(3) unsigned DEFAULT NULL COMMENT 'ปัญญาประดิษฐ์และการเรียนรู้ของเครื่อง (AI and Machine Learning)',
  `skill_3` tinyint(3) unsigned DEFAULT NULL COMMENT 'วิทยาการข้อมูลและการวิเคราะห์ข้อมูล (Data Science and Data Analytics)',
  `skill_4` tinyint(3) unsigned DEFAULT NULL COMMENT 'การสร้างและดูแลระบบเครือข่ายคอมพิวเตอร์',
  `skill_5` tinyint(3) unsigned DEFAULT NULL COMMENT 'การพัฒนาและควบคุมอุปกรณ์ IoT',
  `skill_6` tinyint(3) unsigned DEFAULT NULL COMMENT 'การแก้ปัญหาอย่างเป็นระบบ',
  `skill_7` tinyint(3) unsigned DEFAULT NULL COMMENT 'การทำงานเป็นทีม',
  `skill_8` tinyint(3) unsigned DEFAULT NULL COMMENT 'การสื่อสารและการนำเสนอ',
  `career_1` tinyint(3) unsigned DEFAULT NULL COMMENT 'ต้องการศึกษาต่อในระดับที่สูงขึ้น',
  `career_2` tinyint(3) unsigned DEFAULT NULL COMMENT 'ต้องการทำงานในหน่วยงานของรัฐ',
  `career_3` tinyint(3) unsigned DEFAULT NULL COMMENT 'ต้องการทำงานในหน่วยงานของเอกชน',
  `additional_expectations` text DEFAULT NULL,
  PRIMARY KEY (`response_id`),
  KEY `fk_student_response_to_user` (`user_id`),
  CONSTRAINT `fk_student_response_to_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table question2.student_survey_responses: ~0 rows (approximately)
INSERT INTO `student_survey_responses` (`response_id`, `user_id`, `gender`, `education_level`, `previous_school`, `province`, `factor_1`, `factor_2`, `factor_3`, `factor_4`, `factor_5`, `factor_6`, `factor_7`, `factor_8`, `factor_9`, `factor_10`, `course_1`, `course_2`, `course_3`, `teacher_1`, `teacher_2`, `teacher_3`, `service_1`, `service_2`, `service_3`, `service_4`, `service_5`, `skill_1`, `skill_2`, `skill_3`, `skill_4`, `skill_5`, `skill_6`, `skill_7`, `skill_8`, `career_1`, `career_2`, `career_3`, `additional_expectations`) VALUES
	(2, 8, 'ชาย', 'ปวส.', 'K', 'K', 5, 5, 5, 5, 5, 5, 5, 4, 3, 1, 1, 2, 3, 5, 4, 3, 3, 4, 2, 4, 1, 1, 3, 4, 2, 4, 1, 5, 2, 5, 3, 5, '');

-- Dumping structure for table question2.users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_type` enum('student','alumni','company') NOT NULL COMMENT 'ประเภทของผู้ใช้งาน (นักศึกษา, ศิษย์เก่า, บริษัท)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่และเวลาที่ข้อมูลนี้ถูกสร้าง/ตอบแบบสำรวจ',
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table question2.users: ~7 rows (approximately)
INSERT INTO `users` (`user_id`, `user_type`, `created_at`) VALUES
	(1, 'student', '2025-10-09 08:58:26'),
	(2, 'student', '2025-10-09 09:04:09'),
	(3, 'student', '2025-10-09 09:05:22'),
	(4, 'student', '2025-10-09 09:05:36'),
	(5, 'student', '2025-10-09 09:06:59'),
	(6, 'student', '2025-10-09 09:08:22'),
	(7, 'student', '2025-10-09 09:09:51'),
	(8, 'student', '2025-10-09 16:44:49');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
