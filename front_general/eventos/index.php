<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../sesion/index.php');
    exit;
}
$alias = $_SESSION['usuario_alias'] ?? 'Usuario';
$avatar = $_SESSION['usuario_avatar'] ?? '../../front_data/isotipo.png';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Eventos | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png"><link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><img class="header-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt=""><span><?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?></span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions"><a class="boton-circulo" href="../sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a></div>
</header>
<main class="layout-general">
    <nav class="navegacion" aria-label="Navegación principal">
        <a href="../libros/index.php">Libros</a><a href="index.php" aria-current="page">Eventos</a>
        <a href="../usuarios/index.php">Usuarios</a><a href="../solicitudes/index.php">Mis solicitudes</a>
        <?php if (in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)): ?>
            <a href="../../front_admin/usuarios/index.php">Administración</a>
        <?php endif; ?>
    </nav>
    <section class="contenido">
        <div class="barra-listado">
            <h1 class="titulo-vista">Próximos eventos</h1>
            <button id="abrir-filtros" class="boton boton-secundario" type="button">Filtros</button>
        </div>
        <div id="lista-eventos" class="lista-fichas"><p class="estado-vacio">Cargando eventos...</p></div>
        <aside id="panel-filtros" class="panel-filtros">
            <h2>Buscar eventos</h2>
            <form id="filtros-eventos">
                <div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="255"></div>
                <div class="campo"><label for="costo">Costo máximo</label><input id="costo" name="costo_maximo" type="number" min="0" step="1"></div>
                <fieldset class="grupo-opciones"><legend>Tipo de costo</legend><label><input name="gratuitos" type="checkbox" value="1">Solo gratuitos</label></fieldset>
                <div class="acciones">
                    <button class="boton" type="submit">Buscar</button>
                    <button id="cerrar-filtros" class="boton boton-secundario" type="button">Cerrar</button>
                </div>
            </form>
        </aside>
    </section>
</main>
<script>
const lista = document.querySelector('#lista-eventos');
const panel = document.querySelector('#panel-filtros');
const formulario = document.querySelector('#filtros-eventos');
let cursor = null, cargando = false, tieneMas = true;
function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}
async function buscarEventos() {
    if (cargando || !tieneMas) return;
    cargando = true;
    const parametros = new URLSearchParams(new FormData(formulario));
    parametros.set('accion', 'buscar');
    if (cursor) parametros.set('cursor', cursor);
    try {
        const respuesta = await fetch('../../backend/ctrl_eventos.php?' + parametros.toString(), { headers: { 'Accept': 'application/json' } });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error);
        if (cursor === null) lista.innerHTML = '';
        const items = resultado.data?.items ?? [];
        if (!items.length && cursor === null) lista.innerHTML = '<p class="estado-vacio">No hay eventos próximos.</p>';
        for (const evento of items) {
            const ficha = document.createElement('article');
            ficha.className = 'ficha ficha-clickeable';
            ficha.tabIndex = 0;
            ficha.innerHTML = `<h2>${escapar(evento.nombre)}</h2><div class="meta-ficha"><span>${escapar(evento.cuando)}</span><span>${evento.costo === 0 ? 'Gratuito' : escapar(evento.costo) + ' COP'}</span><span>${escapar(evento.donde || 'Virtual')}</span></div>`;
            const abrir = () => { window.location.href = `ver.php?id=${encodeURIComponent(evento.id)}`; };
            ficha.addEventListener('click', abrir);
            ficha.addEventListener('keydown', tecla => { if (tecla.key === 'Enter' || tecla.key === ' ') abrir(); });
            lista.append(ficha);
        }
        cursor = resultado.data?.cursor ?? null;
        tieneMas = resultado.data?.tiene_mas ?? false;
    } catch (error) {
        lista.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar los eventos.</p>';
    } finally {
        cargando = false;
    }
}
document.querySelector('#abrir-filtros').addEventListener('click', () => panel.classList.add('abierto'));
document.querySelector('#cerrar-filtros').addEventListener('click', () => panel.classList.remove('abierto'));
formulario.addEventListener('submit', evento => {
    evento.preventDefault(); cursor = null; tieneMas = true; buscarEventos(); panel.classList.remove('abierto');
});
window.addEventListener('scroll', () => {
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 300) buscarEventos();
});
buscarEventos();
</script>
</body>
</html>