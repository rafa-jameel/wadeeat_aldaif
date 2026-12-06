-- شغّلي هذا الملف فقط إذا لم يكن جدول staff_logins موجوداً.
CREATE TABLE IF NOT EXISTS staff_logins (
  id INT NOT NULL AUTO_INCREMENT,
  staff_name VARCHAR(150) NOT NULL,
  employee_number VARCHAR(50) NOT NULL,
  login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
