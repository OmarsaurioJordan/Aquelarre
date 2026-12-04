# Diseño Frontend General

**Notas:**
- ver los estilos CSS descritos en `front_data/design.md`.
- solo Sesion->index y Sesion->recupera son vistos cuando no hay login.

## Eventos

- **index:** lista de eventos hallados y sus filtros: escrito que coincide parcialmente con el nombre, rango de costo hasta... si 0 entonces muestra solo los gratis. Los ordena por cuando (fecha del evento). Las fichas se deben poder clikear para ir a "ver", ya sea "ver" una ficha en modo escritorio o una ventana emergente en móvil.
- **ver:** ficha de evento con todos sus datos: nombre, cuándo, dónde, usuario responsable, libro (si lo hay, etiqueta, clikeable para ver ficha de libro en módulo de libros) descripción, link si lo hay (clikeable para abrir en otra pestaña), costo, imágen promocional, aforo. en caso de ser is_solofile true, se mostrará solamente la imágen ya que se entiende ella tiene toda la info, y de existir un link este se abrirá en otra pestaña al pulsar la imágen, si además hay libro válido, colocar el enlace al libro abajo de la imágen. Debajo de lo anterior, independientemente de is_solofile, se ve el listado de interacciónes de usuarios listadas por actualiza de usuarios_eventos, con: avatar del usuario, alias del usuario, comentario si lo hay, elección de asistencia si la hay. Además si hubo interacción usuarios_eventos propia, la muestra de primera con el botón de editar que la pone en modo edición, y si no la hay muestra el espacio para crearla colocando asistencia, comentario y enviar.

## Libros

- **index:** lista de libros hallados y sus filtros: escrito que coincide parcialmente con el nombre, escrito que coincide parcialmente con el autor, idioma, pais, etiquetas (posibilidad de seleccionar varias). Además elegir ordenamiento por: fecha de registro, calificación, descargas, vistas, fecha de publicado. Las fichas se deben poder clikear para ir a "ver", ya sea "ver" una ficha en modo escritorio o una ventana emergente en móvil.
- **ver:** ficha de libro con todos sus datos: nombre, autor, idioma, país, publicado (fecha), descripción, vistas, downloads, calificación, etiquetas que posee, listado de interacciónes de usuario listadas por actualiza de usuarios_libros, con: avatar del usuario, alias del usuario, comentario si lo hay, calificación si la hay. Además si hubo una interacción usuarios_libros propia, la muestra de primera con el botón de editar que la pone en modo edición, y si no la hay muestra el espacio para crearla colocando calificación, comentario y enviar.

## Sesion

- **edit:** es el editor de perfil de usuario, que permite cambiar sus propios datos: alias, pais_id, filename (imágen del avatar), descripcion, link, telefono.
- **index:** es el login, tiene una imágen superior tipo "body.png" un ingreso de email y contraseña con el botón de ingresar, y otro botón menor de "recuperar contraseña" para ir a "recupera".
- **opciones:** contiene el panel de cambio de contraseña, el panel de cerrar sesión, el panel de modo is_visible (para ser visto por otros usuarios o no) y el botón de ir a editar perfil.
- **recupera:** similar al login, tiene la imágen superior "body.png", un ingreso de email con el botón de enviar, y otro botón menor de "ya tienes cuenta" para ir a "index".

## Solicitudes

- **create:** formulario para crear solicitud, permitiendo subir PDF opcionalmente.
- **index:** muestra una lista de solicitudes del propio usuario, que estén vijentes, ordenadas por fecha de creación, además tiene un botón de crear nueva solicitud.

## Usuarios

- **index:** lista de usuarios hallados y sus filtros: escrito que coincide parcialmente con alias, género, país como Colombia vs no colombia, zodiaco, con link, con is_visible, activos desde timestamp ingresado. Las fichas se deben poder clikear para ir a "ver", ya sea "ver" una ficha en modo escritorio o una ventana emergente en móvil.
- **ver:** ficha de usuario con todos sus datos básicos: alias, edad (solo años), genero, país, avatar (imágen recortada para verse en círculo), zodiaco, descripción, link (que de existir se puede clikear para navegarlo en otra pestaña), actividad. pero si el usuario puso is_visible en false, solo se puede ver su alias y avatar.
