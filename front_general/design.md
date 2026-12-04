# Diseño del frontend general

## 1. Alcance

Este documento describe las vistas disponibles para usuarios autenticados activos. Las reglas visuales generales se toman de `front_data/design.md`.

Excepciones:

- `front_general/sesion/index.php` y `front_general/sesion/recupera.php` son las únicas vistas generales accesibles sin iniciar sesión.
- Las vistas administrativas viven en `front_admin/*` y requieren sesión administrativa.
- Una vista detallada no debe recargar ni reiniciar su listado anterior.

Cada listado conserva filtros, ordenamiento, resultados ya cargados y cursor de carga bajo demanda.

## 2. Sesión

Ruta base: `front_general/sesion/`.

### index.php - Iniciar sesión

Contiene:

- Imagen `front_data/body.png` en la parte superior.
- Campo de correo electrónico.
- Campo de contraseña.
- Botón para iniciar sesión.
- Botón menor para ir a `recupera.php`.

Solo permite iniciar sesión con estados que tengan acceso.

### recupera.php - Recuperar contraseña

Contiene:

- Imagen `front_data/body.png`.
- Campo de correo electrónico.
- Botón para solicitar recuperación.
- Botón menor para volver a `index.php`.

Al solicitarla, el backend envía una clave temporal por correo. La respuesta no debe revelar si el correo existe.

### opciones.php - Opciones de cuenta

Contiene cuatro acciones principales:

1. Cambiar contraseña.
2. Cerrar sesión.
3. Activar o desactivar `is_visible`.
4. Ir a `edit.php`.

El cambio de contraseña solicita clave actual y clave nueva escrita dos veces.

### edit.php - Editar perfil propio

Permite editar únicamente:

- Alias.
- `pais_id`.
- Avatar `filename`.
- Descripción.
- Link.
- Teléfono.
- `is_visible`.

El avatar se procesa con `scripts/procesa_fotos.js` antes de enviarse. El usuario no puede cambiar desde esta vista su nombre, nacimiento, género, zodiaco, estado ni rol.

## 3. Libros

Ruta base: `front_general/libros/`.

### index.php - Buscar libros

Lista libros activos y permite filtrar por:

- Nombre parcial.
- Nombre parcial del autor.
- Idioma.
- País.
- Una o varias etiquetas.

Permite ordenar por:

- Fecha de registro.
- Calificación.
- Descargas.
- Vistas.
- Fecha de publicación.

Las fichas permiten abrir `ver.php` o su equivalente como panel según el dispositivo.

La lista usa carga bajo demanda. Al abrir y cerrar el detalle se conservan filtros, orden, registros cargados y cursor.

### ver.php - Detalle de libro

Muestra:

- Nombre.
- Autor.
- Idioma.
- País.
- Fecha de publicación.
- Descripción.
- Vistas.
- Descargas.
- Calificación promedio.
- Etiquetas asociadas.
- PDF disponible para lectura o descarga.

El PDF solo está disponible para estados que tengan permiso.

Muestra las interacciones públicas ordenadas por `actualiza` descendente:

- Avatar.
- Alias.
- Comentario opcional.
- Calificación opcional.

Si existe interacción propia:

- Se muestra primero.
- Tiene un botón Editar.
- Permite calificar de 1 a 5 o usar 0 para quitar la calificación.
- Permite editar el comentario.
- Permite eliminar el comentario dejando su contenido vacío.

Si no existe interacción propia, muestra un formulario para crearla con calificación y comentario.

Solo puede existir una interacción por usuario y libro.

## 4. Usuarios

Ruta base: `front_general/usuarios/`.

### index.php - Buscar usuarios

Filtros disponibles:

- Alias parcial.
- Género.
- Colombia o país distinto de Colombia.
- Zodiaco.
- Con o sin link.
- Con o sin visibilidad.
- Activos desde una fecha y hora.

Solo debe listar usuarios activos. Las fichas usan alias y no nombre legal.

Cada ficha permite abrir `ver.php`.

### ver.php - Detalle de usuario

Información pública normal:

- Alias.
- Edad en años.
- Género.
- País.
- Avatar recortado circularmente.
- Zodiaco.
- Descripción.
- Link válido como enlace externo.
- Última actividad.

Si el usuario tiene `is_visible=false`, solo se muestran:

- Alias.
- Avatar.

El nombre legal y el teléfono nunca son visibles en esta vista.

## 5. Eventos

Ruta base: `front_general/eventos/`.

### index.php - Buscar eventos

Filtros:

- Nombre parcial.
- Costo máximo.
- Seleccionar costo cero para mostrar solo eventos gratuitos.

Orden principal:

- Fecha y hora `cuando` ascendente.

Solo deben mostrarse eventos activos de hoy hacia el futuro. Las fichas permiten abrir `ver.php`.

La lista conserva los resultados al abrir y cerrar el detalle.

### ver.php - Detalle de evento

Muestra los datos completos:

- Nombre.
- Fecha y hora.
- Lugar.
- Responsable.
- Etiqueta.
- Libro relacionado, si existe.
- Descripción.
- Link externo, si existe.
- Costo.
- Imagen promocional.
- Aforo.

Si `is_solofile=true`:

- Se muestra principalmente la imagen.
- La imagen abre el link, si existe.
- El libro asociado se muestra como enlace debajo de la imagen.
- Los demás datos textuales no deben mostrar una ficha duplicada.

Debajo se muestra la lista de interacciones ordenada por `actualiza` descendente:

- Avatar.
- Alias.
- Comentario opcional.
- Asistencia opcional.

Si existe una interacción propia:

- Se muestra primero.
- Permite editar asistencia y comentario.
- Permite enviar un comentario vacío para eliminarlo.

Si no existe interacción propia, muestra el formulario para crearla.

Solo puede existir una interacción por usuario y evento.

## 6. Solicitudes

Ruta base: `front_general/solicitudes/`.

### create.php - Crear solicitud

Permite:

- Subir opcionalmente un PDF.
- Escribir opcionalmente un comentario.

Debe exigirse al menos un PDF o un comentario. La solicitud queda asociada al usuario autenticado y no puede ser editada después de enviarla.

### index.php - Mis solicitudes

Lista únicamente las solicitudes vigentes del usuario autenticado:

- `atendedor_id` igual a nulo.
- Ordenadas por fecha de creación.

Incluye un botón para ir a `create.php`.

## 7. Comportamiento responsive

En móvil:

- Los listados ocupan el cuerpo.
- Los filtros se muestran en un panel superpuesto.
- Los detalles se muestran como panel superpuesto.
- La navegación se muestra u oculta desde el header.

En escritorio:

- Los filtros pueden aparecer en una barra superior.
- El listado puede ocupar el panel izquierdo.
- El detalle puede ocupar el panel derecho.
- Los formularios de creación o edición pueden aparecer dentro de la misma ficha.
