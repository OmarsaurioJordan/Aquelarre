<?php
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: ../libros/index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$base = '../../';
$csrf = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Aquelarre</title>
    <link rel="icon" href="../../front_data/icono.png">
    <link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<main class="login-page">
    <form class="login-form" action="../../backend/ctrl_usuarios.php" method="post" autocomplete="on">
        <img src="../../front_data/body.png" alt="Aquelarre">
        <h1 class="titulo-vista">Iniciar sesión</h1>

        <div id="mensaje-login" class="mensaje" role="alert" hidden></div>

        <input type="hidden" name="accion" value="login">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

        <div class="campo">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="username" required>
        </div>

        <div class="campo">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" minlength="8" autocomplete="current-password" required>
        </div>

        <div class="acciones">
            <button class="boton" type="submit">Entrar</button>
            <a class="boton boton-secundario" href="recupera.php">Recuperar contraseña</a>
        </div>
    </form>
</main>

<script>
const formulario = document.querySelector('.login-form');
const mensaje = document.querySelector('#mensaje-login');

formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    mensaje.hidden = true;

    try {
        const respuesta = await fetch(formulario.action, {
            method: 'POST',
            body: new FormData(formulario),
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();

        if (!resultado.success) {
            mensaje.className = 'mensaje mensaje-error';
            mensaje.textContent = resultado.error || 'No fue posible iniciar sesión.';
            mensaje.hidden = false;
            return;
        }

        window.location.assign('../libros/index.php');
    } catch (error) {
        mensaje.className = 'mensaje mensaje-error';
        mensaje.textContent = 'No fue posible conectar con el servidor.';
        mensaje.hidden = false;
    }
});
</script>
</body>
</html>