# Ritmo · Agenda personal en Laravel + MySQL

Adaptación del sistema "Ritmo" (React + Supabase, hecho en Lovable) a **Laravel**, con **MySQL/XAMPP**,
migraciones, seeders, **procedimientos almacenados**, Bootstrap 5, SweetAlert2, Notyf, DataTables,
Font Awesome, jQuery (solo donde DataTables lo exige) y **login con Google**.

> Esta carpeta contiene **solo los archivos de la aplicación** (lo que se agrega o reemplaza en un
> proyecto Laravel limpio). Así evitas subir `vendor/` y siempre arrancas con la versión oficial de Laravel.

---

## 1. Requisitos
- **XAMPP** con Apache y MySQL/MariaDB encendidos (el PHP de XAMPP debe ser compatible con tu Laravel).
- **Composer** instalado.
- PHP: **Laravel 12 → PHP 8.2 o superior**; **Laravel 13 → PHP 8.3 o superior**. El código funciona igual en ambos.
  Revisa tu versión con `php -v` (en XAMPP: `C:\xampp\php\php.exe -v`).
- Internet al abrir la app: las librerías (Bootstrap, SweetAlert2, etc.) se cargan por CDN.

## 2. Crear el proyecto Laravel y añadir Socialite
```powershell
cd C:\xampp\htdocs
composer create-project laravel/laravel:^12.0 ritmo     # si tu PHP es 8.3+, puedes omitir ":^12.0"
cd ritmo
composer require laravel/socialite
```

## 3. Copiar los archivos de esta carpeta
Copia el contenido de `ritmo-laravel/` **encima** de tu proyecto `ritmo/` y acepta reemplazar:

| Se reemplaza | Se agrega |
|---|---|
| `routes/web.php`, `config/services.php`, `app/Models/User.php`, `database/seeders/DatabaseSeeder.php` | `config/ritmo.php`, controladores, `AgendaItemRequest`, `AgendaItem`, 3 migraciones, `AgendaDemoSeeder`, vistas Blade, `public/css`, `public/js`, tests |

> Si tu `config/services.php` o `User.php` tenían cambios propios, mezcla a mano: en `services.php` solo falta el bloque `'google'`.

## 4. Configurar el `.env`
Abre `.env` y ajusta las líneas que indica `env-ejemplo.txt` (base de datos, idioma, Google, correo).

## 5. Crear la base de datos
En **phpMyAdmin** (`http://localhost/phpmyadmin`) crea la base `ritmo` con cotejamiento `utf8mb4_unicode_ci`.

## 6. Migrar, sembrar y ejecutar
```powershell
php artisan key:generate        # solo si .env no tiene APP_KEY
php artisan migrate --seed
php artisan serve
```
Abre `http://localhost:8000`.

Usuario de demostración (creado por el seeder): **demo@ritmo.test** / **Demo12345**

## 7. Activar "Continuar con Google"
1. Entra a <https://console.cloud.google.com/> y crea un proyecto.
2. **APIs y servicios → Pantalla de consentimiento de OAuth**: tipo *Externo*, nombre "Ritmo", tu correo. En modo *Prueba* agrega tu correo como usuario de prueba.
3. **Credenciales → Crear credenciales → ID de cliente de OAuth → Aplicación web.**
4. En **URI de redireccionamiento autorizados** escribe exactamente: `http://localhost:8000/auth/google/callback`
5. Copia el *ID de cliente* y el *Secreto* a `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` en `.env`.
6. Reinicia con `php artisan config:clear` y `php artisan serve`.

Si publicas el sitio, agrega también la URL real (con `https://`) en Google y en `GOOGLE_REDIRECT_URI`.

## 8. Recuperar contraseña
Con `MAIL_MAILER=log`, el enlace aparece en `storage/logs/laravel.log` (búscalo al final del archivo). Para enviar correos reales configura SMTP en `.env`.

## 9. Pruebas automáticas
```powershell
php artisan test
```
- `AuthTest` corre con la configuración por defecto.
- `AgendaTest` necesita MySQL (usa procedimientos). Crea una base `ritmo_test` y en `phpunit.xml` activa:
  `<env name="DB_CONNECTION" value="mysql"/>` y `<env name="DB_DATABASE" value="ritmo_test"/>`
  (y quita las líneas de SQLite). Si no, esas pruebas se omiten solas.

---

## Mapa del sistema (para tu exposición)

| Capa | Archivos | Qué hace |
|---|---|---|
| Rutas | `routes/web.php` | Páginas, endpoints JSON (`/api/...`), login. Separa invitados y usuarios con sesión. |
| Base de datos | `database/migrations/*` | `users` ampliada, `agenda_items` (tareas y eventos), restricciones `CHECK`, **5 procedimientos almacenados**. |
| Datos de ejemplo | `database/seeders/AgendaDemoSeeder.php` | Usuario demo con eventos y tareas alrededor de hoy. |
| Modelos | `app/Models/*` | `User` (cifra la contraseña solo) y `AgendaItem` (convierte filas a JSON en un único lugar). |
| Validación | `app/Http/Requests/AgendaItemRequest.php` | Reglas y mensajes en español; eventos usan inicio/fin, tareas usan fecha límite. |
| Controladores | `app/Http/Controllers/*` | `AuthController`, `GoogleAuthController`, `PasswordController`, `PaginaController`, `AgendaController` (API), `PerfilController`. |
| Vistas | `resources/views/*` | Layout con menú, barra superior y modal; una vista por pantalla. |
| Estilos | `public/css/ritmo.css` | 3 temas con variables CSS (claro, oscuro, accesible) y los componentes de la referencia. |
| JavaScript | `public/js/*.js` | `ritmo.js` (núcleo) + un archivo pequeño por pantalla. JS nativo (`fetch`, `Intl`, módulos simples). |

### Los 5 procedimientos almacenados
| Procedimiento | Lo usa | Qué devuelve |
|---|---|---|
| `sp_agenda_rango` | Calendario y "Mi día" | Elementos entre dos fechas |
| `sp_agenda_resumen` | "Mi día" | Cuántos hay hoy y el próximo recordatorio |
| `sp_agenda_contadores` | Menú lateral y progreso | Tareas totales y pendientes |
| `sp_agenda_recordatorios` | Campana y avisos | Recordatorios próximos |
| `sp_agenda_marcar` | Casilla de completar | Actualiza una tarea |

### Decisiones de diseño (y por qué)
- **Fechas "de pared"**: se guardan tal como las escribe la persona, sin convertir zonas horarias. Es más simple y se entiende mejor. La zona horaria del perfil se usa para saber qué es "hoy" y "ahora".
- **Seguridad**: toda consulta se filtra por el usuario con sesión (`$request->user()->agendaItems()...`), token CSRF en cada petición, textos escapados en el navegador (`esc()`), límite de intentos en login, y respuesta neutra al recuperar contraseña.
- **jQuery**: solo lo carga la pantalla de tareas porque DataTables lo exige. El resto usa `fetch` y JavaScript nativo.
- **Notyf** se eligió como librería de notificaciones "notify" por ser ligera y sin dependencias; se puede cambiar editando `avisar` en `ritmo.js`.

### Guion corto para exponer
1. **Problema y solución**: agenda personal con cuentas, migrada de React/Supabase a Laravel/MySQL.
2. **Base de datos**: mostrar las migraciones y un procedimiento almacenado en phpMyAdmin.
3. **Flujo de una petición**: clic en "Agregar" → `ritmo.js` → `POST /api/agenda` → `AgendaItemRequest` valida → `AgendaController@store` guarda → JSON → la pantalla se vuelve a dibujar.
4. **Seguridad**: probar editar el elemento de otro usuario (devuelve 404; está en `AgendaTest`).
5. **UI/UX**: cambiar entre los 3 temas y achicar la ventana para ver la pestaña del menú móvil.

---

## Si algo falla
- **`Class "Laravel\Socialite..." not found`** → falta `composer require laravel/socialite`.
- **Error al llamar un procedimiento (`CALL ...`)** → asegúrate de haber ejecutado `php artisan migrate`. Si persiste con un error de PDO, en `config/database.php` (conexión `mysql`) agrega en `options`: `PDO::ATTR_EMULATE_PREPARES => true`.
- **Error 419 (página expirada)** → recarga la página; la sesión o el token vencieron.
- **Google: `redirect_uri_mismatch`** → la URI en Google debe ser idéntica a `GOOGLE_REDIRECT_URI` (cuidado con `localhost` vs `127.0.0.1`).
- **Mensajes de Laravel en inglés** (por ejemplo "Too Many Attempts") → opcional: `composer require laravel-lang/lang` y `php artisan lang:add es`.
- **Sin internet en XAMPP** → descarga las librerías y cámbialas por archivos locales en `layouts/app.blade.php` y `layouts/guest.blade.php`.

## Estado de verificación (honesto)
Esta versión se escribió y revisó **sin poder ejecutar PHP, Composer ni MySQL** en el entorno donde se generó. Se comprobó la sintaxis de todo el JavaScript y la coherencia entre IDs/clases de HTML, JS y CSS. **No se ha ejecutado aún en tu máquina**, así que la primera prueba real es `php artisan migrate --seed` y navegar por las 4 pantallas. Si aparece cualquier error, pégame el mensaje y lo corregimos.
