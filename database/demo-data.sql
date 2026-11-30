-- =====================================================================
-- Демо-клиенты и демо-заявки — только для локальной проверки и защиты СОР.
-- На рабочий сайт НЕ загружать.
--   mysql -u root -p kurbon < database/demo-data.sql
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO clients (name, phone) VALUES
  ('Демо-клиент 1', '+7 (000) 000-00-01'),
  ('Демо-клиент 2', '+7 (000) 000-00-02'),
  ('Демо-клиент 3', '+7 (000) 000-00-03'),
  ('Демо-клиент 4', '+7 (000) 000-00-04'),
  ('Демо-клиент 5', '+7 (000) 000-00-05'),
  ('Демо-клиент 6', '+7 (000) 000-00-06');

INSERT INTO requests (client_id, service_id, object_type, contact_channel, status, created_at)
SELECT c.id, d.service_id, d.object_type, d.channel, d.status, d.created_at
FROM (
  SELECT '+7 (000) 000-00-06' AS phone, 3 AS service_id, 'Другое' AS object_type, 'Звонок' AS channel, 'closed' AS status, '2026-10-30 10:15:00' AS created_at
  UNION ALL SELECT '+7 (000) 000-00-05', 1, 'Жилой дом',    'WhatsApp', 'closed',      '2026-11-02 12:40:00'
  UNION ALL SELECT '+7 (000) 000-00-04', 4, 'Промышленный', 'Звонок',   'in_progress', '2026-11-05 09:05:00'
  UNION ALL SELECT '+7 (000) 000-00-03', 2, 'Промышленный', 'Telegram', 'in_progress', '2026-11-06 16:20:00'
  UNION ALL SELECT '+7 (000) 000-00-02', 1, 'Склад',        'WhatsApp', 'new',         '2026-11-08 11:30:00'
  UNION ALL SELECT '+7 (000) 000-00-01', 3, 'Жилой дом',    'Звонок',   'new',         '2026-11-09 18:45:00'
) d
JOIN clients c ON c.phone = d.phone;
