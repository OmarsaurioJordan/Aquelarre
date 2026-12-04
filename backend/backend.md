# Backend de Aquelarre

**Notas:**
- en `backend/database.md` se explica todo a cerca de la base de datos, una vez esté creada en `backend/database.php` la IA no debe modificarla.
- en `backend/config.php` están las credenciales de acceso a la DB y las funciones de consulta que se deben usar en todo el sistema, la IA no debe modificarlas.
- en `backend/email.php` están las credenciales para envío de SMTP y las funciónes para ello, la IA no debe modificarlas.
- los archivos `backend/ctrl_*.php` son los controladores de cada tabla, allí irán las funcionalidades CRUD necesarias.
- usar todos los tiempos respecto a la hora local de Colombia, no UTC.
- los archivos `backend/serv_*.php` son servicios que utilizan internamente varios controladores y suelen tuilzar transacciónes.

## Ctrl Autores

## Ctrl Estadisticas

## Ctrl Etiquetas

## Ctrl Eventos

## Ctrl Idiomas

## Ctrl Libros

## Ctrl Paises

## Ctrl Solicitudes

## Ctrl Usuarios

## Serv Libros