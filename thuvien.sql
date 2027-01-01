-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: localhost
-- Thời gian đã tạo: Th12 29, 2026 lúc 02:32 AM
-- Phiên bản máy phục vụ: 10.4.28-MariaDB
-- Phiên bản PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `thuvien`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `authors`
--

CREATE TABLE `authors` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `biography` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `authors`
--

INSERT INTO `authors` (`id`, `name`, `biography`) VALUES
(1, 'Nguyễn Văn An', 'Giảng viên chuyên ngành Công nghệ phần mềm'),
(2, 'Lê Thị Bình', 'Chuyên gia Kinh tế học'),
(3, 'Trần Minh Châu', 'Tác giả giáo trình Cơ sở dữ liệu'),
(4, 'Nguyễn Duy Nhật Viễn', 'Tác giả sách Kỹ thuật lập trình'),
(5, 'Phạm Xuân Lâm', 'Tác giả Lập trình hướng đối tượng'),
(6, 'Lê Viết Tuấn', 'Tác giả Thiết kế Web'),
(7, 'Đỗ Trung Kiên', 'Tác giả Cấu trúc dữ liệu và giải thuật'),
(8, 'Đặng Hồng Hiệp', 'Tác giả Kiến trúc máy tính'),
(9, 'Nguyễn Thanh Hùng', 'Tác giả Lý thuyết đồ thị'),
(10, 'Nguyễn Anh Tuấn', 'Tác giả Hệ điều hành');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `books`
--

CREATE TABLE `books` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `category_id` int(10) UNSIGNED NOT NULL,
  `publisher_id` int(10) UNSIGNED DEFAULT NULL,
  `author_id` int(10) UNSIGNED DEFAULT NULL,
  `publish_year_id` int(10) UNSIGNED NOT NULL,
  `edition_id` int(10) UNSIGNED NOT NULL,
  `cover_image` varchar(255) NOT NULL DEFAULT 'macdinh.svg',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `books`
--

INSERT INTO `books` (`id`, `code`, `isbn`, `title`, `quantity`, `category_id`, `publisher_id`, `author_id`, `publish_year_id`, `edition_id`, `cover_image`, `created_at`) VALUES
(1, 'S001', '978-604-0-00001-1', 'Lập trình C# căn bản', 5, 1, 1, 1, 4, 4, 's001.svg', '2026-12-28 09:53:54'),
(2, 'S002', '978-604-0-00002-8', 'Kinh tế vi mô', 4, 2, 2, 2, 3, 5, 's002.svg', '2026-12-28 09:53:54'),
(3, 'S003', '978-604-0-00003-5', 'Cơ sở dữ liệu', 5, 1, 3, 3, 6, 2, 's003.svg', '2026-12-28 09:53:54'),
(4, 'S004', '978-604-0-00004-2', 'Kĩ thuật lập trình', 5, 1, 3, 4, 7, 4, 'S004.jpg', '2026-12-28 09:53:54'),
(5, 'S005', '978-604-0-00005-9', 'Lập trình hướng đối tượng', 5, 1, 4, 5, 8, 3, 's005.jpg', '2026-12-28 09:53:54'),
(6, 'S006', '978-604-0-00006-6', 'Thiết kế Web', 5, 1, 5, 6, 9, 2, 's006.jpg', '2026-12-28 09:53:54'),
(7, 'S007', '978-604-0-00007-3', 'Cấu trúc dữ liệu và giải thuật', 5, 1, 6, 7, 5, 5, 's007.jpg', '2026-12-28 09:53:54'),
(8, 'S008', '978-604-0-00008-0', 'Kiến trúc máy tính', 5, 1, 7, 8, 7, 4, 's008.jpg', '2026-12-28 09:53:54'),
(9, 'S009', '978-604-0-00009-7', 'Lý thuyết đồ thị', 5, 1, 8, 9, 1, 7, 's009.jpg', '2026-12-28 09:53:54'),
(10, 'S0010', '978-604-0-00010-3', 'Hệ điều hành', 5, 1, 8, 10, 2, 6, 's0010.jpg', '2026-12-28 09:53:54');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Công nghệ thông tin', 'Giáo trình và tài liệu lập trình, cơ sở dữ liệu, mạng máy tính'),
(2, 'Kinh tế', 'Sách kinh tế vi mô, vĩ mô, quản trị và tài chính'),
(5, 'Ngoại ngữ', 'Tài liệu tiếng Anh, tiếng Nhật, tiếng Hàn'),
(7, 'Thương mại điện tử', 'Sách kinh doanh và thương mại điện tử');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `category_shelves`
--

CREATE TABLE `category_shelves` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `shelf_id` int(10) UNSIGNED NOT NULL,
  `note` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `category_shelves`
--

INSERT INTO `category_shelves` (`id`, `category_id`, `shelf_id`, `note`) VALUES
(1, 1, 1, 'Thể loại Công nghệ thông tin xếp tại kệ A2 (Tầng 1)'),
(2, 2, 2, 'Thể loại Kinh tế xếp tại kệ B1 (Tầng 2)'),
(3, 5, 3, 'Thể loại Ngoại ngữ xếp tại kệ C3 (Tầng 3)');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `departments`
--

CREATE TABLE `departments` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `departments`
--

INSERT INTO `departments` (`id`, `code`, `name`) VALUES
(1, 'TV', 'Phòng Thư viện'),
(2, 'CNTT', 'Khoa Công nghệ thông tin'),
(3, 'KT', 'Khoa Kinh tế'),
(4, 'NN', 'Khoa Ngoại ngữ'),
(5, 'KHCB', 'Khoa Khoa học cơ bản');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `editions`
--

CREATE TABLE `editions` (
  `id` int(10) UNSIGNED NOT NULL,
  `edition_number` int(11) NOT NULL DEFAULT 0,
  `label` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `editions`
--

INSERT INTO `editions` (`id`, `edition_number`, `label`) VALUES
(1, 0, 'Xuất bản lần đầu'),
(2, 1, 'Tái bản lần 1'),
(3, 2, 'Tái bản lần 2'),
(4, 3, 'Tái bản lần 3'),
(5, 5, 'Tái bản lần 5'),
(6, 16, 'Tái bản lần 16'),
(7, 18, 'Tái bản lần 18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loans`
--

CREATE TABLE `loans` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_code` varchar(30) NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `librarian_id` int(10) UNSIGNED DEFAULT NULL,
  `borrow_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `loans`
--

INSERT INTO `loans` (`id`, `loan_code`, `student_id`, `librarian_id`, `borrow_date`, `note`, `created_at`) VALUES
(1, 'PM2026001', 2, 1, '2026-12-08', 'Phiếu mượn mẫu đang quá hạn', '2026-12-28 09:53:54');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loan_details`
--

CREATE TABLE `loan_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `loan_id` int(10) UNSIGNED NOT NULL,
  `book_id` int(10) UNSIGNED NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `fine_amount` decimal(10,0) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `loan_details`
--

INSERT INTO `loan_details` (`id`, `loan_id`, `book_id`, `due_date`, `return_date`, `fine_amount`) VALUES
(1, 1, 2, '2026-12-22', NULL, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `locations`
--

CREATE TABLE `locations` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `floor` int(11) NOT NULL DEFAULT 1,
  `area_name` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `locations`
--

INSERT INTO `locations` (`id`, `code`, `floor`, `area_name`, `description`) VALUES
(1, 'T1-CNTT', 1, 'Khu A - Công nghệ thông tin', 'Tầng 1, dãy kệ sách Công nghệ thông tin'),
(2, 'T2-KT', 2, 'Khu B - Kinh tế & Quản trị', 'Tầng 2, dãy kệ sách Kinh tế'),
(3, 'T3-NN', 3, 'Khu C - Ngoại ngữ', 'Tầng 3, dãy kệ sách Ngoại ngữ');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `publishers`
--

CREATE TABLE `publishers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `publishers`
--

INSERT INTO `publishers` (`id`, `name`, `address`, `phone`) VALUES
(1, 'NXB Giáo dục', '81 Trần Hưng Đạo, Hoàn Kiếm, Hà Nội', '02438220801'),
(2, 'NXB Kinh tế quốc dân', '207 Giải Phóng, Hai Bà Trưng, Hà Nội', '02436280280'),
(3, 'NXB Đại học quốc gia', '16 Hàng Chuối, Hai Bà Trưng, Hà Nội', '02439714896'),
(4, 'NXB Đại học Kinh Tế Quốc Dân', NULL, NULL),
(5, 'NXB Thông tin và Truyền thông', NULL, NULL),
(6, 'NXB Đại học Sư Phạm', NULL, NULL),
(7, 'NXB Cao đẳng Công Thương Tp.Hồ Chí Minh', NULL, NULL),
(8, 'NXB Đại học Quốc Gia Tp.Hồ Chí Minh', NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `publish_years`
--

CREATE TABLE `publish_years` (
  `id` int(10) UNSIGNED NOT NULL,
  `year_value` int(11) NOT NULL,
  `note` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `publish_years`
--

INSERT INTO `publish_years` (`id`, `year_value`, `note`) VALUES
(1, 2008, 'Ấn bản năm 2008'),
(2, 2010, 'Ấn bản năm 2010'),
(3, 2018, 'Ấn bản năm 2018'),
(4, 2020, 'Ấn bản năm 2020'),
(5, 2021, 'Ấn bản năm 2021'),
(6, 2022, 'Ấn bản năm 2022'),
(7, 2023, 'Ấn bản năm 2023'),
(8, 2024, 'Ấn bản năm 2024'),
(9, 2025, 'Ấn bản năm 2025'),
(10, 2026, 'Ấn bản năm 2026');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `roles`
--

INSERT INTO `roles` (`id`, `code`, `name`) VALUES
(1, 'thuthu', 'Thủ thư'),
(2, 'sinhvien', 'Sinh viên');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `shelves`
--

CREATE TABLE `shelves` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `location_id` int(10) UNSIGNED NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 100,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `shelves`
--

INSERT INTO `shelves` (`id`, `code`, `location_id`, `capacity`, `created_at`) VALUES
(1, 'A2', 1, 200, '2026-12-28 09:53:54'),
(2, 'B1', 2, 150, '2026-12-28 09:53:54'),
(3, 'C3', 3, 100, '2026-12-28 09:53:54');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `department_id` int(10) UNSIGNED DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `class_name` varchar(80) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `role_id`, `department_id`, `username`, `password_hash`, `full_name`, `class_name`, `email`, `phone`, `status`, `created_at`) VALUES
(1, 1, 1, 'thuthu', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Nguyễn Thị Lan', 'Phòng Thư viện', 'thuthu@daihoc.edu.vn', '0243869000', 'active', '2026-12-28 09:53:54'),
(2, 2, 2, 'SV2026001', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Trần Văn B', 'CNTT K20', 'sv2026001@daihoc.edu.vn', '0901234567', 'active', '2026-12-28 09:53:54'),
(3, 2, 3, 'SV2026010', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Nguyễn Thị C', 'Kinh tế K20', 'sv2026010@daihoc.edu.vn', '0907654321', 'active', '2026-12-28 09:53:54'),
(4, 2, 2, '110124077', '$2y$10$TdtofZpqhX7y5WnmASZ01uUAJr8FMhQGsbXREf/QO/RrwLaSkUiLq', 'Ngô Quốc Huy', 'DA24TTA', NULL, NULL, 'active', '2026-12-28 09:53:54'),
(5, 2, 2, '110124092', '$2y$10$NfTyHaEnYH5723WSg4bkUO1fl0gvuUCGBrOBDq7AXo/sB3.n3M/UK', 'Kim Bình Khánh', NULL, NULL, NULL, 'active', '2026-12-28 09:53:54'),
(6, 2, 2, '110124024', '$2y$10$qFQY8kU.8cO5PiE1hBZI2.dbGp0P7NfGNfszVhuQdQ7sLdQs0D1YO', 'Trương Hồ Tấn Đạt', NULL, NULL, NULL, 'active', '2026-12-28 09:53:54'),
(7, 2, 4, '117625040', '$2y$10$2Csu.YFs4NSseIpk8oseZ.tbBcLIhpT5r5d0mt59TClBfajpcBcD2', 'Lưu Tâm Như', NULL, NULL, NULL, 'active', '2026-12-28 09:53:54');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_authors_name` (`name`);

--
-- Chỉ mục cho bảng `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_books_code` (`code`),
  ADD UNIQUE KEY `uq_books_isbn` (`isbn`),
  ADD KEY `idx_books_category` (`category_id`),
  ADD KEY `idx_books_publisher` (`publisher_id`),
  ADD KEY `idx_books_author` (`author_id`),
  ADD KEY `idx_books_year` (`publish_year_id`),
  ADD KEY `idx_books_edition` (`edition_id`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_name` (`name`);

--
-- Chỉ mục cho bảng `category_shelves`
--
ALTER TABLE `category_shelves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cat_shelf_category` (`category_id`),
  ADD KEY `idx_cat_shelf_shelf` (`shelf_id`);

--
-- Chỉ mục cho bảng `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_departments_code` (`code`);

--
-- Chỉ mục cho bảng `editions`
--
ALTER TABLE `editions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_editions_number` (`edition_number`);

--
-- Chỉ mục cho bảng `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_loans_code` (`loan_code`),
  ADD KEY `idx_loans_student` (`student_id`),
  ADD KEY `idx_loans_librarian` (`librarian_id`);

--
-- Chỉ mục cho bảng `loan_details`
--
ALTER TABLE `loan_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_loan_book` (`loan_id`,`book_id`),
  ADD KEY `idx_loan_details_book_return` (`book_id`,`return_date`);

--
-- Chỉ mục cho bảng `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_locations_code` (`code`);

--
-- Chỉ mục cho bảng `publishers`
--
ALTER TABLE `publishers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_publishers_name` (`name`);

--
-- Chỉ mục cho bảng `publish_years`
--
ALTER TABLE `publish_years`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_publish_years_val` (`year_value`);

--
-- Chỉ mục cho bảng `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_code` (`code`);

--
-- Chỉ mục cho bảng `shelves`
--
ALTER TABLE `shelves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shelves_code` (`code`),
  ADD KEY `idx_shelves_location` (`location_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `idx_users_role` (`role_id`),
  ADD KEY `idx_users_department` (`department_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `authors`
--
ALTER TABLE `authors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `books`
--
ALTER TABLE `books`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `category_shelves`
--
ALTER TABLE `category_shelves`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `editions`
--
ALTER TABLE `editions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `loan_details`
--
ALTER TABLE `loan_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `publishers`
--
ALTER TABLE `publishers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `publish_years`
--
ALTER TABLE `publish_years`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `shelves`
--
ALTER TABLE `shelves`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `fk_books_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_books_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_books_edition` FOREIGN KEY (`edition_id`) REFERENCES `editions` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_books_publisher` FOREIGN KEY (`publisher_id`) REFERENCES `publishers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_books_year` FOREIGN KEY (`publish_year_id`) REFERENCES `publish_years` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `category_shelves`
--
ALTER TABLE `category_shelves`
  ADD CONSTRAINT `fk_cs_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cs_shelf` FOREIGN KEY (`shelf_id`) REFERENCES `shelves` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loans_librarian` FOREIGN KEY (`librarian_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_loans_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `loan_details`
--
ALTER TABLE `loan_details`
  ADD CONSTRAINT `fk_loan_details_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_loan_details_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `shelves`
--
ALTER TABLE `shelves`
  ADD CONSTRAINT `fk_shelves_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
