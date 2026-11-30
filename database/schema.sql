-- =====================================================================
-- Hunan Kurbon Kazakhstan — база данных сайта (MySQL 8 / MariaDB 10.4+)
-- Данные о компаниях и проектах взяты из альбома Chinabuilder.pdf
-- (сведения на 10.11.2026).
--
-- Как импортировать:
--   локально:   mysql -u root -p -e "CREATE DATABASE kurbon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--               mysql -u root -p kurbon < database/schema.sql
--   на хостинге: базу создают в панели хостинга, потом импортируют этот файл
--               через phpMyAdmin (вкладка «Импорт») в созданную базу.
--
-- Демо-клиенты и демо-заявки лежат отдельно, в database/demo-data.sql.
-- На рабочий сайт их не загружать.
--
-- Файл специально без DROP TABLE: повторный импорт в рабочую базу
-- остановится с ошибкой и не сотрёт настоящие заявки.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------- Компании группы ----------
CREATE TABLE companies (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(200) NOT NULL,
  legal_form  VARCHAR(20)  NOT NULL,          -- ЧК, ТОО
  bin         CHAR(12)     NOT NULL UNIQUE,   -- бизнес-идентификационный номер
  profile     VARCHAR(255) NULL               -- основной вид деятельности
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Проекты (портфолио) ----------
CREATE TABLE projects (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id      INT UNSIGNED NOT NULL,      -- компания, которая ведёт проект
  slug            VARCHAR(80)  NOT NULL UNIQUE,
  title           VARCHAR(200) NOT NULL,
  short_title     VARCHAR(80)  NULL,          -- для «хлебных крошек»: «Шелковый путь»
  title_zh        VARCHAR(100) NULL,
  category        ENUM('industrial','warehouse','residential') NOT NULL,
  status          ENUM('concept','design','construction','completed') NOT NULL DEFAULT 'design',
  location        VARCHAR(200) NOT NULL,      -- город идёт первым, до запятой
  area_ha         DECIMAL(8,2) NULL,
  investment_kzt  BIGINT UNSIGNED NULL,       -- в тенге
  period          VARCHAR(40)  NULL,
  summary         VARCHAR(255) NULL,          -- короткий текст для карточки на главной
  description     TEXT NULL,                  -- текст под заголовком на странице проекта
  cover_image     VARCHAR(255) NULL,
  is_featured     BOOLEAN NOT NULL DEFAULT FALSE,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_projects_company FOREIGN KEY (company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Фотографии проекта ----------
CREATE TABLE project_photos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  file        VARCHAR(255) NOT NULL,
  caption     VARCHAR(255) NULL,
  sort_order  SMALLINT NOT NULL DEFAULT 0,
  CONSTRAINT fk_photos_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Состав проекта (производства, объекты) ----------
CREATE TABLE project_features (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  sort_order  SMALLINT NOT NULL DEFAULT 0,
  CONSTRAINT fk_features_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Этапы проекта ----------
CREATE TABLE project_stages (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id  INT UNSIGNED NOT NULL,
  stage_date  DATE NULL,                      -- точная дата, если известна
  date_label  VARCHAR(40) NOT NULL,           -- как показывать: «28.05.2026», «IV кв. 2028»
  title       VARCHAR(200) NOT NULL,
  description VARCHAR(255) NULL,
  is_planned  BOOLEAN NOT NULL DEFAULT FALSE,
  sort_order  SMALLINT NOT NULL DEFAULT 0,
  CONSTRAINT fk_stages_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Новости ----------
CREATE TABLE news (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id    INT UNSIGNED NULL,
  published_at  DATE NOT NULL,
  title         VARCHAR(200) NOT NULL,
  summary       VARCHAR(255) NULL,
  CONSTRAINT fk_news_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
  INDEX idx_news_published (published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Услуги ----------
CREATE TABLE services (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(120) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  sort_order  SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Сотрудники (вход в панель) ----------
CREATE TABLE employees (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(120) NOT NULL,
  login          VARCHAR(60)  NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,       -- password_hash() в PHP, не открытый пароль
  role           ENUM('admin','manager') NOT NULL DEFAULT 'manager',
  is_active      BOOLEAN NOT NULL DEFAULT TRUE, -- уволенного сотрудника отключают, а не удаляют
  last_login_at  DATETIME NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Клиенты ----------
CREATE TABLE clients (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  phone       VARCHAR(30)  NOT NULL UNIQUE,   -- в одном формате: +7 (XXX) XXX-XX-XX
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Заявки с сайта ----------
CREATE TABLE requests (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id        INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  object_type      ENUM('Промышленный','Склад','Жилой дом','Другое') NOT NULL,
  contact_channel  ENUM('Звонок','WhatsApp','Telegram') NOT NULL DEFAULT 'Звонок',
  comment          VARCHAR(500) NULL,
  status           ENUM('new','in_progress','closed') NOT NULL DEFAULT 'new',
  employee_id      INT UNSIGNED NULL,         -- кто взял заявку в работу
  notified_at      DATETIME NULL,             -- когда ушло уведомление в Telegram (NULL — не ушло)
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_requests_client   FOREIGN KEY (client_id)   REFERENCES clients(id),
  CONSTRAINT fk_requests_service  FOREIGN KEY (service_id)  REFERENCES services(id),
  CONSTRAINT fk_requests_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL,
  INDEX idx_requests_status (status),
  INDEX idx_requests_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Ограничение частоты (защита от перебора паролей и спама) ----------
-- Служебная таблица: старые строки удаляются автоматически из PHP.
CREATE TABLE rate_limits (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action      VARCHAR(30) NOT NULL,           -- 'login_fail', 'request'
  ip          VARCHAR(45) NOT NULL,           -- IPv4 или IPv6
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rate (action, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- Данные
-- =====================================================================

-- Компании (реестр группы из Chinabuilder.pdf, стр. 13)
INSERT INTO companies (id, name, legal_form, bin, profile) VALUES
  (1, 'Hunan Kurbon Kazakhstan Co.',               'ЧК',  '250540900769', 'Столярные и плотницкие работы, строительство жилых зданий, грузовые автоперевозки'),
  (2, 'Central Asia Development Holding',          'ТОО', '260440022473', 'Инвестор и оператор индустриального города «Шелковый путь»'),
  (3, 'Melissa Ya (Мелисса-Я)',                    'ТОО', '191040017182', 'Строительство и эксплуатация складского комплекса и производственной базы'),
  (4, 'Shanghai Tower Commercial Management Co., Ltd.', 'ЧК', '251240901799', 'Девелопмент жилого комплекса Shanghai Tower'),
  (5, 'Kurbon System',                             'ТОО', '260140033478', 'Изготовление металлических дверей и окон'),
  (6, 'СТРОЙ МЕНЕДЖМЕНТ ГРУПП',                    'ТОО', '140940024027', 'Строительство трубопроводов');

-- Проекты
INSERT INTO projects (id, company_id, slug, title, short_title, title_zh, category, status, location, area_ha, investment_kzt, period, summary, description, cover_image, is_featured) VALUES
  (1, 2, 'silk-road', 'Индустриальный город «Шелковый путь»', '«Шелковый путь»', '丝绸之路工业城', 'industrial', 'design',
      'Косшы, индустриальная зона AQMOLA', 150.00, 345600000000, '2026–2035',
      'Косшы, индустриальная зона AQMOLA. Энергооборудование, машиностроение, логистика и дата-центр.',
      'Якорный проект индустриальной зоны AQMOLA в Косшы. Инвестор и оператор — ТОО «Central Asia Development Holding», учреждённое Hunan Kurbon Kazakhstan Co.',
      'assets/img/park.jpg', TRUE),
  (2, 3, 'warehouse-astana', 'Складской комплекс и производственная база', 'Складской комплекс', '仓储与生产基地', 'warehouse', 'design',
      'Астана, район Алматы', 5.00, 2000000000, NULL,
      NULL,
      'Инвестиционный контракт № KZ55VZA00359199 от 17.11.2025. Ввод оборудования запланирован на второе полугодие 2028 года.',
      'assets/img/warehouse.jpg', FALSE),
  (3, 4, 'shanghai-tower', 'Жилой комплекс Shanghai Tower', 'Shanghai Tower', '上海大厦住宅区', 'residential', 'concept',
      'Астана, район Сарайшық', 2.36, NULL, NULL,
      NULL,
      'Многоквартирный жилой комплекс со встроенными помещениями и паркингом на двух участках (1,36 га и 1,0 га).',
      'assets/img/residential.jpg', FALSE);

-- Фото проектов
INSERT INTO project_photos (project_id, file, caption, sort_order) VALUES
  (1, 'assets/img/map.jpg',       'Площадка на карте индустриальной зоны AQMOLA (Қосшы), лист целиком', 1),
  (1, 'assets/img/warehouse.jpg', 'Эскиз производственного корпуса, иллюстрация', 2),
  (1, 'assets/img/glass.jpg',     'Образцы профилей и остекления. Фото акимата Акмолинской области, 28.07.2026', 3),
  (1, 'assets/img/factory.jpg',   'Производство оконных конструкций, иллюстрация', 4),
  (3, 'assets/img/residential.jpg', 'Эскиз жилого комплекса, вид сверху', 1),
  (3, 'assets/img/street.jpg',    'Архитектурный образ жилого комплекса, концепция', 2);

-- Состав «Шелкового пути»
INSERT INTO project_features (project_id, title, description, sort_order) VALUES
  (1, 'Энергетическое оборудование', 'Завод компонентов ветроэнергетики и завод фотоэлектрических модулей.', 1),
  (1, 'Машиностроение',              'Сборка автомобилей, выпуск тракторов и комбайнов.', 2),
  (1, 'Фасады и мебель',             'Фасадные конструкции, витражи и мебельное производство.', 3),
  (1, 'Данные и логистика',          'Центр обработки данных, складской комплекс и логистический центр.', 4);

-- Этапы «Шелкового пути»
INSERT INTO project_stages (project_id, stage_date, date_label, title, description, is_planned, sort_order) VALUES
  (1, '2026-05-28', '28.05.2026',  'Проект допущен в индустриальную зону', 'Региональный координационный совет согласовал заявку.', FALSE, 1),
  (1, '2026-06-04', '04.06.2026',  'Договор участника зоны и субаренда участка', 'Подписаны с управляющей компанией Akmola Industry.', FALSE, 2),
  (1, '2026-06-30', '30.06.2026',  'Соглашение о проектировании инфраструктуры', 'Дороги, сети водо-, газо- и электроснабжения, очистные сооружения.', FALSE, 3),
  (1, NULL,         'IV кв. 2028', 'Первый этап (план)', 'Плановый ориентир по заключению совета.', TRUE, 4);

-- Новости
INSERT INTO news (project_id, published_at, title, summary) VALUES
  (1, '2026-07-28', 'Проект представлен на презентации индустриальной зоны AQMOLA', 'Акимат Акмолинской области показал инвестиционные проекты зоны в Косшы.'),
  (1, '2026-06-30', 'Подписано соглашение о проектировании инфраструктуры', 'Дороги, очистные сооружения, сети водо-, газо- и электроснабжения.'),
  (1, '2026-06-04', 'Заключены договор участника зоны и субаренда участка', 'Участок 150 га в индустриальной зоне, управляющая компания Akmola Industry.');

-- Услуги (названия совпадают с кнопками формы заявки на главной)
INSERT INTO services (id, title, description, sort_order) VALUES
  (1, 'Проектирование',               'Концепция, изыскания и рабочая документация для промышленных и жилых объектов.', 1),
  (2, 'Строительно-монтажные работы', 'Строительство жилых зданий, производственных корпусов и складов.', 2),
  (3, 'Фасады, окна и двери',         'Навесные фасады, витражи, металлические оконные и дверные конструкции.', 3),
  (4, 'Инженерные сети',              'Трубопроводы, водоснабжение, канализация и электроснабжение площадок.', 4);

-- Сотрудников здесь нет: пароль нельзя хранить открытым текстом.
-- Первого администратора создайте командой: php tools/create-employee.php
