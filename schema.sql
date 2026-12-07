-- Uzima Borehole Drilling System: complete 16-table database schema
-- Import into phpMyAdmin. WARNING: this setup script drops existing Uzima tables first.
CREATE DATABASE IF NOT EXISTS uzima_borehole CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE uzima_borehole;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS payments, bill_items, bills, service_requests, clients, users, branches,
  client_fees, depth_bands, drilling_types, plumbing_rates, pump_types, rates, roles, settings, tank_rates;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE branches (
  branch_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  branch_name VARCHAR(120) NOT NULL,
  location VARCHAR(180) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id), UNIQUE KEY branch_name (branch_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE users (
  user_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('Admin','Branch_Staff','Management') NOT NULL,
  branch_id INT(10) UNSIGNED DEFAULT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id), UNIQUE KEY username (username), KEY fk_users_branch (branch_id),
  CONSTRAINT fk_users_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE clients (
  client_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  address VARCHAR(255) NOT NULL,
  telephone VARCHAR(30) NOT NULL,
  category ENUM('Industrial','Commercial','Domestic') NOT NULL,
  borehole_location VARCHAR(255) NOT NULL,
  branch_id INT(10) UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (client_id), UNIQUE KEY telephone (telephone), KEY fk_clients_branch (branch_id), KEY idx_clients_name (name),
  CONSTRAINT fk_clients_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE client_fees (
  category ENUM('Industrial','Commercial','Domestic') NOT NULL,
  survey_fee DECIMAL(12,2) NOT NULL,
  local_authority_fee DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE depth_bands (
  band_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  min_m INT(10) UNSIGNED NOT NULL,
  max_m INT(10) UNSIGNED DEFAULT NULL,
  cost_per_meter DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (band_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE drilling_types (
  drilling_type_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  down_payment_fee DECIMAL(12,2) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (drilling_type_id), UNIQUE KEY name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE service_requests (
  request_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id INT(10) UNSIGNED NOT NULL,
  drilling_type ENUM('Symmetric','Core','Geo-technical') NOT NULL,
  pump_type ENUM('Submersible electric','Solar','Hand pump') NOT NULL,
  depth_metres DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tank_height_metres DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tank_capacity_litres INT(10) UNSIGNED NOT NULL DEFAULT 0,
  pipe_type VARCHAR(100) NOT NULL DEFAULT '',
  pipe_diameter_inches DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  pipe_length_metres DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  outlets_count INT(10) UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('Pending','Billed','Completed') NOT NULL DEFAULT 'Pending',
  request_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (request_id), KEY fk_requests_client (client_id), KEY idx_request_date (request_date), KEY idx_request_status (status),
  CONSTRAINT fk_requests_client FOREIGN KEY (client_id) REFERENCES clients(client_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE pump_types (
  pump_type_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  cost DECIMAL(12,2) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (pump_type_id), UNIQUE KEY name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE plumbing_rates (
  plumbing_rate_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  pipe_type VARCHAR(40) NOT NULL,
  diameter_in DECIMAL(4,2) NOT NULL,
  rate_per_meter DECIMAL(10,2) NOT NULL,
  is_placeholder TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (plumbing_rate_id), UNIQUE KEY uq_pipe (pipe_type, diameter_in)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tank_rates (
  tank_rate_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  label VARCHAR(60) NOT NULL,
  min_litres INT(10) UNSIGNED NOT NULL,
  max_litres INT(10) UNSIGNED DEFAULT NULL,
  cost DECIMAL(12,2) NOT NULL,
  is_placeholder TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (tank_rate_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE rates (
  rate_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  rate_type ENUM('Survey','Local_Auth','Drilling_Downpayment','Pump_Install','Depth_Band','Tank_Install','Plumbing') NOT NULL,
  client_category ENUM('Industrial','Commercial','Domestic') DEFAULT NULL,
  specification_key VARCHAR(120) NOT NULL DEFAULT '*',
  rate_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  is_placeholder TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (rate_id), UNIQUE KEY uq_rate (rate_type, client_category, specification_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE roles (
  role_id TINYINT(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  role_name VARCHAR(30) NOT NULL,
  PRIMARY KEY (role_id), UNIQUE KEY role_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE settings (
  setting_key VARCHAR(50) NOT NULL,
  setting_value VARCHAR(100) NOT NULL,
  label VARCHAR(100) NOT NULL,
  is_placeholder TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE bills (
  bill_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT(10) UNSIGNED NOT NULL,
  client_id INT(10) UNSIGNED NOT NULL,
  survey_fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  local_auth_fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  drilling_fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  pump_fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  depth_charge DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tank_fee DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  plumbing_charge DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  subtotal_amount DECIMAL(14,2) NOT NULL,
  tax_amount DECIMAL(14,2) NOT NULL,
  total_payable DECIMAL(14,2) NOT NULL,
  status ENUM('Unpaid','Partial','Paid') NOT NULL DEFAULT 'Unpaid',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (bill_id), UNIQUE KEY request_id (request_id), KEY fk_bills_client (client_id), KEY idx_bill_created (created_at), KEY idx_bill_status (status),
  CONSTRAINT fk_bills_client FOREIGN KEY (client_id) REFERENCES clients(client_id) ON UPDATE CASCADE,
  CONSTRAINT fk_bills_request FOREIGN KEY (request_id) REFERENCES service_requests(request_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE bill_items (
  item_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id INT(10) UNSIGNED NOT NULL,
  item_description VARCHAR(220) NOT NULL,
  unit_price DECIMAL(14,2) NOT NULL,
  quantity DECIMAL(12,2) NOT NULL DEFAULT 1.00,
  total_price DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (item_id), KEY fk_items_bill (bill_id),
  CONSTRAINT fk_items_bill FOREIGN KEY (bill_id) REFERENCES bills(bill_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE payments (
  payment_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  bill_id INT(10) UNSIGNED NOT NULL,
  amount_paid DECIMAL(14,2) NOT NULL,
  payment_date DATE NOT NULL,
  payment_method ENUM('Cash','Bank Transfer','Mobile Money') NOT NULL,
  reference_no VARCHAR(100) DEFAULT NULL,
  remaining_balance DECIMAL(14,2) NOT NULL,
  recorded_by INT(10) UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (payment_id), KEY fk_payments_bill (bill_id), KEY fk_payments_user (recorded_by), KEY idx_payment_date (payment_date),
  CONSTRAINT fk_payments_bill FOREIGN KEY (bill_id) REFERENCES bills(bill_id) ON UPDATE CASCADE,
  CONSTRAINT fk_payments_user FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed records preserved from the supplied phpMyAdmin export.
INSERT INTO branches (branch_id, branch_name, location, created_at) VALUES (1, 'Main Branch', 'Nakuru, Kenya', '2026-11-30 16:42:07');
INSERT INTO client_fees (category, survey_fee, local_authority_fee) VALUES
('Industrial',20000.00,50000.00),('Commercial',15000.00,30000.00),('Domestic',7000.00,10000.00);
INSERT INTO depth_bands (band_id,min_m,max_m,cost_per_meter) VALUES
(1,1,100,1000.00),(2,101,200,1500.00),(3,201,300,2000.00),(4,301,NULL,2500.00);
INSERT INTO drilling_types (drilling_type_id,name,down_payment_fee,is_active) VALUES
(1,'Symmetric drilling',130000.00,1),(2,'Core drilling',225000.00,1),(3,'Geo-Technical drilling',335000.00,1);
INSERT INTO plumbing_rates (plumbing_rate_id,pipe_type,diameter_in,rate_per_meter,is_placeholder,is_active) VALUES
(1,'PVC',0.50,120.00,1,1),(2,'PVC',1.00,200.00,1,1),(3,'PVC',2.00,380.00,1,1),
(4,'GI',0.50,350.00,1,1),(5,'GI',1.00,550.00,1,1),(6,'GI',2.00,900.00,1,1),
(7,'HDPE',1.00,250.00,1,1),(8,'HDPE',2.00,420.00,1,1);
INSERT INTO pump_types (pump_type_id,name,cost,is_active) VALUES
(1,'Submersible electric pump',90000.00,1),(2,'Solar pump',65000.00,1),(3,'Hand pump',30000.00,1);
INSERT INTO rates (rate_id,rate_type,client_category,specification_key,rate_amount,is_placeholder,updated_at) VALUES
(1,'Survey','Industrial','*',0.00,1,'2026-11-30 16:42:07'),(2,'Survey','Commercial','*',0.00,1,'2026-11-30 16:42:07'),(3,'Survey','Domestic','*',0.00,1,'2026-11-30 16:42:07'),
(4,'Local_Auth','Industrial','*',0.00,1,'2026-11-30 16:42:07'),(5,'Local_Auth','Commercial','*',0.00,1,'2026-11-30 16:42:07'),(6,'Local_Auth','Domestic','*',0.00,1,'2026-11-30 16:42:07'),
(7,'Drilling_Downpayment',NULL,'Symmetric',0.00,1,'2026-11-30 16:42:07'),(8,'Drilling_Downpayment',NULL,'Core',0.00,1,'2026-11-30 16:42:07'),(9,'Drilling_Downpayment',NULL,'Geo-technical',0.00,1,'2026-11-30 16:42:07'),
(10,'Pump_Install',NULL,'Submersible electric',0.00,1,'2026-11-30 16:42:07'),(11,'Pump_Install',NULL,'Solar',0.00,1,'2026-11-30 16:42:07'),(12,'Pump_Install',NULL,'Hand pump',0.00,1,'2026-11-30 16:42:07'),
(13,'Depth_Band',NULL,'0-50',0.00,1,'2026-11-30 16:42:07'),(14,'Depth_Band',NULL,'51-100',0.00,1,'2026-11-30 16:42:07'),(15,'Depth_Band',NULL,'101-150',0.00,1,'2026-11-30 16:42:07'),(16,'Depth_Band',NULL,'151+',0.00,1,'2026-11-30 16:42:07'),
(17,'Tank_Install',NULL,'per_metre_height',0.00,1,'2026-11-30 16:42:07'),(18,'Plumbing',NULL,'per_metre_pipe',0.00,1,'2026-11-30 16:42:07'),(19,'Plumbing',NULL,'per_outlet',0.00,1,'2026-11-30 16:42:07');
INSERT INTO roles (role_id,role_name) VALUES (1,'administrator'),(2,'branch_staff'),(3,'management');
INSERT INTO settings (setting_key,setting_value,label,is_placeholder) VALUES
('outlet_rate','800','Plumbing charge per outlet (KES)',1),
('tax_rate','16','Tax rate (%) charged on the total cost of the services',0);
INSERT INTO tank_rates (tank_rate_id,label,min_litres,max_litres,cost,is_placeholder,is_active) VALUES
(1,'Up to 1,000 litres',1,1000,20000.00,1,1),
(2,'1,001 to 5,000 litres',1001,5000,45000.00,1,1),
(3,'5,001 to 10,000 litres',5001,10000,85000.00,1,1),
(4,'Over 10,000 litres',10001,NULL,150000.00,1,1);
INSERT INTO users (user_id,username,password_hash,role,branch_id,status,created_at) VALUES
(1,'admin','$2y$12$DrBUtrSm93Ww324MFyJLQeCZ9p5lz8hhw9sIkJjOZPXkF95.NVaam','Admin',1,'Active','2026-11-30 16:42:07');

-- Set next generated IDs to continue after the imported seed records.
ALTER TABLE branches AUTO_INCREMENT=2;
ALTER TABLE depth_bands AUTO_INCREMENT=5;
ALTER TABLE drilling_types AUTO_INCREMENT=4;
ALTER TABLE plumbing_rates AUTO_INCREMENT=9;
ALTER TABLE pump_types AUTO_INCREMENT=4;
ALTER TABLE rates AUTO_INCREMENT=20;
ALTER TABLE roles AUTO_INCREMENT=4;
ALTER TABLE tank_rates AUTO_INCREMENT=5;
ALTER TABLE users AUTO_INCREMENT=2;
