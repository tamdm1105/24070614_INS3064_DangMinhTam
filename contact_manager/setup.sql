-- ============================================================
-- Name:       Dang Minh Tam
-- Student ID: 24070614
-- Assignment: Homework 10 - PHP with MySQL (Contact Manager)
-- Date:       2026-11-15
--
-- Creates contact_manager.contacts with sample data. Safe to re-run
-- (drops and recreates the table, so existing contacts are reset).
-- ============================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS contact_manager
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE contact_manager;

DROP TABLE IF EXISTS contacts;

CREATE TABLE contacts (
    id         INT          NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150)          DEFAULT NULL,   -- optional; NULLs don't clash with UNIQUE
    phone      VARCHAR(20)           DEFAULT NULL,
    group_name VARCHAR(50)  NOT NULL DEFAULT 'General',
    notes      TEXT,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contacts_email (email),
    KEY idx_contacts_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

INSERT INTO contacts (name, email, phone, group_name, notes, created_at) VALUES
    ('Nguyễn Văn An',    'an.nguyen@gmail.com',     '0912 345 678', 'Family',  'Anh trai, sinh nhật 12/03.',      '2026-09-01 08:30:00'),
    ('Trần Thị Bích',    'bich.tran@vnu.edu.vn',    '0987 654 321', 'Work',    'Trưởng nhóm dự án INS3064.',      '2026-09-05 14:10:00'),
    ('Lê Hoàng Cường',   'cuong.le@outlook.com',    '+84 903 111 222', 'Friends', NULL,                           '2026-09-12 19:45:00'),
    ('Phạm Minh Đức',    'duc.pham@fpt.com.vn',     '024 3826 1234', 'Work',   'Liên hệ qua email trước khi gọi.', '2026-10-02 09:00:00'),
    ('Hoàng Thu Hà',     'ha.hoang@yahoo.com',      '0868 777 999', 'Friends', 'Bạn cùng lớp cấp 3.',            '2026-10-20 20:15:00'),
    ('Vũ Quang Huy',     NULL,                      '0399 123 456', 'Other',   'Thợ sửa điện, không có email.',   '2026-11-03 10:30:00'),
    ('Đặng Thị Lan',     'lan.dang@gmail.com',      NULL,           'General', NULL,                              '2026-11-10 16:00:00');
