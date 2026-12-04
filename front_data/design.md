# Diseño de Estilo

- Se tiene la imágen `front_data/background.png` la cuál pretende ser un fondo para la aplicación, estático, escalable en móvil y mosaicos en escritorio.
- Se tiene `front_data/estilos.css` que es donde estarán las clases CSS reutilizables para toda la aplicación, debe haber botónes, selectores, paneles, fichas, etc, returlizables y constantes para todo el sistema.
- Se tiene `front_data/paleta.css` que es donde estarán los colores, la paleta constante usada por `front_data/estilos.css`, también tendrá a las tipografías de toda la aplicación, este es un archivo maestro (aclarar que tiene la paleta de colores sólida y la sub paleta de colores con opacidad, los que se usan constantemente cuando sean necesarios).
- Se tiene `front_data/referencia.png` que es una imágen de referencia artística, así debe lucir la aplicación, sus colores y estilo artístico.
- Se tiene `front_data/icono.png` el icono que aparecerá en la pestaña superior y en donde sea necesario.
- Se tene `front_data/logotipo.png` y `front_data/isotipo.png`, que son como un header con el título y el icono más grande, para ser usados cuando se necesite, por ejemplo el logotipo o header puede colocarse en la parte superior de la aplicación.
- Se tiene `front_data/body.png`, que es el logotipo + isotipo, una imágen más grande que puede quizá usarse en pantallas de carga o bienvenida.
- Si tuviese que describirse en texto el estilo de la App sería: ilustración arcana o mística con colores morado, fucsia, dorado y azul oscuro, con símbolos astrológicos, Wicca, geometría sagrada, estrellas, velas, libros, talismanes y símbolos naturales como hojas y raíces, utiliza un trazo suave sin líneas de bordes, composiciónes armoniosas que transmiten paz y magia, también tener en cuenta que es arte no realista, tirando a ilustración cartoon detallada.
- la aplicación es principalmente para móvil, con responsividad a escritorio.
- la paleta de colores se aproxima a un tema oscuro que descanse la vista.

## Estructura Móvil

- arriba está el header de la App, con 3 partes: izquierda el avatar y alias truncado del usuario logeado, centro el "logotipo.png" de la App, derecha el círculo botón de configuración que va al apartado de opciónes (clikeable).
- botón pequeño en la parte superior izquierda bajo el header, muestra u oculta el panel de navegación, cuando se muestra, llega al 40% de la pantalla, listando los botónes con títulos que van a las otras interfaces (ver interfaces en el design general y de administradores).
- en el cuerpo de la aplicación, tenemos un botón ariba a la derecha, que abre el panel de filtros y ordenamiento, con su botón de búsqueda, este panel se superpone sobre el cuerpo.
- en el cuerpo como tal está la lista de descubrimientos al buscar registros, con su scroll y crecimiento bajo demanda.
- al seleccionar un registro, la información detallada de él aparece superpuesta como un panel encima del cuerpo de búsqueda y resultados.

## Estructura Escritorio

- arriba está el header de la App, muy similar al de móvil.
- a la izquierda hay un panel fijo de navegación, con botónes a todas las interfaces (ver interfaces en el design general y de administradores).
- para los apartados que hacen CRUD, se tiene en el cuerpo de la aplicación 3 partes: arriba una barra horizontal con las opciónes de filtros, ordenamiento y botón de búsqueda. abajo se divide en dos: izquierda el panel con el listado de registros hallados y srcoll para seguir bajando y buscando más bajo demanda. derecha ficha grande con su propio scroll, que muestra información ampliada del registro seleccionado, pudiendo además mostrar ahí los páneles de edición y creación, de estar disponibles.
