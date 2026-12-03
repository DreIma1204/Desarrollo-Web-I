# Plataforma web de gestión documental

Aplicación para almacenar documentos de forma privada, administrar sus versiones y
colaborar mediante una revisión opcional. Está construida con Laravel 10 y MySQL, y
puede ejecutarse localmente en Windows con Laragon.

## Arquitectura y funciones

- **Backend:** Laravel 10, PHP 8.1 o superior, rutas web, controladores, Form Requests,
  middleware y modelos Eloquent.
- **Base de datos:** MySQL, con relaciones y restricciones para usuarios, carpetas,
  documentos, versiones y bitácora.
- **Interfaz:** vistas Blade con Tailwind CSS cargado actualmente desde CDN. El proyecto
  incluye Vite, pero las vistas principales no usan `@vite` para cargar sus estilos.
- **Archivos:** almacenamiento privado en `storage/app/documents`; las descargas y
  vistas previas pasan por rutas autenticadas. Los PDF e imágenes se previsualizan en el
  navegador; hay visores cliente adicionales para formatos compatibles.
- **Versiones:** historial consecutivo con autor, fecha, comentario de trazabilidad
  (v1 se etiqueta automáticamente y se exige comentario para v2+), tamaño y hash SHA-256.
  Se rechazan archivos duplicados dentro del historial del documento y los
  metadatos de creación de versiones no se pueden editar.
- **Revisión:** Administrador y Revisor pueden dejar un estado y una observación. La
  revisión es informativa y nunca bloquea la consulta o descarga de una versión.
- **Roles:** Administrador, Editor, Revisor y Lector. Las operaciones de gestión se
  autorizan en el servidor; ocultar botones en la interfaz no sustituye esos controles.
- **Bloqueos:** un documento bloqueado para edición se libera automáticamente al vencer
  el plazo de dos horas, y la liberación queda auditada.
- **Papelera y bitácora:** elementos eliminados se conservan el número de días indicado
  por `TRASH_RETENTION_DAYS` y después se purgan junto con archivos sin referencias. La
  tarea registra las purgas y libera bloqueos caducados. La bitácora es de solo inserción
  desde los eventos de actualización y eliminación de Eloquent.
- **Permisos por carpeta:** el Administrador puede asignar `none`, `read`, `review` o
  `edit` a cada rol. Los permisos se heredan desde la carpeta superior más cercana.
- **Colaboración:** se pueden comparar hashes y metadatos de versiones, etiquetar
  carpetas/documentos, comentar versiones y mencionar usuarios mediante `@nombre-apellido`.
  Las notificaciones se guardan en la bandeja y, si `DOCUMENT_NOTIFICATIONS_EMAIL=true`,
  también se envían por correo.
- **Búsqueda:** además de títulos, archivos y etiquetas, indexa contenido de TXT/CSV/MD/
  JSON/LOG y DOCX. El PDF se indexa si `pdftotext` está instalado y disponible en `PATH`;
  de lo contrario se omite de forma segura.
- **Enlaces temporales:** Usuarios con permisos de gestión pueden emitir enlaces de solo
  lectura a una versión específica o a la vigente, con expiración de hasta 30 días y
  revocación desde el historial.
- **Respaldos:** el Administrador puede generar un ZIP privado que contiene registros y
  archivos. Restaurar es aditivo: agrega filas y archivos faltantes, no sobrescribe los
  existentes. Mantén una copia externa del respaldo antes de restaurar.
- **API REST:** endpoints de solo lectura en `/api/v1/documents`, protegidos por tokens
  personales de Sanctum. La especificación OpenAPI está en `docs/openapi.yaml`.

## Instalación en Laragon

1. Instala Laragon con PHP 8.1 o superior, MySQL y Composer. Inicia Apache y MySQL desde
   Laragon.
2. Abre Laragon Terminal y sitúate en el proyecto:

   ```powershell
   cd C:\laragon\www\controlador-de-versiones
   composer install
   ```

3. Si todavía no existe `.env`, créalo desde el ejemplo:

   ```powershell
   Copy-Item .env.example .env
   ```

   Crea una base de datos vacía desde HeidiSQL/phpMyAdmin y configura en `.env` sus
   valores `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. La configuración de ejemplo
   presupone MySQL local en `127.0.0.1:3306`.
4. Genera la clave de la aplicación, crea las tablas y carga las cuentas de demostración:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

5. Inicia el servidor local:

   ```powershell
   php artisan serve
   ```

   Abre la URL que indique Artisan, normalmente `http://127.0.0.1:8000`. También puedes
   configurar un virtual host de Laragon para apuntar a la carpeta `public`.
6. La interfaz actual carga Tailwind desde CDN, así que no requiere compilar assets para
   ejecutarse. Si trabajas con los assets de Vite del proyecto, instala Node.js y ejecuta
   `npm install` y `npm run build`.

### Configuración opcional

En `.env`:

```dotenv
MAX_UPLOAD_SIZE_KB=512000
TRASH_RETENTION_DAYS=30
SESSION_LIFETIME=120
SESSION_EXPIRE_ON_CLOSE=false
DOCUMENT_NOTIFICATIONS_EMAIL=true
```

`MAX_UPLOAD_SIZE_KB` limita cada carga (por defecto, 500 MB). Configura también
`upload_max_filesize` y `post_max_size` en el PHP que utiliza Laragon para que permitan
un tamaño igual o mayor (por ejemplo, `512M`) y reinicia Apache o `php artisan serve`.
En el entorno PHP verificado para este proyecto, ambos valores estaban en `40M`, por lo
que la configuración de Laravel por sí sola no permite cargas de 500 MB.

La purga se programa diariamente. En desarrollo puedes mantener el scheduler activo con:

```powershell
php artisan schedule:work
```

En un Windows Server, configura el Programador de tareas para ejecutar
`php artisan schedule:run` cada minuto desde la carpeta del proyecto.

### Tokens API y respaldos

Cada usuario autenticado puede crear/revocar tokens en `/api-tokens`; copia el token al
crearlo porque solo se muestra una vez. Ejemplo:

```powershell
curl.exe -H "Authorization: Bearer TU_TOKEN" http://controlador-de-versiones.test/api/v1/documents
```

La respuesta expone metadatos permitidos y la ruta para descargar la versión vigente. Los
respaldos y su restauración están en `/backups` y solo están disponibles para el
Administrador. Las notificaciones de correo usan el mailer configurado en Laravel; en
pruebas el proyecto usa el driver `array`.

### Por qué Blade más API, en lugar de una SPA

Blade mantiene una interfaz sencilla servida por Laravel, con formularios y controles de
acceso centralizados en las mismas rutas y políticas que protegen los archivos privados.
La API versionada ofrece una integración adicional para clientes externos sin duplicar la
autorización ni obligar a mantener un frontend SPA separado para el uso interno.

### Cuentas de demostración

Las cuentas las crea `php artisan migrate --seed`. Úsalas solo en una instalación local
de prueba y cambia sus contraseñas antes de cualquier despliegue:

| Rol | Correo | Contraseña inicial |
| --- | --- | --- |
| Administrador | `admin@controlador.test` | `Admin123!` |
| Editor | `editor@controlador.test` | `Editor123!` |
| Revisor | `revisor@controlador.test` | `Revisor123!` |
| Lector | `lector@controlador.test` | `Lector123!` |

## Justificación del stack

Laravel proporciona una estructura MVC y mecanismos integrados para autenticación,
validación, autorización, tareas programadas, almacenamiento y acceso relacional mediante
Eloquent. Esto permite mantener reglas de permisos y operaciones de archivos en el
servidor, separadas de las vistas.

MySQL es adecuado para relacionar usuarios, documentos, carpetas y versiones, y para
mantener la integridad de esos datos mediante claves foráneas. Blade permite construir
las pantallas de administración y consulta directamente con el backend; el almacenamiento
local privado evita publicar documentos en `public/`. En conjunto, el stack es compatible
con Laragon y facilita el desarrollo, la instalación y la demostración local del proyecto.

## Pruebas

Ejecuta la suite desde la raíz:

```powershell
php artisan test
```

Las pruebas usan SQLite en memoria, de acuerdo con `phpunit.xml`.

## Acceso de demostración mediante Cloudflare Tunnel

Este procedimiento publica temporalmente la aplicación local para una demostración; no
es un despliegue de producción. Utiliza únicamente datos de prueba y no subas documentos
confidenciales.

1. Instala `cloudflared` para Windows desde la
   [página oficial de descargas](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/downloads/)
   y comprueba que `cloudflared --version` funciona en PowerShell.
2. Inicia Laravel en loopback:

   ```powershell
   php artisan serve --host 127.0.0.1 --port 8000
   ```

3. En otra terminal inicia un Quick Tunnel:

   ```powershell
   cloudflared tunnel --url http://127.0.0.1:8000
   ```

4. Abre desde el otro dispositivo la URL HTTPS temporal que muestra `cloudflared`.
   Cambia las contraseñas de demostración y deja ambas terminales abiertas durante la
   presentación.
5. Para esa sesión configura `SESSION_SECURE_COOKIE=true` en `.env`; vuelve a quitarlo o
   ponerlo en `false` al usar HTTP local. Si hay configuración cacheada, ejecuta
   `php artisan config:clear`. `TRUSTED_PROXIES=127.0.0.1,::1` permite que Laravel
   reconozca los encabezados HTTPS enviados por el proxy local.

Los Quick Tunnels son temporales y están pensados para pruebas. No expongas servicios de
base de datos ni utilices credenciales o información real. Consulta la
[guía oficial de Quick Tunnels](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).
