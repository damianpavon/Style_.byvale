# Subir Style by Vale a AWS, paso a paso

Esta guía deja el sitio funcionando en **un servidor EC2 de AWS** (Ubuntu 24.04 + Apache + PHP 8.3 + MariaDB), con HTTPS y tu propio dominio. Es la forma más simple para este proyecto: es un solo servidor, no hay que cambiar nada del código, y las fotos y videos de las opiniones se guardan en el mismo disco.

Tiempo estimado: 1 a 2 horas la primera vez. Los comandos se copian y pegan; lo que debes cambiar está en `MAYÚSCULAS`.

## Antes de empezar

Necesitas:

- Una cuenta de AWS con tarjeta. Si es nueva, AWS entrega créditos de bienvenida (al escribir esta guía: USD 100 al registrarte y hasta USD 100 más al probar servicios, por hasta 6 meses o hasta que se acaben). Las condiciones cambian, así que revisa la página oficial: https://aws.amazon.com/free/
- El proyecto ya subido a GitHub (paso 1).
- Un dominio, por ejemplo `stylebyvale.cl` (NIC Chile o cualquier registrador). Se puede probar el sitio sin dominio, pero **no uses el panel de administrador por HTTP** (sin candado): la clave viajaría sin cifrar. El HTTPS gratuito de Let's Encrypt necesita un dominio.

---

## Paso 1. Subir el proyecto a GitHub

Desde la carpeta del proyecto en tu computador:

```bash
git remote add origin https://github.com/damianpavon/Style_.byvale.git
git branch -M main
git push -u origin main
```

Si ya existe un `origin`, usa `git remote set-url origin https://github.com/damianpavon/Style_.byvale.git`. GitHub pedirá tu usuario y un *token de acceso personal* como contraseña (Settings → Developer settings → Personal access tokens), o inicia sesión con GitHub Desktop / `gh auth login`.

El archivo `.env` (claves) **no se sube**: está en `.gitignore`.

## Paso 2. Poner una alerta de gasto

En la consola de AWS: **Billing and Cost Management → Budgets → Create budget → Monthly cost budget**. Define un monto (por ejemplo USD 15) y tu correo para que te avise al llegar al 80 %. Hazlo antes de crear nada.

## Paso 3. Crear el servidor (EC2)

1. En la consola entra a **EC2** y elige arriba a la derecha la región. `sa-east-1 (São Paulo)` es la más cercana a Chile; `us-east-1` suele ser más barata. Cualquiera sirve.
2. **Instances → Launch instances**.
3. Completa:
   - **Name:** `stylebyvale`
   - **AMI:** *Ubuntu Server 24.04 LTS* (64-bit x86)
   - **Instance type:** `t3.micro` (1 GB de RAM, suficiente para empezar). Si ves la etiqueta *Free tier eligible* en `t3.small`, ese tamaño es más holgado. Revisa en la página de precios cuánto cuesta cada uno.
   - **Key pair:** *Create new key pair* → nombre `stylebyvale`, tipo RSA, formato `.pem`. Se descarga un archivo: **guárdalo bien, no se puede volver a bajar**.
   - **Network settings → Edit → Create security group** con estas reglas de entrada:
     | Tipo | Puerto | Origen |
     |---|---|---|
     | SSH | 22 | **My IP** (solo tu conexión) |
     | HTTP | 80 | Anywhere (0.0.0.0/0) |
     | HTTPS | 443 | Anywhere (0.0.0.0/0) |
   - **Storage:** 20 GiB `gp3`.
4. **Launch instance**.

No abras el puerto 3306 (base de datos): MariaDB solo se usa desde el mismo servidor.

## Paso 4. Reservar una IP fija (Elastic IP)

Sin esto, la IP del servidor cambia cada vez que se detiene y el dominio dejaría de funcionar.

1. EC2 → **Elastic IPs → Allocate Elastic IP address → Allocate**.
2. Selecciónala → **Actions → Associate Elastic IP address** → elige la instancia `stylebyvale` → **Associate**.

AWS cobra por las direcciones IPv4 públicas; mira la tarifa vigente en la página de precios de Amazon VPC. **Si borras el servidor, libera también la Elastic IP** (Release), o seguirá cobrando.

## Paso 5. Conectarte al servidor

Desde tu computador (Windows 10/11 ya trae `ssh` en PowerShell; Mac y Linux en la Terminal):

```bash
chmod 400 stylebyvale.pem        # solo Mac/Linux
ssh -i stylebyvale.pem ubuntu@TU_IP_ELASTICA
```

Responde `yes` la primera vez. Si prefieres el navegador: EC2 → selecciona la instancia → **Connect → EC2 Instance Connect → Connect**.

Desde aquí, todos los comandos se escriben **dentro del servidor**.

## Paso 6. Instalar lo necesario

```bash
sudo apt update && sudo apt -y upgrade
sudo apt -y install apache2 libapache2-mod-php8.3 php8.3-cli php8.3-mysql php8.3-mbstring mariadb-server git unzip
sudo a2enmod rewrite headers expires
```

Con 1 GB de memoria conviene agregar un poco de *swap* para que nada se caiga en un momento de mucho uso:

```bash
sudo fallocate -l 1G /swapfile && sudo chmod 600 /swapfile
sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

## Paso 7. Crear la base de datos

```bash
sudo mariadb-secure-installation
```
Cuando pida la contraseña actual de root, presiona `Enter` (no tiene). Si pregunta por cambiar a *unix_socket* o por cambiar la contraseña de root, responde `n` (ya entras con `sudo mariadb`). En las demás preguntas (usuarios anónimos, acceso remoto de root, base de prueba, recargar privilegios) responde `Y`. Luego:

```bash
sudo mariadb
```
y dentro pega, cambiando la clave por una larga y única:

```sql
CREATE DATABASE stylebyvale CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'stylebyvale'@'localhost' IDENTIFIED BY 'CLAVE_LARGA_DE_LA_BASE';
GRANT ALL PRIVILEGES ON stylebyvale.* TO 'stylebyvale'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## Paso 8. Descargar el código

```bash
sudo mkdir -p /var/www/stylebyvale && sudo chown ubuntu:ubuntu /var/www/stylebyvale
git clone https://github.com/damianpavon/Style_.byvale.git /var/www/stylebyvale
cd /var/www/stylebyvale
```

**Si el repositorio es privado**, el servidor necesita permiso para leerlo:

```bash
ssh-keygen -t ed25519 -C "servidor-stylebyvale" -f ~/.ssh/id_github -N ""
cat ~/.ssh/id_github.pub
```
Copia la línea que aparece y pégala en GitHub → repositorio → **Settings → Deploy keys → Add deploy key** (sin marcar "write access"). Después:

```bash
printf 'Host github.com\n  IdentityFile ~/.ssh/id_github\n' >> ~/.ssh/config
git clone git@github.com:damianpavon/Style_.byvale.git /var/www/stylebyvale
```

## Paso 9. Configurar las claves (.env)

```bash
cd /var/www/stylebyvale
cp .env.example .env
openssl rand -hex 32          # copia el resultado: será el APP_KEY
nano .env
```

Deja así estas líneas (guarda con `Ctrl+O`, `Enter`, sal con `Ctrl+X`):

```
APP_ENV=production
APP_TIMEZONE=America/Santiago
APP_KEY=EL_TEXTO_QUE_GENERASTE
TRUST_PROXY=0
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=stylebyvale
DB_USER=stylebyvale
DB_PASS=CLAVE_LARGA_DE_LA_BASE
```

Y protege el archivo para que solo lo lea Apache:

```bash
sudo chgrp www-data .env && sudo chmod 640 .env
```

## Paso 10. Crear las tablas y tu usuario administrador

```bash
php bin/install.php --seed
 php bin/create-admin.php "Vale" "tucorreo@ejemplo.cl" "UNA_CLAVE_DE_10_O_MAS_CARACTERES"
```
(Deja un espacio antes del segundo comando: así no queda guardado en el historial de la terminal.)

`--seed` carga el catálogo inicial (categorías, servicios y a "Vale" como primera profesional). Es seguro repetir `install.php`: no borra datos.

## Paso 11. Configurar PHP y Apache

```bash
cd /var/www/stylebyvale

# Límites de subida y ajustes de PHP
sudo cp deploy/php-stylebyvale.ini /etc/php/8.3/apache2/conf.d/90-stylebyvale.ini

# Permisos de la carpeta donde se guardan fotos y videos
sudo chgrp -R www-data public/uploads
sudo find public/uploads -type d -exec chmod 2775 {} +
sudo find public/uploads -type f -exec chmod 644 {} +

# Sitio de Apache
sudo cp deploy/apache-vhost.conf /etc/apache2/sites-available/stylebyvale.conf
sudo nano /etc/apache2/sites-available/stylebyvale.conf   # cambia tu-dominio.cl por tu dominio
sudo a2dissite 000-default
sudo a2ensite stylebyvale
sudo apache2ctl configtest          # debe decir "Syntax OK"
sudo systemctl restart apache2
```

Sin dominio todavía: borra las líneas `ServerName` y `ServerAlias` del archivo.

## Paso 12. Probar con la IP

Abre `http://TU_IP_ELASTICA` en el navegador: debe verse el sitio. Entra a `http://TU_IP_ELASTICA/admin/login.php` solo para comprobar que carga (no inicies sesión real hasta tener HTTPS).

Si ves la página de Apache por defecto, falta `sudo a2dissite 000-default && sudo systemctl reload apache2`. Si ves un error, mira el [apartado de problemas frecuentes](#problemas-frecuentes).

## Paso 13. Dominio y HTTPS (candado)

1. En tu registrador (o en Route 53) crea dos registros **A** que apunten a la Elastic IP: `tu-dominio.cl` y `www.tu-dominio.cl`.
2. Espera a que propague (de minutos a unas horas). Comprueba con `ping tu-dominio.cl`: debe mostrar tu IP.
3. En el servidor:

```bash
sudo apt -y install certbot python3-certbot-apache
sudo certbot --apache -d tu-dominio.cl -d www.tu-dominio.cl
```
Elige redirigir todo el tráfico a HTTPS cuando lo pregunte. El certificado se renueva solo; compruébalo una vez con:

```bash
sudo certbot renew --dry-run
```

Ahora sí: entra a `https://tu-dominio.cl/admin/login.php` con el correo y la clave del paso 10.

## Paso 14. Completar el sitio desde el panel

Antes de publicarlo a tus clientas, revisa todo lo que quedó como dato de ejemplo (ver el listado completo en el [README](README.md#datos-de-ejemplo-que-debes-revisar)):

- **Servicios:** precios (hoy dicen "Consultar") y duraciones reales de cada tratamiento. La duración es la que bloquea la agenda.
- **Profesionales:** foto, títulos y experiencia de Vale; crea a las demás profesionales con su horario, colación y servicios. Puedes darles un usuario propio para que vean solo su agenda.
- **Ajustes:** dirección escrita, horario de atención, texto sobre reservas.
- **Carrusel de redes:** sube las portadas y pega el enlace de cada publicación.
- Haz **una reserva de prueba** desde el sitio y confírmala en el panel; deja **una opinión de prueba** con foto y apruébala.

## Paso 15. Actualizar el sitio cuando cambie el código

Cada vez que subas cambios a GitHub, en el servidor:

```bash
cd /var/www/stylebyvale && ./scripts/deploy.sh
```

Descarga lo nuevo, revisa las tablas, arregla permisos y recarga Apache.

**Opcional: desplegar con un clic desde GitHub.** El archivo `.github/workflows/deploy.yml` ejecuta ese mismo script desde la pestaña *Actions → Desplegar a AWS → Run workflow* (no corre solo). Necesita cuatro *secrets* en GitHub (Settings → Secrets and variables → Actions):

| Secret | Qué poner |
|---|---|
| `EC2_HOST` | La Elastic IP o el dominio |
| `EC2_USER` | `ubuntu` |
| `EC2_SSH_KEY` | El contenido completo del archivo `.pem` |
| `EC2_KNOWN_HOST` | La salida de `echo "TU_IP_ELASTICA $(cat /etc/ssh/ssh_host_ed25519_key.pub)"` ejecutado en el servidor |

Para que funcione, el puerto 22 del grupo de seguridad debe aceptar las conexiones de GitHub, que no tienen una IP fija. Si no quieres abrirlo al mundo, usa el comando manual de arriba.

## Respaldos (no te saltes este paso)

Las citas, opiniones y fotos viven solo en este servidor. Respaldo diario de la base y de las fotos, con borrado automático a los 14 días:

```bash
sudo mkdir -p /var/backups/stylebyvale
sudo crontab -e
```
y agrega al final:

```
30 3 * * * mysqldump --single-transaction stylebyvale | gzip > /var/backups/stylebyvale/db-$(date +\%F).sql.gz
40 3 * * * tar -czf /var/backups/stylebyvale/uploads-$(date +\%F).tar.gz -C /var/www/stylebyvale/public uploads
50 3 * * * find /var/backups/stylebyvale -type f -mtime +14 -delete
```

Esto protege contra errores, pero está en el mismo disco. Para protegerte también si el servidor falla, programa **snapshots del volumen** en EC2 → *Elastic Block Store → Lifecycle Manager*, o copia esa carpeta a otro lugar de vez en cuando.

## Checklist antes de publicar

- [ ] El sitio abre por `https://` y el candado aparece
- [ ] `http://` redirige a `https://`
- [ ] Iniciaste sesión en el panel y cambiaste la clave si usaste una provisoria (Mi cuenta)
- [ ] Precios, duraciones, horarios y dirección reales cargados
- [ ] Reserva de prueba hecha, confirmada y luego cancelada desde el panel
- [ ] Opinión de prueba con foto y video subida, aprobada y luego eliminada
- [ ] Alerta de gasto creada (paso 2) y respaldos programados
- [ ] El puerto 22 del grupo de seguridad solo acepta tu IP

## Problemas frecuentes

| Síntoma | Qué revisar |
|---|---|
| Error 500 o página en blanco | `sudo tail -n 50 /var/log/apache2/stylebyvale-error.log` |
| `could not find driver` | Falta `php8.3-mysql`: `sudo apt -y install php8.3-mysql && sudo systemctl restart apache2` |
| `Access denied for user` | Clave o usuario distintos entre `.env` y el paso 7 |
| Muestra "Apache2 Ubuntu Default Page" | `sudo a2dissite 000-default && sudo systemctl reload apache2` |
| Las fotos no se suben | Permisos de `public/uploads` (paso 11) y los límites de `php-stylebyvale.ini` |
| Un video grande falla | El límite es 15 MB por video y 5 MB por foto; el servidor acepta hasta 40 MB por envío |
| El sitio dejó de responder | EC2 → ¿la instancia sigue *running*? ¿Cambió la IP (falta la Elastic IP)? |
| El dominio no abre | Los registros A del paso 13 y que el puerto 80/443 estén abiertos |

## Más adelante (si el sitio crece)

Todo funciona hoy en un solo servidor. Si algún día necesitas más capacidad, los siguientes pasos serían mover la base a **Amazon RDS** y las fotos/videos a **S3 + CloudFront**. Eso sí requiere cambios en el código (las subidas hoy se guardan en el disco del servidor, en `public/uploads`), así que no lo hagas hasta que haga falta.

## Detener o borrar todo

Detener la instancia (*Instance state → Stop*) pausa el cobro del cómputo, pero el disco y la Elastic IP siguen cobrándose. Para eliminar todo: *Terminate instance*, luego **Release** de la Elastic IP, y borra los snapshots que hayas creado.
