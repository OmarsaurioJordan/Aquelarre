# Backend de Aquelarre

## 1. Alcance y fuentes

Este documento describe las reglas, entradas, resultados y responsabilidades de la lógica del backend. Es específico para Aquelarre y debe cumplirse junto con `README.md`, `backend/database.md`, `front_general/design.md` y `front_admin/design.md`.

- `backend/database.md` describe el modelo. Una vez creada la base de datos, no se debe modificar su estructura por cuenta propia.
- `backend/database.php` crea las tablas solamente la primera vez.
- `backend/config.php` contiene la conexión PDO y las funciones maestras `doQuery()`, `getList()`, `new_token()` y `new_clave()`. Esas funciones deben usarse para las consultas SQL.
- `backend/email.php` contiene el envío SMTP y la recuperación de claves. No se debe sustituir ni modificar su contrato.
- `backend/ctrl_*.php` implementan las operaciones públicas o administrativas para las entidades.
- `backend/serv_*.php` agrupan operaciones compartidas o que requieren transacciones.
- Todos los servicios deben estar en PHP, sin frameworks ni librerías externas adicionales.
- Los identificadores, roles y permisos nunca deben enviarse desde el cliente y confiarse. El backend debe leer el usuario autenticado desde la sesión.
- Todos los tiempos se trabajan en hora local de Colombia. PHP debe usar `America/Bogota` y las consultas deben considerar el reloj local del servidor.

## 2. Convenciones generales

### Organización

Mantener la lógica separada de la presentación:

- Los controladores reciben solicitudes, validan sesión y datos, autorizan, ejecutan consultas y devuelven JSON.
- Los servicios no imprimen HTML ni JSON y no deben abrir vistas.
- Las vistas PHP solo muestran datos y llaman al backend mediante AJAX o formularios multipart.
- No incluir credenciales, claves SMTP, contraseñas ni datos privados en las respuestas JSON.

### Método de comunicación

Las operaciones de lectura pueden recibir `GET`; las operaciones que crean, modifican, eliminan o suben archivos deben recibir `POST`. Los archivos se reciben mediante `multipart/form-data`.

Los controladores pueden aceptar un parámetro `accion` para distinguir operaciones. También pueden usar rutas PHP claras como `?accion=buscar`; no debe inferirse seguridad solo por el nombre de la acción.

Todos los controladores deben comenzar con `session_start()` y validar `REQUEST_METHOD`, sesión, datos y permisos según corresponda.

### Respuesta JSON

Usar siempre la misma estructura que `backend/config.php`:

```json
{
  "success": true,
  "tipo": "tipo_de_respuesta",
  "data": {},
  "error": ""
}
```

- `success`: indica si la operación fue completada.
- `tipo`: clasifica el resultado para que el frontend muestre el estado adecuado.
- `data`: contiene el dato solicitado o `null` si no corresponde.
- `error`: texto seguro para el usuario. No debe incluir errores SQL, rutas internas ni trazas.

Las respuestas de login, creación, edición, eliminación y carga de archivos deben confirmar el identificador creado o actualizado cuando sea útil.

### Validación y seguridad

- Aplicar `trim()` a textos recibidos y rechazar campos obligatorios vacíos.
- Convertir números a enteros o flotantes solo después de validar el formato.
- Validar fechas con formatos definidos por el formulario; publicar fechas de evento sin segundos incorrectos debe ser rechazado.
- Validar rangos: calificaciones de 1 a 5 o 0 para anular; estados, géneros, zodiacos e identificadores contra registros reales.
- Usar exclusivamente consultas preparadas mediante `doQuery()`.
- Escapar siempre los datos al mostrarlos en HTML con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Validar el origen de las operaciones que cambian datos y protegerlas mediante token CSRF almacenado en la sesión.
- Validar MIME y extensión real de archivos PDF e imágenes. No confiar en `$_FILES['...']['name']` para decidir el tipo.
- Nunca aceptar rutas locales ni nombres enviados por el cliente como destinos de archivo.
- Si un archivo se rechaza, no debe quedar guardado parcialmente.
- La eliminación de archivos solo se realiza después de confirmar que no son necesarios por otra referencia o después de completar la edición en que se reemplazan.

### Paginación

Los listados bajo demanda deben usar cursor o paginación, con tamaño fijo o limitado por el servidor. Deben ordenar de forma estable con `id` como desempate.

Los resultados deben incluir:

- `items`: registros de la página.
- `cursor`: cursor para la página siguiente o `null`.
- `tiene_mas`: booleano opcional.

Ninguna búsqueda debe exponer contraseñas, `pass_recupera`, tokens de sesión, teléfono privado ni otros datos no previstos.

### Zona horaria

Usar los nombres de zona horaria de Colombia en lugar de convertir o asumir UTC. Los filtros por “hoy”, semana y mes deben calcularse desde la fecha local.

## 3. Sesión y autenticación

### Estados de acceso

La sesión contiene el identificador real del usuario y se valida contra `aqlr_usuarios.estado_id`.

- **Miembro**: acceso completo a vistas generales e interacciones permitidas.
- **Restringido**: puede entrar y navegar, pero no puede ver ni descargar PDF, ver información detallada de usuarios ni crear solicitudes.
- **Bloqueado** y **Eliminado**: no pueden iniciar sesión ni conservar acceso activo.
- **Administrador**: puede usar todas las acciones administrativas excepto dar o quitar roles administrativos.
- **Master**: puede usar todas las acciones administrativas y cambiar roles administrativos.

El estado del usuario debe verificarse nuevamente en el backend en cada operación sensible. Una vista no constituye autorización.

### Login

Operación: `ctrl_usuarios.php`, acción `login`.

Entrada:

- `email`
- `password`

Comportamiento:

1. Buscar la sesión por email con consulta preparada.
2. Verificar el hash con `password_verify()`.
3. Permitir únicamente estados Miembro, Restringido, Administrador y Master.
4. Crear o actualizar `token`, `fecha_token` y variables mínimas de sesión.
5. Actualizar `actividad` del usuario al ingresar y al hacer búsquedas o consultas importantes.

No revelar si falló el email o la contraseña. Al fallar no crear sesión ni devolver datos privados.

### Logout

Operación: `ctrl_usuarios.php`, acción `logout`.

Debe limpiar todas las variables de sesión, destruir la sesión y crear una nueva sesión vacía si fuese necesario. El frontend debe volver a una vista pública de login.

### Recuperación de contraseña

Operación: `ctrl_usuarios.php`, acción `recuperar`.

Entrada: `email`.

Debe generar una clave con `new_clave()`, guardar su hash PHP en `pass_recupera`, llamar a `sendClave()` de `backend/email.php` y responder sin revelar si el correo existe. La clave aleatoria permite iniciar sesión temporalmente y debe respetar el estado de acceso del usuario.

Al iniciar sesión con `pass_recupera`, se considera recuperación pendiente. Si no existe contraseña nueva válida, el usuario debe ir al cambio de contraseña.

### Cambio de contraseña

Operación: `ctrl_usuarios.php`, acción `cambiar_clave`.

Entrada:

- `clave_actual`
- `clave_nueva`
- `clave_confirmacion`

Debe exigir autenticación, verificar `clave_actual` contra `password`, exigir coincidencia de las dos claves nuevas y forzar una longitud mínima razonable validada en backend. Al guardar el nuevo hash también debe limpiar `pass_recupera`.

### Actividad

Actualizar `aqlr_usuarios.actividad` al inicio de sesión y en búsquedas o consultas relevantes. Una vista sin interacción no debe aumentar estadísticas artificialmente.

## 4. Ctrl Usuarios

El controlador cubre login, logout, recuperación, contraseña, perfil propio, perfil público y administración de usuarios.

### Perfil propio

Acción `editar_perfil`.

Campos editables:

- `alias`
- `pais_id`
- `filename` opcional como nueva foto
- `description`
- `link`
- `telefono`
- `is_visible`

El usuario solo puede editar su propio registro. `alias` debe ser único. `pais_id` debe existir. `link` debe ser una URL válida si no está vacío. No se permite editar nombre, nacimiento, género, zodiaco, estado ni permisos desde el perfil.

El avatar se procesa en navegador antes del envío mediante `scripts/procesa_fotos.js`: 128x128, fondo tratado para eliminarlo cuando sea posible y WebP. El backend también valida el resultado. El nombre almacenado debe ser un hash aleatorio y la imagen debe vivir en `data/fotos/`.

Si no se cambió o se eliminó el avatar, se conserva o elimina el anterior según el campo enviado. Al reemplazar o eliminar, borrar el archivo anterior solamente después de guardar la base de datos correctamente.

### Acciones propias

- `activar_visibilidad` establece `is_visible`.
- `obtener_actual`: devuelve el usuario actual sin datos privados innecesarios según el contexto.

### Búsqueda general

Acción `buscar`.

Filtros:

- alias parcial
- género
- país, incluyendo Colombia o no Colombia
- zodiaco
- con o sin link
- `is_visible`
- actividad desde una fecha

Orden estable por alias y después por id. Solo deben aparecer usuarios activos. `is_visible=false` devuelve alias y avatar; no devuelve nombre legal, género, país, zodiaco, descripción, link, teléfono ni actividad detallada.

Para administradores se agregan filtros de `estado_id`, se incluyen usuarios bloqueados o eliminados cuando corresponda y se pueden mostrar todos los datos privados necesarios.

### Detalle

Acción `ver`.

General:

- Devuelve alias, género, país, avatar, zodiaco, descripción, link y actividad.
- Edad se calcula en backend solo en años a partir de `nacimiento`; no es necesario exponer el campo de nacimiento al público.
- Si `is_visible=false`, limitar el resultado a alias y avatar.
- El teléfono nunca debe devolverse fuera del contexto administrativo.

Administrativo:

- Devuelve todos los datos básicos del usuario, incluyendo teléfono y estado.
- Permite seleccionar el registro para editarlo.

### CRUD administrativo

Acciones `crear` y `editar`.

Campos de creación:

- `nombre`
- `nacimiento`
- `genero_id`
- `pais_id`
- `zodiaco`
- `email`
- `is_visible`
- `estado_id`, Miembro por defecto

El email debe pertenecer a una cuenta válida y se debe guardar en `aqlr_sesions.email`. El país puede crearse in situ desde el frontend usando `ctrl_paises.php`.

Campos de edición:

- Los anteriores
- `estado_id`

Solo Master puede pasar un usuario a Administrador o Master, o quitarle esos roles. Si el usuario actual no es Master, el cambio de estado administrativo debe rechazarse sin modificar otro campo.

Crear un usuario genera el registro de usuario y su registro de sesión. La contraseña inicial debe gestionarse mediante el flujo de recuperación o por una clave generada enviada por `email.php`; no almacenar nunca una contraseña en texto plano.

Toda creación, edición y cambio de estado administrativo debe registrar una auditoría con el administrador ejecutor y una descripción de la acción.

## 5. Ctrl Libros

### Búsqueda

Acción `buscar`.

Filtros generales:

- nombre parcial
- nombre de autor parcial
- `idioma_id`
- `pais_id`
- uno o varios `etiqueta_id`
- orden por registro, calificación, descargas, vistas o fecha publicada

La carga es bajo demanda y conserva filtros, orden, resultados y cursor en el frontend. Los resultados activos son los predeterminados.

Los administradores pueden filtrar por `is_activo`, incluido falso.

Las fichas deben devolver datos suficientes para lista: id, nombre, autor, idioma, país, calificación, vistas, descargas y publicación.

### Detalle

Acción `ver`.

Devuelve datos completos del libro, etiquetas, calificación promedio, vistas, descargas y las interacciones públicas.

Abrir la vista del PDF desde la aplicación debe:

1. Registrar un incremento en `vistas`.
2. Asegurar que el libro esté activo y el usuario tenga acceso.
3. Servir el PDF con nombre seguro desde `data/libros/`.

Descargar el PDF debe aumentar `downloads` y entregar el archivo. Un usuario restringido no puede descargar ni ver un PDF.

### Interacción con libros

Acción `interaccion`.

Campos:

- `libro_id`
- `calificacion`, de 0 a 5
- `comentario`

Debe existir como máximo un registro por usuario y libro en `aqlr_usuarios_libros`.

- Calificación 0 elimina la calificación pero conserva el comentario si existe.
- Comentario vacío elimina el comentario pero conserva la calificación si existe.
- Si calificación y comentario quedan vacíos, puede eliminarse el registro completo.
- Crear o actualizar recalcula `aqlr_libros.calificacion` como promedio de calificaciones mayores que cero.

La interacción propia se muestra primero en el detalle y permite editarla. Los demás usuarios se muestran por `actualiza` descendente.

### CRUD administrativo

Acciones `crear` y `editar`.

Campos:

- PDF `filename`
- `nombre`
- `autor_id`
- `idioma_id`
- `pais_id`
- `publicado`
- `description`
- `is_activo`
- etiquetas múltiples

La creación usa PDF obligatorio. El nombre original del PDF debe conservarse en `data/libros/`, como indica el proyecto. `is_activo=true` por defecto.

La edición puede cambiar todos los campos e `is_activo`. Al desactivar no se elimina el PDF. Al reemplazar o eliminar el PDF de un libro activo o editado, eliminar el archivo anterior solo después de confirmar la actualización.

Autor, idioma, país y etiquetas pueden crearse in situ. Antes de crear un autor o catálogo nuevo se debe evitar duplicar un nombre según las reglas de unicidad de `database.md`.

Etiquetas asociadas se guardan o eliminan mediante `aqlr_etiquetas_libros`.

### Exportación

La exportación de datos de libros como CSV pertenece a `serv_exportacion.php` o al método administrativo correspondiente de `ctrl_libros.php`. Debe incluir los libros oficiales y no los PDF de solicitudes.

## 6. Ctrl Eventos

### Búsqueda

Acción `buscar`.

Filtros generales:

- nombre parcial
- costo máximo
- costo 0 para eventos gratuitos

Orden por `cuando` ascendente. Generalmente solo muestra eventos activos cuyo inicio sea hoy o posterior.

Los administradores pueden filtrar eventos por `is_activo` y por pasados o futuros.

### Detalle

Acción `ver`.

Debe devolver nombre, fecha y hora, lugar, responsable, etiqueta, libro relacionado, descripción, enlace, costo, imagen, aforo y estado solofile.

- Si `is_solofile=true`, la vista pública solo muestra la imagen y el enlace opcional; el libro asociado se muestra como enlace secundario.
- El responsable se presenta usando un usuario válido.
- El enlace solo se renderiza como enlace seguro y se abre en una pestaña nueva.

Debajo se incluyen las interacciones ordenadas por `actualiza` descendente: avatar, alias, comentario y asistencia. La interacción propia debe mostrarse primero.

### Interacción con eventos

Acción `interaccion`.

Campos:

- `evento_id`
- `asistencia_id`
- `comentario`

Existe como máximo un registro por usuario y evento. La asistencia se guarda con uno de los identificadores quemados de la tabla o se permite la respuesta sin asistencia.

- Comentario vacío elimina el comentario sin borrar necesariamente la asistencia.
- Si comentario y asistencia quedan vacíos, puede eliminarse el registro completo.
- Cambiar asistencia actualiza inmediatamente las estadísticas públicas.

### CRUD administrativo

Acciones `crear` y `editar`.

Campos:

- `nombre`
- `description`
- `cuando`
- `donde`
- `usuario_id` o responsable identificado por el administrador
- `etiqueta_id`
- `responsable_id`
- `libro_id`
- `link`
- `costo`
- imagen `filename`
- `is_solofile`
- `is_activo`
- `aforo`

El archivo promocional debe procesarse antes de enviarlo mediante `scripts/procesa_panfletos.js`: 1024 px de ancho, alto proporcional y WebP. El backend valida el tipo y renombra con hash aleatorio en `data/eventos/`. `is_activo=true` por defecto.

Al editar, reemplazar o eliminar una imagen debe borrar la anterior después de actualizar correctamente. Desactivar un evento no elimina su imagen ni sus interacciones.

## 7. Ctrl Solicitudes

### Crear solicitud

Acción `crear`, disponible para usuarios Miembro.

Campos:

- `filename` PDF opcional
- `comentario` opcional

Debe exigir al menos un PDF o un comentario no vacío. El PDF se guarda en `data/solicitudes/` conservando su nombre original. `atendedor_id` comienza en `null`. La acción debe registrar al usuario autenticado como `usuario_id`.

### Mis solicitudes

Acción `mis_solicitudes`.

Devuelve las solicitudes vigentes del usuario autenticado, ordenadas por registro descendente. Una solicitud vigente tiene `atendedor_id=null`.

### Búsqueda administrativa

Acción `buscar_admin`.

Solo usuarios administrativos pueden consultarla. Devuelve solicitudes vigentes con carga bajo demanda, filtro con o sin PDF y orden por registro descendente.

### Resolver solicitud

Acción `cerrar`, `rechazar_pdf` o `convertir_libro`.

- `cerrar`: marca `atendedor_id` con el administrador autenticado y cierra la solicitud sin archivo nuevo.
- `rechazar_pdf`: marca la solicitud atendida y elimina el PDF de `data/solicitudes/`.
- `convertir_libro`: usa `serv_libros.php` para mover el PDF a `data/libros/`, conservar su nombre original, crear el libro con los datos administrativos recibidos y cerrar la solicitud. La operación debe ser transaccional.

Antes de convertir, el administrador puede buscar libros por nombre con `ctrl_libros.php?action=buscar` para evitar duplicados. Esta búsqueda no modifica la solicitud.

Toda resolución administrativa debe registrarse en auditorías.

## 8. Ctrl Autores

Implementar búsqueda bajo demanda por coincidencia parcial de `nombre`.

Acciones administrativas:

- `crear`: crear autor con nombre, nacimiento y género.
- `editar`: actualizar los mismos campos.
- `eliminar`: eliminar definitivamente solo si no existe ningún libro que lo referencia.
- `buscar` e `in_situ`: búsqueda rápida para formularios.

Crear o editar debe rechazar nombres duplicados según la restricción de la base de datos.

## 9. Ctrl Etiquetas

Acciones:

- `listar`: lista completa sin carga bajo demanda ni filtros.
- `crear`: nombre, alias y descripción.
- `editar`: mismos campos.
- `eliminar`: eliminar solamente si no está asociada a ningún libro.
- `buscar` e `in_situ`: búsqueda parcial y creación rápida para formularios.

Nombre y alias deben ser únicos.

## 10. Ctrl Idiomas

Acciones:

- `listar`: lista completa sin carga bajo demanda ni filtros.
- `crear`: nombre y alias.
- `editar`: nombre y alias.
- `eliminar`: eliminar solamente si ningún libro lo utiliza.
- `buscar` e `in_situ`: coincidencia por nombre o alias.

Nombre y alias deben ser únicos.

## 11. Ctrl Paises

Acciones:

- `listar`: lista completa sin carga bajo demanda ni filtros.
- `crear`: nombre y alias.
- `editar`: nombre y alias.
- `eliminar`: eliminar solamente si ningún usuario ni libro lo utiliza.
- `buscar` e `in_situ`: coincidencia por nombre o alias.

Nombre y alias deben ser únicos.

## 12. Ctrl Estadisticas

Solo accesible para administradores.

Debe calcular y devolver:

- Eventos totales y activos.
- Usuarios totales.
- Usuarios administradores activos.
- Usuarios no administradores activos.
- Distribución por género entre usuarios no administradores activos.
- Actividad durante el último día, semana y mes.
- Libros activos totales.
- Vistas totales de libros activos.
- Descargas totales de libros activos.
- Asistencias confirmadas totales y en eventos activos.
- Comentarios totales en eventos y libros.
- Solicitudes totales y vigentes.

Debe permitir estadísticas precisas por etiqueta, idioma, país o autor elegidos: cantidad de libros activos asociados al registro seleccionado.

Las consultas deben usar rangos locales y no exponer datos personales innecesarios.

## 13. Auditorías

Las auditorías se generan dentro de `ctrl_usuarios.php`, `ctrl_solicitudes.php`, `ctrl_libros.php`, `ctrl_eventos.php`, `ctrl_autores.php`, `ctrl_etiquetas.php`, `ctrl_paises.php` y `ctrl_idiomas.php` cuando una acción modifica datos.

No se crean auditorías por búsquedas ni visualizaciones.

Cada registro incluye automáticamente:

- `usuario_id`: administrador autenticado.
- `accion`: descripción breve y precisa.
- `registro`: fecha y hora local.

El acceso a auditorías es administrativo. `buscar` admite:

- usuario administrador
- rango de fechas
- tipo de acción

La carga es bajo demanda y se ordena por registro descendente.

## 14. Serv Libros

`backend/serv_libros.php` centraliza operaciones relacionadas con la creación oficial de libros desde solicitudes.

Responsabilidades mínimas:

- Convertir una solicitud con PDF en un libro oficial.
- Verificar que el usuario administrador esté autorizado.
- Mover el archivo de `data/solicitudes/` a `data/libros/` con el nombre original.
- Crear el registro de libro y sus relaciones de etiquetas.
- Marcar la solicitud como atendida mediante `atendedor_id`.
- Ejecutar el movimiento de archivo y las consultas SQL dentro de una transacción compatible con las operaciones necesarias.

Si falla alguna consulta o archivo, debe revertir cambios de base de datos y no dejar el PDF duplicado o huérfano. Si un archivo ya se movió y falla una operación posterior, debe restaurarse al origen cuando sea posible.

## 15. Servicio de archivos

Si se implementa `backend/serv_archivos.php`, debe agrupar operaciones reutilizables para:

- Validar archivos PDF e imágenes.
- Crear nombres aleatorios.
- Mover, reemplazar y eliminar archivos.
- Confirmar rutas permitidas dentro de `data/libros/`, `data/solicitudes/`, `data/fotos/` y `data/eventos/`.
- Verificar que un archivo exista antes de descargarlo.

No debe permitir rutas relativas o absolutas recibidas desde el usuario.

Los PDF deben conservar nombres originales al almacenarse. Las fotos y panfletos deben usar hash aleatorio. Las solicitudes rechazan archivos PDF con nombres inválidos o tipos no permitidos.

## 16. Exportación y respaldo

`backend/serv_exportacion.php` o un método administrativo relacionado puede implementar las descargas definidas por el proyecto.

### Backup de libros

Descarga un ZIP con los PDF activos e inactivos que pertenecen a la biblioteca. No incluye PDF de `data/solicitudes/`.

El ZIP debe generarse de forma temporal, descargarse con cabeceras seguras y eliminarse después de completarse o ante fallos.

### CSV en ZIP

Debe generar un ZIP con tres archivos CSV:

- libros
- usuarios
- eventos

Los CSV deben contener datos necesarios para preservar el sitio sin incluir contraseñas, hashes, tokens ni datos de recuperación. Cada archivo debe usar encabezados claros y codificación UTF-8.

La acción solo está disponible para administradores.

## 17. Criterios de aceptación backend

Una implementación backend está completa cuando:

1. Todos los controladores devuelven el formato JSON acordado.
2. Las operaciones administrativas verifican la sesión y el rol real en backend.
3. Los usuarios restringidos no pueden descargar ni leer PDF ni ver datos privados de usuarios.
4. Los usuarios bloqueados o eliminados pierden el acceso.
5. Solo Master puede otorgar o quitar permisos administrativos.
6. Los listados bajo demanda mantienen cursor y orden estable.
7. Los perfiles, libros, eventos y solicitudes aplican validaciones antes de escribir.
8. Los archivos PDF e imágenes se validan y almacenan en las carpetas correctas.
9. Los reemplazos y eliminaciones no dejan archivos referenciados con el archivo anterior.
10. Las calificaciones y asistencias tienen un único registro por usuario y entidad.
11. Las solicitudes vigentes no pueden atenderse dos veces.
12. Las auditorías registran modificaciones administrativas pero no búsquedas.
13. Las operaciones sensibles usan consultas preparadas y protecciones CSRF.
14. Las exportaciones excluyen solicitudes y credenciales.
