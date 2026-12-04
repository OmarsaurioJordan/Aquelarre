# Diseño del frontend administrativo

## 1. Alcance

Las vistas de `front_admin/*` solo están disponibles para usuarios con estado Administrador o Master.

Un administrador normal puede modificar registros administrativos, pero no puede otorgar ni quitar permisos administrativos.

Solo Master puede cambiar estados administrativos.

Las reglas visuales se toman de `front_data/design.md`. Los formularios administrativos deben validar datos en el frontend y volver a validar toda autorización y entrada en el backend.

## 2. Usuarios

Ruta base: `front_admin/usuarios/`.

### index.php

Redirige conceptualmente al listado general de usuarios, pero agrega:

- Filtro por `estado_id`.
- Botón para crear usuario.
- Acceso a edición desde la ficha detallada.

Los administradores pueden ver usuarios bloqueados, eliminados y con `is_visible=false`.

La información visible incluye teléfono e información privada necesaria para administración.

### create.php

Campos requeridos:

- Nombre.
- Fecha de nacimiento.
- Género.
- País.
- Zodiaco.
- Email.
- Visibilidad, con `is_visible=true` por defecto.
- Estado, con Miembro por defecto.

El país se selecciona mediante búsqueda rápida. Si no existe, permite crear el país desde el mismo formulario.

Al crear el usuario debe iniciarse su sesión asociada y gestionarse la contraseña mediante el flujo autorizado de recuperación o clave.

### edit.php

Permite cambiar los campos de creación y además `estado_id`.

Solo Master puede dar o quitar roles Administrador o Master.

El formulario debe impedir cambiar el estado administrativo si el usuario actual no es Master.

## 3. Solicitudes

Ruta base: `front_admin/solicitudes/`.

### index.php

Muestra solicitudes vigentes con:

- Carga bajo demanda.
- Filtro con PDF.
- Filtro sin PDF.
- Orden descendente por fecha de registro.

Al seleccionar una solicitud se abre una ventana o panel con opciones:

- Cerrar solicitud si no tiene PDF.
- Rechazar solicitud con PDF y eliminar su archivo.
- Convertir solicitud con PDF en libro oficial.
- Buscar manualmente libros por nombre antes de convertir, para evitar duplicados.

Al convertir:

1. Se mueve el PDF a `data/libros/`.
2. Se crea el registro de libro.
3. Se marca la solicitud como atendida.
4. Se abre `front_admin/libros/edit.php` para el nuevo libro.

## 4. Libros

Ruta base: `front_admin/libros/`.

### index.php

Redirige conceptualmente al listado general de libros y agrega:

- Filtro por `is_activo`, incluyendo eliminados.
- Botón para crear nuevo libro.
- Acceso directo a edición desde el detalle.

Conserva filtros y carga bajo demanda como en el módulo general.

### create.php

Permite subir el PDF y completar:

- Nombre.
- Autor.
- Idioma.
- País.
- Fecha de publicación.
- Descripción.
- Etiquetas múltiples.

Incluye búsquedas rápidas para autor, idioma, país y etiquetas.

Permite crear desde el mismo formulario un autor, país, idioma o etiqueta que todavía no exista.

La imagen o el PDF no deben enviarse con rutas locales como nombres de destino.

`is_activo=true` por defecto.

### edit.php

Permite modificar los campos de creación.

Permite cambiar `is_activo`.

Cambiar a falso representa eliminación simbólica y no elimina el PDF.

Al eliminar el campo de archivo o reemplazarlo, la interfaz debe confirmar la acción y el backend debe eliminar el archivo anterior después de guardar correctamente.

## 5. Eventos

Ruta base: `front_admin/eventos/`.

### index.php

Redirige conceptualmente al listado general de eventos y agrega:

- Filtro por `is_activo`.
- Filtro para eventos pasados.
- Filtro para eventos presentes o futuros.
- Botón para crear evento.
- Acceso directo a edición desde la ficha.

### create.php

Permite crear un evento con:

- Nombre.
- Descripción.
- Fecha y hora.
- Lugar.
- Usuario responsable.
- Etiqueta.
- Libro relacionado.
- Link.
- Costo.
- Imagen promocional opcional.
- `is_solofile`.
- Aforo.

`is_activo=true` por defecto.

La imagen se procesa con `scripts/procesa_panfletos.js` antes del envío.

### edit.php

Permite modificar los campos de creación.

Permite cambiar `is_activo`.

Desactivar un evento lo elimina simbólicamente sin eliminar su imagen ni el historial de asistencia.

## 6. Autores

Ruta base: `front_admin/autores/`.

### index.php

- Lista autores con carga bajo demanda.
- Filtra por texto parcial que coincide con el nombre.

### create.php

Formulario con nombre, fecha de nacimiento y género.

### edit.php

Permite editar los campos.

Permite eliminar definitivamente el autor solo si ningún libro lo utiliza.

## 7. Etiquetas

Ruta base: `front_admin/etiquetas/`.

### index.php

Muestra la lista completa sin filtros ni carga bajo demanda.

### create.php

Permite crear nombre, alias y descripción.

### edit.php

Permite editar nombre, alias y descripción.

Permite eliminar definitivamente la etiqueta solo si ningún libro la utiliza.

## 8. Países

Ruta base: `front_admin/paises/`.

### index.php

Muestra la lista completa sin filtros ni carga bajo demanda.

### create.php

Permite crear nombre y alias.

### edit.php

Permite editar nombre y alias.

Permite eliminar definitivamente el país solo si ningún usuario ni libro lo utiliza.

## 9. Idiomas

Ruta base: `front_admin/idiomas/`.

### index.php

Muestra la lista completa sin filtros ni carga bajo demanda.

### create.php

Permite crear nombre y alias.

### edit.php

Permite editar nombre y alias.

Permite eliminar definitivamente el idioma solo si ningún libro lo utiliza.

## 10. Información

Ruta base: `front_admin/informacion/`.

### index.php - Estadísticas

Muestra:

- Eventos totales.
- Eventos activos actuales.
- Usuarios totales.
- Usuarios administradores activos.
- Usuarios no administradores activos.
- Distribución por género de usuarios no administradores activos.
- Usuarios activos durante el último día.
- Usuarios activos durante la última semana.
- Usuarios activos durante el último mes.
- Libros activos totales.
- Vistas totales de libros.
- Descargas totales de libros.
- Asistencias confirmadas totales.
- Asistencias confirmadas a eventos activos.
- Comentarios totales en eventos.
- Comentarios totales en libros.
- Solicitudes totales.
- Solicitudes vigentes.

Incluye selectores para consultar cuántos libros activos están asociados a una:

- Etiqueta.
- Idioma.
- País.
- Autor.

### auditorias.php

Muestra auditorías con carga bajo demanda y filtros por:

- Usuario administrador.
- Rango de fechas.
- Tipo de acción.

Solo registra modificaciones administrativas. No genera registros por búsquedas o visualizaciones.
