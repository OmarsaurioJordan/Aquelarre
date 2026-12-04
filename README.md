# Aquelarre (Biblioteca y Eventos)

Es una aplicación web donde los usuarios pueden subir libros PDF que los administradores organizarán bajo etiquetas, también pueden ver eventos organizados por los administradores, los usuarios pueden interactuar con los libros y eventos. No hay registro externo para nuevos usuarios ya que es una comunidad cerrada, solo los administradores pueden crear usuarios nuevos y dar o revocar permisos de acceso.

La aplicación está diseñada principalmente para su uso en móvil, pero tiene responsividad para escritorio también.

## Archivos de Documentación

- `AGENTS.md`, tiene instrucciónes generales para la IA.
- `backend/backend.md`, tiene instrucciónes sobre las funcionalidades que deben tener los controladores.
- `backend/database.md`, describe la base de datos, puesla misma es creada a partir de este script.
- `front_admin/design.md` y `front_general/design.md`, presentan la descripción de todas las vistas del frontend.
- `front_data/design.md`, se establecen generalidades del estilo gráfico de la aplicación, CSS.

## Estructura de Carpetas

- `backend/*`, contiene la base de datos `backend/database.php`, los archivos maestros `backend/config.php` y `backend/email.php` que tienen funcionalidades de consultas SQL y envío de correos respectivamente, y los controladores para las tablas de la base de datos `backend/ctrl_*.php`.
- `data/*`, es donde se guardarán los archivos subidos al servidor, por ejemplo, libros PDF e imágenes de ventos PNG.
- `front_admin/*`, las vistas exclusivas para usuarios administradores.
- `front_data/*`, contiene los recursos audiovisuales para mostrar en el frontend, por ejemplo, iconos o logos, así mismo contiene el CSS `front_data/estilos.css`, que es el archivo maestro de estilos de la aplicación, que trabaja junto a `front_data/paleta.css` que es donde están definidos los colores constantes y tipografías que usara el anterior CSS.
- `front_general/*`, las vistas a las que tienen acceso todos los usuarios activos del sistema.
- `IA_md/*`, lugar donde la IA crea archivos `*.md` de análisis, pero no son parte de la documentación oficial.
- `scripts/*`, allí van los JS que agregan funcionalidades complejas al frontend.
- `testing/*`, espacio para llevar a cabo las pruebas, será usaro por la IA para automatizarlas.

## Requerimientos Funcionales Generales

Perfil

1. Los usuarios pueden editar su propio perfil en cualquier momento, incluyendo los campos: alias, pais_id, filename (subir foto de avatar), descripcion, link, telefono, is_visible.
2. los usuarios pueden hacer login, siempre y cuando tengan un estado que permita el acceso.
3. Los usuarios logeados pueden hacer logout.
4. Los usuarios logeados pueden hacer cambio de contraseña, escriben la contraseña o clave actual y dos veces la contraseña nueva, esto además elimina la clave.
5. Los usuarios no logeados, pueden solicitar recuperación de contraseña, lo que envía a sus correos una clave aleatoria que sirve para acceder igual que si fuera una contraseña.

Libros

6. Los usuarios deben poder buscar libros, utilizando filtros y ordenamiento, la lista de resultados se carga bajo demanda.
7. Los usuarios deben poder ver toda la información de un libro seleccionado, pudiendo ver además los comentarios y calificaciónes dados por otros.
8. Los usuarios deben poder descarar un libro en PDF a su computadora o celular.
9. Los usuarios deben poder leer un libro desde la aplicación, visualizándo el PDF.
10. Los usuarios podrán calificar un libro y editar su calificación, colocando 1 a 5 estrellas o anulando la calificación con valor 0.
11. Los usuarios podrán comentar algo sobre un libro y editar ese único comentario, o eliminándolo colocando su contenido como vacío.

Usuarios

12. Los usuarios pueden buscar usuarios, utilizando los filtros y ordenamiento, la lista de resultados se carga bajo demanda, y solo los usuarios activos en el sistema serán hallados, los que tengan is_visible false tendrán información limitada.
13. Los usuarios podrán ver la información de un usuario hallado y seleccionado, recordar que siempre se muestra el alias y nunca el nombre en las búsquedas, si tiene link a sitio web, este debe permitor acceso.

Eventos

14. Los usuarios pueden buscar eventos, utilizando filtros y ordenamiento, la lista de resultados se carga bajodemanda, y solo pueden ver eventos que sean del mismo día hacia el futuro.
15. Los usuarios pueden ver los detalles de un evento hallado y seleccionado, viendo además la lista de comentarios y estadísticas de asistencia de otros usuarios.
16. Los usuarios podrán comentar el evento y editar su comentario o eliminarlo si lo escriben vacío, solo puede haber un comentarios por usuario.
17. Los usuarios podrán seleccionar su asistencia al evento y cambiarla en cualquier momento, lo que modifica las estadísticas del evento para todos.

Solicitudes

18. Los usuarios pueden ver sus solicitudes vigentes a los administradores.
19. Los usuarios pueden hacer una solicitud, opcionalmente subiendo un libro PDF o solo comentando algo en la misma, esta no se puede editar.

## Requerimientos Funcionales Administrativos

Usuarios

1. Los administradores al buscar usuarios y ver sus detalles, si podrán ver toda la información de los usuarios con is_visible false, o a los que no están activos en el sistema.
2. Los administradores pueden crear un nuevo usuario especificando los campos: nombre, nacimiento, genero_id, pais_id, zodiaco, email (el estado_id se inicia por defecto).
3. Los administradores pueden editar usuarios, cambiando los mismos campos de la creación, más el estado_id, con esto último se dan permisos o se elimina al usuario. Solo el administrador Master puede dar o quitar permisos administrativos.

Solicitudes

4. Los administradores pueden buscar las solicitudes hechas a ellos, filtrándolas y cargándolas bajo demanda, solo verán las solicitudes vigentes.
5. Los administradores podrán convertir una solicitud con libro PDF cargado en un registro de libro nuevo, se moverá el PDF a su lugar correspondiente, se creará el registro del libro, se irá al modo edición de dicho libro y se cerrará la solicitud.
6. Los administradores podrán rechazar una solicitud con libro PDF, lo que cierra la solicitud y elimina el archivo PDF del servidor.
7. Los administradores pueden dar por cerrada una solicitud sin libro PDF.

Libros

8. Los administradores pueden al buscar libros, ver los que han sido eliminados mediante is_activo, esto con un filtro para ello.
9. Los administradores pueden crear un libro nuevo, subiendo el PDF y llenando los campos necesarios (is_activo por defecto true).
10. Los administradores pueden editar un libro existente, incluyendo el cambio de is_activo que elimina sibólicamente al libro sin riesgos de perder el PDF.

Etiquetas

11. Los administradores pueden ver la lista comleta de etiquetas, con carga no bajo demanda ni filtros.
12. Los administradores pueden crear una nueva etiqueta.
13. Los administradores pueden editar una etiqueta existente.
14. Los administradores pueden eliminar definitivamente una etiqueta solo si ningún libro la usa.

Autores

15. Los administradores pueden buscar a los autores, listándolos con filtrado de búsqueda y carga bajo demanda.
16. Los administradores pueden crear un nuevo autor.
17. Los administradores pueden editar un autor existente.
18. Los administradores pueden eliminar definitivamente un autor solo si ningún libro lo usa.

Países

19. Los administradores pueden ver la lista comleta de países, con carga no bajo demanda ni filtros.
20. Los administradores pueden crear un nuevo país.
21. Los administradores pueden editar un país existente.
22. Los administradores pueden eliminar definitivamente un país solo si ningún libro o usuario lo usa.

Idiomas

23. Los administradores pueden ver la lista comleta de idiomas, con carga no bajo demanda ni filtros.
24. Los administradores pueden crear un nuevo idioma.
25. Los administradores pueden editar un idioma existente.
26. Los administradores pueden eliminar definitivamente un idioma solo si ningún libro lo usa.

Eventos

27. Los administradores al buscar eventos, tendrán además un filtro que permite ver eventos pasados u otro para eliminados.
28. Los administradores podrán crear eventos llenando los datos necesarios, subiendo la imágen opcional (is_activo por defecto true, is_solofile si se elige).
29. Los administradores pueden editar eventos existentes, incluido cambiar su is_activo para eliminarlos.

Auditorías

30. Los administradores pueden ver la lista de auditorías cargada bajo demanda, y hacer búsqueda filtrada, esta lista se llena automáticamente solo con las acciónes de los administradores dentro de los requerimientos funcionales administrativos (no incluye busquedas ni visualización, solo modificación de datos).

Estadísticas

31. Los administradores podrán ver estadísticas de uso del sistema, por ejemplo, número de libros, de usuarios activos, etc.

Exportación

32. Los administradores podrán descargar un backup de todos los libros PDF en un ZIP (no incluye los solicitados).
33. Los administradores podrán descargar 3 estructuras de datos: libros, usuarios y eventos, como tablas CSV en un ZIP, para tener la información del sitio a salvo ante posibles cierres.

## Requerimientos No Funcionales

1. Cuando los usuarios cargan sus fotos de perfil, pueden hacerlo en PNG, JPG, JPEG, BMP, WebP, JIF a cualquier resolución, pero el script `scripts/procesa_fotos.js` transformará las imágenes a 128x128 px, tratando de eliminar su background y retornándolas en formato WebP.
2. Los libros subidos deben estar en formato PDF y conservarán sus nombres originales al ser almacenados en `data/libros/*` o `data/solicitudes/*`.
3. Las imágenes cargadas que sean destinadas a `data/eventos/*`, pueden ser solicitadas en PNG, JPG, JPEG, BMP, WebP, JIF a cualquier resolución, pero el script `scripts/procesa_panfletos.js` transformará las imágenes a 1024 px de ancho por un alto proporcional (mantiene aspecto) y retornándolas en formato WebP.
4. Siempre que se buscan registros y se muestran en lista, la carga es bajo demanda con cursor AJAX, esto para cargar la información a tramos.
5. Cuando se buscan libros o eventos y se visualiza uno, esto no debe recargar la búsqueda, es decir que al dejar de ver el elemento visto a detalle, se deben conservar los filtros, ordenamiento, resultados ya cargados y el cursor para más carga bajo demanda.
6. Los filtros y ordenamientos elegidos en la interfaz, deben mantenerse entre cambio de páginas, quizá guardando la configuración como cookies.
7. Cuando se crea un libro, usuario o evento, en caso de requerirse un idioma, país, autor o etiqueta que no existe aún, el sistema debe permitir su creación in situ, para evitar tener que navegar a otras páginas, simplemente a la par que se crea por ejemplo el libro, se crea la nueva etiqueta.
8. Cuando se crea un libro, usuario o evento, debe haber facilidad para buscar un idioma, país, autor o etiqueta, más que con un selector de cientos de ítems, debe poder quizá escribirse por ejemplo el nombre del autor y que lo vaya buscando para su elección.
9. cuando al editar una tabla que tiene filename, se elimina el archio actual (queda filename vacío o null), o cambiarse el archivo por uno nuevo subido, siempre eliminar el anterior, para evitar tener archivos no referenciados en tabla en el servidor.
10. para los archivos de `data/eventos/*` y `data/fotos/*`, al subirlos siempre se renombrarán con hash aleatorio, dado que al ser nombres únicos no queremos colisiónes por nombres comunes.

## Despliegue

1. Subir todos los archivos al servidor.
2. Colocar las credenciales de la DB en `backend/config.php`.
3. colocar las credenciales de SMTP en `backend/email.php`.
4. ejecutar el script `backend/database.php` para crear las tablas por primera vez.
5. insertar un primer usuario y ponerle su correo electrónico válido y estado de administrador Master (rol).
6. hacer la recuperación de contraseña para poder entrar con dicho usuario.

## Créditos

- Ing. Omar Jordán Jordán (Omwekiatl), desarrollador principal.
- Software desarrollado mayormente con asistencia de IA.
- Licencia privativa, este desarrollo pertenece a su creador y al grupo Aquelarre de Cali - Colombia.
