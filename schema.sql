CREATE DATABASE IF NOT EXISTS arcami
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE arcami;

CREATE TABLE IF NOT EXISTS authors (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    image_url TEXT,
    description TEXT
);

CREATE TABLE IF NOT EXISTS mangas (
    id VARCHAR(20) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    cover_image_url TEXT,
    category VARCHAR(20) NOT NULL,
    views INT DEFAULT 0,
    tier VARCHAR(20) DEFAULT 'PRIME',
    demographic VARCHAR(100),
    format VARCHAR(100),
    style VARCHAR(100),
    primary_author_id VARCHAR(20),
    date_of_last_chapter DATE,
    FOREIGN KEY (primary_author_id) REFERENCES authors(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS manga_authors (
    manga_id VARCHAR(20),
    author_id VARCHAR(20),
    PRIMARY KEY (manga_id, author_id),
    FOREIGN KEY (manga_id) REFERENCES mangas(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS manga_tags (
    manga_id VARCHAR(20),
    tag VARCHAR(100),
    PRIMARY KEY (manga_id, tag),
    FOREIGN KEY (manga_id) REFERENCES mangas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS chapters (
    id VARCHAR(20) PRIMARY KEY,
    manga_id VARCHAR(20) NOT NULL,
    title VARCHAR(255),
    chapter_no INT NOT NULL,
    date DATE,
    views INT DEFAULT 0,
    cover_image_url TEXT NULL,
    FOREIGN KEY (manga_id) REFERENCES mangas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifications (
    id VARCHAR(20) PRIMARY KEY,
    title VARCHAR(255),
    description TEXT,
    image_url TEXT,
    link TEXT,
    date DATETIME
);