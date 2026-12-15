-- Các VIEW báo cáo + user chỉ-đọc dành cho AI.
-- AI chỉ được SELECT trên 3 view này (không thấy bảng users/password, ngân sách...).
-- Chạy: mysql -uroot project_equipment_management < db/ai_views.sql
SET NAMES utf8mb4;
USE project_equipment_management;

CREATE OR REPLACE VIEW v_equipment AS
SELECT e.id AS equipment_id, e.id_code AS equipment_code, e.item_name AS equipment_name,
       e.model, e.status AS equipment_status, e.factory, g.group_name AS line_name,
       e.purchase_date, e.company AS supplier
FROM equipment e
LEFT JOIN equipment_groups g ON g.id = e.group_id;

CREATE OR REPLACE VIEW v_repair_report AS
SELECT r.id AS request_id,
       r.request_time AS call_time,
       DATE(r.request_time) AS call_date,
       DATE_FORMAT(r.request_time, '%Y-%m') AS call_month,
       HOUR(r.request_time) AS call_hour,
       r.equipment_id,
       e.id_code AS equipment_code,
       e.item_name AS equipment_name,
       e.model,
       e.factory,
       COALESCE(g.group_name, g2.group_name) AS line_name,
       COALESCE(uA.full_name, uD.full_name) AS technician_name,
       t.name AS error_type,
       r.work_stage,
       r.error_description,
       r.repair_description,
       r.priority,
       r.status AS request_status,
       r.accept_time,
       r.completed_time,
       d.response_time_minutes,
       d.repair_time_minutes,
       d.total_downtime_minutes
FROM repair_requests r
JOIN equipment e ON e.id = r.equipment_id
LEFT JOIN equipment_groups g  ON g.id  = r.group_id
LEFT JOIN equipment_groups g2 ON g2.id = e.group_id
LEFT JOIN downtime_tracking d ON d.repair_request_id = r.id
LEFT JOIN users uA ON uA.id = r.accepted_by
LEFT JOIN users uD ON uD.id = d.accepted_by
LEFT JOIN repair_error_types t ON t.id = r.error_type_id;

CREATE OR REPLACE VIEW v_maintenance AS
SELECT m.id AS maintenance_id, m.equipment_id, e.id_code AS equipment_code, e.item_name AS equipment_name,
       g.group_name AS line_name, m.maintenance_date, m.next_maintenance_date,
       m.maintenance_days_interval, m.description, u.full_name AS technician_name
FROM maintenance_history m
JOIN equipment e ON e.id = m.equipment_id
LEFT JOIN equipment_groups g ON g.id = e.group_id
LEFT JOIN users u ON u.id = m.performed_by;

-- User chỉ-đọc cho AI (đổi mật khẩu nếu đưa lên server thật)
CREATE USER IF NOT EXISTS 'ai_readonly'@'localhost' IDENTIFIED BY 'ai_readonly_pw';
GRANT SELECT ON project_equipment_management.v_equipment     TO 'ai_readonly'@'localhost';
GRANT SELECT ON project_equipment_management.v_repair_report TO 'ai_readonly'@'localhost';
GRANT SELECT ON project_equipment_management.v_maintenance   TO 'ai_readonly'@'localhost';
FLUSH PRIVILEGES;
