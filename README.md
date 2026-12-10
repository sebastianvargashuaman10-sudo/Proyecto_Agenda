# Memento — Agenda personal

Memento es una agenda personal desarrollada con Laravel 12, PHP 8.2+ y MySQL/MariaDB. Permite organizar tareas y eventos, consultar el día, navegar por calendario, administrar preferencias y autenticarse con correo o Google OAuth.

## Requisitos
- PHP 8.2+ y extensiones habituales de Laravel, especialmente pdo_mysql, mbstring, openssl, xml y fileinfo.
- Composer 2.
- XAMPP con Apache y MySQL/MariaDB.
- Node.js/npm solo si vas a compilar los recursos Vite auxiliares.

## Instalación en XAMPP (Windows)
1. Copia el repositorio en C:\\xampp\\htdocs\\memento.
2. En phpMyAdmin crea la base de datos `memento` con cotejamiento `utf8mb4_unicode_ci`.
3. Abre PowerShell en la carpeta del proyecto y ejecuta:
```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```
4. Configura `.env`: APP_URL=http://localhost:8000 y los parámetros DB_* de tu MySQL local.
5. Ejecuta `php artisan migrate --seed`.
6. Inicia `php artisan serve` y abre http://localhost:8000.

El seeder crea una cuenta de demostración en local/testing: `demo@memento.test` / `Demo12345`. Incluye tareas y eventos para recorrer la interfaz. No uses esa contraseña en producción. El seeder no borra ni crea datos demo en producción salvo que habilites explícitamente APP_DEMO_SEED_ENABLED=true.

Si utilizas Apache directamente, configura el DocumentRoot en la carpeta `public/`; nunca expongas la raíz del repositorio.

## Google OAuth (Google Cloud)
1. Crea un proyecto en Google Cloud Console y configura la pantalla de consentimiento OAuth.
2. Mientras la app esté en modo de prueba, agrega tu cuenta como usuario de prueba.
3. Crea credenciales OAuth 2.0 de tipo Aplicación web.
4. Agrega esta URI autorizada de redireccionamiento: `http://localhost:8000/auth/google/callback`.
5. Coloca las credenciales en tu `.env` local:
```dotenv
GOOGLE_CLIENT_ID=tu-client-id
GOOGLE_CLIENT_SECRET=tu-client-secret
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```
6. Ejecuta `php artisan config:clear` y reinicia el servidor.

El login con Google utiliza OAuth mediante Laravel Socialite; no requiere descargar una clave JSON de cuenta de servicio. Nunca publiques el secreto OAuth ni tu archivo `.env`. Para producción registra también la URL HTTPS real en Google Cloud.

## Correo y recuperación de contraseña
Por defecto `MAIL_MAILER=log`: los mensajes se escriben en `storage/logs/laravel.log`, útil para probar recuperación sin enviar correo real.

Para Gmail SMTP, activa la verificación en dos pasos, genera una contraseña de aplicación y configura localmente:
```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu-cuenta@gmail.com
MAIL_PASSWORD=tu-contrasena-de-aplicacion
MAIL_FROM_ADDRESS=tu-cuenta@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```
Después ejecuta `php artisan config:clear`. No uses tu contraseña normal de Gmail ni guardes credenciales en Git.

## Pruebas y aislamiento
La configuración predeterminada de PHPUnit usa SQLite en memoria para que `RefreshDatabase` no afecte tu base de trabajo. Las pruebas que llaman procedimientos almacenados se omiten en SQLite y requieren MySQL/MariaDB.

```powershell
php artisan test
vendor/bin/pint --test
```

Para ejecutar todas las pruebas, incluida la agenda, usa una base MySQL exclusiva llamada `memento_test`. Nunca apuntes las pruebas a la base que contiene tus datos reales.

El workflow de CI está configurado para ejecutar la suite sobre MySQL 8 y verificar los procedimientos almacenados y las rutas de integración.

## Estructura principal
- `app/Http/Controllers/`: controladores HTTP.
- `app/Http/Requests/`: validación de entradas.
- `app/Models/`: modelos Eloquent.
- `database/migrations/`: esquema y procedimientos almacenados.
- `database/seeders/`: datos de demostración.
- `resources/views/`: vistas Blade.
- `public/css/memento.css`: identidad visual y temas.
- `public/js/memento.js`: núcleo JavaScript compartido.
- `public/js/`: módulos de las pantallas.
- `routes/web.php`: rutas web y endpoints JSON.

## Comandos útiles
```powershell
php artisan route:list
php artisan migrate:status
php artisan optimize:clear
php artisan test
vendor/bin/pint --test
```

## Lista previa a presentación
- [ ] Crear la base `memento` en phpMyAdmin.
- [ ] Configurar `.env` y generar APP_KEY.
- [ ] Ejecutar migraciones y seeder local.
- [ ] Probar login por correo y la cuenta demo.
- [ ] Configurar OAuth y verificar el callback de Google, si se presentará esa función.
- [ ] Verificar recuperación de contraseña; en modo log consultar `storage/logs/laravel.log`.
- [ ] Recorrer Mi día, Calendario, Tareas y Perfil/Ajustes en escritorio y móvil.
- [ ] Comprobar los tres temas y el cierre de sesión.

## Seguridad
- Usa `APP_DEBUG=false` en producción y una APP_KEY única.
- No subas `.env`, contraseñas, secretos OAuth, credenciales de correo ni respaldos.
- Usa HTTPS en cualquier despliegue público.
- No ejecutes datos demo en producción.
- Realiza un respaldo MySQL antes de actualizar.

## Estado de verificación
Los cambios del repositorio deben ejecutarse en el entorno destino con las versiones reales de PHP, Composer y MySQL/MariaDB. No se debe afirmar que hubo una mejora de rendimiento medida ni una suite aprobada hasta ejecutar las pruebas y mediciones correspondientes.
