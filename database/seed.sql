-- Style by Vale · datos iniciales
-- IMPORTANTE: precios, duraciones y horario son valores de partida.
-- Ajústalos desde el panel (Servicios y Profesionales) antes de publicar.

INSERT INTO settings (setting_key, setting_value) VALUES
  ('site_name', 'Style by Vale'),
  ('tagline', 'Centro de estética'),
  ('hero_text', 'Uñas, cuerpo, rostro y mirada en un espacio tranquilo, pensado para que salgas sintiéndote bien.'),
  ('whatsapp', '56968541944'),
  ('whatsapp_display', '+56 9 6854 1944'),
  ('instagram_url', 'https://www.instagram.com/style_.byvale/'),
  ('tiktok_url', 'https://www.tiktok.com/@style_.byvale?lang=es'),
  ('map_lat', '-29.878889'),
  ('map_lng', '-71.239194'),
  ('address', ''),
  ('opening_hours', 'Lunes a sábado, de 10:00 a 19:00'),
  ('booking_note', 'Elige servicio, profesional y hora. Tu reserva queda pendiente hasta que el equipo la confirme por WhatsApp. El pago se realiza en el local.'),
  ('slot_interval', '30'),
  ('min_notice_hours', '3'),
  ('max_days_ahead', '45');

INSERT INTO categories (id, name, nav_label, slug, description, sort_order, active) VALUES
  (1, 'Uñas', 'Uñas', 'unas', 'Manicure y pedicure con acabados prolijos y duraderos.', 1, 1),
  (2, 'Tratamientos corporales', 'Corporales', 'corporales', 'Masajes, presoterapia, tratamientos reductivos y cuidados post operatorios.', 2, 1),
  (3, 'Tratamientos faciales', 'Faciales', 'faciales', 'Limpiezas faciales según lo que necesite tu piel.', 3, 1),
  (4, 'Mirada y pestañas', 'Mirada', 'mirada', 'Lifting y extensiones para una mirada definida y natural.', 4, 1);

INSERT INTO subcategories (id, category_id, name, description, sort_order, active) VALUES
  (1, 2, 'Masajes', NULL, 1, 1),
  (2, 2, 'Tratamiento reductivo', 'Trabajo localizado por zona. Se puede combinar con presoterapia.', 2, 1),
  (3, 2, 'Post operatorio', NULL, 3, 1);

-- Uñas
INSERT INTO services (id, category_id, subcategory_id, name, description, price, duration_min, sort_order, active) VALUES
  (1, 1, NULL, 'Manicure permanente', 'Esmaltado semipermanente de larga duración.', NULL, 60, 1, 1),
  (2, 1, NULL, 'Pedicure', 'Cuidado completo de pies y uñas.', NULL, 60, 2, 1),
  (3, 1, NULL, 'Softgel', 'Extensión de uñas con gel flexible.', NULL, 90, 3, 1),
-- Corporales (sin subcategoría)
  (4, 2, NULL, 'Presoterapia', 'Drenaje por compresión para piernas cansadas y retención de líquidos.', NULL, 45, 1, 1),
-- Corporales > Masajes
  (5, 2, 1, 'Masaje relajante', 'Movimientos suaves para soltar la tensión del día.', NULL, 60, 1, 1),
  (6, 2, 1, 'Masaje descontracturante', 'Trabajo profundo en zonas con contracturas.', NULL, 60, 2, 1),
-- Corporales > Tratamiento reductivo
  (7, 2, 2, 'Papada', NULL, NULL, 60, 1, 1),
  (8, 2, 2, 'Brazos', NULL, NULL, 60, 2, 1),
  (9, 2, 2, 'Abdomen y cintura', 'Incluye espalda alta y espalda baja.', NULL, 60, 3, 1),
  (10, 2, 2, 'Piernas', NULL, NULL, 60, 4, 1),
  (11, 2, 2, 'Anticelulítico', NULL, NULL, 60, 5, 1),
  (12, 2, 2, 'Levantamiento de glúteos', NULL, NULL, 60, 6, 1),
  (13, 2, 2, 'Levantamiento de senos', NULL, NULL, 60, 7, 1),
-- Corporales > Post operatorio
  (14, 2, 3, 'Drenaje linfático', NULL, NULL, 60, 1, 1),
  (15, 2, 3, 'Post embarazo', NULL, NULL, 60, 2, 1),
-- Faciales
  (16, 3, NULL, 'Limpieza facial básica', NULL, NULL, 60, 1, 1),
  (17, 3, NULL, 'Limpieza facial profunda', NULL, NULL, 75, 2, 1),
  (18, 3, NULL, 'Limpieza facial profesional', NULL, NULL, 90, 3, 1),
-- Mirada
  (19, 4, NULL, 'Lifting de pestañas', NULL, NULL, 60, 1, 1),
  (20, 4, NULL, 'Extensiones de pestañas', NULL, NULL, 120, 2, 1);

-- Primera profesional (edítala o reemplázala desde el panel).
INSERT INTO professionals (id, name, sort_order, active) VALUES
  (1, 'Vale', 1, 1);

INSERT INTO professional_services (professional_id, service_id)
  SELECT 1, id FROM services;

-- Lunes a sábado, 10:00 a 19:00, colación de 14:00 a 15:00.
INSERT INTO professional_schedules (professional_id, weekday, start_time, end_time, break_start, break_end) VALUES
  (1, 1, '10:00:00', '19:00:00', '14:00:00', '15:00:00'),
  (1, 2, '10:00:00', '19:00:00', '14:00:00', '15:00:00'),
  (1, 3, '10:00:00', '19:00:00', '14:00:00', '15:00:00'),
  (1, 4, '10:00:00', '19:00:00', '14:00:00', '15:00:00'),
  (1, 5, '10:00:00', '19:00:00', '14:00:00', '15:00:00'),
  (1, 6, '10:00:00', '19:00:00', '14:00:00', '15:00:00');
