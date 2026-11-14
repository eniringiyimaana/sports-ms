CREATE DATABASE sports_ms CHARSET utf8mb4;
USE sports_ms;

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) UNIQUE,
  pwd_hash VARCHAR(255)
);
INSERT INTO admins(username,pwd_hash) VALUES ('admin','$2y$10$YutNkf8V1nO2KLPqhhL6luOi6Tt5q8vSkPJWFwtdAi8QOZl2qK8qO'); -- 1234

CREATE TABLE sports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL
);
INSERT INTO sports(name) VALUES ('Football'),('Basketball'),('Netball'),('Volleyball');

CREATE TABLE teams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  logo VARCHAR(255),
  sport_id INT NOT NULL,
  captain VARCHAR(50),
  FOREIGN KEY (sport_id) REFERENCES sports(id) ON DELETE CASCADE
);

CREATE TABLE players (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  age INT,
  position VARCHAR(30),
  team_id INT NOT NULL,
  FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

CREATE TABLE matches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  match_date DATETIME NOT NULL,
  venue VARCHAR(100),
  team1_id INT NOT NULL,
  team2_id INT NOT NULL,
  score1 INT DEFAULT 0,
  score2 INT DEFAULT 0,
  status ENUM('upcoming','live','finished') DEFAULT 'upcoming',
  FOREIGN KEY (team1_id) REFERENCES teams(id) ON DELETE CASCADE,
  FOREIGN KEY (team2_id) REFERENCES teams(id) ON DELETE CASCADE
);