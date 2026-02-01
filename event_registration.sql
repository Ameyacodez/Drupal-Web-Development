CREATE TABLE event_config (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_name VARCHAR(255),
  category VARCHAR(255),
  reg_start DATE,
  reg_end DATE,
  event_date DATE
);

CREATE TABLE event_registration (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255),
  email VARCHAR(255),
  college VARCHAR(255),
  dept VARCHAR(255),
  event_id INT,
  created TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
