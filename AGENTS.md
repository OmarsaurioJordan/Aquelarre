# Reglas de IA para Aquelarre

## 1. Identidad y alcance del proyecto

Aquelarre es una aplicación web cerrada de biblioteca mística y informador de eventos.

- Los administradores crean las cuentas y administran libros, eventos, usuarios y solicitudes.
- Los miembros activos pueden consultar libros y eventos, interactuar con ellos y enviar solicitudes.
- Los usuarios no se registran públicamente por sí solos.
- La interfaz principal está diseñada para móvil y debe conservar una experiencia responsiva en escritorio.
- El producto usa HTML5, CSS3, JavaScript, PHP y MySQL/MariaDB.
- El entorno de desarrollo es XAMPP y el despliegue previsto es Hostinger.
- No se usan frameworks ni dependencias externas, salvo autorización expresa e justificada en un prompt.

## 2. Fuentes oficiales de información

Antes de implementar o modificar algo, leer y considerar estas fuentes:

1. `README.md`: alcance general, requisitos funcionales, no funcionales y despliegue.
2. `backend/backend.md`: contratos y operaciones del backend.
3. `backend/database.md`: modelo de datos y valores quemados.
4. `front_general/design.md`: vistas generales.
5. `front_admin/design.md`: vistas administrativas.
6. `front_data/design.md`: estructura visual y recursos compartidos.

Los archivos dentro de `IA_md/*` son notas temporales de análisis y no tienen valor como especificación oficial.

Si una instrucción oficial no describe un comportamiento necesario para completar la tarea, no debe agregarse una funcionalidad nueva por decisión propia. Si existe duda sobre alcance o una interpretación puede cambiar el comportamiento, preguntar antes de proceder.

## 3. Estructura obligatoria

- `backend/*`: lógica, consultas, autenticación, archivos y controladores.
- `front_general/*`: vistas accesibles para usuarios autenticados según su estado.
- `front_admin/*`: vistas exclusivas de usuarios administrativos.
- `front_data/*`: recursos audiovisuales y estilos compartidos.
- `scripts/*`: JavaScript que añade procesamiento o interacción compleja.
- `testing/*`: pruebas y experimentos autorizados.
- `data/*`: archivos persistidos por la aplicación.
- `IA_md/*`: análisis interno opcional, nunca documentación oficial.

Mantener separación entre presentación y lógica:

- PHP de `backend/*` contiene la lógica.
- PHP y activos dentro de `front_*/*` representan la presentación.
- JavaScript maneja interacción y debe comunicarse con el backend mediante los contratos existentes.

Evitar duplicación. Extraer o reutilizar funciones, clases CSS y componentes solo cuando estén relacionados con la solución.

## 4. Protección de archivos y estructura

La IA puede editar código existente relacionado con la tarea. No puede crear archivos o carpetas nuevas sin permiso explícito en el prompt, ni crear documentación `*.md` sin autorización.

Excepción: puede crear y editar análisis temporales dentro de `IA_md/*`, y código de pruebas dentro de `testing/*`.

No modificar ni reinterpretar estos archivos maestros sin una orden específica:

- `backend/database.php`
- `backend/database.md`
- `backend/config.php`
- `backend/email.php`

En particular, una vez creada la base de datos no debe modificarse su estructura por criterio propio. `database.php` solo crea tablas si no existen y carga datos quemados iniciales.

Después de que el usuario solicite explícitamente modificar documentación oficial `*.md`, está permitido hacerlo. De lo contrario, no cambiar documentos oficiales.

## 5. Calidad del código

### PHP

- Usar nombres descriptivos y una nomenclatura consistente.
- Crear funciones pequeñas con una responsabilidad clara.
- Evitar variables globales innecesarias.
- Usar indentación uniforme.
- Definir constantes para valores configurables.
- Usar consultas preparadas exclusivamente mediante `doQuery()` o las funciones maestra de `backend/config.php`.
- No exponer mensajes SQL, rutas internas, credenciales o trazas.

### JavaScript

- Preferir `const` y `let`.
- Preferir `addEventListener` para eventos.
- Usar `async/await` para operaciones asincrónicas.
- Evitar modificar innecesariamente `window` u otros objetos globales.
- Mantener separados HTML, CSS y JavaScript siempre que sea viable.

### HTML y CSS

- Diseñar primero para móvil y luego adaptar a escritorio.
- Mantener interfaces intuitivas, responsivas y accesibles.
- Reutilizar clases de `front_data/estilos.css`.
- Cambiar variables o reglas globales solo después de evaluar el efecto sobre todas las vistas.
- No modificar `front_data/paleta.css` ni duplicar estilos sin necesidad.

## 6. Seguridad obligatoria

Validar datos recibidos tanto en frontend como en backend.

- Sanitizar entradas y escapar todas las cadenas mostradas en HTML.
- Usar consultas preparadas contra SQL Injection.
- Proteger operaciones de modificación con CSRF.
- No confiar en identificadores de usuario o roles enviados por el cliente.
- Leer autorización y estado del usuario desde la sesión y verificarlo nuevamente en el backend.
- No exponer contraseñas, hashes, tokens, claves SMTP ni datos privados.
- Nunca aceptar rutas del sistema de archivos proporcionadas por el cliente.
- Permitir acceso a archivos únicamente desde rutas conocidas dentro de `data/*`.
- Validar nombres, MIME y tamaños de archivos antes de almacenarlos.
- Mantener separado el contenido público del contenido privado de usuarios.

El proyecto ya dispone de:

- `backend/config.php` para conexión y consultas.
- `backend/email.php` para envío de correo y recuperación.

No modificar ni reemplazar esas implementaciones sin una orden específica.

## 7. Sesión y acceso

Mantener la sesión del usuario entre todas las vistas.

Los estados admitidos son:

- **Miembro**: acceso general e interacciones normales.
- **Restringido**: acceso limitado, sin PDF, sin información detallada de usuarios ni solicitudes.
- **Bloqueado**: no puede entrar.
- **Eliminado**: cuenta dada de baja y sin acceso.
- **Administrador**: puede modificar registros administrativos, pero no asignar roles administrativos.
- **Master**: puede modificar registros administrativos y asignar o quitar roles administrativos.

El frontend puede ocultar elementos según el rol, pero el backend debe ser la fuente real de autorización.

Solo el usuario Master puede cambiar entre estados administrativos.

## 8. Archivos y datos persistidos

Rutas oficiales:

- `data/libros/`: PDF oficiales.
- `data/solicitudes/`: PDF enviados por solicitudes.
- `data/fotos/`: avatares WebP de usuarios.
- `data/eventos/`: imágenes WebP de eventos.

Requisitos generales:

- PDF: conservar el nombre original.
- Fotos de perfil: entregar WebP procesado a 128x128 por `scripts/procesa_fotos.js`.
- Imágenes de eventos: entregar WebP procesado a 1024 px de ancho por `scripts/procesa_panfletos.js`.
- Fotos e imágenes de eventos: renombrar con hash aleatorio.
- Al reemplazar o eliminar un archivo asociado a una tabla, eliminar el archivo anterior después de confirmar la operación y evitar referencias huérfanas.

No exponer archivos mediante rutas arbitrarias ni permitir descargas fuera de las carpetas indicadas.

## 9. Zona horaria y listas

Usar hora local de Colombia (`America/Bogota`) en toda lógica temporal.

Las búsquedas que muestran listas deben cargar resultados bajo demanda mediante cursor AJAX.

Al abrir la vista detallada de un libro o evento:

- No recargar ni reiniciar la búsqueda.
- Conservar filtros.
- Conservar ordenamiento.
- Conservar resultados ya cargados.
- Conservar el cursor para cargar más registros.

Los filtros elegidos pueden mantenerse entre páginas usando cookies u otra persistencia adecuada.

## 10. Base de datos

Los nombres de tablas comienzan con `aqlr_` y usan minúsculas sin acentos.

La estructura está definida por `backend/database.md` y creada por `backend/database.php`.

Las relaciones deben preservar integridad referencial:

- Prevenir eliminación accidental mediante claves foráneas.
- Actualizar cascada solo cuando esté definido.
- Impedir eliminación definitiva de catálogos utilizados por otros registros.

Los datos quemados iniciales de la base de datos solo deben cargarse al crear una tabla por primera vez.

## 11. Pruebas y entrega

Usar XAMPP para pruebas locales.

Después de una modificación:

1. Revisar que siga cumpliendo `README.md` y los documentos de diseño.
2. Ejecutar la prueba más pequeña que cubra el cambio.
3. Verificar permisos, respuestas JSON, archivos y estados afectados.
4. No afirmar que existe un resultado que no fue probado.
5. Informar explícitamente los errores o limitaciones encontradas.

No crear herramientas de prueba permanentes fuera de `testing/*` a menos que el usuario lo solicite.
