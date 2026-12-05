-- CharVar: Platform Voting & Leaderboard Karakter Game
-- Import file ini lewat phpMyAdmin (tab Import) atau: mysql -u root -p < database/database.sql

CREATE DATABASE IF NOT EXISTS charvar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE charvar;

CREATE TABLE users (
  user_id    INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE games (
  game_id    INT AUTO_INCREMENT PRIMARY KEY,
  game_name  VARCHAR(100) NOT NULL UNIQUE,
  image_url  VARCHAR(255) NOT NULL DEFAULT '',
  description VARCHAR(1000) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE characters (
  character_id   INT AUTO_INCREMENT PRIMARY KEY,
  character_name VARCHAR(100) NOT NULL,
  game_id        INT NOT NULL,
  image_url      VARCHAR(255) NOT NULL DEFAULT '',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_char_game (game_id),
  CONSTRAINT fk_char_game FOREIGN KEY (game_id) REFERENCES games(game_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE votes (
  vote_id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  character_id   INT NOT NULL,
  vote_timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_votes_user_time (user_id, vote_timestamp),
  INDEX idx_votes_char_time (character_id, vote_timestamp),
  CONSTRAINT fk_votes_user FOREIGN KEY (user_id)      REFERENCES users(user_id)           ON DELETE CASCADE,
  CONSTRAINT fk_votes_char FOREIGN KEY (character_id) REFERENCES characters(character_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favorites (
  favorite_id  INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  character_id INT NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fav (user_id, character_id),
  CONSTRAINT fk_fav_user FOREIGN KEY (user_id)      REFERENCES users(user_id)           ON DELETE CASCADE,
  CONSTRAINT fk_fav_char FOREIGN KEY (character_id) REFERENCES characters(character_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun admin awal: username "admin", password "Admin123!"  (SEGERA GANTI setelah login pertama)
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@charvar.local', '$2b$12$Qqon9vWL.ebHhPXv4aZY4e2zDmqNK0Rk1itAw46T5NzNHY6FxX8M2', 'admin');

-- Data contoh (gambar kosong akan memakai placeholder; admin bisa mengunggah gambar lewat menu Edit)
INSERT INTO games (game_name) VALUES ('Wuthering Waves'), ('Genshin Impact');
INSERT INTO characters (character_name, game_id) VALUES
('Chisa', 1), ('Jinhsi', 1), ('Camellya', 1),
('Furina', 2), ('Nahida', 2);
