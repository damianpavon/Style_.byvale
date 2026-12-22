-- Style by Vale · esquema de base de datos
-- Compatible con MariaDB 10.5+ y MySQL 8. Codificación utf8mb4.
-- Se ejecuta con:  php bin/install.php   (o importando este archivo a mano)

SET NAMES utf8mb4;

-- Ajustes editables desde el panel (contacto, redes, mapa, reglas de agenda).
CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo: categoría > subcategoría (opcional) > servicio.
CREATE TABLE IF NOT EXISTS categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  nav_label   VARCHAR(40) NULL,
  slug        VARCHAR(140) NOT NULL,
  description TEXT NULL,
  image       VARCHAR(255) NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  active      TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subcategories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name        VARCHAR(120) NOT NULL,
  description TEXT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  active      TINYINT(1) NOT NULL DEFAULT 1,
  KEY idx_sub_category (category_id),
  CONSTRAINT fk_sub_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id    INT UNSIGNED NOT NULL,
  subcategory_id INT UNSIGNED NULL,
  name           VARCHAR(140) NOT NULL,
  description    TEXT NULL,
  price          INT UNSIGNED NULL,                 -- CLP sin decimales; NULL = "Consultar"
  duration_min   SMALLINT UNSIGNED NOT NULL DEFAULT 60, -- minutos que bloquea en la agenda
  image          VARCHAR(255) NULL,
  sort_order     INT NOT NULL DEFAULT 0,
  active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_services_category (category_id),
  KEY idx_services_sub (subcategory_id),
  CONSTRAINT fk_services_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE,
  CONSTRAINT fk_services_sub FOREIGN KEY (subcategory_id) REFERENCES subcategories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Profesionales y su agenda individual.
CREATE TABLE IF NOT EXISTS professionals (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(100) NOT NULL,
  headline         VARCHAR(150) NULL,               -- título o especialidad
  bio              TEXT NULL,
  experience_years SMALLINT UNSIGNED NULL,
  certifications   TEXT NULL,                       -- una por línea
  photo            VARCHAR(255) NULL,
  sort_order       INT NOT NULL DEFAULT 0,
  active           TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS professional_services (
  professional_id INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED NOT NULL,
  PRIMARY KEY (professional_id, service_id),
  CONSTRAINT fk_ps_professional FOREIGN KEY (professional_id) REFERENCES professionals (id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horario semanal: una fila por día (1 = lunes ... 7 = domingo), con colación opcional.
CREATE TABLE IF NOT EXISTS professional_schedules (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  professional_id INT UNSIGNED NOT NULL,
  weekday         TINYINT UNSIGNED NOT NULL,
  start_time      TIME NOT NULL,
  end_time        TIME NOT NULL,
  break_start     TIME NULL,
  break_end       TIME NULL,
  UNIQUE KEY uq_schedule_day (professional_id, weekday),
  CONSTRAINT fk_schedule_professional FOREIGN KEY (professional_id) REFERENCES professionals (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Días libres, vacaciones o licencias (días completos).
CREATE TABLE IF NOT EXISTS professional_time_off (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  professional_id INT UNSIGNED NOT NULL,
  date_from       DATE NOT NULL,
  date_to         DATE NOT NULL,
  reason          VARCHAR(150) NULL,
  KEY idx_timeoff_prof (professional_id, date_from),
  CONSTRAINT fk_timeoff_professional FOREIGN KEY (professional_id) REFERENCES professionals (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuarios del panel: 'admin' ve todo, 'professional' solo su agenda y su perfil.
CREATE TABLE IF NOT EXISTS users (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  role            VARCHAR(20) NOT NULL DEFAULT 'admin',
  professional_id INT UNSIGNED NULL,
  active          TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at   DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT fk_users_professional FOREIGN KEY (professional_id) REFERENCES professionals (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Citas. El cliente no crea cuenta: se guardan sus datos de contacto en la cita.
-- Estados: pending, confirmed, cancelled, completed, no_show
CREATE TABLE IF NOT EXISTS appointments (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(12) NOT NULL,
  professional_id INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED NOT NULL,
  client_name     VARCHAR(100) NOT NULL,
  client_email    VARCHAR(150) NULL,
  client_phone    VARCHAR(30) NOT NULL,
  notes           TEXT NULL,
  starts_at       DATETIME NOT NULL,
  ends_at         DATETIME NOT NULL,
  status          VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NULL,
  UNIQUE KEY uq_appointments_code (code),
  KEY idx_appt_prof_start (professional_id, starts_at),
  KEY idx_appt_status (status, starts_at),
  CONSTRAINT fk_appt_professional FOREIGN KEY (professional_id) REFERENCES professionals (id) ON DELETE RESTRICT,
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reseñas: siempre ligadas a la profesional que atendió. Se publican al aprobarlas.
-- Estados: pending, approved, rejected
CREATE TABLE IF NOT EXISTS reviews (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  professional_id INT UNSIGNED NOT NULL,
  service_id      INT UNSIGNED NULL,
  author_name     VARCHAR(80) NOT NULL,
  rating          TINYINT UNSIGNED NOT NULL,
  body            TEXT NOT NULL,
  status          VARCHAR(20) NOT NULL DEFAULT 'pending',
  ip_hash         CHAR(64) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_reviews_status (status, created_at),
  KEY idx_reviews_prof (professional_id, status),
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_reviews_professional FOREIGN KEY (professional_id) REFERENCES professionals (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_media (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  review_id  INT UNSIGNED NOT NULL,
  type       VARCHAR(10) NOT NULL,                  -- image | video
  path       VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_media_review (review_id),
  CONSTRAINT fk_media_review FOREIGN KEY (review_id) REFERENCES reviews (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Carrusel de redes: portada + enlace a la publicación, cargados desde el panel.
CREATE TABLE IF NOT EXISTS carousel_items (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  platform   VARCHAR(20) NOT NULL DEFAULT 'instagram',
  title      VARCHAR(150) NULL,
  image      VARCHAR(255) NOT NULL,
  link_url   VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active     TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intentos fallidos de inicio de sesión (limita fuerza bruta por IP).
CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip           VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  KEY idx_login_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
