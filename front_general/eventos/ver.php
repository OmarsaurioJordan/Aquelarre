<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../sesion/index.php');
    exit;
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('Evento no encontrado.');
}
$alias = $_SESSION['usuario_alias'] ?? 'Usuario';
$avatar = $_SESSION['usuario_avatar'] ?? '../../front_data/isotipo.png';
$csrf = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detalle del evento | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png"><link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><img class="header-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt=""><span><?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?></span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions"><a class="boton-circulo" href="../sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a></div>
</header>
<main class="contenido">
    <a class="boton boton-secundario" href="index.php" style="margin-bottom:16px">← Volver a eventos</a>
    <article id="detalle-evento" class="panel"><p class="estado-vacio">Cargando evento...</p></article>
</main>
<script>
const detalle = document.querySelector('#detalle-evento');
const id = <?= json_encode((int) $id, JSON_HEX_TAG) ?>;
const csrf = <?= json_encode($csrf, JSON_HEX_TAG) ?>;
function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}
async function cargar() {
    const respuesta = await fetch(`../../backend/ctrl_eventos.php?accion=ver&id=${id}`, { headers: { 'Accept': 'application/json' } });
    const resultado = await respuesta.json();
    if (!resultado.success) {
        detalle.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar el evento.</p>';
        return;
    }
    const evento = resultado.data;
    const imagen = evento.filename ? `../../data/eventos/${escapar(evento.filename)}` : '';
    detalle.innerHTML = `
        ${evento.is_solofile && imagen ? `<a ${evento.link ? `href="${escapar(evento.link)}" target="_blank" rel="noopener noreferrer"` : ''}><img class="imagen-promocional" src="${imagen}" alt="${escapar(evento.nombre)}"></a>
        ${evento.libro ? `<p><a class="boton boton-secundario" href="../libros/ver.php?id=${encodeURIComponent(evento.libro.id)}">${escapar(evento.libro.nombre)}</a></p>` : ''}` :
        `<h1>${escapar(evento.nombre)}</h1><div class="meta-ficha">
            <span>${escapar(evento.cuando)}</span><span>${escapar(evento.donde || 'Virtual')}</span>
            <span>${escapar(evento.responsable || 'Responsable no definido')}</span><span>${evento.costo === 0 ? 'Gratuito' : escapar(evento.costo) + ' COP'}</span>
            <span>Aforo: ${escapar(evento.aforo || 'Indefinido')}</span>
        </div>${imagen ? `<img class="imagen-promocional" src="${imagen}" alt="${escapar(evento.nombre)}">` : ''}
        <p>${escapar(evento.description || '')}</p>${evento.link ? `<a class="boton boton-secundario" href="${escapar(evento.link)}" target="_blank" rel="noopener noreferrer">Visitar enlace</a>` : ''}
        ${evento.libro ? `<p><a class="boton boton-secundario" href="../libros/ver.php?id=${encodeURIComponent(evento.libro.id)}">${escapar(evento.libro.nombre)}</a></p>` : ''}`}
        <section><h2>Interacciones</h2><div id="propia-evento"></div><div id="formulario-interaccion-evento" hidden></div><div id="otras-interacciones-evento"></div></section>`;
    cargarInteracciones();
}
async function cargarInteracciones() {
    const respuesta = await fetch(`../../backend/ctrl_eventos.php?accion=interacciones&id=${id}`, { headers: { 'Accept': 'application/json' } });
    const resultado = await respuesta.json();
    const contenedor = document.querySelector('#otras-interacciones-evento');
    if (!resultado.success) {
        contenedor.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar las interacciones.</p>';
        return;
    }
    if (!resultado.data.puede_interactuar) {
        contenedor.innerHTML = '<p class="mensaje">Tu estado no permite ver ni publicar interacciones.</p>';
        document.querySelector('#propia-evento').innerHTML = '';
        document.querySelector('#formulario-interaccion-evento').hidden = true;
        return;
    }
    const items = resultado.data?.items ?? [];
    const propia = items.find(item => item.is_propia);
    const propias = document.querySelector('#propia-evento');
    propias.innerHTML = propia ? `<article class="interaccion ficha">
        <img class="avatar" src="${escapar(propia.filename ? '../../data/fotos/' + propia.filename : '../../front_data/isotipo.png')}" alt="">
        <div><strong>Tu interacción</strong><p>${escapar(propia.asistencia)}</p>
        <p>${escapar(propia.comentario || '')}</p>
        <button id="editar-interaccion-evento" class="boton boton-secundario" type="button">Editar</button></div>
    </article>` : '';
    if (propia) {
        document.querySelector('#editar-interaccion-evento').addEventListener('click', () => formularioEvento(propia, resultado.data.asistencias));
    } else {
        formularioEvento(null, resultado.data.asistencias);
    }
    contenedor.innerHTML = items.filter(item => !item.is_propia).map(item => `
        <article class="interaccion">
            <img class="avatar" src="${escapar(item.filename ? '../../data/fotos/' + item.filename : '../../front_data/isotipo.png')}" alt="">
            <div><strong>${escapar(item.alias)}</strong>
                <p>${escapar(item.asistencia)}</p>
                <p>${escapar(item.comentario || '')}</p>
            </div>
        </article>`).join('') || '<p class="estado-vacio">Aún no hay otras interacciones.</p>';
}

function formularioEvento(interaccion, asistencias) {
    const contenedor = document.querySelector('#formulario-interaccion-evento');
    const asistenciaActual = Number(interaccion?.asistencia_id ?? 6);
    const comentario = interaccion?.comentario ?? '';
    const opciones = (asistencias ?? []).map(asistencia =>
        `<option value="${Number(asistencia.id)}" ${Number(asistencia.id) === asistenciaActual ? 'selected' : ''}>${escapar(asistencia.nombre)}</option>`
    ).join('');
    contenedor.innerHTML = `
        <form id="form-evento" class="ficha">
            <h3>${interaccion ? 'Editar mi respuesta' : 'Tu respuesta'}</h3>
            <input name="evento_id" type="hidden" value="${id}">
            <div class="campo"><label for="asistencia_id">Asistencia</label>
                <select id="asistencia_id" name="asistencia_id">${opciones}</select>
            </div>
            <div class="campo"><label for="comentario-evento">Comentario</label>
                <textarea id="comentario-evento" name="comentario" maxlength="2000">${escapar(comentario)}</textarea>
            </div>
            <div class="acciones">
                <button class="boton" type="submit">Guardar respuesta</button>
                ${interaccion ? '<button id="cancelar-edicion-evento" class="boton boton-secundario" type="button">Cancelar</button>' : ''}
            </div>
            <p id="mensaje-interaccion-evento" role="status" hidden></p>
        </form>`;
    contenedor.hidden = false;
    document.querySelector('#form-evento').addEventListener('submit', guardarInteraccionEvento);
    document.querySelector('#cancelar-edicion-evento')?.addEventListener('click', () => {
        contenedor.hidden = true;
    });
}

async function guardarInteraccionEvento(evento) {
    evento.preventDefault();
    const datos = new FormData(evento.currentTarget);
    datos.set('accion', 'interaccion');
    datos.set('csrf_token', csrf);
    const mensaje = document.querySelector('#mensaje-interaccion-evento');
    try {
        const respuesta = await fetch('../../backend/ctrl_eventos.php', {
            method: 'POST',
            body: datos,
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible guardar la respuesta.');
        document.querySelector('#formulario-interaccion-evento').hidden = true;
        await cargarInteracciones();
    } catch (error) {
        mensaje.className = 'mensaje mensaje-error';
        mensaje.textContent = error.message || 'No fue posible conectar con el servidor.';
        mensaje.hidden = false;
    }
}
cargar();
</script>
</body>
</html>