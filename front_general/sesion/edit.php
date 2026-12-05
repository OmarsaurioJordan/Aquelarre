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
    <title>Editar perfil | Aquelarre</title>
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
        <form class="formulario" action="../../backend/ctrl_usuarios.php" method="post" enctype="multipart/form-data">
            <h1 class="titulo-vista">Editar perfil</h1>

            <input type="hidden" name="accion" value="editar_perfil">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <div class="campo">
                <label for="alias">Alias</label>
                <input id="alias" name="alias" maxlength="100" value="<?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="campo">
                <label for="pais_id">País</label>
                <select id="pais_id" name="pais_id" required>
                    <option value="">Seleccione un país</option>
                </select>
            </div>

            <div class="campo">
                <label for="avatar">Avatar</label>
                <input id="avatar" name="filename" type="file" accept="image/png,image/jpeg,image/bmp,image/webp,image/jif,image/jfif,.jif,.jfif">
            </div>

            <div class="campo">
                <label for="description">Descripción</label>
                <textarea id="description" name="description" maxlength="1000"></textarea>
            </div>

            <div class="campo">
                <label for="link">Link</label>
                <input id="link" name="link" type="url" maxlength="255" placeholder="https://">
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input id="telefono" name="telefono" type="tel" maxlength="50">
            </div>

            <fieldset class="grupo-opciones">
                <legend>Visibilidad</legend>
                <label>
                    <input name="is_visible" type="checkbox" value="1" <?= !empty($_SESSION['usuario_visible']) ? 'checked' : '' ?>>
                    Permitir perfil público completo
                </label>
            </fieldset>

            <div class="acciones">
                <button class="boton" type="submit">Guardar perfil</button>
                <a class="boton boton-secundario" href="opciones.php">Cancelar</a>
            </div>
        </form>
    </section>
</main>
<script src="../../scripts/procesa_fotos.js"></script>
<script>
const avatarInput = document.querySelector('#avatar');
avatarInput.addEventListener('change', async () => {
    try {
        await procesaFoto(avatarInput);
    } catch (error) {
        alert(error.message);
    }
});
</script>
</body>
</html>