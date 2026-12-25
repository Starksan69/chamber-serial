CREATE DATABASE IF NOT EXISTS serial_app CHARACTER SET utf8mb4;
USE serial_app;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('patient','reception','admin') NOT NULL DEFAULT 'patient'
) ENGINE=InnoDB;
CREATE TABLE doctors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  specialty VARCHAR(80) NOT NULL,
  daily_limit INT NOT NULL DEFAULT 30,
  avg_minutes INT NOT NULL DEFAULT 8
) ENGINE=InnoDB;
CREATE TABLE tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  patient_id INT NULL,
  patient_name VARCHAR(80) NOT NULL,
  visit_date DATE NOT NULL,
  serial INT NOT NULL,
  status ENUM('waiting','serving','done','absent') NOT NULL DEFAULT 'waiting',
  called_at DATETIME NULL,
  done_at DATETIME NULL,
  UNIQUE KEY one_serial (doctor_id, visit_date, serial),
  UNIQUE KEY one_booking (doctor_id, visit_date, patient_id),
  FOREIGN KEY (doctor_id) REFERENCES doctors(id),
  FOREIGN KEY (patient_id) REFERENCES users(id)
) ENGINE=InnoDB;
INSERT INTO doctors (name, specialty) VALUES
 ('Dr. Demo Rahman','Medicine'), ('Dr. Demo Sultana','Child health');
