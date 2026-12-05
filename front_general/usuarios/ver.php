<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../sesion/index.php');
    exit;
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('Usuario no encontrado.');
}
$alias = $_SESSION['usuario_alias'] ?? 'Usuario';
$avatar = $_SESSION['usuario_avatar'] ?? '../../front_data/isotipo.png';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perfil | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png"><link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><img class="header-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt=""><span><?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?></span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions"><a class="boton-circulo" href="../sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a></div>
</header>
<main class="contenido">
    <a class="boton boton-secundario" href="index.php" style="margin-bottom:16px">← Volver a usuarios</a>
    <article id="detalle-usuario" class="panel"><p class="estado-vacio">Cargando perfil...</p></article>
</main>
<script>
const detalle = document.querySelector('#detalle-usuario');
const id = <?= json_encode((int) $id, JSON_HEX_TAG) ?>;
function escapar(valor) {
    const nodo = document.createElement('span');
    nodo.textContent = valor ?? '';
    return nodo.innerHTML;
}
async function cargar() {
    const respuesta = await fetch(`../../backend/ctrl_usuarios.php?accion=ver&id=${id}`, { headers: { 'Accept': 'application/json' } });
    const resultado = await respuesta.json();
    if (!resultado.success) {
        detalle.innerHTML = '<p class="mensaje mensaje-error">No fue posible cargar el perfil.</p>';
        return;
    }
    const usuario = resultado.data;
    const rutaAvatar = usuario.filename ? '../../data/fotos/' + usuario.filename : '../../front_data/isotipo.png';
    detalle.innerHTML = `
        <div class="cabecera-ficha"><img class="avatar-grande" src="${escapar(rutaAvatar)}" alt=""><h1>${escapar(usuario.alias)}</h1></div>
        ${usuario.is_visible ? `<div class="meta-ficha">
            <span>Edad: ${escapar(usuario.edad)} años</span><span>Género: ${escapar(usuario.genero)}</span>
            <span>País: ${escapar(usuario.pais)}</span><span>Zodiaco: ${escapar(usuario.zodiaco)}</span>
        </div><p>${escapar(usuario.description ?? '')}</p>${usuario.link ? `<a class="boton boton-secundario" href="${escapar(usuario.link)}" target="_blank" rel="noopener noreferrer">Visitar enlace</a>` : ''}` : '<p>Este perfil comparte únicamente su alias y avatar.</p>'}`;
}
cargar();
</script>
</body>
</html>