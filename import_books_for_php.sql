-- Sync legacy flat seed data into the normalized schema used by the PHP pages.
-- Run against the existing normalized `thuvien` database, not the legacy flat schema
-- defined in database.sql. Existing records are not duplicated; seed passwords are
-- repaired only when they still use the original shared demo hash.

USE `thuvien`;

DROP TEMPORARY TABLE IF EXISTS `tmp_book_import`;
CREATE TEMPORARY TABLE `tmp_book_import` (
  `code` VARCHAR(30) NOT NULL PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `publisher` VARCHAR(150) NOT NULL,
  `author` VARCHAR(150) NOT NULL,
  `publish_year` INT NOT NULL,
  `edition` INT NOT NULL,
  `cover_image` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tmp_book_import` (`code`, `title`, `category`, `publisher`, `author`, `publish_year`, `edition`, `cover_image`) VALUES
('S001', 'Lập trình C# căn bản', 'Công nghệ thông tin', 'NXB Giáo dục', 'Nguyễn Văn An', 2020, 3, 's001.svg'),
('S002', 'Kinh tế vi mô', 'Kinh tế', 'NXB Kinh tế quốc dân', 'Lê Thị Bình', 2018, 5, 's002.svg'),
('S003', 'Cơ sở dữ liệu', 'Công nghệ thông tin', 'NXB Đại học quốc gia', 'Trần Minh Châu', 2022, 1, 's003.svg'),
('S004', 'Kĩ thuật lập trình', 'Công nghệ thông tin', 'NXB Đại học quốc gia', 'Nguyễn Duy Nhật Viễn', 2023, 3, 'S004.jpg'),
('S005', 'Lập trình hướng đối tượng', 'Công nghệ thông tin', 'NXB Đại học Kinh Tế Quốc Dân', 'Phạm Xuân Lâm', 2024, 2, 's005.jpg'),
('S006', 'Thiết kế Web', 'Công nghệ thông tin', 'NXB Thông tin và Truyền thông', 'Lê Viết Tuấn', 2025, 1, 's006.jpg'),
('S007', 'Cấu trúc dữ liệu và giải thuật', 'Công nghệ thông tin', 'NXB Đại học Sư Phạm', 'Đỗ Trung Kiên', 2021, 5, 's007.jpg'),
('S008', 'Kiến trúc máy tính', 'Công nghệ thông tin', 'NXB Cao đẳng Công Thương Tp.Hồ Chí Minh', 'Đặng Hồng Hiệp', 2023, 3, 's008.jpg'),
('S009', 'Lý thuyết đồ thị', 'Công nghệ thông tin', 'NXB Đại học Quốc Gia Tp.Hồ Chí Minh', 'Nguyễn Thanh Hùng', 2008, 18, 's009.jpg'),
('S0010', 'Hệ điều hành', 'Công nghệ thông tin', 'NXB Đại học Quốc Gia Tp.Hồ Chí Minh', 'Nguyễn Anh Tuấn', 2010, 16, 's0010.jpg'),
('S0011', 'Pronunciaton in Use (Ngữ âm thực hành)', 'Ngoại ngữ', 'Cambridge University Press', 'Jonathan Marks', 2017, 9, 's0011.jpg'),
('S0012', 'Reseach Methodology(Phương pháp nghiên cứu khoa học)', 'Ngoại ngữ', 'New Age International (P) Ltd., Publishers (New Delhi)', 'C. R. Kothari (Dr. Chandrasekhar Raj Kothari)', 2004, 22, 's0012.jpg'),
('S0013', 'American Literature(Văn học Mỹ)', 'Ngoại ngữ', 'Nhóm Tôn Phi', 'Tôn Phi', 2022, 4, 's0013.jpg'),
('S0014', 'Business Translation(Dịch Kinh tế - Tài chính - Thương mại', 'Ngoại ngữ', 'NXB Trường Cao đẳng Công Thương TP. Hồ Chí Minh', 'Nguyễn Thị Phương Linh', 2026, 0, 's0014.jpg'),
('S0015', 'World Literature(Văn học thế giới)', 'Ngoại ngữ', 'NXB Cengage Learning', 'Shirley Geok-lin Lim', 1992, 32, 's0015.jpg'),
('S0016', 'Nguyên lý kế toán', 'Kinh tế', 'NXB Chính trị Quốc gia', 'Trần Đình Khôi Nguyên', 2015, 11, 's0016.jpg'),
('S0017', 'Marketing căn bản', 'Kinh tế', 'NXB Giáo dục Việt Nam', 'Trần Minh Đạo', 2011, 15, 's0017.jpg'),
('S0018', 'Nguyên lý thống kê kinh tế', 'Kinh tế', 'NXB Thống kê', 'Nguyễn Văn Vũ An', 2017, 9, 's0018.jpg'),
('S0019', 'Marketing TMĐT', 'Thương mại điện tử', 'NXB Thống kê', 'Nguyễn Hoàng Việt', 2011, 15, 's0019.jpg'),
('S0020', 'Nguyên lý thống kê kinh tế', 'Thương mại điện tử', 'NXB Thống kê', 'Nguyễn Văn Vũ An', 2017, 9, 's0020.jpg'),
('S0021', 'Logistics trong TMĐT', 'Thương mại điện tử', 'NXB Công Thương', 'Trịnh Thị Thu Hương', 2020, 6, 's0021.jpg'),
('S0022', 'Quản trị học', 'Thương mại điện tử', 'NXB Tài chính', 'Đoàn Thị Thu Hà', 2013, 13, 's0022.jpg'),
('S0023', 'Kinh tế vi/vĩ mô', 'Kinh tế', 'NXB Khoa học - Công nghệ - Truyền thông', 'Lê Thanh Tùng', 2025, 1, 's0023.jpg'),
('S0024', 'Phát triển hệ thống TMDT', 'Thương mại điện tử', 'NXB Thống kê', 'Nguyễn Văn Minh', 2014, 12, 's0024.jpg'),
('S0025', 'Xây dựng và thiết kế website TMĐT', 'Thương mại điện tử', 'NXB Đại học Huế', 'Võ Viết Minh Nhật', 2021, 5, 's0025.jpg'),
('S0026', 'Listening and Speaking 1(Nghe nói 1)', 'Ngoại ngữ', 'NXB Macmillan Education', 'Linda Baker', 2018, 2, 's0026.jpg'),
('S0027', 'Academic Writing(Viết phát triển 1)', 'Ngoại ngữ', 'Oxford University Press', 'Alice Savage', 2012, 2, 's0027.jpg'),
('S0028', 'Listening and Speaking 3(Nghe nói 3)', 'Ngoại ngữ', 'NXB Macmillan Education', 'Linda Baker', 2018, 2, 's0028.jpg'),
('S0029', 'Academic Writing(Viết phát triển 2)', 'Ngoại ngữ', 'Oxford University Press', 'Alice Savage', 2012, 2, 's0029.jpg'),
('S0030', 'Theory of Translation and Interpretation(Dịch cơ bản)', 'Ngoại ngữ', 'NXB Đại học Huế', 'Nguyễn Văn Tuấn', 2013, 13, 's0030.jpg'),
('S0031', 'Kinh tế Chính trị Mác-Lênin', 'Kinh tế', 'NXB Chính trị quốc gia Sự thật', 'Ngô Tuấn Nghĩa', 2020, 6, 's0031.jpg');

DROP TEMPORARY TABLE IF EXISTS `tmp_user_import`;
CREATE TEMPORARY TABLE `tmp_user_import` (
  `username` VARCHAR(50) NOT NULL PRIMARY KEY,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `role_code` VARCHAR(20) NOT NULL,
  `class_name` VARCHAR(80) DEFAULT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tmp_user_import` (`username`, `password_hash`, `full_name`, `role_code`, `class_name`, `email`, `phone`, `status`) VALUES
('thuthu', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Nguyễn Thị Lan', 'thuthu', 'Phòng Thư viện', 'thuthu@daihoc.edu.vn', '0243869000', 'active'),
('SV2026001', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Trần Văn B', 'sinhvien', 'CNTT K20', 'sv2026001@daihoc.edu.vn', '0901234567', 'active'),
('SV2026010', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Nguyễn Thị C', 'sinhvien', 'Kinh tế K20', 'sv2026010@daihoc.edu.vn', '0907654321', 'active'),
('110124077', '$2y$10$y.8pwXFEqCRywR6zKyNPCODZKbE5JNxnl90CFlanjfdBSE5Aoewp.', 'Ngô Quốc Huy', 'sinhvien', NULL, NULL, NULL, 'active'),
('110124092', '$2y$10$NfTyHaEnYH5723WSg4bkUO1fl0gvuUCGBrOBDq7AXo/sB3.n3M/UK', 'Kim Bình Khánh', 'sinhvien', NULL, NULL, NULL, 'active'),
('110124024', '$2y$10$qFQY8kU.8cO5PiE1hBZI2.dbGp0P7NfGNfszVhuQdQ7sLdQs0D1YO', 'Trương Hồ Tấn Đạt', 'sinhvien', NULL, NULL, NULL, 'active'),
('117625040', '$2y$10$2Csu.YFs4NSseIpk8oseZ.tbBcLIhpT5r5d0mt59TClBfajpcBcD2', 'Lưu Tâm Như', 'sinhvien', NULL, NULL, NULL, 'active');

DROP TEMPORARY TABLE IF EXISTS `tmp_shelf_import`;
CREATE TEMPORARY TABLE `tmp_shelf_import` (
  `code` VARCHAR(20) NOT NULL PRIMARY KEY,
  `category` VARCHAR(100) NOT NULL,
  `floor` INT NOT NULL,
  `capacity` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tmp_shelf_import` (`code`, `category`, `floor`, `capacity`) VALUES
('A2', 'Công nghệ thông tin', 1, 200),
('B1', 'Kinh tế', 2, 150),
('C3', 'Ngoại ngữ', 3, 100);

DROP TEMPORARY TABLE IF EXISTS `tmp_loan_import`;
CREATE TEMPORARY TABLE `tmp_loan_import` (
  `loan_code` VARCHAR(30) NOT NULL PRIMARY KEY,
  `student_code` VARCHAR(50) NOT NULL,
  `student_name` VARCHAR(120) NOT NULL,
  `librarian_username` VARCHAR(50) NOT NULL,
  `book_code` VARCHAR(30) NOT NULL,
  `borrow_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tmp_loan_import` (`loan_code`, `student_code`, `student_name`, `librarian_username`, `book_code`, `borrow_date`, `due_date`, `return_date`) VALUES
('LEGACY-SV2026001-S002', 'SV2026001', 'Trần Văn B', 'thuthu', 'S002', DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL);

START TRANSACTION;

INSERT INTO `roles` (`code`, `name`)
SELECT 'thuthu', 'Thủ thư'
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `code` = 'thuthu');

INSERT INTO `roles` (`code`, `name`)
SELECT 'sinhvien', 'Sinh viên'
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `code` = 'sinhvien');

INSERT INTO `users` (`role_id`, `department_id`, `username`, `password_hash`, `full_name`, `class_name`, `email`, `phone`, `status`)
SELECT r.`id`, NULL, i.`username`, i.`password_hash`, i.`full_name`, i.`class_name`, i.`email`, i.`phone`, i.`status`
FROM `tmp_user_import` i
INNER JOIN `roles` r ON r.`code` = i.`role_code`
WHERE NOT EXISTS (SELECT 1 FROM `users` u WHERE u.`username` = i.`username`);

-- Repair seed passwords only when the account still has the original shared seed hash.
UPDATE `users` u
INNER JOIN `tmp_user_import` i ON i.`username` = u.`username`
SET u.`password_hash` = i.`password_hash`
WHERE u.`password_hash` = '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq'
  AND i.`username` IN ('110124077', '110124092', '110124024', '117625040');

INSERT INTO `categories` (`name`, `description`)
SELECT DISTINCT i.`category`, CONCAT('Thể loại ', i.`category`)
FROM `tmp_book_import` i
WHERE NOT EXISTS (SELECT 1 FROM `categories` c WHERE c.`name` = i.`category`);

UPDATE `books` b
INNER JOIN `categories` old_category ON old_category.`id` = b.`category_id`
INNER JOIN `categories` foreign_category ON foreign_category.`name` = 'Ngoại ngữ'
SET b.`category_id` = foreign_category.`id`
WHERE old_category.`name` IN ('Văn học', 'Ngôn ngữ Anh');

UPDATE `category_shelves` cs
INNER JOIN `categories` old_category ON old_category.`id` = cs.`category_id`
INNER JOIN `categories` foreign_category ON foreign_category.`name` = 'Ngoại ngữ'
LEFT JOIN `category_shelves` existing ON existing.`category_id` = foreign_category.`id`
SET cs.`category_id` = foreign_category.`id`
WHERE old_category.`name` = 'Ngôn ngữ Anh'
  AND existing.`id` IS NULL;

DELETE cs
FROM `category_shelves` cs
INNER JOIN `categories` old_category ON old_category.`id` = cs.`category_id`
WHERE old_category.`name` IN ('Văn học', 'Khoa học tự nhiên', 'Ngôn ngữ Anh');

DELETE old_category
FROM `categories` old_category
WHERE old_category.`name` IN ('Văn học', 'Khoa học tự nhiên', 'Ngôn ngữ Anh')
  AND NOT EXISTS (SELECT 1 FROM `books` b WHERE b.`category_id` = old_category.`id`)
  AND NOT EXISTS (SELECT 1 FROM `category_shelves` cs WHERE cs.`category_id` = old_category.`id`);

UPDATE `locations`
SET `area_name` = 'Khu C - Ngoại ngữ'
WHERE `area_name` = 'Khu C - Ngoại ngữ & Ngôn ngữ Anh';

INSERT INTO `publishers` (`name`)
SELECT DISTINCT TRIM(i.`publisher`)
FROM `tmp_book_import` i
WHERE TRIM(i.`publisher`) <> ''
  AND NOT EXISTS (SELECT 1 FROM `publishers` p WHERE p.`name` = TRIM(i.`publisher`));

INSERT INTO `authors` (`name`)
SELECT DISTINCT TRIM(i.`author`)
FROM `tmp_book_import` i
WHERE TRIM(i.`author`) <> ''
  AND NOT EXISTS (SELECT 1 FROM `authors` a WHERE a.`name` = TRIM(i.`author`));

INSERT INTO `publish_years` (`year_value`, `note`)
SELECT DISTINCT i.`publish_year`, CONCAT('Ấn bản năm ', i.`publish_year`)
FROM `tmp_book_import` i
WHERE NOT EXISTS (SELECT 1 FROM `publish_years` py WHERE py.`year_value` = i.`publish_year`);

INSERT INTO `editions` (`edition_number`, `label`)
SELECT DISTINCT i.`edition`, IF(i.`edition` = 0, 'Xuất bản lần đầu', CONCAT('Tái bản lần ', i.`edition`))
FROM `tmp_book_import` i
WHERE NOT EXISTS (SELECT 1 FROM `editions` ed WHERE ed.`edition_number` = i.`edition`);

INSERT INTO `locations` (`code`, `floor`, `area_name`, `description`)
SELECT CONCAT('LEGACY-F', i.`floor`), i.`floor`, CONCAT('Khu vực tầng ', i.`floor`), 'Vị trí đồng bộ từ dữ liệu kệ cũ'
FROM (SELECT DISTINCT `floor` FROM `tmp_shelf_import`) i
WHERE NOT EXISTS (
  SELECT 1 FROM `locations` loc WHERE loc.`code` = CONCAT('LEGACY-F', i.`floor`)
);

INSERT INTO `shelves` (`code`, `location_id`, `capacity`)
SELECT i.`code`, loc.`id`, i.`capacity`
FROM `tmp_shelf_import` i
INNER JOIN `locations` loc ON loc.`code` = CONCAT('LEGACY-F', i.`floor`)
WHERE NOT EXISTS (SELECT 1 FROM `shelves` s WHERE s.`code` = i.`code`);

INSERT INTO `category_shelves` (`category_id`, `shelf_id`)
SELECT c.`id`, s.`id`
FROM `tmp_shelf_import` i
INNER JOIN `categories` c ON c.`name` = i.`category`
INNER JOIN `shelves` s ON s.`code` = i.`code`
WHERE NOT EXISTS (SELECT 1 FROM `category_shelves` cs WHERE cs.`shelf_id` = s.`id`)
  AND NOT EXISTS (SELECT 1 FROM `category_shelves` cs WHERE cs.`category_id` = c.`id`);

INSERT INTO `books` (`code`, `isbn`, `title`, `quantity`, `category_id`, `publisher_id`, `author_id`, `publish_year_id`, `edition_id`, `cover_image`)
SELECT i.`code`, NULL, TRIM(i.`title`), 1,
       (SELECT c.`id` FROM `categories` c WHERE c.`name` = i.`category` ORDER BY c.`id` LIMIT 1),
       (SELECT p.`id` FROM `publishers` p WHERE p.`name` = TRIM(i.`publisher`) ORDER BY p.`id` LIMIT 1),
       (SELECT a.`id` FROM `authors` a WHERE a.`name` = TRIM(i.`author`) ORDER BY a.`id` LIMIT 1),
       (SELECT py.`id` FROM `publish_years` py WHERE py.`year_value` = i.`publish_year` ORDER BY py.`id` LIMIT 1),
       (SELECT ed.`id` FROM `editions` ed WHERE ed.`edition_number` = i.`edition` ORDER BY ed.`id` LIMIT 1),
       i.`cover_image`
FROM `tmp_book_import` i
WHERE NOT EXISTS (SELECT 1 FROM `books` b WHERE b.`code` = i.`code`);

INSERT INTO `loans` (`loan_code`, `student_id`, `librarian_id`, `borrow_date`, `note`)
SELECT i.`loan_code`, stu.`id`, lib.`id`, i.`borrow_date`, 'Đồng bộ từ dữ liệu mượn cũ'
FROM `tmp_loan_import` i
INNER JOIN `users` stu ON stu.`username` = i.`student_code`
LEFT JOIN `users` lib ON lib.`username` = i.`librarian_username`
INNER JOIN `books` b ON b.`code` = i.`book_code`
WHERE NOT EXISTS (SELECT 1 FROM `loans` l WHERE l.`loan_code` = i.`loan_code`)
  AND NOT EXISTS (
    SELECT 1
    FROM `loans` old_loan
    INNER JOIN `loan_details` old_detail ON old_detail.`loan_id` = old_loan.`id`
    WHERE old_loan.`student_id` = stu.`id`
      AND old_loan.`borrow_date` = i.`borrow_date`
      AND old_detail.`book_id` = b.`id`
  );

INSERT INTO `loan_details` (`loan_id`, `book_id`, `due_date`, `return_date`, `fine_amount`)
SELECT l.`id`, b.`id`, i.`due_date`, i.`return_date`,
       IF(i.`return_date` IS NULL AND i.`due_date` < CURDATE(), GREATEST(DATEDIFF(CURDATE(), i.`due_date`), 0) * 5000, 0)
FROM `tmp_loan_import` i
INNER JOIN `loans` l ON l.`loan_code` = i.`loan_code`
INNER JOIN `books` b ON b.`code` = i.`book_code`
WHERE NOT EXISTS (
  SELECT 1 FROM `loan_details` ld WHERE ld.`loan_id` = l.`id` AND ld.`book_id` = b.`id`
);

SELECT COUNT(*) AS imported_catalog_books
FROM `books` b
INNER JOIN `tmp_book_import` i ON i.`code` = b.`code`;

SELECT
  (SELECT COUNT(*) FROM `users` u INNER JOIN `tmp_user_import` i ON i.`username` = u.`username`) AS synced_users,
  (SELECT COUNT(*) FROM `shelves` s INNER JOIN `tmp_shelf_import` i ON i.`code` = s.`code`) AS synced_shelves,
  (SELECT COUNT(*) FROM `loans` l INNER JOIN `tmp_loan_import` i ON i.`loan_code` = l.`loan_code`) AS synced_sample_loans;

COMMIT;
DROP TEMPORARY TABLE `tmp_book_import`;
DROP TEMPORARY TABLE `tmp_user_import`;
DROP TEMPORARY TABLE `tmp_shelf_import`;
DROP TEMPORARY TABLE `tmp_loan_import`;