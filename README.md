<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Revisión, publicación e integridad documental

- El explorador entrega al cargar un índice compacto en memoria con carpetas y
  documentos activos permitidos por el rol. Al escribir filtra localmente, sin
  temporizador ni petición por tecla; normaliza acentos y separadores, prioriza
  coincidencias exactas/iniciales, palabras separadas y errores tipográficos cercanos,
  y resalta las coincidencias. Escape o Limpiar restaura la vista; Enter conserva el
  envío GET tradicional. Las acciones vuelven a cargar el explorador y regeneran el
  índice actualizado. Todos los usuarios con acceso de lectura pueden consultar,
  previsualizar y descargar la versión vigente y el historial, aunque esté pendiente
  de revisión; el estado y las observaciones son informativos.
- Los índices compuestos ayudan con listados activos, carpetas y ordenación. La
  búsqueda local no consulta la base de datos por tecla; en bases con muchos registros,
  el tamaño del índice inicial y la búsqueda SQL tradicional con comodín inicial
  pueden requerir optimización adicional.
- El buscador permite combinar texto con extensión, autor y fechas de carga de la
  versión vigente. La extensión admite `.pdf` o `pdf`; la fecha final incluye todo el
  día indicado. Los resultados respetan la papelera y el formulario conserva los filtros.
- El Administrador puede editar usuarios, cambiar su rol y contraseña, y desactivar o
  reactivar cuentas sin eliminar su historial. No se permite desactivar la propia cuenta
  ni dejar al sistema sin un Administrador activo; cada cambio queda en la bitácora.
- Las versiones nuevas comienzan como `Pendiente`. El rol Revisor y el Administrador
  pueden marcar cada versión como `Pendiente`, `Revisada` o `Con observaciones`, y añadir
  una nota opcional. El cambio queda registrado con el usuario y la fecha en la bitácora.
- La revisión es opcional: el Lector ve y descarga de inmediato la versión vigente y
  todas las versiones anteriores, sin que el estado de revisión condicione su acceso.
- Las cargas registran el hash SHA-256. Una nueva versión idéntica a cualquier versión
  previa del mismo documento se rechaza y el intento queda en la bitácora.
- El visor dedicado muestra PDF, imágenes rasterizadas y archivos de texto/código en el
  navegador. DOCX se renderiza con `docx-preview` en el cliente, conservando el diseño del
  documento; el binario se obtiene de una ruta autenticada que vuelve a validar el rol y la
  versión autorizada. XLSX, XLS y CSV se muestran como tablas con pestañas; el CSV detecta
  UTF-8 o Windows-1252. PPTX y otros formatos no compatibles muestran el nombre real y una
  tarjeta con acceso a la descarga; para presentaciones se recomienda subir también un PDF.
  Las librerías de los visores están fijadas por versión e integridad SRI.
- Los bloqueos de edición vencen al superar dos horas desde `locked_at`; al liberar un
  bloqueo vencido se registra el evento en la bitácora.
- Editores y Administradores pueden renombrar o mover documentos y carpetas. Los
  movimientos de carpetas rechazan ciclos y destinos en la papelera; los documentos
  bloqueados por otro usuario no se pueden renombrar ni mover.
- Cada carga, incluida la versión inicial, requiere un comentario de cambio de 3 a 500
  caracteres. Las versiones guardan inmutables sus metadatos de creación; solo se puede
  actualizar la información de revisión.
- El límite de subida se configura con `MAX_UPLOAD_SIZE_KB` (por defecto, `512000` KB,
  equivalentes a 500 MB). La validación y las vistas usan el mismo valor. El servidor PHP
  también debe permitir ese tamaño mediante `upload_max_filesize` y `post_max_size`.
- Las versiones existentes al aplicar la migración de revisión se consideran aprobadas
  para conservar el acceso previo; las cargas posteriores empiezan como pendientes.

## Acceso de desarrollo mediante Cloudflare Tunnel

Este procedimiento sirve para mostrar la aplicación local desde otro dispositivo. No es
un despliegue de producción: un Quick Tunnel publica la aplicación en Internet mientras
`cloudflared` esté ejecutándose. Usa únicamente datos de prueba, cambia las credenciales
de demostración y no subas documentos confidenciales.

1. Instala `cloudflared` para Windows desde la
   [página oficial de descargas](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/downloads/)
   y comprueba que `cloudflared --version` funciona en PowerShell.
2. En la raíz del proyecto, inicia Laravel en loopback:

   ```powershell
   php artisan serve --host 127.0.0.1 --port 8000
   ```

3. En una segunda ventana de PowerShell, inicia el Quick Tunnel:

   ```powershell
   cloudflared tunnel --url http://127.0.0.1:8000
   ```

4. Copia la URL HTTPS `https://...trycloudflare.com` que muestra la terminal y ábrela
   desde el dispositivo que hará la demostración. La URL temporal cambia al reiniciar el
   túnel; deja ambas terminales abiertas durante la prueba.
5. Para la sesión HTTPS, configura `SESSION_SECURE_COOKIE=true` en `.env`; para volver
   al acceso local HTTP, quítalo o configúralo en `false`. Si hay configuración cacheada,
   ejecuta `php artisan config:clear`. `TRUSTED_PROXIES=127.0.0.1,::1` permite que
   Laravel reconozca los encabezados HTTPS enviados por el proxy local de cloudflared.

Los Quick Tunnels son temporales y están pensados para pruebas. No expongas servicios de
base de datos ni uses credenciales o información real. Consulta la
[guía oficial de Quick Tunnels](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).
