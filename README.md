# Style by Vale

Sitio web y panel de administración del centro de estética **Style by Vale** (La Serena).

- **Sitio público:** catálogo de servicios por categoría, opiniones con fotos y video, perfiles del equipo con su calificación, redes sociales con carrusel, reserva de horas por profesional y contacto con mapa y WhatsApp.
- **Panel privado** (`/admin`): citas, catálogo, profesionales, opiniones, carrusel y ajustes.

Estilo visual neutro y minimalista (beige, hueso, arena, topo, gris cálido y un solo acento salvia). Tipografías Fraunces y Albert Sans.

## Tecnología

PHP 8.3 + MariaDB/MySQL + HTML, CSS y JavaScript sin frameworks. No hay que compilar nada ni instalar librerías con Composer o npm.

| Capa | Dónde está |
|---|---|
| Páginas públicas | `public/index.php` + `views/site/*.php` |
| API de reservas y opiniones | `public/api/` |
| Panel de administrador | `public/admin/` |
| Lógica (agenda, reservas, opiniones) | `src/Services/` |
| Consultas a la base de datos | `src/Repositories/` |
| Núcleo (base de datos, sesión, CSRF, subidas, login) | `src/Core/` |
| Base de datos | `database/schema.sql` y `database/seed.sql` |
| Despliegue | `deploy/`, `scripts/deploy.sh`, `.github/workflows/deploy.yml` |

Solo `public/` es accesible desde internet; el código, el `.env` y la base quedan fuera.

```
Style_.byvale/
├── bin/               install.php (crea tablas) · create-admin.php (crea el usuario administrador)
├── database/          schema.sql · seed.sql (catálogo inicial)
├── deploy/            configuración de Apache y PHP para el servidor
├── public/            ← única carpeta pública (DocumentRoot)
│   ├── index.php      sitio
│   ├── api/           availability.php · book.php · review.php
│   ├── admin/         login, citas, categorías, servicios, profesionales, opiniones, carrusel, ajustes
│   ├── assets/        css · js · img
│   └── uploads/       fotos y videos subidos (no se guardan en git)
├── scripts/deploy.sh  actualiza el servidor
├── src/               Core · Repositories · Services · helpers
├── tests/run.php      pruebas de la agenda
└── views/site/        secciones del sitio (nav, hero, services, reviews, team, social, booking, contact)
```

## Base de datos

`categories → subcategories → services` forman el catálogo. `professionals` tiene su horario semanal (`professional_schedules`, con colación), días libres (`professional_time_off`) y los servicios que realiza (`professional_services`). `appointments` guarda cada cita con inicio y término calculados desde la duración del servicio. `reviews` y `review_media` guardan las opiniones, siempre ligadas a la profesional que atendió. `users` son los accesos al panel, `carousel_items` el carrusel de redes y `settings` los datos editables (WhatsApp, redes, mapa, reglas de agenda).

## Cómo funciona la agenda

Cada profesional tiene su propia agenda. Las horas disponibles se calculan con su horario del día, su colación, sus días libres, las citas pendientes o confirmadas que ya tiene y la **duración del servicio elegido** (una cita de 90 minutos no se puede poner justo antes de la colación). Parámetros editables en *Ajustes*: intervalo entre horas (30 min), aviso mínimo (3 h) y días hacia adelante (45).

La reserva se hace en una transacción que bloquea a la profesional, así que dos personas no pueden tomar la misma hora. Queda **pendiente** hasta que alguien del equipo la confirma en el panel; al terminar, la clienta recibe un mensaje de WhatsApp ya escrito con su código de reserva. Se paga en el local.

## Datos de ejemplo que debes revisar

Para dejar el sitio funcionando, cargué valores provisorios. **Cámbialos desde el panel antes de publicar:**

- **Precios:** todos en blanco; el sitio muestra "Consultar".
- **Duraciones:** 60 min por defecto; softgel 90, presoterapia 45, limpiezas faciales 60/75/90 y extensiones de pestañas 120. Son estimaciones.
- **Profesional "Vale":** sin foto, títulos ni experiencia, con horario de ejemplo lunes a sábado 10:00–19:00 y colación 14:00–15:00.
- **Horario del pie de página:** "Lunes a sábado, de 10:00 a 19:00" (texto informativo).
- **Dirección escrita:** vacía (no se muestra). El mapa usa las coordenadas -29.878889, -71.239194.
- **Carrusel de redes:** vacío hasta que subas portadas y enlaces.
- **Tratamiento reductivo:** quedó como 7 ítems independientes (Papada, Brazos, Abdomen y cintura, Piernas, Anticelulítico, Levantamiento de glúteos y de senos); "Abdomen y cintura" aclara que incluye espalda alta y baja. Reordénalos o renómbralos en *Servicios* como los ofrece Vale.

## Decisiones tomadas

Como la solicitud dejó varios puntos abiertos, usé estos valores. Todos se pueden cambiar:

- Pago presencial, sin abono en línea.
- Sin cuentas de clientes: basta nombre, teléfono y correo.
- Opiniones: se publican solo después de que las apruebas. Hasta 4 fotos (5 MB c/u) y 1 video (15 MB; mp4, webm o mov). Máximo 3 opiniones por hora desde la misma conexión.
- Dos roles en el panel: **administradora** (todo) y **profesional** (solo su agenda y su perfil).
- El carrusel se alimenta desde el panel (portada + enlace), sin APIs de Instagram ni TikTok.

## Seguridad incluida

Contraseñas con `password_hash`; límite de intentos de inicio de sesión (8 en 15 minutos por IP); tokens CSRF en todos los formularios; campo trampa contra bots; consultas preparadas; subidas validadas por contenido real (no por extensión), con nombre aleatorio y sin ejecución de código en `uploads/`; las IP de las opiniones se guardan solo como huella anónima.

## Probar en tu computador

Necesitas PHP 8.3 con `pdo_mysql` (o `pdo_sqlite` para probar sin instalar MariaDB) y `mbstring`.

```bash
cp .env.example .env
# en .env, para probar sin MariaDB:
#   APP_ENV=local
#   DB_DRIVER=sqlite
#   DB_SQLITE_PATH=storage/dev.sqlite
php bin/install.php --seed
php bin/create-admin.php "Vale" "vale@ejemplo.cl" "una-clave-de-10-o-mas"
php -S 127.0.0.1:8000 -t public
```

Abre http://127.0.0.1:8000 y http://127.0.0.1:8000/admin/login.php. Pruebas de la agenda (usan una base temporal, no la tuya): `php tests/run.php`.

SQLite es solo para desarrollo; en el servidor se usa MariaDB.

## Publicar en AWS

Guía completa, paso a paso, en [DEPLOY_AWS.md](DEPLOY_AWS.md).

## Uso del panel

| Sección | Para qué |
|---|---|
| Agenda | Ver citas por fecha o profesional; confirmar, reagendar, cancelar, marcar como realizada o no asistió; registrar una cita manual |
| Categorías / Servicios | Crear, editar y borrar categorías, subcategorías y servicios (nombre, descripción, precio, duración, imagen) |
| Profesionales | Perfil con foto, títulos y experiencia; servicios que realiza; horario semanal con colación; días libres; acceso al panel |
| Opiniones | Aprobar, rechazar o eliminar opiniones y quitar fotos o videos puntuales |
| Carrusel de redes | Portadas y enlaces de publicaciones destacadas |
| Ajustes | WhatsApp, redes, dirección, horario, mapa y reglas de reserva |
