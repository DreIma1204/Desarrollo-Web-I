# Documentación Técnica y Justificación de Arquitectura

## 1. Portada y ficha técnica

| Dato | Descripción |
|---|---|
| **Proyecto** | Plataforma web de gestión documental con control de versiones |
| **Materia** | Desarrollo de Aplicaciones Web I |
| **Arquitectura** | Aplicación monolítica modular con interfaz Blade y API HTTP versionada |
| **PHP** | PHP 8.3.33 en el entorno CLI verificado. `composer.json` declara compatibilidad `^8.1`. |
| **Framework** | Laravel 10; `composer.lock` fija `laravel/framework` en v10.50.5. |
| **Base de datos** | MySQL es la conexión predeterminada de la configuración. Las pruebas automatizadas usan SQLite en memoria. La versión del servidor MySQL no está fijada por el repositorio. |
| **Interfaz** | Blade y Tailwind CSS cargado desde CDN en las vistas principales. Vite está configurado, pero dichas vistas no cargan sus assets mediante `@vite`. |
| **Autenticación** | Sesiones web de Laravel y tokens personales de Laravel Sanctum para la API. |
| **Almacenamiento documental** | Disco local privado `documents`, con raíz en `storage/app/documents`; los archivos no se sirven desde `public/`. |

Las versiones indicadas distinguen el entorno ejecutado del rango declarado por Composer: PHP 8.3.33 es la versión CLI verificada en esta instalación, mientras que Laravel 10.50.5 es la versión exacta fijada en el lockfile.

## 2. Justificación técnica de la arquitectura

La propuesta permite alternativas tecnológicas si se justifican por escrito. Para este sistema se eligió una aplicación monolítica modular en **Laravel 10, Blade, Tailwind CSS y MySQL**, complementada con una **API REST de solo lectura bajo `/api/v1`**, en lugar de mantener un frontend SPA React/Vue y un backend independiente en repositorios separados.

La decisión prioriza que las operaciones que modifican documentos y carpetas, así como las descargas, queden bajo una sola frontera de autorización. Las rutas web, los Form Requests, los middlewares y los servicios del servidor aplican las reglas de validación y acceso en el mismo despliegue. La API ofrece un contrato separado para integraciones sin duplicar la interfaz interna ni trasladar al navegador la autoridad sobre permisos o almacenamiento.

Para una aplicación administrativa centrada en formularios, exploración de carpetas, historiales y acciones de gestión, Blade permite construir las pantallas directamente con el backend. Esto reduce la cantidad de componentes que deben configurarse y mantenerse frente a una solución con dos aplicaciones y dos ciclos de despliegue. Tailwind facilita la composición de una interfaz adaptable; en la implementación actual se carga desde CDN, no desde los bundles de Vite.

Laravel aporta mecanismos que apoyan la seguridad y la mantenibilidad:

- El middleware web incorpora protección CSRF para formularios; Blade escapa por defecto las expresiones renderizadas; Eloquent y el query builder parametrizan las consultas construidas mediante sus APIs.
- Form Requests centralizan validaciones, y los middlewares y `FolderAccessService` aplican autenticación, estado activo, rol y permisos heredados por carpeta.
- Los binarios se guardan en un disco privado y las rutas de descarga/vista previa recuperan los archivos mediante controladores que verifican acceso.
- Eloquent y MySQL permiten representar las relaciones entre usuarios, carpetas, documentos y versiones mediante claves foráneas, restricciones e índices.
- Laravel integra sesiones, notificaciones, almacenamiento, transacciones y scheduler, reduciendo infraestructura propia para los flujos principales.

Estas capacidades son controles del framework utilizados por la aplicación; no constituyen una garantía automática de ausencia de vulnerabilidades. La configuración de despliegue, las validaciones de cada ruta y las limitaciones señaladas en esta documentación siguen siendo relevantes.

La API versionada documentada con OpenAPI permite integrar clientes externos de forma independiente. Su alcance implementado es deliberadamente acotado: consulta de documentos autorizados y descarga de la versión vigente. No reemplaza un backend CRUD completo ni la interfaz Blade.

## 3. Arquitectura lógica

El proyecto separa responsabilidades en capas:

1. **Rutas y middlewares.** `routes/web.php` define las páginas y operaciones autenticadas; `routes/api.php` define los endpoints JSON versionados. Los middlewares verifican sesión/token, cuenta activa, rol, permisos de carpeta y throttling.
2. **Form Requests y validación HTTP.** Las solicitudes de carga, versión, revisión, usuario y carpeta autorizan el actor y validan datos antes de entrar al flujo de dominio.
3. **Controladores.** Orquestan solicitudes y respuestas, abren transacciones cuando corresponde y delegan almacenamiento, integridad, bloqueos, acceso, limpieza o notificaciones a servicios.
4. **Servicios de dominio.** `DocumentFileService` sirve descargas y vistas previas; `DocumentIntegrityService` calcula SHA-256 y detecta duplicados dentro del historial de un documento; `DocumentLockService` expira bloqueos; `FolderAccessService` resuelve permisos; `DocumentNotificationService` envía notificaciones; `ProjectBackupService` crea/restaura archivos ZIP; `DocumentStorageCleanupService` elimina archivos sin referencias. También existen servicios de indexación de texto, jerarquía, etiquetado y bitácora.
5. **Modelos Eloquent y persistencia.** Los modelos representan usuarios, carpetas, documentos, versiones, comentarios, etiquetas, enlaces y auditoría. MySQL es la conexión predeterminada configurada; las pruebas PHPUnit especifican SQLite en memoria.
6. **Almacenamiento privado.** Los archivos se guardan en el disco `documents`; sus rutas lógicas se mantienen en documentos y versiones. Los accesos pasan por servicios/controladores, no por una URL pública directa.
7. **Scheduler.** El comando `documents:cleanup`, programado diariamente en el Kernel de consola, purga papelera vencida, limpia archivos sin referencias y libera bloqueos caducados. El servidor debe ejecutar el scheduler de Laravel para que la programación se materialice.

```mermaid
flowchart TD
    Browser["Navegador"]
    WebAPI["HTTP: Blade / API REST"]
    Middleware["Kernel y middlewares<br/>CSRF · sesión/Sanctum · activo<br/>rol · permisos de carpeta · throttling"]
    Requests["Form Requests<br/>autorización y validación"]
    Controllers["Controladores<br/>web y API"]
    Services["Servicios de dominio<br/>archivos · SHA-256 · bloqueos<br/>acceso · notificaciones · backups · limpieza"]
    Models["Modelos Eloquent"]
    MySQL[("MySQL configurado<br/>SQLite en pruebas")]
    PrivateStorage[("Disco privado<br/>storage/app/documents")]
    Scheduler["Scheduler Laravel<br/>documents:cleanup"]

    Browser --> WebAPI --> Middleware --> Requests --> Controllers
    Controllers --> Services
    Controllers --> Models
    Services --> Models
    Models --> MySQL
    Services --> PrivateStorage
    Scheduler --> Services
    Controllers --> Browser
```

## 4. Modelo de datos y diccionario de entidades

El diagrama corresponde a las tablas creadas por las migraciones, acumulando los campos que agregan migraciones posteriores. Las relaciones polimórficas (`taggables`, `notifications` y `personal_access_tokens`) se muestran como relaciones conceptuales: la base de datos no declara una clave foránea hacia cada modelo polimórfico.

```mermaid
erDiagram
    USERS ||--o{ FOLDERS : crea
    FOLDERS o|--o{ FOLDERS : contiene
    USERS ||--o{ DOCUMENTS : crea
    FOLDERS o|--o{ DOCUMENTS : organiza
    USERS o|--o{ DOCUMENTS : bloquea
    USERS o|--o{ DOCUMENTS : elimina
    DOCUMENTS ||--o{ DOCUMENT_VERSIONS : conserva
    USERS ||--o{ DOCUMENT_VERSIONS : carga
    USERS o|--o{ DOCUMENT_VERSIONS : revisa
    FOLDERS ||--o{ FOLDER_ROLE_PERMISSIONS : configura
    USERS o|--o{ ACTIVITY_LOGS : ejecuta
    DOCUMENTS ||--o{ DOCUMENT_COMMENTS : recibe
    DOCUMENT_VERSIONS ||--o{ DOCUMENT_COMMENTS : contextualiza
    USERS ||--o{ DOCUMENT_COMMENTS : escribe
    DOCUMENTS ||--o{ DOCUMENT_SHARES : comparte
    DOCUMENT_VERSIONS o|--o{ DOCUMENT_SHARES : fija
    USERS ||--o{ DOCUMENT_SHARES : crea
    TAGS ||--o{ TAGGABLES : clasifica
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "tokenable, morph"
    USERS ||--o{ NOTIFICATIONS : "notifiable, morph"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        enum role
        boolean is_active
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    FOLDERS {
        bigint id PK
        string name
        bigint parent_id FK
        bigint created_by FK
        bigint deleted_by FK
        uuid trash_batch_id
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }
    DOCUMENTS {
        bigint id PK
        bigint folder_id FK
        string title
        string original_filename
        string mime_type
        bigint size_bytes
        string storage_path
        int current_version
        bigint created_by FK
        bigint locked_by FK
        timestamp locked_at
        bigint deleted_by FK
        uuid trash_batch_id
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }
    DOCUMENT_VERSIONS {
        bigint id PK
        bigint document_id FK
        int version_number
        string original_filename
        string mime_type
        bigint size_bytes
        string storage_path
        char sha256
        string comment
        string review_status
        text review_comment
        bigint reviewed_by FK
        timestamp reviewed_at
        bigint created_by FK
        longtext content_text
        timestamp created_at
        timestamp updated_at
    }
    FOLDER_ROLE_PERMISSIONS {
        bigint id PK
        bigint folder_id FK
        string role
        string access_level
        timestamp created_at
        timestamp updated_at
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string target_type
        bigint target_id
        string description
        string ip_address
        timestamp created_at
    }
    DOCUMENT_COMMENTS {
        bigint id PK
        bigint document_id FK
        bigint document_version_id FK
        bigint user_id FK
        text body
        timestamp created_at
        timestamp updated_at
    }
    TAGS {
        bigint id PK
        string name UK
        timestamp created_at
        timestamp updated_at
    }
    TAGGABLES {
        bigint id PK
        bigint tag_id FK
        string taggable_type
        bigint taggable_id
    }
    DOCUMENT_SHARES {
        bigint id PK
        bigint document_id FK
        bigint document_version_id FK
        bigint created_by FK
        char token_hash UK
        timestamp expires_at
        timestamp revoked_at
        timestamp created_at
        timestamp updated_at
    }
    NOTIFICATIONS {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
        timestamp created_at
        timestamp updated_at
    }
    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamp created_at
        timestamp updated_at
    }
    PASSWORD_RESET_TOKENS {
        string email PK
        string token
        timestamp created_at
    }
    FAILED_JOBS {
        bigint id PK
        string uuid UK
        text connection
        text queue
        longtext payload
        longtext exception
        timestamp failed_at
    }
```

**Convenciones de tipos:** las migraciones usan `id()` y `foreignId()` (IDs `BIGINT UNSIGNED` en MySQL), `string()` (VARCHAR), `text()`, `longText()`, `timestamp()`, `boolean()`, `unsignedInteger()`, `unsignedBigInteger()`, `char()` y `uuid()`. SQLite traduce estos tipos en el entorno de pruebas.

### `users`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK autoincremental |
| `name` | `string` | No nulo | — |
| `email` | `string` | No nulo | `UNIQUE` |
| `email_verified_at` | `timestamp` | Nullable | — |
| `password` | `string` | No nulo | Hash de contraseña |
| `role` | `enum` | Default `Lector` | Valores de `UserRole`: Administrador, Editor, Revisor, Lector |
| `is_active` | `boolean` | Default `true` | — |
| `remember_token` | Token/string | Nullable | Campo Laravel |
| `created_at`, `updated_at` | Timestamps | Nullable según Laravel | — |

### `folders`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `name` | `string` | No nulo | — |
| `parent_id` | `foreignId` | Nullable | FK a `folders.id`; `ON DELETE SET NULL` |
| `created_by` | `foreignId` | No nulo | FK a `users.id`; `ON DELETE RESTRICT` |
| `deleted_by` | `foreignId` | Nullable | FK a `users.id`; `ON DELETE SET NULL` |
| `trash_batch_id` | `uuid` | Nullable | Agrupa elementos enviados juntos a papelera |
| `created_at`, `updated_at`, `deleted_at` | Timestamps | `deleted_at` nullable | Soft delete |

Índices: `(deleted_at, name)` y `(parent_id, deleted_at)`.

### `documents`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `folder_id` | `foreignId` | Nullable | FK a `folders.id`; `ON DELETE SET NULL` |
| `title`, `original_filename`, `mime_type`, `storage_path` | `string` | No nulos | — |
| `size_bytes` | `unsignedBigInteger` | No nulo | Tamaño del binario |
| `current_version` | `unsignedInteger` | Default `1` | Número de versión vigente |
| `created_by` | `foreignId` | No nulo | FK a `users.id`; `ON DELETE RESTRICT` |
| `locked_by` | `foreignId` | Nullable | FK a `users.id`; `ON DELETE SET NULL` |
| `locked_at` | `timestamp` | Nullable | — |
| `deleted_by` | `foreignId` | Nullable | FK a `users.id`; `ON DELETE SET NULL` |
| `trash_batch_id` | `uuid` | Nullable | Agrupación de papelera |
| `created_at`, `updated_at`, `deleted_at` | Timestamps | `deleted_at` nullable | Soft delete |

Índices: `(deleted_at, title)`, `(deleted_at, original_filename)` y `(folder_id, deleted_at)`.

### `document_versions`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `document_id` | `foreignId` | No nulo | FK a `documents.id`; `ON DELETE CASCADE` |
| `version_number` | `unsignedInteger` | No nulo | `UNIQUE(document_id, version_number)` |
| `original_filename`, `mime_type`, `storage_path` | `string` | No nulos | — |
| `size_bytes` | `unsignedBigInteger` | No nulo | — |
| `sha256` | `char(64)` | Nullable | Hash guardado como texto hexadecimal |
| `comment` | `string(500)` | Nullable | Comentario de carga |
| `review_status` | `string` | Default `Pendiente` | Estados validados por la aplicación |
| `review_comment` | `text` | Nullable | Observación de revisión |
| `reviewed_by` | `foreignId` | Nullable | FK a `users.id`; `ON DELETE SET NULL` |
| `reviewed_at` | `timestamp` | Nullable | — |
| `created_by` | `foreignId` | No nulo | FK a `users.id`; `ON DELETE RESTRICT` |
| `content_text` | `longText` | Nullable | Texto extraído para búsqueda |
| `created_at`, `updated_at` | Timestamps | — | — |

Índice: `(document_id, review_status, version_number)`. La unicidad de la versión se impone en base de datos; los estados y las reglas de inmutabilidad adicionales se controlan en la aplicación.

### `folder_role_permissions`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `folder_id` | `foreignId` | No nulo | FK a `folders.id`; `ON DELETE CASCADE` |
| `role` | `string` | No nulo | — |
| `access_level` | `string` | No nulo | Valores aceptados por request: `none`, `read`, `review`, `edit` |
| `created_at`, `updated_at` | Timestamps | — | `UNIQUE(folder_id, role)` |

Los permisos se resuelven desde la carpeta y sus ancestros. No hay una tabla de concesiones individuales por usuario; Administrador tiene acceso global en el servicio.

### `activity_logs`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `user_id` | `foreignId` | Nullable | FK a `users.id`; `ON DELETE SET NULL` |
| `action` | `string` | No nulo | — |
| `target_type` | `string` | Nullable | Tipo polimórfico |
| `target_id` | `unsignedBigInteger` | Nullable | ID del objeto; sin FK polimórfica |
| `description` | `string` | No nulo | — |
| `ip_address` | `string` | Nullable | — |
| `created_at` | `timestamp` | Default `CURRENT_TIMESTAMP` | Sin `updated_at` |

Índices: `(action, created_at)`, `(user_id, created_at)` y `(target_type, target_id)`.

### `document_comments`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `document_id` | `foreignId` | No nulo | FK a `documents.id`; `ON DELETE CASCADE` |
| `document_version_id` | `foreignId` | No nulo | FK a `document_versions.id`; `ON DELETE CASCADE` |
| `user_id` | `foreignId` | No nulo | FK a `users.id`; `ON DELETE CASCADE` |
| `body` | `text` | No nulo | — |
| `created_at`, `updated_at` | Timestamps | — | — |

Índice: `(document_version_id, created_at)`.

### `tags`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `name` | `string` | No nulo | `UNIQUE` |
| `created_at`, `updated_at` | Timestamps | — | — |

### `taggables`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `tag_id` | `foreignId` | No nulo | FK a `tags.id`; `ON DELETE CASCADE` |
| `taggable_type` | `string` | No nulo | Clase del modelo polimórfico |
| `taggable_id` | `unsignedBigInteger` | No nulo | ID de documento o carpeta |

Índice compuesto generado por `morphs(taggable)`; no hay una FK desde `taggable_id` a ambas tablas posibles.

### `document_shares`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `id` | No nulo | PK |
| `document_id` | `foreignId` | No nulo | FK a `documents.id`; `ON DELETE CASCADE` |
| `document_version_id` | `foreignId` | Nullable | FK a `document_versions.id`; `ON DELETE SET NULL` |
| `created_by` | `foreignId` | No nulo | FK a `users.id`; `ON DELETE CASCADE` |
| `token_hash` | `char(64)` | No nulo | `UNIQUE`; no se almacena el token en claro |
| `expires_at` | `timestamp` | No nulo | Índice |
| `revoked_at` | `timestamp` | Nullable | Índice |
| `created_at`, `updated_at` | Timestamps | — | — |

### `notifications`

| Columna | Tipo declarado | Nulabilidad / valor | Clave o restricción |
|---|---|---|---|
| `id` | `uuid` | No nulo | PK |
| `type` | `string` | No nulo | — |
| `notifiable_type` | `string` | No nulo | Relación polimórfica |
| `notifiable_id` | `unsignedBigInteger` | No nulo | Relación polimórfica |
| `data` | `text` | No nulo | Payload serializado |
| `read_at` | `timestamp` | Nullable | — |
| `created_at`, `updated_at` | Timestamps | — | Índice polimórfico |

### Tablas de soporte Laravel

| Tabla | Columnas y restricciones principales |
|---|---|
| `password_reset_tokens` | `email` (`string`, PK), `token` (`string`), `created_at` (`timestamp`, nullable). |
| `failed_jobs` | `id` (PK), `uuid` (`string`, unique), `connection`/`queue` (`text`), `payload`/`exception` (`longText`), `failed_at` (`timestamp`, default actual). |
| `personal_access_tokens` | `id` (PK), `tokenable_type` y `tokenable_id` (morph con índice compuesto), `name` (`string`), `token` (`string(64)`, unique), `abilities` (`text`, nullable), `last_used_at`/`expires_at` (timestamps nullable), timestamps. No tiene FK convencional hacia `users`. |

## 5. Seguridad, integridad y contrato de API

### Controles implementados

- **Contraseñas:** `Hash` de Laravel con driver configurado como bcrypt; creación y actualización de usuarios aplican `Hash::make`.
- **Sesiones y throttling:** sesiones web configurables; login limitado a 5 intentos por minuto por combinación correo/IP. El grupo API aplica 60 solicitudes por minuto por usuario autenticado o IP.
- **Identidad y autorización:** sesión web más middleware `active`; Sanctum protege API con bearer token. Los cuatro roles tienen capacidades distintas. Los permisos de carpeta se heredan desde el ancestro más cercano y admiten `none`, `read`, `review` y `edit`; Administrador tiene acceso global.
- **CSRF, HTML y SQL:** el grupo web incluye middleware CSRF; Blade escapa sus expresiones normales y Eloquent usa consultas parametrizadas para las consultas construidas con sus APIs. Estos mecanismos no sustituyen la revisión de cada salida o consulta.
- **Archivos:** el disco `documents` apunta a `storage/app/documents`; descarga y vista previa usan rutas de aplicación. La carga inicial y las versiones aplican límite `MAX_UPLOAD_SIZE_KB` (configuración predeterminada: 512000 KB) y lista de extensiones permitidas: `pdf`, `doc`, `docx`, `xls`, `xlsx`, `ppt`, `pptx`, `txt`, `csv`, `png`, `jpg`, `jpeg`, `webp`, `zip`. Las solicitudes aplican validaciones Laravel `mimes` y `extensions`.
- **SHA-256 y versiones:** se calcula el SHA-256 de cada carga y se guarda en la versión. La detección de duplicados compara versiones del mismo documento; no es deduplicación global ni el nombre físico se deriva del hash. El servicio calcula hashes de archivos almacenados cuando necesita recuperar un hash ausente, pero no verifica el binario en cada descarga.
- **Bloqueos y papelera:** bloqueo de dos horas; `documents:cleanup` libera vencidos y purga registros en papelera tras el plazo configurable. El Kernel programa el comando diariamente; el host debe ejecutar el scheduler.
- **Bitácora:** se registran acciones relevantes, IP y actor cuando existe. El modelo bloquea `update` y `delete` de instancias Eloquent, pero no hay un trigger o política de base de datos que impida escrituras masivas o SQL directo; por tanto, la garantía append-only es de aplicación, no una inmutabilidad física.
- **Enlaces temporales:** se genera un token aleatorio de 64 caracteres y se persiste su SHA-256; el enlace expira como máximo a los 30 días y puede revocarse. La revocación exige acceso de edición a la carpeta o privilegios de Administrador.
- **Respaldos:** el Administrador puede descargar un ZIP privado con filas de tablas de dominio seleccionadas y binarios de versiones. La restauración es aditiva (`insertOrIgnore`), no sobrescribe filas ni archivos existentes y no es una restauración completa de esquema/instancia. No incluye todas las tablas auxiliares de Laravel.

### API REST `/api/v1`

Las rutas de esta versión están bajo `auth:sanctum` y `active`. El grupo API aplica throttling. Los tokens personales pueden gestionarse desde la interfaz; la expiración global de Sanctum está configurada como `null`, por lo que no se establece un vencimiento global automático.

| Método | Endpoint | Función |
|---|---|---|
| `GET` | `/api/v1/documents` | Lista documentos activos autorizados; permite `per_page` entre 1 y 100, con valor predeterminado 25. |
| `GET` | `/api/v1/documents/{document}` | Devuelve metadatos de la versión vigente autorizada. |
| `GET` | `/api/v1/documents/{document}/download` | Descarga la versión vigente autorizada. |

La respuesta de documento incluye identificador, título, nombre de archivo, carpeta, número de versión, SHA-256, tamaño, etiquetas y URL de descarga. La API no expone en este momento rutas de carga, modificación, revisión o historial de versiones. También existe `GET /api/user` protegido por Sanctum, fuera del prefijo `/api/v1`.

El contrato se encuentra en [`docs/openapi.yaml`](./openapi.yaml), OpenAPI 3.0.3. Describe los tres endpoints de documentos de solo lectura de `/api/v1`.

## 6. Decisiones de diseño y fases cubiertas

### Fase 1 — Núcleo documental

Están implementados los flujos principales de autenticación y roles, gestión de usuarios, jerarquía de carpetas, carga/descarga/renombrado/movimiento, historial, restauración como nueva versión, bloqueos, búsqueda, papelera, retención y auditoría. La revisión de una versión no condiciona la consulta o descarga del Lector.

El núcleo está funcionalmente cubierto, con estos límites que deben considerarse antes de declarar cumplimiento técnico absoluto:

- La versión inicial recibe por defecto el comentario `Versión inicial`; el comentario escrito por el usuario es obligatorio para nuevas versiones.
- La inmutabilidad de metadatos de versión y bitácora se implementa en eventos Eloquent, no con restricciones de base de datos contra todas las formas de actualización/eliminación.
- La deduplicación SHA-256 es por historial de documento y no organiza el almacenamiento por contenido.
- La lista de formatos permitidos es configurable en `config/filesystems.php`; no equivale a aceptar cualquier formato.
- La purga automática requiere que el scheduler de Laravel esté activo en el entorno de despliegue.

### Fase 2 — Colaboración

Se incorporan permisos heredados por rol en carpetas, etiquetas, comentarios asociados a versiones, menciones, notificaciones en bandeja y correo, y estados de revisión opcional (`Pendiente`, `Revisada`, `Con observaciones`). La comparación de versiones presenta metadatos y SHA-256, no un diff textual. Los comentarios se asocian a versión, no a un hilo independiente del documento.

### Fase 3 — Complementos

Hay vistas previas protegidas para PDF e imágenes y soporte de previsualización para algunos formatos adicionales; indexación de TXT/CSV/MD/LOG/JSON/DOCX y PDF cuando `pdftotext` está disponible; enlaces temporales de consulta; y creación/restauración administrativa de ZIPs de respaldo. La indexación tiene límite de tamaño y tiempo de extracción; la restauración de backup es de tipo merge, no una recuperación completa del sistema.

## Referencias de implementación

- Migraciones: [`database/migrations/`](../database/migrations/)
- Modelos: [`app/Models/`](../app/Models/)
- Servicios: [`app/Services/`](../app/Services/)
- Controladores: [`app/Http/Controllers/`](../app/Http/Controllers/)
- Rutas web: [`routes/web.php`](../routes/web.php)
- Rutas API: [`routes/api.php`](../routes/api.php)
- Configuración de almacenamiento y límites: [`config/filesystems.php`](../config/filesystems.php)
- Especificación de API: [`docs/openapi.yaml`](./openapi.yaml)
