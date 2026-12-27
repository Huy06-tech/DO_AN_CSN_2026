-- Cơ sở dữ liệu Hệ thống Quản lý Thư viện Trường Đại học
-- Hỗ trợ MySQL 5.7+ / MySQL 8.0+ / MariaDB (XAMPP, MAMP, Laragon)

CREATE DATABASE IF NOT EXISTS `thuvien`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `thuvien`;

SET NAMES utf8mb4;

-- -----------------------------------------------------
-- Bảng tài khoản người dùng (Thủ thư & Sinh viên)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `role` ENUM('thuthu', 'sinhvien') NOT NULL DEFAULT 'sinhvien',
  `class_name` VARCHAR(80) DEFAULT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'locked') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Bảng kệ sách
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `shelves` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `floor` INT NOT NULL DEFAULT 1,
  `capacity` INT NOT NULL DEFAULT 100,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shelves_code` (`code`),
  UNIQUE KEY `uq_shelves_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Bảng đầu sách
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `books` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `publisher` VARCHAR(150) DEFAULT NULL,
  `author` VARCHAR(150) DEFAULT NULL,
  `publish_year` INT NOT NULL,
  `edition` INT NOT NULL DEFAULT 0,
  `cover_image` VARCHAR(255) NOT NULL DEFAULT 'macdinh.svg',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_books_code` (`code`),
  KEY `idx_books_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Bảng mượn trả sách
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `loans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_code` VARCHAR(50) NOT NULL,
  `student_name` VARCHAR(120) NOT NULL,
  `book_code` VARCHAR(30) NOT NULL,
  `borrow_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_loans_student` (`student_code`),
  KEY `idx_loans_book_return` (`book_code`, `return_date`),
  CONSTRAINT `fk_loans_book`
    FOREIGN KEY (`book_code`) REFERENCES `books` (`code`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Dữ liệu mẫu (mật khẩu chung cho tất cả tài khoản: 123456)
-- -----------------------------------------------------
INSERT IGNORE INTO `users` (`username`, `password_hash`, `full_name`, `role`, `class_name`, `email`, `phone`, `status`) VALUES
('thuthu', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Nguyễn Thị Lan', 'thuthu', 'Phòng Thư viện', 'thuthu@daihoc.edu.vn', '0243869000', 'active'),
('SV2026001', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Trần Văn B', 'sinhvien', 'CNTT K20', 'sv2026001@daihoc.edu.vn', '0901234567', 'active'),
('SV2026010', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Nguyễn Thị C', 'sinhvien', 'Kinh tế K20', 'sv2026010@daihoc.edu.vn', '0907654321', 'active'),
('110124077', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Ngô Quốc Huy', 'sinhvien', NULL, NULL, NULL, 'active'),
('110124092', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Kim Bình Khánh', 'sinhvien', NULL, NULL, NULL, 'active'),
('110124024', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Trương Hồ Tấn Đạt', 'sinhvien', NULL, NULL, NULL, 'active'),
('117625040', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Lưu Tâm Như', 'sinhvien', NULL, NULL, NULL, 'active');

INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`, `status`) VALUES
('110124092', '$2y$10$NfTyHaEnYH5723WSg4bkUO1fl0gvuUCGBrOBDq7AXo/sB3.n3M/UK', 'Kim Bình Khánh', 'sinhvien', 'active'),
('110124024', '$2y$10$qFQY8kU.8cO5PiE1hBZI2.dbGp0P7NfGNfszVhuQdQ7sLdQs0D1YO', 'Trương Hồ Tấn Đạt', 'sinhvien', 'active'),
('117625040', '$2y$10$2Csu.YFs4NSseIpk8oseZ.tbBcLIhpT5r5d0mt59TClBfajpcBcD2', 'Lưu Tâm Như', 'sinhvien', 'active')
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `full_name` = VALUES(`full_name`),
  `role` = VALUES(`role`),
  `status` = VALUES(`status`);

INSERT IGNORE INTO `shelves` (`code`, `category`, `floor`, `capacity`) VALUES
('A2', 'Công nghệ thông tin', 1, 200),
('B1', 'Kinh tế', 2, 150),
('C3', 'Ngôn ngữ Anh', 3, 100);

INSERT IGNORE INTO `books` (`code`, `title`, `category`, `publisher`, `author`, `publish_year`, `edition`, `cover_image`) VALUES
('S001', 'Lập trình C# căn bản', 'Công nghệ thông tin', 'NXB Giáo dục', 'Nguyễn Văn An', 2020, 3, 's001.svg'),
('S002', 'Kinh tế vi mô', 'Kinh tế', 'NXB Kinh tế quốc dân', 'Lê Thị Bình', 2018, 5, 's002.svg'),
('S003', 'Cơ sở dữ liệu', 'Công nghệ thông tin', 'NXB Đại học quốc gia', 'Trần Minh Châu', 2022, 1, 's003.svg'),
('S004', 'Kĩ thuật lập trình', 'Công nghệ thông tin', 'NXB Đại học quốc gia', 'Nguyễn Duy Nhật Viễn', 2023, 3, 'S004.jpg'),
('S005', 'Lập trình hướng đối tượng', 'Công nghệ thông tin', 'NXB Đại học Kinh Tế Quốc Dân', 'Phạm Xuân Lâm', 2024, 2, 's005.jpg'),
('S006', 'Thiết kế Web', 'công nghệ thông tin', 'NXB Thông tin và Truyền thông', 'Lê Viết Tuấn', 2025, 1, 's006.jpg'),
('S007', 'Cấu trúc dữ liệu và giải thuật', 'Công nghệ thông tin', 'NXB Đại học Sư Phạm', 'Đỗ Trung Kiên', 2021, 5, 's007.jpg'),
('S008', 'Kiến trúc máy tính', 'Công nghệ thông tin', 'NXB Cao đẳng Công Thương Tp.Hồ Chí Minh', 'Đặng Hồng Hiệp', 2023, 3, 's008.jpg'),
('S009', 'Lý thuyết đồ thị', 'Công nghệ thông tin','NXB Đại học Quốc Gia Tp.Hồ Chí Minh', 'Nguyễn Thanh Hùng', 2008, 18,'s009.jpg'),
('S0010', 'Hệ điều hành', 'Công nghệ thông tin', 'NXB Đại học Quốc Gia Tp.Hồ Chí Minh', 'Nguyễn Anh Tuấn', 2010, 16, 's0010.jpg');
('S0011', 'Pronunciaton in Use (Ngữ âm thực hành)', 'Ngoại ngữ', 'Cambridge University Press', 'Jonathan Marks', 2017, 9, 's0011.jpg'),
('S0012', 'Reseach Methodology(Phương pháp nghiên cứu khoa học)', 'Ngoại ngữ', 'New Age International (P) Ltd., Publishers (New Delhi)', 'C. R. Kothari (Dr. Chandrasekhar Raj Kothari)', 2004, 22, 's0012.jpg' ),
('S0013', 'American Literature(Văn học Mỹ)', 'Ngoại ngữ', 'nhóm Tôn Phi', 'Tôn Phi', 2022, 4, 's0013.jpg'),
('S0014', 'Business Translation(Dịch Kinh tế - Tài chính - Thương mại', 'Ngoại ngữ', 'NXB Trường Cao đẳng Công Thương TP. Hồ Chí Minh', 'Nguyễn Thị Phương Linh', 2026, 0, 's0014.jpg'),
('S0015', 'World Literature(Văn học thế giới)', 'Ngoại ngữ', 'NXB  Cengage Learning',' Shirley Geok-lin Lim', 1992, 32, 's0015.jpg'),
('S0016', 'Nguyên lý kế toán', 'Kinh tế', 'NXB Chính trị Quốc gia', 'Trần Đình Khôi Nguyên ', 2015, 11, 's0016.jpg'),
('S0017', 'Marketing căn bản', 'Kinh tế', 'NXB Giáo dục Việt Nam', 'Trần Minh Đạo', 2011, 15, 's0017.jpg'),
('S0018', 'Nguyên lý thống kê kinh tế', 'Kinh tế', 'NXB Thống kê', 'Nguyễn Văn Vũ An', 2017, 9, 's0018.jpg'),
('S0019', 'Marketing TMĐT ', 'Thương mại điện tử', 'NXB Thống kê', 'Nguyễn Hoàng Việt', 2011, 15, 's0019.jpg'),
('S0020', 'Nguyên lý thống kê kinh tế', 'Thương mại điện tử', 'NXB Thống kê', 'Nguyễn Văn Vũ An', 2017, 9, 's0020.jpg'),
('S0021', 'Logistics trong TMĐT ', 'Thương mại điện tử', 'NXB Công Thương', 'Trịnh Thị Thu Hương', 2020, 6, 's0021.jpg'),
('S0022', 'Quản trị học', 'Thương mại điện tử', 'NXB Tài chính', 'Đoàn Thị Thu Hà', 2013, 13, 's0022.jpg'),
('S0023', 'Kinh tế vi/vĩ mô', 'Kinh tế', 'NXB Khoa học - Công nghệ - Truyền thông', 'Lê Thanh Tùng ', 2025, 1, 's0023.jpg'),
('S0024', 'Phát triển hệ thống TMDT ', 'Thương mại điện tử', 'NXB Thống kê', 'Nguyễn Văn Minh', 2014, 12, 's0024.jpg'),
('S0025', 'Xây dựng và thiết kế website TMĐT ', 'Thương mại điện tử', 'NXB Đại học Huế ', 'Võ Viết Minh Nhật ', 2021, 5, 's0025.jpg'),
('S0026', 'Listening and Speaking 1(Nghe nói 1)', 'Ngoại ngữ', 'NXB Macmillan Education', 'Linda Baker', 2018, 2, 's0026.jpg'),
('S0027', 'Academic Writing(Viết phát triển 1)', 'Ngoại ngữ', 'Oxford University Press', 'Alice Savage', 2012, 2, 's0027.jpg'),
('S0028', 'Listening and Speaking 3(Nghe nói 3)', 'Ngoại ngữ', 'NXB Macmillan Education', 'Linda Baker', 2018, 2, 's0028.jpg'),
('S0029', 'Academic Writing(Viết phát triển 2)', 'Ngoại ngữ', 'Oxford University Press', 'Alice Savage', 2012, 2, 's0029.jpg'),
('S0030', 'Theory of Translation and Interpretation(Dịch cơ bản)', 'Ngoại ngữ', 'NXB Đại học Huế', 'Nguyễn Văn Tuấn', 2013, 13, 's0030.jpg'),
('S0031', 'Kinh tế Chính trị Mác-Lênin', 'Kinh tế', 'NXB Chính trị quốc gia Sự thật', 'Ngô Tuấn Nghĩa', 2020, 6, 's0031.jpg'),





INSERT INTO `loans` (`student_code`, `student_name`, `book_code`, `borrow_date`, `due_date`, `return_date`)
SELECT 'SV2026001', 'Trần Văn B', 'S002', DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL
WHERE NOT EXISTS (
  SELECT 1 FROM `loans` WHERE `student_code` = 'SV2026001' AND `book_code` = 'S002' AND `return_date` IS NULL
);
