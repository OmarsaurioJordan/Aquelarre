# Aquelarre

Aquelarre es una aplicación web cerrada de biblioteca mística en PDF e informador de eventos.

Los administradores crean las cuentas y mantienen la información del sitio. Los miembros activos pueden consultar libros y eventos, interactuar con ellos y enviar solicitudes. Los usuarios no pueden registrarse por sí mismos.

## 1. Objetivo del producto

Aquelarre permite:

- Mantener una biblioteca de libros PDF organizada por autores, idiomas, países y etiquetas.
- Informar eventos con datos, imágenes, costo, ubicación, responsable y asistencia.
- Permitir comentarios y calificaciones sobre libros.
- Permitir comentarios y respuestas de asistencia sobre eventos.
- Administrar usuarios, solicitudes, catálogos, auditorías y estadísticas.
- Crear cuentas únicamente desde el área administrativa.

La aplicación está diseñada principalmente para dispositivos móviles y debe conservar una experiencia completa y responsiva en escritorio.

## 2. Arquitectura general

El proyecto utiliza HTML5, CSS3, JavaScript, PHP y MySQL/MariaDB.

No utiliza frameworks ni dependencias externas salvo autorización expresa.

La separación principal es:

- `backend/*`: conexión, consultas, autenticación, controladores, servicios y archivos maestros.
- `front_general/*`: vistas disponibles para usuarios autenticados según su estado.
- `front_admin/*`: vistas exclusivas para Administrador y Master.
- `front_data/*`: recursos visuales, paleta y estilos compartidos.
- `scripts/*`: procesamiento complejo del navegador.
- `data/*`: archivos persistidos por la aplicación.
- `testing/*`: pruebas autorizadas.
- `IA_md/*`: análisis temporal que no forma parte de la especificación oficial.

Los archivos principales son:

- `AGENTS.md`: reglas generales de trabajo para la IA.
- `backend/backend.md`: contratos y operaciones del backend.
- `backend/database.md`: modelo de datos y valores quemados.
- `backend/database.php`: creación inicial de tablas.
- `backend/config.php`: conexión PDO y funciones maestras de consulta.
- `backend/email.php`: envío de correo y recuperación.
- `front_general/design.md`: comportamiento de las vistas generales.
- `front_admin/design.md`: comportamiento de las vistas administrativas.
- `front_data/design.md`: diseño visual compartido.

`IA_md/*` no tiene autoridad como documentación oficial.

## 3. Usuarios y estados

Cada usuario tiene un estado que determina su acceso.

| Estado | Acceso |
|---|---|
| Miembro | Acceso general e interacciones normales |
| Restringido | Acceso limitado sin PDF, información detallada de usuarios ni solicitudes |
| Bloqueado | Sin acceso |
| Eliminado | Cuenta dada de baja y sin acceso |
| Administrador | Puede modificar registros administrativos, pero no asignar roles administrativos |
| Master | Puede modificar registros administrativos y asignar o quitar roles administrativos |

Solo Master puede dar o quitar roles Administrador o Master.

El frontend puede ocultar funciones, pero la autorización real debe verificarse siempre en el backend.

## 4. Sesión y perfil

### Inicio de sesión

- Un usuario puede iniciar sesión si su estado permite el acceso.
- Login acepta correo electrónico y contraseña.
- Las credenciales se verifican en el backend.
- Las contraseñas se almacenan como hash de PHP.

### Recuperación

- Un usuario no autenticado puede solicitar recuperación con su correo.
- El sistema genera una clave aleatoria temporal.
- La clave se guarda con hash y se envía al correo.
- La respuesta no debe confirmar si el correo existe.

### Cambio de contraseña

Un usuario autenticado puede cambiar su contraseña proporcionando:

- Contraseña actual.
- Contraseña nueva.
- Confirmación de la contraseña nueva.

Al cambiarla, la clave temporal de recuperación debe quedar eliminada.

### Perfil propio

Un usuario puede editar:

- Alias.
- País.
- Avatar.
- Descripción.
- Link.
- Teléfono.
- Visibilidad pública.

No puede cambiar desde su perfil su nombre legal, nacimiento, género, zodiaco, estado ni rol.

## 5. Usuarios

### Consulta general

Los usuarios activos pueden buscar usuarios por:

- Alias parcial.
- Género.
- País, incluyendo Colombia o país distinto de Colombia.
- Zodiaco.
- Presencia o ausencia de link.
- Visibilidad pública.
- Última actividad desde una fecha.

Los resultados se cargan bajo demanda y muestran el alias, nunca el nombre legal.

Los usuarios con `is_visible=false` tienen información limitada:

- Alias.
- Avatar.

### Detalle general

Un perfil visible puede mostrar:

- Alias.
- Edad calculada en años.
- Género.
- País.
- Avatar circular.
- Zodiaco.
- Descripción.
- Link externo.
- Actividad.

Un usuario restringido no puede ver información detallada de otros usuarios.

### Administración

Los administradores pueden:

- Buscar usuarios bloqueados, eliminados y no visibles.
- Ver toda la información necesaria para administrar una cuenta.
- Crear usuarios.
- Editar usuarios.
- Cambiar estado.

Los datos de creación son:

- Nombre.
- Fecha de nacimiento.
- Género.
- País.
- Zodiaco.
- Correo electrónico.
- Visibilidad.
- Estado inicial Miembro.

Solo Master puede convertir una cuenta en Administrador o Master, o quitar esos roles.

## 6. Libros

### Consulta

Los usuarios pueden buscar libros por:

- Nombre parcial.
- Autor parcial.
- Idioma.
- País.
- Una o varias etiquetas.

El ordenamiento disponible es por:

- Fecha de registro.
- Calificación.
- Descargas.
- Vistas.
- Fecha de publicación.

Los resultados se cargan bajo demanda mediante cursor.

### Detalle

Una ficha de libro muestra:

- Nombre.
- Autor.
- Idioma.
- País.
- Fecha de publicación.
- Descripción.
- Vistas.
- Descargas.
- Calificación promedio.
- Etiquetas.
- PDF disponible.
- Comentarios y calificaciones de usuarios.

Abrir el PDF debe incrementar las vistas. Descargarlo debe incrementar las descargas.

Un usuario restringido no puede leer ni descargar PDF.

### Calificaciones y comentarios

Cada usuario puede tener una única interacción por libro.

- Puede calificar con 1 a 5 estrellas.
- Puede quitar la calificación usando 0.
- Puede crear o editar un comentario.
- Puede eliminar el comentario enviándolo vacío.

La calificación promedio debe recalcularse desde las calificaciones válidas.

### Administración

Los administradores pueden:

- Buscar libros activos e inactivos.
- Crear libros con PDF obligatorio.
- Editar todos los datos de un libro.
- Desactivar simbólicamente un libro sin perder el PDF.
- Crear o buscar autores, idiomas, países y etiquetas in situ.

Los PDF oficiales conservan su nombre original en `data/libros/`.

## 7. Eventos

### Consulta

Los usuarios pueden buscar eventos por:

- Nombre parcial.
- Costo máximo.
- Opción exclusiva para eventos gratuitos.

El listado se ordena por fecha y hora y solo muestra eventos activos desde el día actual hacia el futuro.

### Detalle

Una ficha de evento puede mostrar:

- Nombre.
- Fecha y hora.
- Lugar.
- Responsable.
- Etiqueta.
- Libro relacionado.
- Descripción.
- Link externo.
- Costo.
- Imagen promocional.
- Aforo.

Si `is_solofile=true`, la imagen contiene la información principal y puede funcionar como enlace al evento o al libro asociado.

El detalle incluye comentarios y respuestas de asistencia de otros usuarios.

### Comentarios y asistencia

Cada usuario puede tener una única interacción por evento.

- Puede comentar.
- Puede editar o eliminar su comentario.
- Puede elegir o cambiar una asistencia.
- Las estadísticas públicas deben reflejar inmediatamente la asistencia actual.

### Administración

Los administradores pueden:

- Buscar eventos activos e inactivos.
- Buscar eventos pasados y futuros.
- Crear eventos con imagen opcional.
- Editar eventos.
- Desactivar simbólicamente un evento sin eliminar su historial o imagen.

Las imágenes se procesan a WebP con 1024 px de ancho y alto proporcional mediante `scripts/procesa_panfletos.js`.

## 8. Solicitudes

Las solicitudes son mensajes enviados por miembros a los administradores.

### Solicitudes del usuario

Un usuario puede:

- Crear una solicitud con PDF opcional y comentario opcional.
- No enviar una solicitud vacía.
- Ver sus solicitudes vigentes.
- No editar una solicitud creada.

Una solicitud queda asociada al usuario autenticado y comienza con `atendedor_id=null`.

### Administración de solicitudes

Los administradores pueden:

- Buscar solicitudes vigentes bajo demanda.
- Filtrar solicitudes con o sin PDF.
- Cerrar una solicitud sin PDF.
- Rechazar una solicitud con PDF y eliminar el archivo.
- Convertir una solicitud con PDF en un libro oficial.

Antes de convertir una solicitud, el administrador puede buscar si el libro ya existe.

Al convertir:

1. El PDF se mueve a `data/libros/`.
2. Se crea el registro oficial del libro.
3. Se abre la edición del libro recién creado.
4. Se cierra la solicitud.

## 9. Catálogos administrativos

Los administradores mantienen los catálogos necesarios para libros y eventos.

### Etiquetas

- Se muestran en lista completa sin carga bajo demanda.
- Pueden crearse y editarse.
- Solo pueden eliminarse si ningún libro las usa.

### Autores

- Se buscan con carga bajo demanda por nombre.
- Pueden crearse y editarse.
- Solo pueden eliminarse si ningún libro los usa.

### Países

- Se muestran en lista completa sin carga bajo demanda.
- Pueden crearse y editarse.
- Solo pueden eliminarse si ningún usuario ni libro los usa.

### Idiomas

- Se muestran en lista completa sin carga bajo demanda.
- Pueden crearse y editarse.
- Solo pueden eliminarse si ningún libro los usa.

Al crear libros, usuarios o eventos, los formularios deben permitir búsqueda rápida y creación in situ de catálogos necesarios.

## 10. Auditorías y estadísticas

### Auditorías

Los administradores pueden consultar modificaciones administrativas con carga bajo demanda.

Los filtros son:

- Administrador.
- Rango de fechas.
- Tipo de acción.

Las auditorías se crean automáticamente para modificaciones administrativas. Las búsquedas y visualizaciones no generan auditorías.

### Estadísticas

El panel administrativo puede mostrar:

- Eventos totales y activos.
- Usuarios totales y activos.
- Usuarios administradores activos.
- Usuarios no administradores activos.
- Distribución por género.
- Usuarios activos durante el último día, semana y mes.
- Libros activos.
- Vistas y descargas totales.
- Asistencias totales y de eventos activos.
- Comentarios de eventos y libros.
- Solicitudes totales y vigentes.
- Cantidad de libros activos por etiqueta, idioma, país o autor.

## 11. Exportación y respaldo

Los administradores pueden descargar:

- Un ZIP con todos los PDF oficiales, sin incluir solicitudes.
- Un ZIP con tres CSV:
  - Libros.
  - Usuarios.
  - Eventos.

Los CSV deben preservar la información útil del sitio sin contraseñas, hashes, tokens ni datos privados de recuperación.

## 12. Listas bajo demanda

Las búsquedas con resultados en lista deben usar carga bajo demanda mediante cursor AJAX.

Esta regla aplica a:

- Libros.
- Usuarios.
- Eventos.
- Solicitudes.
- Autores.
- Auditorías.

Los catálogos completos de etiquetas, países e idiomas no usan carga bajo demanda.

Al abrir un libro o evento detallado:

- No se recarga el listado.
- Se conservan filtros.
- Se conserva el ordenamiento.
- Se conservan los resultados ya cargados.
- Se conserva el cursor para cargar más resultados.

Los filtros pueden persistirse entre páginas mediante cookies u otro mecanismo adecuado.

## 13. Archivos persistidos

| Ruta | Contenido |
|---|---|
| `data/libros/` | PDF oficiales |
| `data/solicitudes/` | PDF enviados por solicitudes |
| `data/fotos/` | Avatares WebP |
| `data/eventos/` | Imágenes WebP promocionales |

Reglas generales:

- Los PDF deben conservar el nombre original.
- Los PDF se aceptan únicamente como PDF válidos.
- Las fotos pueden cargarse como PNG, JPG, JPEG, BMP, WebP o JIF y deben transformarse a 128x128 WebP con `scripts/procesa_fotos.js`.
- Las imágenes de eventos pueden cargarse como PNG, JPG, JPEG, BMP, WebP o JIF y deben transformarse a 1024 px de ancho con `scripts/procesa_panfletos.js`.
- Fotos e imágenes de eventos se renombran con hash aleatorio.
- Al reemplazar o eliminar un archivo, el archivo anterior se elimina después de confirmar correctamente la operación.
- Los archivos no deben exponerse mediante rutas arbitrarias ni fuera de las carpetas indicadas.

## 14. Diseño responsive

La aplicación utiliza dos estructuras principales.

### Móvil

- Header superior con avatar, alias, logotipo y configuración.
- Navegación lateral superpuesta o desplegable.
- Panel superpuesto de filtros.
- Lista con scroll bajo demanda.
- Detalle superpuesto sobre la lista.

### Escritorio

- Header superior.
- Navegación fija a la izquierda.
- Barra superior de filtros y búsqueda.
- Listado con scroll a la izquierda.
- Ficha detallada o formulario con scroll propio a la derecha.

El estilo visual completo se describe en `front_data/design.md`.

## 15. Zona horaria

Toda la lógica temporal debe usar la zona horaria de Colombia:

```text
America/Bogota
```

Los rangos de hoy, semana, mes y eventos se calculan con hora local.

## 16. Seguridad

Toda entrada debe validarse tanto en frontend como en backend.

Obligaciones:

- Usar consultas preparadas mediante `doQuery()` o las funciones maestras de `backend/config.php`.
- Proteger operaciones de modificación con CSRF.
- Obtener usuario y rol desde la sesión.
- No confiar en identificadores o roles enviados por el cliente.
- Escapar el contenido antes de mostrarlo en HTML.
- No exponer contraseñas, hashes, tokens, claves SMTP ni datos privados.
- Validar nombre, MIME y tamaño de archivos.
- No aceptar rutas locales o absolutas proporcionadas por el cliente.
- Verificar autorización nuevamente en cada operación sensible.

No modificar `backend/config.php`, `backend/email.php`, `backend/database.php` ni `backend/database.md` sin una instrucción explícita.

## 17. Despliegue

1. Subir todos los archivos al servidor.
2. Configurar credenciales de base de datos en `backend/config.php`.
3. Configurar credenciales SMTP en `backend/email.php`.
4. Ejecutar `backend/database.php` para crear las tablas por primera vez.
5. Insertar el primer usuario con correo válido y estado Master.
6. Usar el flujo de recuperación de contraseña para entrar como Master.
7. Realizar pruebas en XAMPP y verificar permisos y archivos antes del despliegue en Hostinger.

## 18. Tecnologías y restricciones

Tecnologías permitidas:

- HTML5.
- CSS3.
- JavaScript nativo.
- PHP.
- MySQL/MariaDB.

Herramientas de ejecución:

- XAMPP para desarrollo y pruebas.
- Hostinger como despliegue previsto.

Restricciones:

- No usar frameworks.
- No añadir dependencias externas sin autorización expresa.
- Mantener separación entre presentación, lógica y archivos persistidos.
- Mantener funciones pequeñas y reutilizables.
- Mantener nombres descriptivos y consistentes.
- Preferir `const`, `let`, `addEventListener` y `async/await` en JavaScript.
- No crear documentación oficial ni archivos nuevos sin permiso explícito.

## Créditos

- Ing. Omar Jordán Jordán (Omwekiatl), desarrollador principal.
- Software desarrollado mayormente con asistencia de IA.
- Licencia privativa. Este desarrollo pertenece a su creador y al grupo Aquelarre de Cali, Colombia.
