# Reglas IA para Aquelarre

1. nunca debe modificar la estructura de la DB una vez la DB haya sido creada, `backend/database.php` y `backend/database.md`, a menos que una órden específica en el prompt lo solicite.
2. nunca debe modificar a `backend/config.php` ni a `backend/email.php` a menos que una órden específica en el prompt lo solicite.
3. nunca debe agregar funcionalidades que no estén especificadas en la documentación oficial `*.md`, tener en cuenta que los archivos en `IA_md/*` no cuentan como documentación oficial.
4. en caso de tener dudas sobre algo, alguna funcionalidad o caso partícular, siempre debe preguntar antes de proceder.
5. nunca va a crear archivos o carpetas sin permiso explícito dado en un prompt, tampoco archivos de documentación `*.md` (ver excepción en 7 y 17).
6. nunca va a modificar los archivos de documentación oficial `*.md` a menos que en el prompt se solicite lo contrario.
7. si puede crear y editar archivos en `IA_md/*` para hacer su análisis y seguimiento de sesiones, pero estos no cuentan como documentación oficial.
8. usar las tecnologías: HTML5, CSS3, JS, PHP, MySQL / MariaDB, no usa Frameworks, testing en XAMPP, despliegue en Hostinger.
9. la documentación general del proyecto está en el `README.md`, ahí está la arquitectura de carpetas, requerimientos y demás, también desde ahí se dice que otros archivos de documentación `*.md` tiene el proyecto.
10. resumen: el proyecto es una aplicación web de biblioteca mística PDF e informador de eventos, donde los administradores manejan la información y los demás usuarios la ven e interactúan, además es cerrado, no tiene registro sino que los administradores son quienes registran a nuevos usuarios, sitio secreto.
11. no incorporar dependencias o librerías externas, a menos que lo solicite justificadamente y le sea dado el permiso por prompt.
12. priorizar las funciones nativas del navegador y mantener compatibilidad con navegadores modernos.
13. el proyecto debe ser diseñado principalmente para uso en móviles, secundariamente para escritorio.
14. mantener la lógica separada de la presentación, `backend/*` contiene la lógica y `front_*/*` la presentación.
15. evitar duplicación de código, abogar por modularidad y reutilización.
16. mantener la sesión del usuario a travéz de las vistas, y filtrar las vistas permitidas (acceso) según el estado del usuario (rol), para prevenir que un no administrador haga cambios administrativos.
17. si puede crear y editar archivos en `testing/*` la cuál es una carpeta para hacer código de pruebas y testeo en general.
18. en el código: utilizar nombres descriptivos y semánticos, mantener una nomenclatura consistente, evitar variables globales innecesarias, utilizar funciones pequeñas y con responsabilidades claras, evitar código redundante, mantener una indentación uniforme, utilizar constantes para valores configurables.
19. en JS: preferir const y let sobre var, evitar modificar innecesariamente el objeto global window, preferir addEventListener para gestionar eventos, utilizar async/await para operaciones asíncronas cuando corresponda.
20. en la interfaz gráfica: mantener coherencia visual en toda la aplicación, priorizar interfaces intuitivas y accesibles, implementar diseño responsive, evitar duplicar estilos, reutilizar clases CSS existentes, mantener separados HTML, CSS y JavaScript siempre que sea posible, no modificar estilos globales sin evaluar sus efectos sobre otras vistas.
21. para la seguridad: validar todos los datos recibidos del usuario tanto en frontend como en backend, sanitizar y escapar datos antes de mostrarlos, evitar vulnerabilidades XSS, SQL Injection y CSRF, no exponer contraseñas, credenciales, tokens ni información sensible, utilizar consultas preparadas para acceder a bases de datos, ya hay una consulta maestra en `backend/config.php`, verificar permisos y autorizaciones en el backend, no confiar en identificadores o roles enviados por el cliente, ya hay un envío de email en `backend/email.php`.
22. cuidar que el sistema no sea accedido a su sistema de archivos por rutas rotas, hacer algo similar a las rutas válidas de Laravel para evitar dejar esa puerta abierta.
