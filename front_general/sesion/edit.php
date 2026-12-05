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
        <?php if (in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)): ?>
            <a href="../../front_admin/usuarios/index.php">Administración</a>
        <?php endif; ?>
    </nav>

    <section class="contenido">
        <form id="formulario-perfil" class="formulario" action="../../backend/ctrl_usuarios.php" method="post" enctype="multipart/form-data">
            <h1 class="titulo-vista">Editar perfil</h1>
            <div id="mensaje-perfil" class="mensaje" role="status" hidden></div>

            <input type="hidden" name="accion" value="editar_perfil">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <div class="campo">
                <label for="alias">Alias</label>
                <input id="alias" name="alias" maxlength="100" value="<?= htmlspecialchars($alias, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="campo">
                <label for="pais_id">País</label>
                <select id="pais_id" name="pais_id" required disabled>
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
                <button id="guardar-perfil" class="boton" type="submit" disabled>Guardar perfil</button>
                <a class="boton boton-secundario" href="opciones.php">Cancelar</a>
            </div>
        </form>
    </section>
</main>
<script src="../../scripts/procesa_fotos.js"></script>
<script>
const paisSelector = document.querySelector('#pais_id');
const mensajePerfil = document.querySelector('#mensaje-perfil');
const botonGuardarPerfil = document.querySelector('#guardar-perfil');
const avatarInput = document.querySelector('#avatar');
const formularioPerfil = document.querySelector('#formulario-perfil');

async function cargarDatosPerfil() {
    try {
        const [respuestaPaises, respuestaPerfil] = await Promise.all([
            fetch('../../backend/ctrl_paises.php?accion=listar', {
                headers: { 'Accept': 'application/json' }
            }),
            fetch('../../backend/ctrl_usuarios.php?accion=obtener_actual', {
                headers: { 'Accept': 'application/json' }
            })
        ]);
        const [resultadoPaises, resultadoPerfil] = await Promise.all([
            respuestaPaises.json(),
            respuestaPerfil.json()
        ]);
        if (!resultadoPaises.success || !resultadoPerfil.success || !resultadoPerfil.data) {
            throw new Error('No fue posible cargar los datos del perfil.');
        }

        paisSelector.replaceChildren(new Option('Seleccione un país', ''));
        for (const pais of resultadoPaises.data.items || []) {
            paisSelector.append(new Option(pais.nombre, String(pais.id)));
        }

        const perfil = resultadoPerfil.data;
        document.querySelector('#alias').value = perfil.alias || '';
        document.querySelector('#description').value = perfil.description || '';
        document.querySelector('#link').value = perfil.link || '';
        document.querySelector('#telefono').value = perfil.telefono || '';
        paisSelector.value = String(perfil.pais_id || '');
        if (!paisSelector.value) {
            throw new Error('No fue posible seleccionar el país actual del perfil.');
        }

        paisSelector.disabled = false;
        botonGuardarPerfil.disabled = false;
    } catch (error) {
        mensajePerfil.className = 'mensaje mensaje-error';
        mensajePerfil.textContent = error.message || 'No fue posible cargar los datos del perfil.';
        mensajePerfil.hidden = false;
    }
}

formularioPerfil.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    mensajePerfil.hidden = true;
    botonGuardarPerfil.disabled = true;

    try {
        const respuesta = await fetch(formularioPerfil.action, {
            method: 'POST',
            body: new FormData(formularioPerfil),
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.success) {
            throw new Error(resultado.error || 'No fue posible actualizar el perfil.');
        }

        window.location.href = 'opciones.php';
    } catch (error) {
        mensajePerfil.className = 'mensaje mensaje-error';
        mensajePerfil.textContent = error.message || 'No fue posible conectar con el servidor.';
        mensajePerfil.hidden = false;
    } finally {
        botonGuardarPerfil.disabled = false;
    }
});

avatarInput.addEventListener('change', async () => {
    try {
        await procesaFoto(avatarInput);
    } catch (error) {
        alert(error.message);
    }
});

cargarDatosPerfil();
</script>
</body>
</html>