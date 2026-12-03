# Manual de Usuario

## 1. Introducción y acceso al sistema

### ¿Para qué sirve esta plataforma?

La plataforma permite guardar y consultar documentos en un mismo lugar, organizados por carpetas. En vez de depender de carpetas compartidas donde varias personas pueden reemplazar un archivo sin dejar claro qué cambió, aquí cada actualización se guarda como una nueva versión. El historial conserva las anteriores para que puedas consultarlas y, si hace falta, recuperar una como una versión nueva.

El acceso a carpetas y acciones depende de tu perfil y de los permisos que te haya asignado la persona administradora. Si no encuentras una carpeta o no ves una acción que necesitas, consulta con esa persona.

### Iniciar sesión

1. Abre en tu navegador la dirección de la plataforma que te proporcionó tu organización.
2. En la pantalla **Iniciar sesión**, escribe tu **Correo electrónico** y tu **Contraseña**.
3. Si estás usando un equipo personal y protegido, puedes marcar **Recordarme en este equipo**. Esto permite que el sistema recuerde tu acceso en ese equipo. No lo marques en equipos compartidos o públicos.
4. Selecciona **Entrar**.

Si los datos no coinciden, verás el mensaje: **«El correo o la contraseña no coinciden. Revise los datos e inténtelo de nuevo.»** Verifica que hayas escrito bien el correo y la contraseña. Si el problema continúa o tu cuenta está desactivada, pide ayuda a la persona administradora.

[INSERTAR CAPTURA DE PANTALLA: pantalla «Iniciar sesión», con los campos Correo electrónico, Contraseña, Recordarme en este equipo y el botón Entrar]

### Cerrar sesión

Cuando termines, selecciona **Cerrar sesión** en la parte superior de la pantalla. Si usaste un equipo que otras personas pueden utilizar, cierra la sesión antes de retirarte y cierra también la ventana del navegador.

[INSERTAR CAPTURA DE PANTALLA: menú superior con la opción «Cerrar sesión»]

### Perfiles de usuario

Las acciones disponibles pueden variar también según los permisos de cada carpeta.

| Perfil | Qué puedes hacer habitualmente |
|---|---|
| **Lector** | Abrir las carpetas disponibles, consultar documentos, ver la vista previa y descargar copias. No puede subir versiones ni organizar archivos. |
| **Revisor** | Hacer lo mismo que un Lector y, además, dejar comentarios o menciones y guardar el resultado de la revisión de una versión. No reemplaza ni modifica el archivo. |
| **Editor** | Crear carpetas, subir documentos y nuevas versiones, organizar archivos, bloquearlos mientras trabaja, añadir etiquetas y crear enlaces temporales, cuando tenga permiso de edición en la carpeta. |
| **Administrador** | Realizar las tareas de gestión, además de administrar cuentas y permisos. También puede recuperar elementos de la papelera y realizar acciones administrativas adicionales. |

Si tu perfil tiene acceso limitado a una carpeta, algunas acciones no aparecerán o el sistema no permitirá completarlas. En ese caso, solicita el permiso necesario.

## 2. Navegación y organización en carpetas

### Conocer la pantalla principal

Después de iniciar sesión llegarás a **Panel principal**. Selecciona **Abrir explorador de documentos** o **Explorar** para ver **Documentos**.

En la parte superior del explorador aparece la ruta de navegación, que comienza en **Inicio**. Cada nombre después de «/» indica una carpeta dentro de otra. Puedes seleccionar un nombre de la ruta para volver a esa ubicación.

En la lista:

- Las carpetas aparecen con el símbolo de carpeta. Selecciona el nombre para abrirlas.
- Los documentos muestran su título, nombre de archivo, versión, estado de revisión, tamaño, autor y fecha.
- La etiqueta `v1`, `v2` u otro número indica la versión vigente.
- Los estados de revisión que puedes ver son **Pendiente**, **Revisada** y **Con observaciones**.
- Si un documento está ocupado por otra persona, verás **Bloqueado por** seguido de su nombre.

[INSERTAR CAPTURA DE PANTALLA: explorador «Documentos» con la ruta de navegación, una carpeta y un documento con sus columnas de información]

En el menú superior también están **Panel principal**, **Documentos** y **Notificaciones**. Según tu perfil, pueden aparecer **Papelera**, **Usuarios**, **Bitácora** o **Respaldos**. El menú **API** está disponible para usos de integración y no se necesita para las tareas habituales de consulta o edición.

### Crear una carpeta

1. Abre **Documentos** y entra en la carpeta donde quieres crear la nueva.
2. En el bloque **Crear carpeta**, escribe el nombre en **Nombre de la carpeta**.
3. Selecciona **Crear carpeta**.

La nueva carpeta aparecerá dentro de la ubicación actual. Para crear una carpeta principal, hazlo desde la raíz **Documentos**.

[INSERTAR CAPTURA DE PANTALLA: bloque «Crear carpeta» con el campo Nombre de la carpeta y el botón Crear carpeta]

### Renombrar o mover una carpeta

1. En la fila de la carpeta, abre **Organizar**.
2. Para cambiar el nombre, edita el campo **Renombrar carpeta** y selecciona **Guardar nombre**.
3. Para cambiar su ubicación, usa **Mover carpeta**, elige una carpeta de destino o **Carpeta raíz**, y selecciona **Mover**.

El sistema no permite mover una carpeta dentro de sí misma ni dentro de una carpeta que esté dentro de ella. Si el destino no está disponible, pide ayuda a la persona administradora.

[INSERTAR CAPTURA DE PANTALLA: menú «Organizar» de una carpeta con las opciones «Renombrar carpeta» y «Mover carpeta»]

### Usar etiquetas

Las etiquetas ayudan a reconocer o agrupar carpetas y documentos. En **Organizar**, escribe una o varias etiquetas separadas por comas y selecciona **Guardar etiquetas**. Por ejemplo: `Contratos, 2026, Proveedores`.

[INSERTAR CAPTURA DE PANTALLA: opción «Etiquetas (separadas por coma)» y botón «Guardar etiquetas»]

### Buscar documentos y carpetas

1. En el campo **Buscar documentos y carpetas**, escribe una parte del título, del nombre del archivo o de la carpeta.
2. Puedes seleccionar **Buscar** o revisar los **Resultados instantáneos**, que aparecen mientras escribes.
3. Si quieres precisar la búsqueda, abre **Filtros avanzados**.
4. Completa uno o varios campos: **Extensión**, **Autor**, **Desde** y **Hasta**. En **Extensión** puedes escribir, por ejemplo, `pdf` o `.pdf`.
5. Selecciona **Aplicar filtros**. Para empezar de nuevo, selecciona **Limpiar filtros**.

La búsqueda muestra elementos activos; los elementos enviados a la papelera se consultan desde **Papelera**.

[INSERTAR CAPTURA DE PANTALLA: buscador «Buscar documentos y carpetas» con «Filtros avanzados» desplegado]

## 3. Subir, consultar y descargar documentos

### Subir un archivo nuevo

Esta acción está disponible para **Editor** y **Administrador** con permiso de edición en la carpeta.

1. Entra en la carpeta donde guardarás el documento. Si quieres que quede en la raíz, permanece en **Documentos**.
2. En el bloque **Subir archivo**, escribe el nombre que quieres mostrar en **Título**.
3. En **Archivo**, selecciona **Elegir archivo** (el texto exacto del botón puede variar según el navegador) o arrastra el archivo desde tu computadora hasta el recuadro.
4. Revisa el límite de tamaño que aparece junto al campo. La configuración predeterminada permite archivos de hasta **500 MB**; el valor real se muestra en pantalla y puede variar según la configuración de la organización.
5. Comprueba que el formato esté permitido y selecciona **Subir archivo**. Durante la carga puede aparecer el porcentaje de avance.

Los formatos permitidos de forma predeterminada son: **.PDF, .DOC, .DOCX, .XLS, .XLSX, .PPT, .PPTX, .TXT, .CSV, .PNG, .JPG, .JPEG, .WEBP y .ZIP**. La lista que ves en la pantalla es la referencia para tu instalación.

[INSERTAR CAPTURA DE PANTALLA: bloque «Subir archivo» con Título, Archivo, límite de tamaño, formatos permitidos y botón Subir archivo]

### Ver y descargar un documento

- Selecciona **Vista previa** para abrir una vista en el navegador. Los PDF y las imágenes compatibles pueden verse directamente; algunos otros formatos también tienen vista previa.
- En la vista previa, selecciona **Descargar original** para guardar una copia en tu computadora o **Cerrar** para regresar.
- Selecciona **Descargar** en la fila del documento si quieres obtener una copia sin abrir la vista previa.

Si aparece **Vista previa no disponible**, utiliza **Descargar original** o **Descargar**.

[INSERTAR CAPTURA DE PANTALLA: acciones «Vista previa» y «Descargar» en la fila de un documento]

[INSERTAR CAPTURA DE PANTALLA: vista previa con «Descargar original» y «Cerrar»]

### Renombrar o mover un documento

1. En la fila del documento, abre **Organizar**.
2. Para cambiar el título que se muestra en el explorador, modifica **Renombrar documento** y selecciona **Guardar nombre**.
3. Para cambiarlo de ubicación, usa **Mover documento**, elige el destino o **Carpeta raíz**, y selecciona **Mover**.

También encontrarás las opciones **Renombrar** y **Mover** en la parte superior de **Historial de versiones**. Cambiar el título no elimina el historial del documento.

[INSERTAR CAPTURA DE PANTALLA: menú «Organizar» de un documento con las opciones para renombrarlo y moverlo]

## 4. Trabajo seguro sin sobrescrituras: bloqueo y nuevas versiones

### Paso 1 — Bloquear antes de editar

Si vas a trabajar en un documento, avisa a tus compañeros usando el bloqueo:

1. En la fila del documento, selecciona **Bloquear** antes de empezar a editar.
2. El sistema confirmará **«El documento quedó bloqueado para edición.»** y mostrará **Bloqueado por** con tu nombre.
3. Descarga el archivo, realiza los cambios en tu computadora y conserva el original hasta que termines.

El bloqueo dura **2 horas**. Si vence, el sistema lo libera automáticamente. Mientras otro usuario tenga un bloqueo vigente, no podrás subir una nueva versión ni renombrar o mover ese documento. La consulta y descarga siguen disponibles.

Si tú tienes el bloqueo y terminas antes, puedes usar **Desbloquear**. Una persona administradora también puede liberar un bloqueo. Si el documento está bloqueado por un compañero, coordina con esa persona antes de continuar.

[INSERTAR CAPTURA DE PANTALLA: documento con la acción «Bloquear» y, después, el aviso «Bloqueado por»]

### Paso 2 — Subir una versión actualizada

1. Cuando hayas terminado de editar, abre **Historial / Versiones** o selecciona **Subir nueva versión**.
2. En **Subir nueva versión**, elige el archivo actualizado o arrástralo al recuadro.
3. Completa **¿Qué cambió en esta versión? (Obligatorio)** con una explicación breve y clara. Por ejemplo: «Se actualizaron los importes del segundo trimestre».
4. Selecciona **Guardar nueva versión**.

El sistema conserva el archivo anterior, registra quién hizo el cambio y cuándo, y libera el bloqueo al guardar correctamente la nueva versión. Si el archivo es idéntico a una versión ya registrada, verás el aviso **«Este archivo es idéntico a una versión ya registrada; no se creó otra versión.»**

[INSERTAR CAPTURA DE PANTALLA: formulario «Subir nueva versión» con el archivo, el comentario obligatorio y el botón «Guardar nueva versión»]

### Paso 3 — Consultar el historial o recuperar una versión anterior

1. En la fila del documento, selecciona **Historial / Versiones**.
2. En **Historial de versiones**, revisa las columnas **Versión**, **Comentario de carga**, **Revisión**, **Archivo y tamaño**, **Autor** y **Fecha y hora**.
3. Usa **Vista previa** o **Descargar** en la fila de una versión para consultarla.
4. Para volver a una versión anterior, selecciona **Restaurar** junto a esa versión y confirma la acción.

Restaurar no borra los cambios posteriores. El sistema guarda el contenido restaurado como una versión nueva y conserva el historial. Si no ves **Restaurar**, la versión puede ser la actual, el documento puede estar bloqueado por otra persona o tu perfil puede no tener permiso de edición.

[INSERTAR CAPTURA DE PANTALLA: tabla «Historial de versiones» con autor, fecha, comentario y acciones «Vista previa», «Descargar» y «Restaurar»]

## 5. Colaboración, revisión opcional y enlaces compartidos

### Dejar un comentario o mencionar a alguien

En **Historial de versiones**, el perfil **Revisor** (y también Administrador) puede usar **Comentario / mención** en la fila de una versión:

1. Escribe el comentario en el recuadro.
2. Para mencionar a una persona, escribe `@` seguido de su nombre de usuario, como indica el ejemplo en pantalla.
3. Selecciona **Agregar comentario**.

El comentario queda asociado a esa versión. Si no ves el campo, pide a la persona administradora que revise tus permisos.

[INSERTAR CAPTURA DE PANTALLA: campo «Comentario / mención» y botón «Agregar comentario» en el historial]

### Guardar una revisión opcional

La revisión sirve para dejar constancia del resultado, pero no bloquea la consulta ni la descarga de un documento.

1. En la fila de la versión, elige **Pendiente**, **Revisada** o **Con observaciones**.
2. Si hace falta, escribe una nota en **Escribe una nota u observación (opcional)**.
3. Selecciona **Guardar revisión**.

El estado y la nota aparecerán junto a la versión para que los demás puedan consultarlos. Una versión **Pendiente** se puede seguir viendo y descargando.

[INSERTAR CAPTURA DE PANTALLA: selector de estado de revisión, campo de observación y botón «Guardar revisión»]

### Crear y revocar un enlace temporal

Un enlace temporal permite que quien lo reciba consulte y descargue una versión sin entrar a la plataforma. Compártelo solo con las personas que deban recibirlo.

1. En **Historial de versiones**, localiza el formulario para crear el enlace.
2. En **Versión a compartir**, deja **Versión vigente** o selecciona una versión específica.
3. En **Vence el**, elige la fecha y hora de vencimiento. El enlace puede tener una duración de hasta 30 días.
4. Selecciona **Crear enlace temporal**.
5. Copia el enlace que aparece en **Enlace copiable, mostrado una sola vez:** y envíalo a la persona destinataria. Guárdalo antes de salir de la página, ya que el enlace completo se muestra una sola vez.

La persona que abra el enlace verá **Enlace temporal de solo lectura**, la fecha de vencimiento y el botón **Descargar documento**.

Para dejar de compartirlo antes de la fecha elegida, busca el enlace en **Enlaces emitidos** y selecciona **Revocar**. Necesitas permiso de edición en la carpeta; si la acción no está disponible o el sistema no te deja completarla, consulta con la persona administradora. El estado del enlace se mostrará como **Activo**, **Revocado** o **Vencido**.

[INSERTAR CAPTURA DE PANTALLA: formulario con «Versión a compartir», «Vence el» y «Crear enlace temporal»]

[INSERTAR CAPTURA DE PANTALLA: mensaje «Enlace copiable, mostrado una sola vez» y lista «Enlaces emitidos» con la acción «Revocar»]

### Consultar notificaciones

1. Selecciona **Notificaciones** en el menú superior.
2. Las notificaciones nuevas aparecen resaltadas. Selecciona **Abrir y marcar leída** para abrir el aviso y marcarlo como leído.
3. Si quieres marcar todos los avisos a la vez, selecciona **Marcar todas como leídas**.
4. En una notificación ya leída, usa **Abrir** para volver al enlace relacionado.

[INSERTAR CAPTURA DE PANTALLA: página «Notificaciones» con un aviso nuevo y las opciones para abrirlo o marcar todos como leídos]

## 6. Papelera de reciclaje y recuperación

Los perfiles **Editor** y **Administrador** pueden enviar documentos o carpetas a la papelera.

### Enviar a la papelera

1. En la fila del documento o carpeta, selecciona **Enviar a papelera**.
2. Lee el mensaje de confirmación y confirma solo si estás seguro. Al enviar una carpeta, también se envía su contenido.

El elemento deja de aparecer en el explorador normal, pero permanece en **Papelera** durante el plazo que indique esa pantalla. El plazo es configurable; el valor predeterminado es **30 días**. En cada fila puedes revisar la fecha de eliminación y **Días restantes**.

[INSERTAR CAPTURA DE PANTALLA: acción «Enviar a papelera» y mensaje de confirmación]

### Restaurar un elemento

1. Abre **Papelera** desde el menú superior.
2. Busca el elemento en la sección **Carpetas** o **Documentos**.
3. Selecciona **Restaurar** y confirma la acción.

Si un elemento está dentro de una carpeta que también está en la papelera, primero restaura la carpeta superior. Por regla general, puede restaurarlo quien lo envió a la papelera o una persona administradora.

La opción **Eliminar definitivamente** solo aparece para Administrador. Esa acción no se puede deshacer.

[INSERTAR CAPTURA DE PANTALLA: página «Papelera» con el plazo de retención, «Días restantes» y el botón «Restaurar»]

## 7. Preguntas frecuentes

### ¿Qué hago si un archivo aparece bloqueado por un compañero?

No intentes subir otra versión. Contacta a la persona cuyo nombre aparece junto a **Bloqueado por** y acuerda cuándo terminará. El bloqueo vence automáticamente después de 2 horas. Si la persona no está disponible, consulta con un Administrador.

### ¿Puedo perder mis cambios anteriores si subo una versión equivocada?

Las versiones anteriores se conservan en **Historial de versiones**. Puedes consultar la que necesitas y, si tienes permiso de edición, usar **Restaurar**. La restauración crea una versión nueva; no elimina el historial.

### ¿Por qué no me deja subir un archivo `.exe`, `.bat` u otro formato?

La plataforma solo acepta los formatos permitidos que aparecen en el formulario **Subir archivo**. Por seguridad, los formatos ejecutables como `.exe` y `.bat` no están en la lista. Si necesitas trabajar con otro formato, consulta con la persona administradora.

### ¿Por qué aparece un mensaje que dice que el archivo ya está registrado?

El contenido del archivo coincide con una versión que ya existe para ese documento. No se creó una versión repetida. Comprueba que hayas seleccionado el archivo actualizado; si el contenido sí cambió, vuelve a guardar el archivo desde el programa que utilizas y súbelo de nuevo con un comentario claro.

### ¿Por qué no veo «Subir archivo», «Organizar» o «Restaurar»?

Esas opciones dependen de tu perfil y del permiso asignado a la carpeta. **Lector** y **Revisor** no suben ni organizan documentos. Si necesitas hacer una tarea de edición o recuperar una versión, solicita ayuda a la persona administradora.

### ¿Qué hago si un enlace compartido dejó de funcionar?

Puede haber vencido, haber sido revocado o estar mal copiado. Pide a quien lo creó que revise su estado en **Enlaces emitidos**. Si ya no es válido, esa persona puede crear un **enlace temporal** nuevo.

---

**Nota:** Los nombres de las opciones pueden variar si la organización actualiza la plataforma. Para problemas de acceso, permisos o formatos, contacta a la persona administradora de tu organización.
