<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../sesion/index.php');
    exit;
}
if (($_SESSION['usuario_estado'] ?? '') === 'Restringido') {
    http_response_code(403);
    exit('Tu estado no permite consultar solicitudes.');
}
$alias = $_SESSION['usuario_alias'] ?? 'Usuario';
$avatar = $_SESSION['usuario_avatar'] ?? '../../front_data/isotipo.png';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mis solicitudes | Aquelarre</title>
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
        <a href="../libros/index.php">Libros</a><a href="../eventos/index.php">Eventos</a>
        <a href="../usuarios/index.php">Usuarios</a><a href="index.php" aria-current="page">Mis solicitudes</a>
        <?php if (in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)): ?>
            <a href="../../front_admin/usuarios/index.php">Administración</a>
        <?php endif; ?>
    </nav>
    <section class="contenido">
        <div class="barra-listado"><h1 class="titulo-vista">Mis solicitudes</h1><a class="boton" href="create.php">Nueva solicitud</a></div>
        <div id="lista-solicitudes" class="lista-fichas"><p class="estado-vacio">Cargando solicitudes...</p></div>
    </section>
</main>
<script>
const lista = document.querySelector('#lista-solicitudes');
let cursor = null, cargando = false, tieneMas = true;
function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}
async function cargar() {
    if (cargando || !tieneMas) return;
    cargando = true;
    const parametros = new URLSearchParams({ accion: 'mis_solicitudes' });
    if (cursor) parametros.set('cursor', cursor);
    try {
        const respuesta = await fetch('../../backend/ctrl_solicitudes.php?' + parametros.toString(), { headers: { 'Accept': 'application/json' } });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error);
        if (cursor === null) lista.innerHTML = '';
        const items = resultado.data?.items ?? [];
        if (!items.length && cursor === null) lista.innerHTML = '<p class="estado-vacio">No tienes solicitudes vigentes.</p>';
        for (const solicitud of items) {
            const ficha = document.createElement('article');
            ficha.className = 'ficha';
            ficha.innerHTML = `<div class="cabecera-ficha"><strong>Solicitud #${escapar(solicitud.id)}</strong><span>${escapar(solicitud.registro)}</span></div><p>${escapar(solicitud.comentario || 'Sin comentario')}</p>${solicitud.filename ? '<span>Incluye PDF adjunto</span>' : ''}`;
            lista.append(ficha);
        }
        cursor = resultado.data?.cursor ?? null;
        tieneMas = resultado.data?.tiene_mas ?? false;
    } catch (error) {
        lista.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar las solicitudes.</p>';
    } finally {
        cargando = false;
    }
}
window.addEventListener('scroll', () => {
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 300) cargar();
});
cargar();
</script>
</body>
</html>