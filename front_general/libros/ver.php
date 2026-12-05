<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../sesion/index.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('Libro no encontrado.');
}

$alias = $_SESSION['usuario_alias'] ?? 'Usuario';
$avatar = $_SESSION['usuario_avatar'] ?? '../../front_data/isotipo.png';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detalle del libro | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png">
    <link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user">
        <img class="header-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt="">
        <span><?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions">
        <a class="boton-circulo" href="../sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a>
    </div>
</header>

<main class="contenido">
    <div class="acciones" style="margin-bottom:16px">
        <a class="boton boton-secundario" href="index.php">← Volver a libros</a>
    </div>
    <article id="detalle-libro" class="panel">
        <p class="estado-vacio">Cargando libro...</p>
    </article>
</main>

<script>
const detalle = document.querySelector('#detalle-libro');
const id = <?= json_encode((int) $id, JSON_HEX_TAG) ?>;
const csrf = <?= json_encode($csrf, JSON_HEX_TAG) ?>;

function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}

async function cargarLibro() {
    const respuesta = await fetch(`../../backend/ctrl_libros.php?accion=ver&id=${encodeURIComponent(id)}`, { headers: { 'Accept': 'application/json' } });
    const resultado = await respuesta.json();
    if (!resultado.success) {
        detalle.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar el libro.</p>';
        return;
    }

    const libro = resultado.data;
    detalle.innerHTML = `
        <h1>${escapar(libro.nombre)}</h1>
        <div class="meta-ficha">
            <span>Autor: ${escapar(libro.autor ?? 'No definido')}</span>
            <span>Idioma: ${escapar(libro.idioma ?? 'No definido')}</span>
            <span>País: ${escapar(libro.pais ?? 'No definido')}</span>
            <span>Vistas: ${escapar(libro.vistas)}</span>
            <span>Descargas: ${escapar(libro.downloads)}</span>
        </div>
        <p>${escapar(libro.description ?? '')}</p>
        <p id="promedio-libro" class="calificacion">${escapar(libro.calificacion ?? 0)} ★</p>
        ${libro.pdf_disponible ? `<div class="acciones">
            <a class="boton" href="../../backend/ctrl_libros.php?accion=abrir&id=${id}" target="_blank" rel="noopener">Abrir PDF</a>
            <a class="boton boton-secundario" href="../../backend/ctrl_libros.php?accion=descargar&id=${id}">Descargar PDF</a>
        </div>` : '<p class="mensaje">El PDF no está disponible para tu estado de usuario.</p>'}
        ${libro.puede_interactuar ? '<section><h2>Reseñas</h2><div id="propia-libro"></div><div id="formulario-interaccion-libro" hidden></div><div id="otras-interacciones-libro"></div></section>' : ''}`;
    if (libro.puede_interactuar) {
        await cargarInteracciones();
    }
}

function formularioLibro(interaccion = null) {
    const contenedor = document.querySelector('#formulario-interaccion-libro');
    const calificacion = Number(interaccion?.calificacion ?? 0);
    const comentario = interaccion?.comentario ?? '';
    contenedor.innerHTML = `
        <form id="form-libro" class="ficha">
            <h3>${interaccion ? 'Editar mi reseña' : 'Tu reseña'}</h3>
            <input name="libro_id" type="hidden" value="${id}">
            <div class="campo"><label for="calificacion">Calificación</label>
                <select id="calificacion" name="calificacion">
                    <option value="0" ${calificacion === 0 ? 'selected' : ''}>Sin calificación</option>
                    <option value="1" ${calificacion === 1 ? 'selected' : ''}>1 estrella</option>
                    <option value="2" ${calificacion === 2 ? 'selected' : ''}>2 estrellas</option>
                    <option value="3" ${calificacion === 3 ? 'selected' : ''}>3 estrellas</option>
                    <option value="4" ${calificacion === 4 ? 'selected' : ''}>4 estrellas</option>
                    <option value="5" ${calificacion === 5 ? 'selected' : ''}>5 estrellas</option>
                </select>
            </div>
            <div class="campo"><label for="comentario-libro">Comentario</label>
                <textarea id="comentario-libro" name="comentario" maxlength="2000">${escapar(comentario)}</textarea>
            </div>
            <div class="acciones">
                <button class="boton" type="submit">Guardar reseña</button>
                ${interaccion ? '<button id="cancelar-edicion-libro" class="boton boton-secundario" type="button">Cancelar</button>' : ''}
            </div>
            <p id="mensaje-interaccion-libro" role="status" hidden></p>
        </form>`;
    contenedor.hidden = false;
    document.querySelector('#form-libro').addEventListener('submit', guardarInteraccionLibro);
    document.querySelector('#cancelar-edicion-libro')?.addEventListener('click', () => {
        contenedor.hidden = true;
    });
}

async function cargarInteracciones() {
    const respuesta = await fetch(`../../backend/ctrl_libros.php?accion=interacciones&id=${id}`, { headers: { 'Accept': 'application/json' } });
    const resultado = await respuesta.json();
    if (!resultado.success) return;

    document.querySelector('#promedio-libro').textContent = `${resultado.data.calificacion} ★`;
    const items = resultado.data.items ?? [];
    const propia = items.find(item => item.is_propia);
    const contenedorPropia = document.querySelector('#propia-libro');
    const otras = document.querySelector('#otras-interacciones-libro');
    contenedorPropia.innerHTML = propia ? `<article class="interaccion ficha">
        <img class="avatar" src="${escapar(propia.filename ? '../../data/fotos/' + propia.filename : '../../front_data/isotipo.png')}" alt="">
        <div><strong>Tu reseña</strong><p class="calificacion">${'★'.repeat(Number(propia.calificacion))}</p>
        <p>${escapar(propia.comentario || '')}</p>
        <button id="editar-interaccion-libro" class="boton boton-secundario" type="button">Editar</button></div>
    </article>` : '';
    if (propia) {
        document.querySelector('#editar-interaccion-libro').addEventListener('click', () => formularioLibro(propia));
    } else {
        formularioLibro();
    }
    otras.innerHTML = items.filter(item => !item.is_propia).map(item => `
        <article class="interaccion">
            <img class="avatar" src="${escapar(item.filename ? '../../data/fotos/' + item.filename : '../../front_data/isotipo.png')}" alt="">
            <div><strong>${escapar(item.alias)}</strong>
                <p class="calificacion">${'★'.repeat(Number(item.calificacion))}</p>
                <p>${escapar(item.comentario || '')}</p>
            </div>
        </article>`).join('') || '<p class="estado-vacio">Aún no hay otras reseñas.</p>';
}

async function guardarInteraccionLibro(evento) {
    evento.preventDefault();
    const formulario = evento.currentTarget;
    const datos = new FormData(formulario);
    datos.set('accion', 'interaccion');
    datos.set('csrf_token', csrf);
    const mensaje = document.querySelector('#mensaje-interaccion-libro');
    try {
        const respuesta = await fetch('../../backend/ctrl_libros.php', {
            method: 'POST',
            body: datos,
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible guardar la reseña.');
        document.querySelector('#formulario-interaccion-libro').hidden = true;
        await cargarInteracciones();
    } catch (error) {
        mensaje.className = 'mensaje mensaje-error';
        mensaje.textContent = error.message || 'No fue posible conectar con el servidor.';
        mensaje.hidden = false;
    }
}

cargarLibro();
</script>
</body>
</html>