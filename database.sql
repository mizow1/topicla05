-- SEOトピッククラスターツール データベース設計
CREATE DATABASE IF NOT EXISTS seo_topic_cluster DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE seo_topic_cluster;

-- サイト情報テーブル
CREATE TABLE sites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    url VARCHAR(500) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_url (url(255))
);

-- ページ情報テーブル
CREATE TABLE pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    site_id INT NOT NULL,
    url VARCHAR(1000) NOT NULL,
    title VARCHAR(500),
    meta_description TEXT,
    content_text LONGTEXT,
    analyzed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE,
    INDEX idx_site_id (site_id),
    INDEX idx_analyzed (analyzed),
    INDEX idx_url (url(255))
);

-- ページ分析結果テーブル
CREATE TABLE page_analyses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_id INT NOT NULL,
    main_topic VARCHAR(500),
    keywords JSON,
    topic_cluster_suggestions JSON,
    analysis_score DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    INDEX idx_page_id (page_id)
);

-- トピッククラスター提案テーブル
CREATE TABLE topic_cluster_proposals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_analysis_id INT NOT NULL,
    cluster_type ENUM('pillar', 'cluster') NOT NULL,
    title VARCHAR(500) NOT NULL,
    description TEXT,
    structure JSON,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (page_analysis_id) REFERENCES page_analyses(id) ON DELETE CASCADE,
    INDEX idx_page_analysis_id (page_analysis_id),
    INDEX idx_status (status)
);

-- 記事提案テーブル
CREATE TABLE article_proposals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cluster_proposal_id INT NOT NULL,
    proposal_number TINYINT(1) NOT NULL DEFAULT 1,
    title VARCHAR(500) NOT NULL,
    meta_description TEXT,
    outline JSON,
    is_recommended TINYINT(1) DEFAULT 0,
    recommendation_reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cluster_proposal_id) REFERENCES topic_cluster_proposals(id) ON DELETE CASCADE,
    INDEX idx_cluster_proposal_id (cluster_proposal_id),
    INDEX idx_status (status)
);

-- 記事コンテンツテーブル
CREATE TABLE articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_proposal_id INT NOT NULL,
    title VARCHAR(500) NOT NULL,
    meta_description TEXT,
    content LONGTEXT NOT NULL,
    markdown_content LONGTEXT NOT NULL,
    status ENUM('draft', 'completed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (article_proposal_id) REFERENCES article_proposals(id) ON DELETE CASCADE,
    INDEX idx_article_proposal_id (article_proposal_id),
    INDEX idx_status (status)
);