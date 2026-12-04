# Database para Aquelarre

**Notas:**
- todas las tablas del proyecto comenzarán por `aqlr_*` antes de su nombre, y los nombres de tablas son en minúsculas sin acentos.
- el archivo `backend/database.php` es el que generará las tablas en la DB mediante SQL en PHP, cuando es llamado las genera solo si no existen, luego les quema los datos en caso de que fueran las tables recién creadas.
- proteger la eliminación de llaves foráneas al hacer Delete, y actualizarlas en cascada con Update.
- la IA no debe modificar la DB bajo criterio propio, una vez creada solo una órden puntual puede permitir una modificación mediante IA.

## Etiquetas
- id (int): llave primaria
- nombre (varchar): único, el texto completo que describe a la etiqueta
- alias (varchar): único, una versión abreviada del nombre
- description (varchar): texto que explica el concepto de la etiqueta

**Quemados:**
(por ahora nombre y alias coinciden, sin descripción)
1. Alquimia
2. Ángeles
3. Alta Magia
4. Astrología
5. Cábala
6. Cartomancia
7. Chakras
8. Chamanismo
9. Chikung Taichi
10. Cristales
11. Curación
12. Demonios
13. Egipcio
14. Eneagrama
15. Enteógenos
16. Espiritismo
17. Geoética
18. Gestalt
19. Glamour
20. Grimorios
21. Hechizos
22. Hécate
23. Herbolaria
24. Historificación
25. Iniciaciónes
26. Iniciantes
27. Lectura Café
28. Magia del Caos
29. Manuales
30. Mascotas
31. Medicina China
32. Meditación
33. Mitología
34. Monoteísmo
35. Numerología
36. Oníricos
37. Ouija
38. Péndulo
39. Portales
40. Psicología
41. Quiromancia
42. Rituales
43. Runas
44. Sendero Siniestro
45. Sexología
46. Sinérgia
47. Sobrenatural
48. Tabaco
49. Talismanes
50. Tarot
51. Vampirimso
52. Velomancia
53. Wicca
54. Yoga

## Asistencias
- id (int): llave primaria
- nombre (varchar): único, identifica a qué hace referencia esta asistencia

**Quemados:**
1. Estoy ahí
2. En camino
3. Yo iré
4. Cancelado
5. Me interesa
6. Nada

## Idiomas
- id (int): llave primaria
- nombre (varchar): único, nombre completo del idioma
- alias (varchar): único, código universal del idioma

**Quemados:**
1. Español (ES)
2. Inglés (EN)
3. Francés (FR)
4. Portugués (PT)
5. Alemán (DE)
6. Italiano (IT)

## Paises
- id (int): llave primaria
- nombre (varchar): único, nombre completo del país
- alias (varchar): único, código universal del país

**Quemados:**
1. Colombia (CO)

## Generos
- id (int): llave primaria
- nombre (varchar): único, cómo se llama el género de identidad sexual
- alias (varchar): único, un solo caracter que compacta al concepto del género

**Quemados:**
1. Mujer (F)
2. Hombre (M)
3. Otro (T)

## Estados
- id (int): llave primaria
- nombre (varchar): único, título descriptivo del estado

**Quemados:**
1. Miembro, usuario que puede entrar e interactuar con la aplicación de forma genérica
2. Restringido, usuario que puede entrar a la aplicación, pero no puede ver PDFs ni descargarlos, ni ver información de los usuarios ni hacer solicitudes
3. Bloqueado, este usuario no puede entrar a la aplicación pero tampoco está eliminado
4. Eliminado, se ha dado de baja esta cuenta de usuario
5. Administrador, tiene permisos para manejar en modo administrativo, pero no cambia permisos administrativos
6. Master, es un administrador superior, capaz de cambiar permisos administrativos

## Autors
- id (int): llave primaria
- nombre (varchar): único, el nombre completo del autor
- nacimiento (timestamp): la fecha sin hora, de nacimiento del autor
- genero_id (int): cuál es el género del autor

## Usuarios
- id (int): llave primaria
- nombre (varchar): nombre y apellidos del usuario, información legal no pública
- alias (varchar): único, nombre con el que se identifica, así le verán los otros usuarios
- nacimiento (timestamp): la fecha sin hora, de nacimiento del usuario
- genero_id (int): cuál es el género del usuario
- pais_id (int): cuál es el país en que se encuentra el usuario
- filename (varchar): único, opcional, nombre de la imágen WebP para avatar que se aloja en `data/fotos/*`
- zodiaco (int): número del signo zodiacal, 0:indefinido, 1:Aries ... 12:Piscis
- description (varchar): texto sobre una mediana biografía del usuario
- link (varchar): url web para invitar a alguna red social del usuario
- telefono (varchar): opcional, es privado ya que es para acceso administrativo
- is_visible (bool): si false, no podrá ser visto, se verá como anónimo sin información
- estado_id (int): esto define los permisos de acceso y funcionalidades
- actividad (timestamp): la última vez que usó la aplicación, cada que hace búsquedas y consultas actualiza
- actualiza (timestamp): cuándo fué la última vez que editó su información
- registro (timestamp): cuándo fué la primera vez que se creó el registro

## Sesions
- id (int): llave primaria
- usuario_id (int): relación 1:1 con un usuario
- email (varchar): único, correo electrónico para recuperación de contraseña
- password (varchar): contraseña actual, encriptada con hash de PHP
- pass_recupera (varchar): contraseña aleatoria, encriptada con hash PHP, opción para login cuando se solicita enviarla al correo
- token (varchar): cadena de símbolos aleatoria, para verificación de solicitudes HTTPS
- fecha_token (timestamp): tiempo en que fué creado el token, para ver expiración

## Libros
- id (int): llave primaria
- filename (varchar): único, nombre del libro PDF que se aloja en `data/libros/*`
- usuario_id (int): quién subió el libro al repositorio
- nombre (varchar): único, el nombre para mostrar del libro
- autor_id (int): opcional, quién es el autor del libro
- idioma_id (int): opcional, idioma en que está escrito
- pais_id (int): opcional, país en que fué publicado
- publicado (timestamp): opcional, la fecha sin hora, en que fué publicado
- description (varchar): opcional, una breve descripción o sinópsis
- is_activo (bool): si es false el libro fué eliminado, evita pérdida del PDF
- vistas (int): cada que alguien abre el PDF en el buscador suma
- downloads (int): cada que alguien descarga el archivo PDF suma
- calificacion (float): esto se calcula promediando de Usuarios_libros->calificacion, acá redundante por acceso rápido
- actualiza (timestamp): cuándo fué la última vez que un administrador lo actualizó
- registro (timestamp): cuándo fué la primera vez que se creó el registro

## Eventos
- id (int): llave primaria
- nombre (varchar): título del evento para mostrar al público
- description (varchar): opcional, texto donde se muestran los detalles del evento
- cuando (timestamp): fecha y hora del evento a futuro
- donde (varchar): opcional, (si vacio, virtual) descripción textual del lugar en que se hará
- usuario_id (int): identifica al administrador que creó el evento
- etiqueta_id (int): opcional, la etiqueta que más describe al evento.
- responsable_id (int): es un usuario_id, asociado al usuario que responde por el evento
- libro_id (int): opcional, por si es un evento en torno a un libro
- link (varchar): opcional, url web donde puede haber más información del evento
- costo (int): en COP, si no tiene costo poues queda en 0, por defecto 0
- filename (varchar): único, opcional, nombre de la imágen PNG que se aloja en `data/eventos/*`
- is_solofile (bool): si true significa que mostrará solo la imágen PNG y no los otros datos, debido a que quizá ya estén en la imágen
- is_activo (bool): si es false el evento fué eliminado
- aforo (int): un apróximado de cuántas personas soporta el evento, por defecto 0, indefinido

## Solicitudes
- id (int): llave primaria
- usuario_id (int): el usuario que hace la solicitud a los administradores
- filename (varchar): único, opcional, nombre del libro PDF que se aloja en `data/solicitudes/*`
- comentario (varchar): opcional, un mensaje dejado a los administradores, alguna observación que hacer
- atendedor_id (int): por defecto nulo, cuando tiene un usuario_id asociado, es porque ese usuario administrador ya atendió la solicitud, estaría cerrada
- registro (timestamp): cuándo fué la primera vez que se creó el registro

## Etiquetas_libros
- id (int): llave primaria
- libro_id (int): libro conectado
- etiqueta_id (int): etiqueta conectada

## Usuarios_libros
- id (int): llave primaria
- libro_id (int): identificación del libro
- usuario_id (int): identificación del usuario
- calificacion (int): cuántas estrellas le da al libro, 0:sin_calificar, 1 a 5
- comentario (varchar): texto breve de lo que opina el usuario sobre el libro
- actualiza (timestamp): cuándo fué la última vez que se creó o editó el registro

## Usuarios_eventos
- id (int): llave primaria
- evento_id (int): identificación del evento
- usuario_id (int): identificación del usuario
- asistencia_id (int): la opinión del usuario sobre si asistirá o no, 0:sin_respuesta
- comentario (varchar): texto breve de lo que opina el usuario sobre el evento
- actualiza (timestamp): cuándo fué la última vez que se creó o editó el registro

## Auditorias
- id (int): llave primaria
- usuario_id (int): identificación del administrador que ejecutó una acción administrativa
- accion (varchar): descripción textual de la acción administrativa
- registro (timestamp): cuándo fué la primera vez que se creó el registro
