-- Dùng cho Docker/CI: cho phép user chỉ-đọc kết nối từ container khác (host '%').
CREATE USER IF NOT EXISTS 'ai_readonly'@'%' IDENTIFIED BY 'ai_readonly_pw';
GRANT SELECT ON project_equipment_management.v_equipment     TO 'ai_readonly'@'%';
GRANT SELECT ON project_equipment_management.v_repair_report TO 'ai_readonly'@'%';
GRANT SELECT ON project_equipment_management.v_maintenance   TO 'ai_readonly'@'%';
FLUSH PRIVILEGES;
