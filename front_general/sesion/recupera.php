<?php
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: ../libros/index.php');
    exit;
}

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
    <title>Recuperar contraseña | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png">
    <link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<main class="login-page">
    <form class="login-form" action="../../backend/ctrl_usuarios.php" method="post">
        <img src="../../front_data/body.png" alt="Aquelarre">
        <h1 class="titulo-vista">Recuperar contraseña</h1>

        <div id="mensaje-recuperacion" class="mensaje" role="status" hidden></div>

        <input type="hidden" name="accion" value="recuperar">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

        <div class="campo">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="email" required>
        </div>

        <div class="acciones">
            <button class="boton" type="submit">Solicitar recuperación</button>
            <a class="boton boton-secundario" href="index.php">Volver al inicio de sesión</a>
        </div>
    </form>
</main>

<script>
const formulario = document.querySelector('.login-form');
const mensaje = document.querySelector('#mensaje-recuperacion');

formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();

    try {
        const respuesta = await fetch(formulario.action, {
            method: 'POST',
            body: new FormData(formulario),
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) {
            throw new Error(resultado.error || 'No fue posible solicitar la recuperación.');
        }

        mensaje.className = 'mensaje mensaje-exito';
        const claveTemporal = resultado.data?.clave_temporal;
        mensaje.textContent = claveTemporal
            ? 'Modo de pruebas: tu clave temporal es ' + claveTemporal + '. Úsala para iniciar sesión.'
            : 'Si el correo existe, recibirás instrucciones para recuperar el acceso.';
        mensaje.hidden = false;
        formulario.reset();
    } catch (error) {
        mensaje.className = 'mensaje mensaje-error';
        mensaje.textContent = 'No fue posible conectar con el servidor.';
        mensaje.hidden = false;
    }
});
</script>
</body>
</html>