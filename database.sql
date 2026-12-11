-- Game Registration database for XAMPP (MySQL / MariaDB)
-- Import: phpMyAdmin (http://localhost/phpmyadmin) -> Import -> choose this file -> Go

CREATE DATABASE IF NOT EXISTS `game_registration`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `game_registration`;

CREATE TABLE IF NOT EXISTS `registrations` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`   VARCHAR(100) NOT NULL,
  `gamer_tag`   VARCHAR(20)  NOT NULL,
  `email`       VARCHAR(120) NOT NULL,
  `phone`       VARCHAR(20)  DEFAULT NULL,
  `dob`         DATE         NOT NULL,
  `country`     VARCHAR(60)  NOT NULL,
  `game`        VARCHAR(50)  NOT NULL,
  `platform`    VARCHAR(30)  NOT NULL,
  `skill_level` ENUM('Beginner','Intermediate','Advanced','Pro') NOT NULL,
  `team_name`   VARCHAR(50)  DEFAULT NULL,
  `message`     TEXT         DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_email` (`email`),
  UNIQUE KEY `uniq_gamer_tag` (`gamer_tag`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
