CREATE DATABASE IF NOT EXISTS video_quiz_db;
USE video_quiz_db;

-- 用户表 (模拟微信授权)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    openid VARCHAR(100) UNIQUE NOT NULL,
    nickname VARCHAR(100) NOT NULL,
    avatar TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 视频表
CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    video_path VARCHAR(255) NOT NULL,
    allow_seek TINYINT(1) DEFAULT 0, -- 0: 不允许快进, 1: 允许
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 题目表
CREATE TABLE IF NOT EXISTS questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    video_id INT NOT NULL,
    question_type ENUM('choice', 'essay') DEFAULT 'choice',
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) DEFAULT '',
    option_b VARCHAR(255) DEFAULT '',
    option_c VARCHAR(255) DEFAULT '',
    option_d VARCHAR(255) DEFAULT '',
    correct_option TEXT NOT NULL, -- A, B, C, D 或者 问答关键字
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 答题记录表
CREATE TABLE IF NOT EXISTS quiz_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    viewing_time INT DEFAULT 0, -- 观看到的秒数或总观影时长
    attempts_left INT DEFAULT 2, -- 这里指“重答机会”，题目要求答错2次重新答题机会，共3次尝试
    is_passed TINYINT(1) DEFAULT 0, -- 0: 未通过, 1: 已通过
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    UNIQUE KEY (user_id, video_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 预设一些种子数据 (可选)
-- INSERT INTO videos (title, video_path, allow_seek) VALUES ('演示视频', 'uploads/videos/demo.mp4', 0);
