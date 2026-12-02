<?php
// Creates the eoi and users tables if they do not exist, and seeds the admin account.
require_once __DIR__ . '/db.inc';

function ensure_schema(): void
{
    $pdo = db();

    $pdo->exec("CREATE TABLE IF NOT EXISTS eoi (
        EOInumber    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        job_ref      CHAR(5)      NOT NULL,
        first_name   VARCHAR(20)  NOT NULL,
        last_name    VARCHAR(20)  NOT NULL,
        dob          DATE         NOT NULL,
        gender       VARCHAR(10)  NOT NULL,
        street       VARCHAR(40)  NOT NULL,
        suburb       VARCHAR(40)  NOT NULL,
        state        VARCHAR(3)   NOT NULL,
        postcode     CHAR(4)      NOT NULL,
        email        VARCHAR(100) NOT NULL,
        phone        VARCHAR(12)  NOT NULL,
        skills       VARCHAR(255) NOT NULL DEFAULT '',
        other_skills TEXT NULL,
        status       ENUM('New','Current','Final') NOT NULL DEFAULT 'New',
        created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX (job_ref)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        username      VARCHAR(50)  NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS jobs (
        job_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        job_ref CHAR(5) NOT NULL UNIQUE,
        job_title VARCHAR(150) NOT NULL,
        location VARCHAR(100) NOT NULL,
        salary_min INT NOT NULL,
        salary_max INT NOT NULL,
        currency VARCHAR(10) DEFAULT 'AUD',
        reports_to VARCHAR(100),
        description TEXT,
        responsibilities TEXT,
        requirements TEXT,
        image_path VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // First run only: create admin / admin for the marker.
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $stmt->execute(['admin', password_hash('admin', PASSWORD_DEFAULT)]);
    }
}
