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
    <title>Usuarios | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png">
    <link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><img class="header-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt=""><span><?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?></span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions"><a class="boton-circulo" href="../sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a></div>
</header>
<main class="layout-general">
    <nav class="navegacion" aria-label="Navegación principal">
        <a href="../libros/index.php">Libros</a><a href="../eventos/index.php">Eventos</a>
        <a href="index.php" aria-current="page">Usuarios</a><a href="../solicitudes/index.php">Mis solicitudes</a>
        <?php if (in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)): ?>
            <a href="../../front_admin/usuarios/index.php">Administración</a>
        <?php endif; ?>
    </nav>
    <section class="contenido">
        <div class="barra-listado">
            <h1 class="titulo-vista">Usuarios</h1>
            <button id="abrir-filtros" class="boton boton-secundario" type="button">Filtros</button>
        </div>
        <div id="lista-usuarios" class="lista-fichas"><p class="estado-vacio">Cargando usuarios...</p></div>
        <aside id="panel-filtros" class="panel-filtros">
            <h2>Buscar usuarios</h2>
            <form id="filtros-usuarios">
                <div class="campo"><label for="alias_usuario">Alias</label><input id="alias_usuario" name="alias"></div>
                <div class="campo"><label for="genero">Género</label><input id="genero" name="genero"></div>
                <div class="campo"><label for="pais">País</label><select id="pais" name="pais"><option value="">Todos</option><option value="colombia">Colombia</option><option value="otro">Otro país</option></select></div>
                <div class="campo"><label for="zodiaco">Zodiaco</label><input id="zodiaco" name="zodiaco" inputmode="numeric"></div>
                <div class="campo"><label for="actividad">Activos desde</label><input id="actividad" name="actividad" type="datetime-local"></div>
                <div class="acciones">
                    <button class="boton" type="submit">Buscar</button>
                    <button id="cerrar-filtros" class="boton boton-secundario" type="button">Cerrar</button>
                </div>
            </form>
        </aside>
    </section>
</main>
<script>
const lista = document.querySelector('#lista-usuarios');
const panel = document.querySelector('#panel-filtros');
const formulario = document.querySelector('#filtros-usuarios');
let cursor = null, cargando = false, tieneMas = true;

function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}

async function buscarUsuarios() {
    if (cargando || !tieneMas) return;
    cargando = true;
    const parametros = new URLSearchParams(new FormData(formulario));
    parametros.set('accion', 'buscar');
    if (cursor) parametros.set('cursor', cursor);
    try {
        const respuesta = await fetch('../../backend/ctrl_usuarios.php?' + parametros.toString(), { headers: { 'Accept': 'application/json' } });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error);
        if (cursor === null) lista.innerHTML = '';
        const items = resultado.data?.items ?? [];
        if (!items.length && cursor === null) lista.innerHTML = '<p class="estado-vacio">No hay usuarios disponibles.</p>';
        for (const usuario of items) {
            const ficha = document.createElement('article');
            ficha.className = 'ficha ficha-clickeable';
            ficha.tabIndex = 0;
            ficha.innerHTML = `<div class="cabecera-ficha"><div><h2>${escapar(usuario.alias)}</h2></div><img class="avatar" src="${escapar(usuario.filename ? '../../data/fotos/' + usuario.filename : '../../front_data/isotipo.png')}" alt=""></div>`;
            const abrir = () => { window.location.href = `ver.php?id=${encodeURIComponent(usuario.id)}`; };
            ficha.addEventListener('click', abrir);
            ficha.addEventListener('keydown', evento => { if (evento.key === 'Enter' || evento.key === ' ') abrir(); });
            lista.append(ficha);
        }
        cursor = resultado.data?.cursor ?? null;
        tieneMas = resultado.data?.tiene_mas ?? false;
    } catch (error) {
        lista.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar los usuarios.</p>';
    } finally {
        cargando = false;
    }
}

document.querySelector('#abrir-filtros').addEventListener('click', () => panel.classList.add('abierto'));
document.querySelector('#cerrar-filtros').addEventListener('click', () => panel.classList.remove('abierto'));
formulario.addEventListener('submit', evento => {
    evento.preventDefault(); cursor = null; tieneMas = true; buscarUsuarios(); panel.classList.remove('abierto');
});
window.addEventListener('scroll', () => {
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 300) buscarUsuarios();
});
buscarUsuarios();
</script>
</body>
</html>