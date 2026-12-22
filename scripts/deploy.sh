#!/usr/bin/env bash
# Actualiza el sitio en el servidor con lo último de GitHub.
# Uso (en el servidor):  cd /var/www/stylebyvale && ./scripts/deploy.sh
set -euo pipefail

cd "$(dirname "$0")/.."

echo "→ Descargando cambios de GitHub…"
git fetch --prune origin
git pull --ff-only origin main

echo "→ Revisando que las tablas estén al día (no borra nada)…"
php bin/install.php

echo "→ Ajustando permisos de las carpetas de subida…"
# Apache (www-data) puede crear archivos en uploads; el .htaccess de esa carpeta queda de solo lectura para él.
sudo chgrp -R www-data public/uploads
sudo find public/uploads -type d -exec chmod 2775 {} +
sudo find public/uploads -type f -exec chmod 644 {} +

echo "→ Recargando Apache…"
sudo systemctl reload apache2

echo "Listo."
