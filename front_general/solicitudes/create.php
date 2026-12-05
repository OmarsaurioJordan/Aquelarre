<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../sesion/index.php');
    exit;
}
if (($_SESSION['usuario_estado'] ?? '') === 'Restringido') {
    http_response_code(403);
    exit('Tu estado no permite crear solicitudes.');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
$alias = $_SESSION['usuario_alias'] ?? 'Usuario';
$avatar = $_SESSION['usuario_avatar'] ?? '../../front_data/isotipo.png';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva solicitud | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png"><link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><img class="header-avatar" src="<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>" alt=""><span><?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?></span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions"><a class="boton-circulo" href="../sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a></div>
</header>
<main class="contenido">
    <form class="formulario" action="../../backend/ctrl_solicitudes.php" method="post" enctype="multipart/form-data">
        <h1 class="titulo-vista">Nueva solicitud</h1>
        <p>Debes adjuntar un PDF o escribir un comentario.</p>
        <input type="hidden" name="accion" value="crear">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div class="campo"><label for="pdf">PDF opcional</label><input id="pdf" name="pdf" type="file" accept="application/pdf"></div>
        <div class="campo"><label for="comentario">Comentario opcional</label><textarea id="comentario" name="comentario" maxlength="2000"></textarea></div>
        <div class="acciones">
            <button class="boton" type="submit">Enviar solicitud</button>
            <a class="boton boton-secundario" href="index.php">Cancelar</a>
        </div>
    </form>
</main>
<script>
const formularioSolicitud = document.querySelector('.formulario');
const mensajeSolicitud = document.createElement('div');
mensajeSolicitud.className = 'mensaje';
mensajeSolicitud.setAttribute('role', 'status');
mensajeSolicitud.hidden = true;
formularioSolicitud.prepend(mensajeSolicitud);

formularioSolicitud.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    mensajeSolicitud.hidden = true;

    try {
        const respuesta = await fetch(formularioSolicitud.action, {
            method: 'POST',
            body: new FormData(formularioSolicitud),
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.success) {
            throw new Error(resultado.error || 'No fue posible enviar la solicitud.');
        }

        window.location.href = 'index.php';
    } catch (error) {
        mensajeSolicitud.className = 'mensaje mensaje-error';
        mensajeSolicitud.textContent = error.message || 'No fue posible conectar con el servidor.';
        mensajeSolicitud.hidden = false;
    }
});
</script>
</body>
</html>