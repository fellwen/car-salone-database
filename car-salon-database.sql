

CREATE DATABASE autoservice_db;
USE autoservice_db;

-- =========================================
-- Таблица клиентов
-- =========================================

CREATE TABLE clients (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL
);

-- =========================================
-- Таблица автомобилей
-- =========================================

CREATE TABLE cars (
    car_id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    production_year YEAR NOT NULL,

    FOREIGN KEY (client_id)
        REFERENCES clients(client_id)
        ON DELETE CASCADE
);

-- =========================================
-- Категории услуг
-- =========================================

CREATE TABLE service_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL UNIQUE
);

-- =========================================
-- Услуги
-- =========================================

CREATE TABLE services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    service_price DECIMAL(10,2) NOT NULL,

    FOREIGN KEY (category_id)
        REFERENCES service_categories(category_id)
);

-- =========================================
-- Запчасти
-- =========================================

CREATE TABLE spare_parts (
    part_id INT AUTO_INCREMENT PRIMARY KEY,
    part_name VARCHAR(100) NOT NULL,
    quantity_in_stock INT NOT NULL DEFAULT 0,
    part_price DECIMAL(10,2) NOT NULL
);

-- =========================================
-- Какие запчасти нужны для услуги
-- =========================================

CREATE TABLE service_required_parts (
    service_id INT NOT NULL,
    part_id INT NOT NULL,
    required_quantity INT NOT NULL DEFAULT 1,

    PRIMARY KEY (service_id, part_id),

    FOREIGN KEY (service_id)
        REFERENCES services(service_id)
        ON DELETE CASCADE,

    FOREIGN KEY (part_id)
        REFERENCES spare_parts(part_id)
        ON DELETE CASCADE
);

-- =========================================
-- Записи клиентов
-- =========================================

CREATE TABLE appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    service_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    total_price DECIMAL(10,2),

    FOREIGN KEY (car_id)
        REFERENCES cars(car_id),

    FOREIGN KEY (service_id)
        REFERENCES services(service_id)
);

-- =========================================
-- Триггер:
-- Запрещает запись,
-- если нет нужных запчастей
-- =========================================

DELIMITER $$

CREATE TRIGGER check_parts_before_appointment
BEFORE INSERT ON appointments
FOR EACH ROW
BEGIN
    DECLARE missing_parts INT;

    SELECT COUNT(*)
    INTO missing_parts
    FROM service_required_parts srp
    JOIN spare_parts sp
        ON srp.part_id = sp.part_id
    WHERE srp.service_id = NEW.service_id
      AND sp.quantity_in_stock < srp.required_quantity;

    IF missing_parts > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Недостаточно запчастей на складе для выполнения услуги';
    END IF;
END$$

DELIMITER ;

-- =========================================
-- Триггер:
-- Списание запчастей после записи
-- =========================================

DELIMITER $$

CREATE TRIGGER deduct_parts_after_appointment
AFTER INSERT ON appointments
FOR EACH ROW
BEGIN
    UPDATE spare_parts sp
    JOIN service_required_parts srp
        ON sp.part_id = srp.part_id
    SET sp.quantity_in_stock =
        sp.quantity_in_stock - srp.required_quantity
    WHERE srp.service_id = NEW.service_id;
END$$

DELIMITER ;

-- =========================================
-- Заполнение категорий
-- =========================================

INSERT INTO service_categories (category_name)
VALUES
('Диагностика'),
('Шиномонтаж'),
('Слесарные работы');

-- =========================================
-- Примеры услуг
-- =========================================

INSERT INTO services (category_id, service_name, service_price)
VALUES
(1, 'Компьютерная диагностика', 2500),
(2, 'Замена шин', 4000),
(3, 'Замена тормозных колодок', 7000);

-- =========================================
-- Примеры запчастей
-- =========================================

INSERT INTO spare_parts (part_name, quantity_in_stock, part_price)
VALUES
('Тормозные колодки', 10, 3500),
('Шина R16', 20, 6000);

-- =========================================
-- Какие детали нужны для услуг
-- =========================================

INSERT INTO service_required_parts
(service_id, part_id, required_quantity)
VALUES
(3, 1, 1), -- Для замены колодок нужны колодки
(2, 2, 4); -- Для замены шин нужно 4 шины

-- =========================================
-- Примеры клиентов
-- =========================================

INSERT INTO clients (full_name, phone)
VALUES
('Иван Петров', '+79991234567');

-- =========================================
-- Примеры автомобилей
-- =========================================

INSERT INTO cars
(client_id, brand, model, production_year)
VALUES
(1, 'Toyota', 'Camry', 2018);

-- =========================================
-- Пример успешной записи
-- =========================================

INSERT INTO appointments
(car_id, service_id, appointment_date, total_price)
VALUES
(1, 3, '2026-05-19 12:00:00', 7000);

-- =========================================
-- ЗАПРОС:
-- Подсчёт выручки за день
-- =========================================

SELECT
    DATE(appointment_date) AS work_day,
    SUM(total_price) AS total_revenue
FROM appointments
WHERE DATE(appointment_date) = '2026-05-19'
GROUP BY DATE(appointment_date);
