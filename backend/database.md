# Base de datos de Aquelarre

## 1. Alcance

Este documento define el esquema lógico existente de Aquelarre. Su estructura debe considerarse estable.

Reglas generales:

- Todas las tablas usan el prefijo `aqlr_`.
- Los nombres de tablas y columnas usan minúsculas sin acentos.
- `backend/database.php` crea únicamente tablas que no existan y carga datos quemados al crear una tabla por primera vez.
- No modificar la estructura por criterio propio.
- Una modificación estructural requiere una instrucción explícita y puntual.
- Las eliminaciones por llave foránea deben estar protegidas.
- Las actualizaciones pueden propagarse en cascada únicamente cuando corresponda.
- Los identificadores y relaciones son enteros.
- Las fechas sin hora representan fechas de calendario.
- Las fechas con hora usan la zona horaria local de Colombia.

## 2. Tablas de catálogo

### aqlr_etiquetas

Clasifica libros y eventos por tema.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre completo; único |
| `alias` | varchar | Nombre abreviado; único |
| `description` | varchar | Explicación opcional |

Datos quemados iniciales, con nombre y alias iguales y sin descripción:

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

### aqlr_asistencias

Opciones disponibles para responder a un evento.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre único |

Datos quemados iniciales:

1. Estoy ahí
2. En camino
3. Yo iré
4. Cancelado
5. Me interesa
6. Nada

### aqlr_idiomas

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre completo; único |
| `alias` | varchar | Código universal; único |

Datos quemados iniciales:

| Nombre | Alias |
|---|---|
| Español | ES |
| Inglés | EN |
| Francés | FR |
| Portugués | PT |
| Alemán | DE |
| Italiano | IT |

### aqlr_paises

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre completo; único |
| `alias` | varchar | Código universal; único |

Dato quemado inicial:

| Nombre | Alias |
|---|---|
| Colombia | CO |

### aqlr_generos

Representa género de identidad sexual.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre completo; único |
| `alias` | varchar | Caracter compacto; único |

Datos quemados iniciales:

| Nombre | Alias |
|---|---|
| Mujer | F |
| Hombre | M |
| Otro | T |

### aqlr_estados

Define el estado de acceso y rol de un usuario.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre único |

Datos quemados iniciales:

| Estado | Uso |
|---|---|
| Miembro | Puede entrar e interactuar genéricamente |
| Restringido | Puede entrar, pero no ver PDF, no ver información detallada de usuarios ni hacer solicitudes |
| Bloqueado | No puede entrar, pero la cuenta no está eliminada |
| Eliminado | Cuenta dada de baja |
| Administrador | Puede administrar, pero no cambiar permisos administrativos |
| Master | Puede administrar y dar o quitar permisos administrativos |

## 3. Tablas principales

### aqlr_autors

Catálogo de autores.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre completo; único |
| `nacimiento` | timestamp | Fecha sin hora |
| `genero_id` | int | Llave hacia `aqlr_generos.id` |

### aqlr_usuarios

Contiene identidad pública, datos administrativos y estado de acceso.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Nombre y apellidos; privado |
| `alias` | varchar | Identificador público; único |
| `nacimiento` | timestamp | Fecha sin hora |
| `genero_id` | int | Llave hacia `aqlr_generos.id` |
| `pais_id` | int | Llave hacia `aqlr_paises.id` |
| `filename` | varchar | Avatar opcional único en `data/fotos/*` |
| `zodiaco` | int | 0 indefinido; 1 Aries hasta 12 Piscis |
| `description` | varchar | Biografía breve |
| `link` | varchar | Sitio o red social |
| `telefono` | varchar | Dato opcional privado |
| `is_visible` | bool | Si es falso, el perfil público se limita a alias y avatar |
| `estado_id` | int | Llave hacia `aqlr_estados.id` |
| `actividad` | timestamp | Último uso registrado |
| `actualiza` | timestamp | Última edición de información |
| `registro` | timestamp | Fecha de creación |

### aqlr_sesions

Contiene credenciales y autenticación asociadas uno a uno con un usuario.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `usuario_id` | int | Llave única hacia `aqlr_usuarios.id` |
| `email` | varchar | Correo único |
| `password` | varchar | Contraseña actual con hash PHP |
| `pass_recupera` | varchar | Contraseña temporal con hash PHP |
| `token` | varchar | Token aleatorio de sesión HTTPS |
| `fecha_token` | timestamp | Fecha de creación del token |

Estos campos no deben exponerse en búsquedas ni respuestas públicas.

### aqlr_libros

Representa los PDF oficiales disponibles en la biblioteca.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `filename` | varchar | Nombre único del PDF en `data/libros/*` |
| `usuario_id` | int | Usuario que agregó el libro |
| `nombre` | varchar | Nombre público; único |
| `autor_id` | int | Autor opcional |
| `idioma_id` | int | Idioma opcional |
| `pais_id` | int | País opcional |
| `publicado` | timestamp | Fecha opcional sin hora |
| `description` | varchar | Sinopsis opcional |
| `is_activo` | bool | Si es falso, el libro fue eliminado simbólicamente |
| `vistas` | int | Aperturas del PDF |
| `downloads` | int | Descargas del PDF |
| `calificacion` | float | Promedio de `aqlr_usuarios_libros.calificacion` |
| `actualiza` | timestamp | Última actualización administrativa |
| `registro` | timestamp | Fecha de creación |

Desactivar un libro no elimina su PDF ni sus relaciones.

### aqlr_eventos

Representa eventos futuros o pasados administrados por la aplicación.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `nombre` | varchar | Título del evento |
| `description` | varchar | Detalle opcional |
| `cuando` | timestamp | Fecha y hora |
| `donde` | varchar | Lugar textual; vacío representa virtual |
| `usuario_id` | int | Administrador creador |
| `etiqueta_id` | int | Etiqueta opcional |
| `responsable_id` | int | Usuario responsable |
| `libro_id` | int | Libro opcional relacionado |
| `link` | varchar | URL opcional |
| `costo` | int | Costo en COP; cero significa gratuito |
| `filename` | varchar | Imagen opcional única en `data/eventos/*` |
| `is_solofile` | bool | Si es verdadero, la imagen contiene toda la información |
| `is_activo` | bool | Si es falso, el evento fue eliminado |
| `aforo` | int | Capacidad aproximada; cero significa indefinido |

### aqlr_solicitudes

Representa solicitudes abiertas o cerradas enviadas a los administradores.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `usuario_id` | int | Usuario solicitante |
| `filename` | varchar | PDF opcional único en `data/solicitudes/*` |
| `comentario` | varchar | Mensaje opcional |
| `atendedor_id` | int | Administrador que atendió; nulo mientras está vigente |
| `registro` | timestamp | Fecha de creación |

Una solicitud es vigente mientras `atendedor_id` sea nulo.

## 4. Tablas de relación e interacción

### aqlr_etiquetas_libros

Relaciona varios libros con varias etiquetas.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `libro_id` | int | Llave hacia `aqlr_libros.id` |
| `etiqueta_id` | int | Llave hacia `aqlr_etiquetas.id` |

### aqlr_usuarios_libros

Guarda la interacción única de cada usuario con un libro.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `libro_id` | int | Llave hacia `aqlr_libros.id` |
| `usuario_id` | int | Llave hacia `aqlr_usuarios.id` |
| `calificacion` | int | 0 sin calificar; 1 a 5 estrellas |
| `comentario` | varchar | Opinión breve |
| `actualiza` | timestamp | Última creación o edición |

Debe existir como máximo un registro por combinación de libro y usuario.

### aqlr_usuarios_eventos

Guarda la interacción única de cada usuario con un evento.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `evento_id` | int | Llave hacia `aqlr_eventos.id` |
| `usuario_id` | int | Llave hacia `aqlr_usuarios.id` |
| `asistencia_id` | int | Llave hacia `aqlr_asistencias.id` 6 significa sin respuesta, por defecto |
| `comentario` | varchar | Opinión breve |
| `actualiza` | timestamp | Última creación o edición |

Debe existir como máximo un registro por combinación de evento y usuario.

## 5. Auditorías

### aqlr_auditorias

Registra modificaciones administrativas.

| Columna | Tipo | Reglas |
|---|---|---|
| `id` | int | Llave primaria |
| `usuario_id` | int | Administrador que ejecutó la acción |
| `accion` | varchar | Descripción textual |
| `registro` | timestamp | Fecha de la acción |

Las búsquedas y visualizaciones no generan auditorías. Solo se registran modificaciones administrativas documentadas.

## 6. Integridad y eliminación

- Un catálogo no debe eliminarse definitivamente si es utilizado por registros relacionados.
- Las etiquetas se pueden eliminar solo si no están asociadas a libros.
- Los autores se pueden eliminar solo si no tienen libros asociados.
- Los países se pueden eliminar solo si no son usados por usuarios o libros.
- Los idiomas se pueden eliminar solo si no son usados por libros.
- Desactivar un libro o evento es una eliminación simbólica que conserva archivos e historial.
- Reemplazar o eliminar un archivo debe evitar archivos huérfanos en `data/*`.
