<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Opciones de cuenta | Aquelarre</title>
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
        <a class="boton-circulo" href="opciones.php" aria-label="Opciones de cuenta">⚙</a>
    </div>
</header>

<main class="layout-general">
    <nav class="navegacion" aria-label="Navegación principal">
        <a href="../libros/index.php">Libros</a>
        <a href="../eventos/index.php">Eventos</a>
        <a href="../usuarios/index.php">Usuarios</a>
        <a href="../solicitudes/index.php">Mis solicitudes</a>
    </nav>

    <section class="contenido">
        <h1 class="titulo-vista">Opciones de cuenta</h1>

        <div class="lista-fichas">
            <section class="ficha">
                <h2>Cambiar contraseña</h2>
                <form action="../../backend/ctrl_usuarios.php" method="post">
                    <input type="hidden" name="accion" value="cambiar_clave">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="campo">
                        <label for="clave_actual">Contraseña actual</label>
                        <input id="clave_actual" name="clave_actual" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="campo">
                        <label for="clave_nueva">Contraseña nueva</label>
                        <input id="clave_nueva" name="clave_nueva" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="campo">
                        <label for="clave_confirmacion">Confirmar contraseña nueva</label>
                        <input id="clave_confirmacion" name="clave_confirmacion" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button class="boton" type="submit">Guardar contraseña</button>
                </form>
            </section>

            <section class="ficha">
                <h2>Perfil público</h2>
                <form action="../../backend/ctrl_usuarios.php" method="post">
                    <input type="hidden" name="accion" value="activar_visibilidad">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <fieldset class="grupo-opciones">
                        <legend>Visibilidad</legend>
                        <label>
                            <input name="is_visible" type="checkbox" value="1" <?= !empty($_SESSION['usuario_visible']) ? 'checked' : '' ?>>
                            Mostrar perfil público completo
                        </label>
                    </fieldset>
                    <button class="boton" type="submit">Guardar visibilidad</button>
                </form>
            </section>

            <section class="ficha">
                <h2>Editar perfil</h2>
                <div class="acciones">
                    <a class="boton" href="edit.php">Modificar datos propios</a>
                </div>
            </section>

            <section class="ficha">
                <h2>Cerrar sesión</h2>
                <form action="../../backend/ctrl_usuarios.php" method="post">
                    <input type="hidden" name="accion" value="logout">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="boton boton-peligro" type="submit">Salir</button>
                </form>
            </section>
        </div>
    </section>
</main>
</body>
</html>