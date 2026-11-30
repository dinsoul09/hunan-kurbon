-- =====================================================================
-- Примеры запросов к базе kurbon (для защиты СОР и для страниц сайта)
-- =====================================================================
USE kurbon;

-- 1. Главная: проекты для портфолио, сначала главный
SELECT p.slug, p.title, p.title_zh, p.status, p.location, p.area_ha, p.investment_kzt, p.cover_image
FROM projects p
ORDER BY p.is_featured DESC, p.id;

-- 2. Проекты вместе с компанией, которая их ведёт (JOIN)
SELECT p.title, c.legal_form, c.name AS company, c.bin
FROM projects p
JOIN companies c ON c.id = p.company_id;

-- 3. Страница проекта: этапы по порядку
SELECT s.date_label, s.title, s.description, s.is_planned
FROM project_stages s
JOIN projects p ON p.id = s.project_id
WHERE p.slug = 'silk-road'
ORDER BY s.sort_order;

-- 4. Последние новости
SELECT n.published_at, n.title, n.summary, p.title AS project
FROM news n
LEFT JOIN projects p ON p.id = n.project_id
ORDER BY n.published_at DESC
LIMIT 3;

-- 5. CRM: все заявки с клиентом и услугой, новые сверху
SELECT r.id, r.created_at, cl.name, cl.phone, sv.title AS service,
       r.object_type, r.contact_channel, r.status
FROM requests r
JOIN clients  cl ON cl.id = r.client_id
JOIN services sv ON sv.id = r.service_id
ORDER BY r.created_at DESC;

-- 6. CRM: только новые заявки
SELECT r.id, cl.name, cl.phone, sv.title AS service
FROM requests r
JOIN clients  cl ON cl.id = r.client_id
JOIN services sv ON sv.id = r.service_id
WHERE r.status = 'new';

-- 7. CRM: счётчики по статусам (GROUP BY)
SELECT status, COUNT(*) AS total
FROM requests
GROUP BY status;

-- 8. Какие услуги заказывают чаще всего
SELECT sv.title, COUNT(r.id) AS requests_count
FROM services sv
LEFT JOIN requests r ON r.service_id = sv.id
GROUP BY sv.id, sv.title
ORDER BY requests_count DESC;

-- 9. Суммарные инвестиции по типам проектов
SELECT category, COUNT(*) AS projects, SUM(investment_kzt) AS total_investment_kzt
FROM projects
GROUP BY category;

-- 10. Новая заявка с сайта (в PHP — только через подготовленные запросы PDO)
-- INSERT INTO clients (name, phone) VALUES (?, ?)
--   ON DUPLICATE KEY UPDATE name = VALUES(name), id = LAST_INSERT_ID(id);
-- INSERT INTO requests (client_id, service_id, object_type, contact_channel, comment)
--   VALUES (LAST_INSERT_ID(), ?, ?, ?, ?);

-- 11. Смена статуса заявки в CRM
-- UPDATE requests SET status = 'in_progress', employee_id = ? WHERE id = ?;
