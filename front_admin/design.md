# Diseño Frontend Administrativo

**Notas:**
- ver los estilos CSS descritos en `front_data/design.md`.

## Autores

- **create:** formulario de creación del registro.
- **edit:** formulario de edición del registro, permite eliminar si no está la llave foránea en uso.
- **index:** muestra los registros en lista, filtrado según ingreso de texto que coincide con el nombre, carga bajo demanda.

## Etiquetas

- **create:** formulario de creación del registro.
- **edit:** formulario de edición del registro, permite eliminar si no está la llave foránea en uso.
- **index:** muestra los registros en lista, filtrado según ingreso de texto que coincide con el nombre.

## Eventos

- **create:** formulario de creación de ventos.
- **edit:** formulario de edición de ventos, puede cambiar is_activo para eliminar el evento.
- **index:** redirige a `front_general/eventos/index`, pero se recalca que un administrador tiene otros filtros disponibles: is_activo, ver eventos pasados o presente futuros, además tiene el botón de "crear nuevo evento". Y en la ficha ver, puede editar el evento.

## Idiomas

- **create:** formulario de creación del registro.
- **edit:** formulario de edición del registro, permite eliminar si no está la llave foránea en uso.
- **index:** muestra los registros en lista, filtrado según ingreso de texto que coincide con el nombre.

## Informacion

- **auditorias:** lista de búsqueda de las acciónes administrativas, con filtros: usuario, rango de fechas, tipo de acción. Se cargan bajo demanda.
- **index:** son las estadísticas generales del sistema, incluyen: eventos totales, eventos activos actuales, usuaros totales, usuarios administradores activos, usuarios no administradores activos (cuántos son mujeres, hombres, otros), usuarios activos durante la última semana, usuariosa activos durante el último mes, usuarios activos durante el último día, libros activos totales, vistas totales de libros, descargas totales de libros, asistencias confirmadas a eventos en total, asistencias confirmadas a eventos actualmente activos, total de comentarios a eventos, total de comentarios a libros, total de solicitudes, solicitudes actualmente vijentes. Luego hay selectores para obtener información más precisa: según etiqueta elegida cuántos libros activos hay en ella, igualmente para el idioma, país, autor.

## Libros

- **create:** formulario de creación de libros, en este formulario tiene una sub búsqueda de autor, idioma, país, para seleccionar rápidamente de varias opciónes, y que además tiene la opción de crear autor, país, idioma en caso de ser requerido desde ahí mismo. También tiene algo similar para etiquetas, agregando que las etiquetas son varias por libro.
- **edit:** formulario de edición de libros, con características iguales a la vista de "create", se pued eeditar el is_activo para hacer eliminación del libro.
- **index:** redirige a `front_general/libros/index`, pero se recalca que un administrador tiene otros filtros disponibles: is_activo, además tiene el botón de "crear nuevo libro". Y en la ficha ver, puede editar el libro.

## Paises

- **create:** formulario de creación del registro.
- **edit:** formulario de edición del registro, permite eliminar si no está la llave foránea en uso.
- **index:** muestra los registros en lista, filtrado según ingreso de texto que coincide con el nombre.

## Solicitudes

- **index:** ver la lista de todas las solicitudes no resueltas (atendedor_id nulo), cargada bajo demanda, filtrar por: con o sin filename. Ordenadas por fecha de registro. Cuando se pulsa en una, aparece la ventana emergente que pregunta si cerrarla, o en caso de tener filename si quiere convertir ese libro en un libro oficial, en caso afirmativo lo hace y va a edición del libro recién creado. Esta ventana también tiene una funcionalidad de búsqueda de libros por nombre, para verificar manualmente si ya existe el libro en la biblioteca.

## Usuarios

- **create:** formulario de creación de usuarios: nombre, nacimiento, genero, país, zodiaco, is_visible por defecto true, estado_id por defecto Miembro, email. Permite la búsqueda del país a elegir, o si no está, crearlo ahí mismo.
- **edit:** formulario de edición de usuarios, características similares a "create" pero permite cambiar el estado_id, solo el admin Master puede agregar o quitar roles administrativos.
- **index:** redirige a `front_general/usuarios/index`, pero se recalca que un administrador tiene otros filtros disponibles: estado_id, además tiene el botón de "crear nuevo usuario". Y en la ficha ver, puede editar el usuario. para un administrador todos los usuarios se ven con su teléfono e información como si fueran is_visible true.
