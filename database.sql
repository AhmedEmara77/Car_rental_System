CREATE DATABASE IF NOT EXISTS car_system
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_system;

CREATE TABLE IF NOT EXISTS office (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL
);
CREATE TABLE IF NOT EXISTS customer (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL
);
CREATE TABLE IF NOT EXISTS car (
  id INT AUTO_INCREMENT PRIMARY KEY,
  model VARCHAR(50) NOT NULL,
  year INT NOT NULL,
  plate VARCHAR(20) NOT NULL UNIQUE,
  color VARCHAR(20) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  type VARCHAR(30) NOT NULL DEFAULT 'Sedan',
  seats TINYINT NOT NULL DEFAULT 5,
  transmission ENUM('Automatic','Manual') NOT NULL DEFAULT 'Automatic',
  status ENUM('Active','Out of service','Rented') NOT NULL DEFAULT 'Active',
  office_id INT NOT NULL,
  FOREIGN KEY (office_id) REFERENCES office(id)
);
CREATE TABLE IF NOT EXISTS reservation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  car_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  pickup_date DATE,
  return_date DATE,
  pickup_office_id INT NOT NULL,
  return_office_id INT NOT NULL,
  total_cost DECIMAL(10,2) NOT NULL,
  status ENUM('Reserved','Picked up','Returned') NOT NULL DEFAULT 'Reserved',
  FOREIGN KEY (customer_id) REFERENCES customer(id),
  FOREIGN KEY (pickup_office_id) REFERENCES office(id),
  FOREIGN KEY (return_office_id) REFERENCES office(id),
  FOREIGN KEY (car_id) REFERENCES car(id),
  INDEX idx_reservation_car_dates (car_id,start_date,end_date,status)
);
CREATE TABLE IF NOT EXISTS payment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL UNIQUE,
  amount DECIMAL(10,2) NOT NULL,
  pay_date DATE NOT NULL,
  FOREIGN KEY (reservation_id) REFERENCES reservation(id)
);
CREATE TABLE IF NOT EXISTS car_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  car_id INT NOT NULL,
  status ENUM('Active','Out of service','Rented') NOT NULL,
  changed_on DATE NOT NULL,
  FOREIGN KEY (car_id) REFERENCES car(id),
  INDEX idx_car_log_date (car_id,changed_on,id)
);

-- Sample data for project demonstration.
INSERT IGNORE INTO office(id,name) VALUES
  (1,'Alexandria'),(2,'Cairo'),(3,'Mansoura');

-- Password for the three sample customers: 12345678
INSERT IGNORE INTO customer(id,name,email,phone,password) VALUES
 (1,'Ahmed Ali','ahmed@test.com','01011111111','$2y$10$d6BUJayFgjD8v3n41uDBQuTmyUsdsPiP2lvNOzamRwozW3E.5tTkC'),
 (2,'Mona Hassan','mona@test.com','01122222222','$2y$10$d6BUJayFgjD8v3n41uDBQuTmyUsdsPiP2lvNOzamRwozW3E.5tTkC'),
 (3,'Omar Samy','omar@test.com','01233333333','$2y$10$d6BUJayFgjD8v3n41uDBQuTmyUsdsPiP2lvNOzamRwozW3E.5tTkC');

INSERT IGNORE INTO car(id,model,year,plate,color,price,type,seats,transmission,status,office_id) VALUES
 (1,'Toyota Corolla',2024,'ABC123','White',900,'Sedan',5,'Automatic','Active',1),
 (2,'Hyundai Elantra',2023,'DEF456','Black',850,'Sedan',5,'Automatic','Active',2),
 (3,'Kia Cerato',2022,'GHI789','Red',750,'Sedan',5,'Manual','Rented',3),
 (4,'Nissan Sunny',2021,'JKL321','Silver',600,'Sedan',5,'Manual','Out of service',1),
 (5,'BMW 320i',2025,'MNO654','Blue',2000,'Sedan',5,'Automatic','Active',2),
 (6,'Chevrolet Optra',2020,'PQR987','Grey',500,'Sedan',5,'Manual','Active',3),
 (7,'Hyundai Tucson',2024,'STU111','Black',1500,'SUV',5,'Automatic','Active',1),
 (8,'Kia Carnival',2023,'VWX222','White',1800,'Van',7,'Automatic','Active',2),
 (9,'Fiat 500',2022,'YZA333','Yellow',450,'Hatchback',4,'Manual','Active',3);

INSERT INTO car_log(car_id,status,changed_on)
SELECT c.id,'Active',CURDATE()-INTERVAL 30 DAY FROM car c
WHERE NOT EXISTS (SELECT 1 FROM car_log l WHERE l.car_id=c.id);

-- Extra status history so the "car status on a day" report is interesting.
INSERT INTO car_log(car_id,status,changed_on)
SELECT x.car_id,x.status,x.changed_on FROM (
  SELECT 1 AS car_id,'Rented' AS status,CURDATE()-INTERVAL 10 DAY AS changed_on
  UNION ALL SELECT 1,'Active',CURDATE()-INTERVAL 7 DAY
  UNION ALL SELECT 2,'Rented',CURDATE()-INTERVAL 6 DAY
  UNION ALL SELECT 2,'Active',CURDATE()-INTERVAL 4 DAY
  UNION ALL SELECT 3,'Rented',CURDATE()-INTERVAL 1 DAY
  UNION ALL SELECT 4,'Out of service',CURDATE()-INTERVAL 5 DAY
) x WHERE NOT EXISTS (SELECT 1 FROM car_log l WHERE l.car_id=x.car_id AND l.status=x.status AND l.changed_on=x.changed_on);

INSERT IGNORE INTO reservation(id,customer_id,car_id,start_date,end_date,pickup_date,return_date,pickup_office_id,return_office_id,total_cost,status) VALUES
 (1,1,1,CURDATE()-INTERVAL 10 DAY,CURDATE()-INTERVAL 7 DAY,CURDATE()-INTERVAL 10 DAY,CURDATE()-INTERVAL 7 DAY,1,1,2700,'Returned'),
 (2,2,2,CURDATE()-INTERVAL 6 DAY,CURDATE()-INTERVAL 4 DAY,CURDATE()-INTERVAL 6 DAY,CURDATE()-INTERVAL 4 DAY,2,1,1700,'Returned'),
 (3,3,3,CURDATE()-INTERVAL 1 DAY,CURDATE()+INTERVAL 2 DAY,CURDATE()-INTERVAL 1 DAY,NULL,3,3,2250,'Picked up'),
 (4,1,5,CURDATE(),CURDATE()+INTERVAL 3 DAY,NULL,NULL,2,2,6000,'Reserved'),
 (5,2,7,CURDATE()+INTERVAL 5 DAY,CURDATE()+INTERVAL 8 DAY,NULL,NULL,1,2,4500,'Reserved'),
 (6,3,6,CURDATE()-INTERVAL 20 DAY,CURDATE()-INTERVAL 17 DAY,CURDATE()-INTERVAL 20 DAY,CURDATE()-INTERVAL 17 DAY,3,3,1500,'Returned');

INSERT IGNORE INTO payment(reservation_id,amount,pay_date) VALUES
 (1,2700,CURDATE()-INTERVAL 7 DAY),(2,1700,CURDATE()-INTERVAL 4 DAY),(6,1500,CURDATE()-INTERVAL 17 DAY);
