<?php
/* Veritabanı şeması. {p} tablo önekiyle değiştirilir. Kurulum ve güncelleme bu dosyayı kullanır. */
defined('ETD_APP') || exit;

return [
"CREATE TABLE IF NOT EXISTS {p}seq (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  v BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}settings (
  k VARCHAR(64) NOT NULL PRIMARY KEY,
  v MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  name VARCHAR(120) NOT NULL,
  school VARCHAR(190) NOT NULL DEFAULT '',
  pass_hash VARCHAR(255) NOT NULL,
  status ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
  is_super TINYINT(1) NOT NULL DEFAULT 0,
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  notify_email TINYINT(1) NOT NULL DEFAULT 1,
  consent_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  last_login DATETIME NULL,
  rev BIGINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY u_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}programs (
  id VARCHAR(32) NOT NULL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  config MEDIUMTEXT NOT NULL,
  rev BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}members (
  user_id INT UNSIGNED NOT NULL,
  program_id VARCHAR(32) NOT NULL,
  role ENUM('member','admin') NOT NULL DEFAULT 'member',
  mentor ENUM('none','pending','approved') NOT NULL DEFAULT 'none',
  removed TINYINT(1) NOT NULL DEFAULT 0,
  profile MEDIUMTEXT NOT NULL,
  joined_at DATETIME NOT NULL,
  rev BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, program_id),
  KEY k_prog_rev (program_id, rev)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}docs (
  program_id VARCHAR(32) NOT NULL,
  coll VARCHAR(40) NOT NULL,
  id VARCHAR(40) NOT NULL,
  owner_id INT UNSIGNED NULL,
  data MEDIUMTEXT NOT NULL,
  deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at BIGINT UNSIGNED NOT NULL,
  updated_at BIGINT UNSIGNED NOT NULL,
  rev BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (program_id, coll, id),
  KEY k_prog_rev (program_id, rev),
  KEY k_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}partners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  type ENUM('yabanci','yerli') NOT NULL DEFAULT 'yabanci',
  country VARCHAR(80) NOT NULL DEFAULT '',
  city VARCHAR(120) NOT NULL DEFAULT '',
  level VARCHAR(20) NOT NULL DEFAULT '',
  areas VARCHAR(255) NOT NULL DEFAULT '',
  web VARCHAR(255) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  lang VARCHAR(60) NOT NULL DEFAULT '',
  note TEXT NULL,
  added_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY k_country (country),
  KEY k_level (level),
  KEY k_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}tokens (
  hash CHAR(64) NOT NULL PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('session','reset','verify') NOT NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  ua VARCHAR(200) NOT NULL DEFAULT '',
  KEY k_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  program_id VARCHAR(32) NOT NULL DEFAULT '',
  kind VARCHAR(32) NOT NULL,
  title VARCHAR(200) NOT NULL,
  body VARCHAR(500) NOT NULL DEFAULT '',
  link VARCHAR(255) NOT NULL DEFAULT '',
  created_at BIGINT UNSIGNED NOT NULL,
  read_at BIGINT UNSIGNED NULL,
  KEY k_user (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}push_subs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  endpoint_hash CHAR(64) NOT NULL,
  endpoint VARCHAR(1000) NOT NULL,
  p256dh VARCHAR(200) NOT NULL,
  auth VARCHAR(64) NOT NULL,
  ua VARCHAR(200) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  fails INT NOT NULL DEFAULT 0,
  UNIQUE KEY u_endpoint (endpoint_hash),
  KEY k_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}push_queue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  payload TEXT NOT NULL,
  created_at BIGINT UNSIGNED NOT NULL,
  KEY k_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}mail_queue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  created_at BIGINT UNSIGNED NOT NULL,
  tries INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}ratelimit (
  k VARCHAR(120) NOT NULL PRIMARY KEY,
  n INT NOT NULL,
  reset_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"CREATE TABLE IF NOT EXISTS {p}audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  program_id VARCHAR(32) NOT NULL DEFAULT '',
  action VARCHAR(64) NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY k_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];
