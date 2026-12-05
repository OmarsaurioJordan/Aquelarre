<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

function usuarioRespuesta($success, $tipo, $data, $error = '')
{
    header('Cache-Control: no-store, private');
    echo json_encode([
        'success' => $success,
        'tipo' => $tipo,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function validarCsrf()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        usuarioRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

function estadoUsuario($usuarioId)
{
    $consulta = doQuery(
        'SELECT e.nombre
         FROM aqlr_usuarios u
         JOIN aqlr_estados e ON e.id = u.estado_id
         WHERE u.id = ?',
        [(int) $usuarioId]
    );
    return $consulta[0] && isset($consulta[1][0]) ? $consulta[1][0]['nombre'] : null;
}

function cargarSesionUsuario($usuario)
{
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['usuario_alias'] = $usuario['alias'];
    $_SESSION['usuario_avatar'] = $usuario['filename'] ? '../../data/fotos/' . $usuario['filename'] : '../../front_data/isotipo.png';
    $_SESSION['usuario_visible'] = (bool) $usuario['is_visible'];
    $_SESSION['usuario_estado'] = $usuario['estado'];
}

function usuarioEsAdmin()
{
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }
    return in_array(estadoUsuario((int) $_SESSION['usuario_id']), ['Administrador', 'Master'], true);
}

function registrarAuditoriaUsuario($accion)
{
    doQuery(
        'INSERT INTO aqlr_auditorias (usuario_id, accion) VALUES (?, ?)',
        [(int) $_SESSION['usuario_id'], $accion]
    );
}

function validarAvatarWebpSubido($archivo)
{
    if (!is_array($archivo) || !isset($archivo['error'], $archivo['tmp_name'], $archivo['size'])
        || $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return [false, 'No fue posible recibir el avatar.'];
    }
    if ((int) $archivo['size'] < 12 || (int) $archivo['size'] > 5 * 1024 * 1024) {
        return [false, 'El avatar está vacío o supera el tamaño permitido.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) {
        return [false, 'No fue posible validar el tipo del avatar.'];
    }
    $mime = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);
    $dimensiones = @getimagesize($archivo['tmp_name']);
    if ($mime !== 'image/webp' || !$dimensiones || $dimensiones[0] !== 128 || $dimensiones[1] !== 128
        || ($dimensiones['mime'] ?? '') !== 'image/webp') {
        return [false, 'El avatar debe ser WebP procesado a 128 × 128 px.'];
    }
    return [true, ''];
}

function eliminarAvatarWebp($filename)
{
    if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.webp\z/i', $filename)) {
        return false;
    }
    $ruta = dirname(__DIR__) . '/data/fotos/' . $filename;
    return !is_file($ruta) || @unlink($ruta);
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

if (!in_array($accion, ['login', 'recuperar', 'buscar', 'ver'], true) && !isset($_SESSION['usuario_id'])) {
    usuarioRespuesta(false, 'sesion', null, 'Debes iniciar sesión.');
}

switch ($accion) {
    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            usuarioRespuesta(false, 'credenciales', null, 'Correo o contraseña incorrectos.');
        }

        $consulta = doQuery(
            'SELECT u.id, u.alias, u.filename, u.is_visible, e.nombre AS estado,
                    s.password, s.pass_recupera
             FROM aqlr_sesions s
             JOIN aqlr_usuarios u ON u.id = s.usuario_id
             JOIN aqlr_estados e ON e.id = u.estado_id
             WHERE s.email = ?',
            [$email]
        );

        $usuario = $consulta[0] && isset($consulta[1][0]) ? $consulta[1][0] : null;
        $permitidos = ['Miembro', 'Restringido', 'Administrador', 'Master'];
        $valida = $usuario && in_array($usuario['estado'], $permitidos, true)
            && password_verify($password, $usuario['password']);

        if (!$valida && $usuario && $usuario['pass_recupera']) {
            $valida = password_verify($password, $usuario['pass_recupera']);
        }

        if (!$valida) {
            usuarioRespuesta(false, 'credenciales', null, 'Correo o contraseña incorrectos.');
        }

        session_regenerate_id(true);
        cargarSesionUsuario($usuario);
        $token = new_token();
        doQuery(
            'UPDATE aqlr_sesions SET token = ?, fecha_token = ? WHERE usuario_id = ?',
            [$token, date('Y-m-d H:i:s'), (int) $usuario['id']]
        );
        doQuery('UPDATE aqlr_usuarios SET actividad = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $usuario['id']]);

        usuarioRespuesta(true, 'login', ['id' => (int) $usuario['id']], '');

    case 'logout':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        doQuery('UPDATE aqlr_sesions SET token = NULL, fecha_token = NULL WHERE usuario_id = ?', [(int) $_SESSION['usuario_id']]);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parametros = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parametros['path'], $parametros['domain'], $parametros['secure'], $parametros['httponly']);
        }
        session_destroy();
        usuarioRespuesta(true, 'logout', null, '');

    case 'recuperar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        require_once __DIR__ . '/email.php';
        $email = trim((string) ($_POST['email'] ?? ''));
        $datosRecuperacion = null;
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $consulta = doQuery(
                'SELECT usuario_id FROM aqlr_sesions WHERE email = ?',
                [$email]
            );
            if (!$consulta[0]) {
                error_log('Password recovery account lookup failed.');
            } elseif (isset($consulta[1][0])) {
                $clave = new_clave();
                $usuarioId = (int) $consulta[1][0]['usuario_id'];
                $actualizacion = doQuery(
                    'UPDATE aqlr_sesions SET pass_recupera = ? WHERE usuario_id = ?',
                    [password_hash($clave, PASSWORD_DEFAULT), $usuarioId]
                );
                if (!$actualizacion[0]) {
                    error_log('Password recovery key could not be stored.');
                } else {
                    $envio = sendClave($email, $clave);
                    if (!$envio[0]) {
                        error_log('Password recovery key delivery failed.');
                    } elseif (emailDebugLocalActivo()) {
                        $datosRecuperacion = ['clave_temporal' => $envio[1]];
                    }
                }
            }
        }
        usuarioRespuesta(true, 'recuperacion_solicitada', $datosRecuperacion, '');

    case 'cambiar_clave':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        $actual = (string) ($_POST['clave_actual'] ?? '');
        $nueva = (string) ($_POST['clave_nueva'] ?? '');
        $confirmacion = (string) ($_POST['clave_confirmacion'] ?? '');

        if (!mb_check_encoding($nueva, 'UTF-8') || mb_strlen($nueva, 'UTF-8') < 6 || $nueva !== $confirmacion) {
            usuarioRespuesta(false, 'clave', null, 'La contraseña nueva no cumple las reglas.');
        }

        $consulta = doQuery(
            'SELECT password, pass_recupera
             FROM aqlr_sesions
             WHERE usuario_id = ?',
            [(int) $_SESSION['usuario_id']]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            usuarioRespuesta(false, 'clave', null, 'La contraseña actual no es correcta.');
        }

        $sesion = $consulta[1][0];
        $claveActualValida = password_verify($actual, $sesion['password'])
            || (!empty($sesion['pass_recupera']) && password_verify($actual, $sesion['pass_recupera']));
        if (!$claveActualValida) {
            usuarioRespuesta(false, 'clave', null, 'La contraseña actual no es correcta.');
        }

        $actualizacion = doQuery(
            'UPDATE aqlr_sesions SET password = ?, pass_recupera = NULL WHERE usuario_id = ?',
            [password_hash($nueva, PASSWORD_DEFAULT), (int) $_SESSION['usuario_id']]
        );
        if (!$actualizacion[0]) {
            usuarioRespuesta(false, 'clave', null, 'No fue posible actualizar la contraseña.');
        }
        usuarioRespuesta(true, 'clave_actualizada', null, '');

    case 'activar_visibilidad':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        $visible = isset($_POST['is_visible']) ? 1 : 0;
        doQuery('UPDATE aqlr_usuarios SET is_visible = ? WHERE id = ?', [$visible, (int) $_SESSION['usuario_id']]);
        $_SESSION['usuario_visible'] = (bool) $visible;
        usuarioRespuesta(true, 'visibilidad_actualizada', ['is_visible' => (bool) $visible], '');

    case 'editar_perfil':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        $alias = trim((string) ($_POST['alias'] ?? ''));
        $paisId = filter_var($_POST['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($_POST['description'] ?? ''));
        $link = trim((string) ($_POST['link'] ?? ''));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $visible = isset($_POST['is_visible']) ? 1 : 0;

        if ($alias === '' || !$paisId || ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL))) {
            usuarioRespuesta(false, 'perfil', null, 'Los datos del perfil no son válidos.');
        }

        $pais = doQuery('SELECT id FROM aqlr_paises WHERE id = ?', [(int) $paisId]);
        if (!$pais[0] || !isset($pais[1][0])) {
            usuarioRespuesta(false, 'perfil', null, 'El país seleccionado no existe.');
        }

        $filenameNuevo = null;
        $actual = doQuery('SELECT filename FROM aqlr_usuarios WHERE id = ?', [(int) $_SESSION['usuario_id']]);
        $filenameAnterior = $actual[0] && isset($actual[1][0]) ? $actual[1][0]['filename'] : null;

        if (isset($_FILES['filename']) && $_FILES['filename']['error'] !== UPLOAD_ERR_NO_FILE) {
            $archivo = $_FILES['filename'];
            [$avatarValido, $errorAvatar] = validarAvatarWebpSubido($archivo);
            if (!$avatarValido) {
                usuarioRespuesta(false, 'archivo', null, $errorAvatar);
            }
            $filenameNuevo = bin2hex(random_bytes(16)) . '.webp';
            $destino = dirname(__DIR__) . '/data/fotos/' . $filenameNuevo;
            if (file_exists($destino) || is_link($destino) || !@move_uploaded_file($archivo['tmp_name'], $destino)) {
                usuarioRespuesta(false, 'archivo', null, 'No fue posible guardar el avatar.');
            }
        }

        $actualizado = doQuery(
            'UPDATE aqlr_usuarios
             SET alias = ?, pais_id = ?, filename = COALESCE(?, filename),
                 description = ?, link = ?, telefono = ?, is_visible = ?
             WHERE id = ?',
            [
                $alias,
                (int) $paisId,
                $filenameNuevo,
                $description ?: null,
                $link ?: null,
                $telefono ?: null,
                $visible,
                (int) $_SESSION['usuario_id']
            ]
        );
        if (!$actualizado[0]) {
            if ($filenameNuevo && !eliminarAvatarWebp($filenameNuevo)) {
                error_log('Unable to remove uploaded avatar after failed profile update.');
                usuarioRespuesta(false, 'perfil', null, 'No fue posible actualizar el perfil ni retirar el avatar subido.');
            }
            usuarioRespuesta(false, 'perfil', null, 'No fue posible actualizar el perfil.');
        }
        $_SESSION['usuario_alias'] = $alias;
        $_SESSION['usuario_visible'] = (bool) $visible;
        if ($filenameNuevo) {
            $_SESSION['usuario_avatar'] = '../../data/fotos/' . $filenameNuevo;
        }
        if ($filenameNuevo && $filenameAnterior) {
            if (!eliminarAvatarWebp((string) $filenameAnterior)) {
                error_log('Unable to remove previous user avatar after profile update.');
                usuarioRespuesta(false, 'archivo', ['id' => (int) $_SESSION['usuario_id']], 'El perfil se guardó, pero no fue posible eliminar el avatar anterior.');
            }
        }

        usuarioRespuesta(true, 'perfil_actualizado', ['id' => (int) $_SESSION['usuario_id']], '');

    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        if (!usuarioEsAdmin()) {
            usuarioRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $alias = trim((string) ($_POST['alias'] ?? ''));
        $nacimiento = trim((string) ($_POST['nacimiento'] ?? ''));
        $generoId = filter_var($_POST['genero_id'] ?? null, FILTER_VALIDATE_INT);
        $paisId = filter_var($_POST['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $zodiaco = filter_var($_POST['zodiaco'] ?? 0, FILTER_VALIDATE_INT);
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $visible = isset($_POST['is_visible']) ? 1 : 0;
        $estadoId = filter_var($_POST['estado_id'] ?? 1, FILTER_VALIDATE_INT);

        if ($nombre === '' || $alias === '' || $nacimiento === '' || !$generoId || !$paisId
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || $zodiaco === false
            || $zodiaco < 0 || $zodiaco > 12) {
            usuarioRespuesta(false, 'usuario', null, 'Los datos requeridos no son válidos.');
        }

        $fecha = DateTime::createFromFormat('Y-m-d', $nacimiento);
        if (!$fecha || $fecha->format('Y-m-d') !== $nacimiento) {
            usuarioRespuesta(false, 'usuario', null, 'La fecha de nacimiento no es válida.');
        }

        $estadoPermitido = doQuery(
            'SELECT id, nombre FROM aqlr_estados WHERE id = ?',
            [(int) $estadoId]
        );
        if (!$estadoPermitido[0] || !isset($estadoPermitido[1][0])) {
            usuarioRespuesta(false, 'usuario', null, 'El estado seleccionado no existe.');
        }
        $estadoNombre = $estadoPermitido[1][0]['nombre'];
        if (in_array($estadoNombre, ['Administrador', 'Master'], true) && estadoUsuario((int) $_SESSION['usuario_id']) !== 'Master') {
            usuarioRespuesta(false, 'permiso', null, 'Solo Master puede asignar roles administrativos.');
        }

        $claveTemporal = new_clave();
        $claveHashed = password_hash($claveTemporal, PASSWORD_DEFAULT);
        $passwordHashed = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);

        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO aqlr_usuarios
                 (nombre, alias, nacimiento, genero_id, pais_id, zodiaco, description, link, telefono, is_visible, estado_id)
                 VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, NULL, ?, ?)'
            );
            $stmt->execute([
                $nombre, $alias, $nacimiento, (int) $generoId, (int) $paisId, (int) $zodiaco,
                $visible, (int) $estadoId
            ]);
            $usuarioId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO aqlr_sesions (usuario_id, email, password, pass_recupera)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$usuarioId, $email, $passwordHashed, $claveHashed]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            usuarioRespuesta(false, 'usuario', null, 'No fue posible crear el usuario. Verifica los datos únicos.');
        }

        registrarAuditoriaUsuario('Creó el usuario ' . $alias . ' (ID ' . $usuarioId . ').');
        require_once __DIR__ . '/email.php';
        $envio = sendClave($email, $claveTemporal);
        if (!$envio[0]) {
            error_log('Initial user access key delivery failed.');
            usuarioRespuesta(
                false,
                'usuario_email',
                ['id' => $usuarioId],
                'El usuario se creó, pero no se pudo entregar la clave. No intentes crearlo de nuevo; revisa el correo o solicita recuperación.'
            );
        }
        $datosUsuario = ['id' => $usuarioId];
        if (emailDebugLocalActivo()) {
            $datosUsuario['clave_temporal'] = $envio[1];
        }
        usuarioRespuesta(true, 'usuario_creado', $datosUsuario, '');

    case 'editar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrf();
        if (!usuarioEsAdmin()) {
            usuarioRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $alias = trim((string) ($_POST['alias'] ?? ''));
        $nacimiento = trim((string) ($_POST['nacimiento'] ?? ''));
        $generoId = filter_var($_POST['genero_id'] ?? null, FILTER_VALIDATE_INT);
        $paisId = filter_var($_POST['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $zodiaco = filter_var($_POST['zodiaco'] ?? 0, FILTER_VALIDATE_INT);
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $visible = isset($_POST['is_visible']) ? 1 : 0;
        $estadoId = filter_var($_POST['estado_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $nombre === '' || $alias === '' || !$generoId || !$paisId
            || !$estadoId || $zodiaco === false || $zodiaco < 0 || $zodiaco > 12) {
            usuarioRespuesta(false, 'usuario', null, 'Los datos requeridos no son válidos.');
        }

        $actual = doQuery(
            'SELECT u.estado_id, e.nombre AS estado
             FROM aqlr_usuarios u
             JOIN aqlr_estados e ON e.id = u.estado_id
             WHERE u.id = ?',
            [(int) $id]
        );
        $nuevoEstado = doQuery('SELECT id, nombre FROM aqlr_estados WHERE id = ?', [(int) $estadoId]);
        if (!$actual[0] || !isset($actual[1][0]) || !$nuevoEstado[0] || !isset($nuevoEstado[1][0])) {
            usuarioRespuesta(false, 'usuario', null, 'Usuario o estado no encontrado.');
        }

        $estadoActual = $actual[1][0]['estado'];
        $estadoNuevo = $nuevoEstado[1][0]['nombre'];
        $estadoAdminActual = estadoUsuario((int) $_SESSION['usuario_id']);
        $cambiaRolAdmin = in_array($estadoActual, ['Administrador', 'Master'], true)
            || in_array($estadoNuevo, ['Administrador', 'Master'], true);
        if ($cambiaRolAdmin && $estadoAdminActual !== 'Master') {
            usuarioRespuesta(false, 'permiso', null, 'Solo Master puede cambiar roles administrativos.');
        }

        $actualizado = doQuery(
            'UPDATE aqlr_usuarios
             SET nombre = ?, alias = ?, nacimiento = ?, genero_id = ?, pais_id = ?, zodiaco = ?,
                 telefono = ?, is_visible = ?, estado_id = ?
             WHERE id = ?',
            [
                $nombre, $alias, $nacimiento ?: null, (int) $generoId, (int) $paisId, (int) $zodiaco,
                $telefono ?: null, $visible, (int) $estadoId, (int) $id
            ]
        );
        if (!$actualizado[0]) {
            usuarioRespuesta(false, 'usuario', null, 'No fue posible actualizar el usuario.');
        }

        if (!empty($_POST['email'])) {
            $email = strtolower(trim((string) $_POST['email']));
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                doQuery('UPDATE aqlr_sesions SET email = ? WHERE usuario_id = ?', [$email, (int) $id]);
            }
        }

        registrarAuditoriaUsuario('Editó el usuario ' . $alias . ' (ID ' . $id . ').');
        usuarioRespuesta(true, 'usuario_actualizado', ['id' => (int) $id], '');

    case 'buscar':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        $estado = estadoUsuario((int) $_SESSION['usuario_id']);
        if ($estado === 'Restringido') {
            usuarioRespuesta(false, 'permiso', null, 'Tu estado no permite consultar usuarios.');
        }

        $alias = trim((string) ($_GET['alias'] ?? ''));
        $estadoFiltro = filter_var($_GET['estado_id'] ?? null, FILTER_VALIDATE_INT);
        $cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT);
        $cursor = $cursor ? (int) $cursor : 0;
        $limite = 20;
        $sql = 'SELECT u.id, u.alias, u.filename
                FROM aqlr_usuarios u
                JOIN aqlr_estados e ON e.id = u.estado_id
                WHERE 1=1';
        $valores = [];

        if (!in_array($estado, ['Administrador', 'Master'], true)) {
            $sql .= ' AND e.nombre IN (\'Miembro\', \'Administrador\', \'Master\')';
        } elseif ($estadoFiltro) {
            $sql .= ' AND u.estado_id = ?';
            $valores[] = (int) $estadoFiltro;
        }

        if ($alias !== '') {
            $sql .= ' AND u.alias LIKE ?';
            $valores[] = '%' . $alias . '%';
        }
        if ($cursor > 0) {
            $sql .= ' AND u.id > ?';
            $valores[] = $cursor;
        }
        $sql .= ' ORDER BY u.alias ASC, u.id ASC LIMIT ' . ($limite + 1);
        $consulta = doQuery($sql, $valores);
        $items = $consulta[0] ? $consulta[1] : [];
        $tieneMas = count($items) > $limite;
        if ($tieneMas) {
            array_pop($items);
        }
        $nuevoCursor = $items ? (int) end($items)['id'] : null;

        usuarioRespuesta(true, 'usuarios', [
            'items' => $items,
            'cursor' => $tieneMas ? $nuevoCursor : null,
            'tiene_mas' => $tieneMas
        ], '');

    case 'ver_admin':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        if (!usuarioEsAdmin()) {
            usuarioRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            usuarioRespuesta(false, 'usuario', null, 'Usuario no válido.');
        }
        $consulta = doQuery(
            'SELECT u.id, u.nombre, u.alias, u.nacimiento, u.genero_id, u.pais_id,
                    u.filename, u.zodiaco, u.description, u.link, u.telefono,
                    u.is_visible, u.estado_id, u.actividad, s.email
             FROM aqlr_usuarios u
             LEFT JOIN aqlr_sesions s ON s.usuario_id = u.id
             WHERE u.id = ?',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            usuarioRespuesta(false, 'usuario', null, 'Usuario no encontrado.');
        }
        usuarioRespuesta(true, 'usuario_administrativo', $consulta[1][0], '');

    case 'ver':
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            usuarioRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        $estado = estadoUsuario((int) $_SESSION['usuario_id']);
        if ($estado === 'Restringido') {
            usuarioRespuesta(false, 'permiso', null, 'Tu estado no permite ver perfiles detallados.');
        }

        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            usuarioRespuesta(false, 'usuario', null, 'Usuario no válido.');
        }

        $consulta = doQuery(
            'SELECT u.alias, u.filename, u.is_visible, u.nacimiento, u.description, u.link,
                    u.actividad, g.nombre AS genero, p.nombre AS pais, u.zodiaco
             FROM aqlr_usuarios u
             JOIN aqlr_generos g ON g.id = u.genero_id
             JOIN aqlr_paises p ON p.id = u.pais_id
             WHERE u.id = ?',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            usuarioRespuesta(false, 'usuario', null, 'Usuario no encontrado.');
        }

        $usuario = $consulta[1][0];
        $nacimiento = new DateTime($usuario['nacimiento']);
        $usuario['edad'] = $nacimiento->diff(new DateTime('today'))->y;
        if (!(bool) $usuario['is_visible']) {
            usuarioRespuesta(true, 'usuario', [
                'alias' => $usuario['alias'],
                'filename' => $usuario['filename'],
                'is_visible' => false
            ], '');
        }

        $zodiacos = ['', 'Aries', 'Tauro', 'Géminis', 'Cáncer', 'Leo', 'Virgo', 'Libra', 'Escorpio', 'Sagitario', 'Capricornio', 'Acuario', 'Piscis'];
        $usuario['zodiaco'] = $zodiacos[(int) $usuario['zodiaco']] ?? 'Indefinido';
        usuarioRespuesta(true, 'usuario', $usuario, '');

    case 'obtener_actual':
        $consulta = doQuery(
            'SELECT u.id, u.alias, u.filename, u.is_visible, u.description, u.link, u.telefono, u.pais_id
             FROM aqlr_usuarios u WHERE u.id = ?',
            [(int) $_SESSION['usuario_id']]
        );
        usuarioRespuesta(true, 'usuario_actual', $consulta[0] ? ($consulta[1][0] ?? null) : null, '');

    default:
        usuarioRespuesta(false, 'accion', null, 'Acción no válida.');
}