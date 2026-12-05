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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Libros | Aquelarre</title>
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

<main class="layout-general">
    <nav class="navegacion" aria-label="Navegación principal">
        <a href="index.php" aria-current="page">Libros</a>
        <a href="../eventos/index.php">Eventos</a>
        <a href="../usuarios/index.php">Usuarios</a>
        <a href="../solicitudes/index.php">Mis solicitudes</a>
        <?php if (in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)): ?>
            <a href="../../front_admin/usuarios/index.php">Administración</a>
        <?php endif; ?>
    </nav>

    <section class="contenido">
        <div class="barra-listado">
            <h1 class="titulo-vista">Biblioteca</h1>
            <button id="abrir-filtros" class="boton boton-secundario" type="button">Filtros</button>
        </div>

        <div id="lista-libros" class="lista-fichas" aria-live="polite">
            <p class="estado-vacio">Cargando libros...</p>
        </div>

        <aside id="panel-filtros" class="panel-filtros" aria-label="Filtros de libros">
            <h2>Buscar libros</h2>
            <form id="filtros-libros">
                <div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="255"></div>
                <div class="campo"><label for="autor">Autor</label><input id="autor" name="autor" maxlength="255"></div>
                <div class="campo"><label for="idioma_id">Idioma</label><input id="idioma_id" name="idioma_id" inputmode="numeric"></div>
                <div class="campo"><label for="pais_id">País</label><input id="pais_id" name="pais_id" inputmode="numeric"></div>
                <div class="campo"><label for="orden">Orden</label>
                    <select id="orden" name="orden">
                        <option value="registro">Fecha de registro</option>
                        <option value="calificacion">Calificación</option>
                        <option value="downloads">Descargas</option>
                        <option value="vistas">Vistas</option>
                        <option value="publicado">Fecha de publicación</option>
                    </select>
                </div>
                <div class="acciones">
                    <button class="boton" type="submit">Buscar</button>
                    <button id="cerrar-filtros" class="boton boton-secundario" type="button">Cerrar</button>
                </div>
            </form>
        </aside>
    </section>
</main>

<script>
const lista = document.querySelector('#lista-libros');
const filtros = document.querySelector('#panel-filtros');
const formulario = document.querySelector('#filtros-libros');
let cursor = null;
let cargando = false;
let tieneMas = true;

function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}

async function buscarLibros() {
    if (cargando || !tieneMas) return;
    cargando = true;
    const parametros = new URLSearchParams(new FormData(formulario));
    parametros.set('accion', 'buscar');
    if (cursor) parametros.set('cursor', cursor);

    try {
        const respuesta = await fetch('../../backend/ctrl_libros.php?' + parametros.toString(), { headers: { 'Accept': 'application/json' } });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error);

        if (cursor === null) lista.innerHTML = '';
        const items = resultado.data?.items ?? [];
        if (!items.length && cursor === null) {
            lista.innerHTML = '<p class="estado-vacio">No hay libros disponibles.</p>';
        }
        for (const libro of items) {
            const ficha = document.createElement('article');
            ficha.className = 'ficha ficha-clickeable';
            ficha.tabIndex = 0;
            ficha.innerHTML = `<h2>${escapar(libro.nombre)}</h2>
                <div class="meta-ficha">
                    <span>${escapar(libro.autor ?? 'Autor no definido')}</span>
                    <span class="calificacion">${'★'.repeat(Math.round(libro.calificacion ?? 0))}</span>
                </div>`;
            ficha.addEventListener('click', () => { window.location.href = `ver.php?id=${encodeURIComponent(libro.id)}`; });
            ficha.addEventListener('keydown', evento => {
                if (evento.key === 'Enter' || evento.key === ' ') window.location.href = `ver.php?id=${encodeURIComponent(libro.id)}`;
            });
            lista.append(ficha);
        }
        cursor = resultado.data?.cursor ?? null;
        tieneMas = resultado.data?.tiene_mas ?? false;
    } catch (error) {
        lista.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar la biblioteca.</p>';
    } finally {
        cargando = false;
    }
}

document.querySelector('#abrir-filtros').addEventListener('click', () => filtros.classList.add('abierto'));
document.querySelector('#cerrar-filtros').addEventListener('click', () => filtros.classList.remove('abierto'));
formulario.addEventListener('submit', evento => {
    evento.preventDefault();
    cursor = null;
    tieneMas = true;
    buscarLibros();
    filtros.classList.remove('abierto');
});

window.addEventListener('scroll', () => {
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 300) buscarLibros();
});

buscarLibros();
</script>
</body>
</html>