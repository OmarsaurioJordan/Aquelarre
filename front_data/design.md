# Diseño visual compartido

## 1. Identidad visual

Aquelarre utiliza una ilustración arcana y mística con una estética cartoon detallada y no realista.

Elementos visuales recurrentes:

- Símbolos astrológicos.
- Motivos Wicca.
- Geometría sagrada.
- Estrellas y velas.
- Libros y talismanes.
- Hojas y raíces.
- Composición suave y armoniosa.
- Bordes visuales suaves o ausentes.
- Sensación de paz y magia.

La paleta general debe aproximarse a un tema oscuro que descanse la vista.

Colores principales:

- Morado.
- Fucsia.
- Dorado.
- Azul oscuro.

## 2. Recursos gráficos

### Fondo

`front_data/background.png`

- Fondo estático de la aplicación.
- Debe conservar proporciones y escalar en móvil.
- Puede repetirse como mosaico en escritorio.

### Estilos

`front_data/estilos.css`

- Contiene las clases CSS reutilizables.
- Debe incluir botones, controles, paneles, fichas y estados visuales comunes.
- Las vistas deben reutilizar estas clases para mantener coherencia.

### Paleta

`front_data/paleta.css`

- Contiene los colores sólidos.
- Contiene variantes con opacidad usadas repetidamente.
- Contiene las tipografías globales.
- Actúa como archivo maestro de variables visuales para `front_data/estilos.css`.

No modificar estilos globales sin evaluar su efecto sobre todas las vistas.

### Imágenes de identidad

`front_data/referencia.png`

- Referencia artística principal.
- Define la intención visual que deben seguir iconos, fondos y componentes.

`front_data/icono.png`

- Icono de pestaña y uso compacto.

`front_data/logotipo.png`

- Marca horizontal para usar en el header.

`front_data/isotipo.png`

- Símbolo aislado de la aplicación.

`front_data/body.png`

- Composición más grande del logotipo e isotipo.
- Puede usarse en bienvenida, carga o inicio de sesión.

## 3. Componentes visuales

Implementar componentes reutilizables cuando varias vistas compartan la misma necesidad:

- Botones principales y secundarios.
- Campos de texto.
- Selectores.
- Buscadores.
- Paneles.
- Tarjetas o fichas.
- Ventanas modales o superpuestas.
- Mensajes de éxito y error.
- Estados vacíos.
- Indicadores de carga.
- Controles para filtros y paginación.

Mantener los componentes en `front_data/estilos.css` y no duplicar variantes locales sin una razón visual clara.

Los controles deben tener estados visibles de foco, disponibilidad y error.

## 4. Diseño móvil

El dispositivo móvil es la plataforma principal.

### Header

El header superior contiene tres zonas:

1. Izquierda: avatar y alias truncado del usuario autenticado.
2. Centro: `logotipo.png`.
3. Derecha: botón circular de configuración que conduce a las opciones de sesión.

### Navegación

Debajo del header hay un botón pequeño en la esquina superior izquierda.

- Muestra u oculta el panel de navegación.
- El panel puede ocupar hasta el 40% del ancho de pantalla.
- Lista los módulos generales y administrativos permitidos para el usuario.
- Debe respetar el estado y rol de la sesión.

### Filtros

En la parte superior derecha del cuerpo existe un botón de filtros.

- Abre un panel superpuesto.
- Permite ingresar filtros y ordenamiento.
- Contiene un botón de búsqueda.
- Permite cerrar el panel sin perder la configuración seleccionada.

### Lista

El cuerpo principal contiene la lista de resultados.

- Usa scroll vertical.
- Carga más elementos bajo demanda.
- Representa cada registro con una ficha clicable.

### Detalle

Al seleccionar un registro:

- Se abre un panel superpuesto encima de la lista.
- Puede cerrarse para volver a los resultados.
- Al volver, deben conservarse filtros, ordenamiento, resultados cargados y cursor.

## 5. Diseño escritorio

El escritorio mantiene el mismo header y presenta más información horizontalmente.

### Header

El header superior es similar al móvil y conserva:

- Avatar y alias.
- Logotipo.
- Acceso a opciones.

### Navegación

En el lado izquierdo hay un panel fijo de navegación con accesos a los módulos permitidos.

### CRUD

Los módulos administrativos y las vistas de edición usan una estructura de tres zonas:

1. Barra superior con filtros, ordenamiento y búsqueda.
2. Panel izquierdo con el listado y scroll bajo demanda.
3. Panel derecho con la ficha detallada, ampliada y con scroll propio.

El panel derecho puede mostrar además:

- Formularios de edición.
- Formularios de creación.
- Confirmaciones de eliminación.
- Búsquedas auxiliares o creación in situ.

## 6. Comportamiento responsive

- Usar tamaños relativos y puntos de ruptura claros.
- Evitar interfaces que dependan de tamaños fijos de teléfono.
- Permitir scroll independiente solo cuando sea necesario.
- Conservar funcionalidad completa al cambiar entre móvil y escritorio.
- Mantener el mismo modelo de datos y navegación en ambos diseños.
- Priorizar espacios táctiles adecuados para móvil.
- Evitar textos largos sin saltos visuales ni truncamiento controlado.

## 7. Accesibilidad visual

- Mantener contraste suficiente en tema oscuro.
- No usar el color como único indicador de estado.
- Mostrar foco visible en controles.
- Usar etiquetas visibles o alternativas textuales.
- Permitir navegación por teclado.
- Usar textos alternativos en imágenes y estados interactivos.
- Evitar movimiento innecesario o parpadeos.
