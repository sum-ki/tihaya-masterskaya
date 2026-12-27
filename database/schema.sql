-- База данных «Тихая мастерская»
-- Кто пользуется сайтом
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  login VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(120) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Мастер-классы
CREATE TABLE IF NOT EXISTS workshops (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(60) NOT NULL UNIQUE,
  is_online TINYINT(1) NOT NULL DEFAULT 1,
  is_studio TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Статусы: слово для администратора и фраза для родителя
CREATE TABLE IF NOT EXISTS statuses (
  id INT PRIMARY KEY,
  title VARCHAR(30) NOT NULL,
  parent_text VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Заявки
CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  workshop_id INT NOT NULL,
  status_id INT NOT NULL DEFAULT 1,
  child_name VARCHAR(60) NOT NULL,
  contact VARCHAR(60) NOT NULL,
  visit_at DATETIME NOT NULL,
  time_wish VARCHAR(200) NOT NULL DEFAULT '',
  format ENUM('online','studio') NOT NULL,
  comfort TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status (status_id),
  INDEX idx_visit (visit_at),
  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_booking_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id),
  CONSTRAINT fk_booking_status FOREIGN KEY (status_id) REFERENCES statuses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO workshops (title) VALUES
  ('Рисование'), ('Полимерная глина'), ('Шитьё'), ('Вязание'), ('Полезные навыки'), ('Макраме');

INSERT IGNORE INTO statuses (id, title, parent_text) VALUES
  (1, 'Новая', 'Мы получили заявку'),
  (2, 'Подтверждена', 'Будем ждать вас!'),
  (3, 'Завершена', 'Занятие состоялось');
