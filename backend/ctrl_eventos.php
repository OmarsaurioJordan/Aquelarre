<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');

function eventoRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode([
        'success' => $success,
        'tipo' => $tipo,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function eventoEsAdmin()
{
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }
    $consulta = doQuery(
        'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
        [(int) $_SESSION['usuario_id']]
    );
    return $consulta[0] && isset($consulta[1][0])
        && in_array($consulta[1][0]['nombre'], ['Administrador', 'Master'], true);
}

function eventoEstadoUsuario()
{
    $consulta = doQuery(
        'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
        [(int) $_SESSION['usuario_id']]
    );
    return $consulta[0] && isset($consulta[1][0]) ? $consulta[1][0]['nombre'] : null;
}

function eventoPuedeInteractuar()
{
    return in_array(eventoEstadoUsuario(), ['Miembro', 'Restringido', 'Administrador', 'Master'], true);
}

function longitudEventoTexto($texto)
{
    $coincidencias = [];
    return preg_match_all('/./us', $texto, $coincidencias);
}

function cargarInteraccionesEvento($eventoId)
{
    $consulta = doQuery(
        'SELECT ue.usuario_id, u.alias, u.filename, ue.comentario,
                ue.asistencia_id, a.nombre AS asistencia, ue.actualiza
         FROM aqlr_usuarios_eventos ue
         JOIN aqlr_usuarios u ON u.id = ue.usuario_id
         JOIN aqlr_asistencias a ON a.id = ue.asistencia_id
         WHERE ue.evento_id = ?
         ORDER BY CASE WHEN ue.usuario_id = ? THEN 0 ELSE 1 END,
                  ue.actualiza DESC, ue.id DESC',
        [(int) $eventoId, (int) $_SESSION['usuario_id']]
    );
    return $consulta[0] ? array_map(
        function ($interaccion) {
            $interaccion['is_propia'] = (int) $interaccion['usuario_id'] === (int) $_SESSION['usuario_id'];
            return $interaccion;
        },
        $consulta[1]
    ) : [];
}

function validarCsrfEvento()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        eventoRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

function registrarAuditoriaEvento($accion)
{
    doQuery(
        'INSERT INTO aqlr_auditorias (usuario_id, accion) VALUES (?, ?)',
        [(int) $_SESSION['usuario_id'], $accion]
    );
}

function guardarImagenEvento($archivo)
{
    if (!is_array($archivo) || !isset($archivo['error'], $archivo['tmp_name'], $archivo['size'])
        || $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return [false, null, 'No fue posible recibir la imagen.'];
    }
    if ((int) $archivo['size'] < 12 || (int) $archivo['size'] > 15 * 1024 * 1024) {
        return [false, null, 'La imagen está vacía o supera el tamaño permitido.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) {
        return [false, null, 'No fue posible validar el tipo de la imagen.'];
    }
    $mime = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);
    $dimensiones = @getimagesize($archivo['tmp_name']);
    if ($mime !== 'image/webp' || !$dimensiones || $dimensiones[0] < 1 || $dimensiones[0] > 1024
        || $dimensiones[1] < 1 || ($dimensiones['mime'] ?? '') !== 'image/webp') {
        return [false, null, 'La imagen debe enviarse procesada como WebP desde el navegador.'];
    }

    $nombre = bin2hex(random_bytes(16)) . '.webp';
    $destino = dirname(__DIR__) . '/data/eventos/' . $nombre;
    if (file_exists($destino) || is_link($destino) || !@move_uploaded_file($archivo['tmp_name'], $destino)) {
        return [false, null, 'No fue posible guardar la imagen.'];
    }
    return [true, $nombre, ''];
}

function eliminarImagenEvento($filename)
{
    if (!is_string($filename) || !preg_match('/\A[a-f0-9]{32}\.webp\z/i', $filename)) {
        return false;
    }
    $ruta = dirname(__DIR__) . '/data/eventos/' . $filename;
    return !is_file($ruta) || @unlink($ruta);
}

if (!isset($_SESSION['usuario_id'])) {
    eventoRespuesta(false, 'sesion', null, 'Debes iniciar sesión.');
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

switch ($accion) {
    case 'buscar':
        $nombre = trim((string) ($_GET['nombre'] ?? ''));
        $costoMaximo = filter_var($_GET['costo_maximo'] ?? null, FILTER_VALIDATE_INT);
        $soloGratuitos = isset($_GET['gratuitos']) && $_GET['gratuitos'] === '1';
        $activo = filter_var($_GET['is_activo'] ?? null, FILTER_VALIDATE_INT);
        $rango = $_GET['rango'] ?? '';
        $cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT);
        $cursor = $cursor ? (int) $cursor : 0;

        $sql = 'SELECT id, nombre, cuando, donde, costo, filename, is_solofile
                FROM aqlr_eventos
                WHERE 1=1';
        $valores = [];
        if (eventoEsAdmin() && ($activo !== false && $activo !== null)) {
            $sql .= ' AND is_activo = ?';
            $valores[] = (int) $activo;
        } else {
            $sql .= ' AND is_activo = 1';
        }
        if (eventoEsAdmin() && $rango === 'pasados') {
            $sql .= ' AND cuando < ?';
            $valores[] = date('Y-m-d H:i:s');
        } elseif (eventoEsAdmin() && $rango === 'futuros') {
            $sql .= ' AND cuando >= ?';
            $valores[] = date('Y-m-d H:i:s');
        } elseif (!eventoEsAdmin()) {
            $sql .= ' AND cuando >= ?';
            $valores[] = date('Y-m-d H:i:s');
        }

        if ($nombre !== '') {
            $sql .= ' AND nombre LIKE ?';
            $valores[] = '%' . $nombre . '%';
        }
        if ($soloGratuitos) {
            $sql .= ' AND costo = 0';
        } elseif ($costoMaximo !== false && $costoMaximo !== null) {
            $sql .= ' AND costo <= ?';
            $valores[] = (int) $costoMaximo;
        }
        if ($cursor > 0) {
            $sql .= ' AND id > ?';
            $valores[] = $cursor;
        }
        $sql .= ' ORDER BY cuando ASC, id ASC LIMIT 21';

        $consulta = doQuery($sql, $valores);
        $items = $consulta[0] ? $consulta[1] : [];
        $tieneMas = count($items) > 20;
        if ($tieneMas) {
            array_pop($items);
        }
        $nuevoCursor = $items ? (int) end($items)['id'] : null;
        eventoRespuesta(true, 'eventos', [
            'items' => $items,
            'cursor' => $tieneMas ? $nuevoCursor : null,
            'tiene_mas' => $tieneMas
        ], '');

    case 'ver_admin':
        if (!eventoEsAdmin()) {
            eventoRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            eventoRespuesta(false, 'evento', null, 'Evento no válido.');
        }
        $consulta = doQuery(
            'SELECT id, nombre, description, cuando, donde, usuario_id, etiqueta_id,
                    responsable_id, libro_id, link, costo, filename, is_solofile,
                    is_activo, aforo
             FROM aqlr_eventos WHERE id = ?',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            eventoRespuesta(false, 'evento', null, 'Evento no encontrado.');
        }
        eventoRespuesta(true, 'evento_administrativo', $consulta[1][0], '');

    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            eventoRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrfEvento();
        if (!eventoEsAdmin()) {
            eventoRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $cuando = trim((string) ($_POST['cuando'] ?? ''));
        $donde = trim((string) ($_POST['donde'] ?? ''));
        $responsableId = filter_var($_POST['responsable_id'] ?? $_SESSION['usuario_id'], FILTER_VALIDATE_INT);
        $etiquetaId = filter_var($_POST['etiqueta_id'] ?? null, FILTER_VALIDATE_INT);
        $libroId = filter_var($_POST['libro_id'] ?? null, FILTER_VALIDATE_INT);
        $link = trim((string) ($_POST['link'] ?? ''));
        $costo = filter_var($_POST['costo'] ?? 0, FILTER_VALIDATE_INT);
        $aforo = filter_var($_POST['aforo'] ?? 0, FILTER_VALIDATE_INT);
        $solofile = isset($_POST['is_solofile']) ? 1 : 0;
        $activo = isset($_POST['is_activo']) ? 1 : 0;

        $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $cuando);
        if ($nombre === '' || !$fecha || $fecha->format('Y-m-d\TH:i') !== $cuando
            || !$responsableId || $costo === false || $costo < 0
            || $aforo === false || $aforo < 0
            || ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL))) {
            eventoRespuesta(false, 'evento', null, 'Los datos del evento no son válidos.');
        }

        $responsable = doQuery('SELECT id FROM aqlr_usuarios WHERE id = ?', [(int) $responsableId]);
        if (!$responsable[0] || !isset($responsable[1][0])) {
            eventoRespuesta(false, 'evento', null, 'El responsable no existe.');
        }

        $filename = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
                eventoRespuesta(false, 'archivo', null, 'No fue posible subir la imagen.');
            }
            [$guardada, $filename, $errorImagen] = guardarImagenEvento($_FILES['imagen']);
            if (!$guardada) {
                eventoRespuesta(false, 'archivo', null, $errorImagen);
            }
        }

        $insertado = doQuery(
            'INSERT INTO aqlr_eventos
             (nombre, description, cuando, donde, usuario_id, etiqueta_id, responsable_id,
              libro_id, link, costo, filename, is_solofile, is_activo, aforo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $nombre,
                $description ?: null,
                $fecha->format('Y-m-d H:i:00'),
                $donde,
                (int) $_SESSION['usuario_id'],
                $etiquetaId ? (int) $etiquetaId : null,
                (int) $responsableId,
                $libroId ? (int) $libroId : null,
                $link ?: null,
                (int) $costo,
                $filename,
                $solofile,
                $activo,
                (int) $aforo
            ]
        );
        if (!$insertado[0]) {
            if ($filename && !eliminarImagenEvento($filename)) {
                error_log('Unable to remove event image after failed event creation.');
                eventoRespuesta(false, 'evento', null, 'No fue posible crear el evento ni retirar la imagen subida.');
            }
            eventoRespuesta(false, 'evento', null, 'No fue posible crear el evento.');
        }

        $eventoId = (int) $insertado[1][0];
        registrarAuditoriaEvento('Creó el evento ' . $nombre . ' (ID ' . $eventoId . ').');
        eventoRespuesta(true, 'evento_creado', ['id' => $eventoId], '');

    case 'editar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            eventoRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrfEvento();
        if (!eventoEsAdmin()) {
            eventoRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $cuando = trim((string) ($_POST['cuando'] ?? ''));
        $donde = trim((string) ($_POST['donde'] ?? ''));
        $responsableId = filter_var($_POST['responsable_id'] ?? $_SESSION['usuario_id'], FILTER_VALIDATE_INT);
        $etiquetaId = filter_var($_POST['etiqueta_id'] ?? null, FILTER_VALIDATE_INT);
        $libroId = filter_var($_POST['libro_id'] ?? null, FILTER_VALIDATE_INT);
        $link = trim((string) ($_POST['link'] ?? ''));
        $costo = filter_var($_POST['costo'] ?? 0, FILTER_VALIDATE_INT);
        $aforo = filter_var($_POST['aforo'] ?? 0, FILTER_VALIDATE_INT);
        $solofile = isset($_POST['is_solofile']) ? 1 : 0;
        $activo = isset($_POST['is_activo']) ? 1 : 0;
        $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $cuando);

        if (!$id || $nombre === '' || !$fecha || $fecha->format('Y-m-d\TH:i') !== $cuando
            || !$responsableId || $costo === false || $costo < 0
            || $aforo === false || $aforo < 0
            || ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL))) {
            eventoRespuesta(false, 'evento', null, 'Los datos del evento no son válidos.');
        }

        $actual = doQuery('SELECT filename FROM aqlr_eventos WHERE id = ?', [(int) $id]);
        if (!$actual[0] || !isset($actual[1][0])) {
            eventoRespuesta(false, 'evento', null, 'Evento no encontrado.');
        }

        $filenameAnterior = $actual[1][0]['filename'];
        $filename = $filenameAnterior;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
                eventoRespuesta(false, 'archivo', null, 'No fue posible subir la imagen.');
            }
            [$guardada, $filenameNuevo, $errorImagen] = guardarImagenEvento($_FILES['imagen']);
            if (!$guardada) {
                eventoRespuesta(false, 'archivo', null, $errorImagen);
            }
            $filename = $filenameNuevo;
        }

        $actualizado = doQuery(
            'UPDATE aqlr_eventos
             SET nombre = ?, description = ?, cuando = ?, donde = ?, etiqueta_id = ?,
                 responsable_id = ?, libro_id = ?, link = ?, costo = ?, filename = ?,
                 is_solofile = ?, is_activo = ?, aforo = ?
             WHERE id = ?',
            [
                $nombre,
                $description ?: null,
                $fecha->format('Y-m-d H:i:00'),
                $donde,
                $etiquetaId ? (int) $etiquetaId : null,
                (int) $responsableId,
                $libroId ? (int) $libroId : null,
                $link ?: null,
                (int) $costo,
                $filename,
                $solofile,
                $activo,
                (int) $aforo,
                (int) $id
            ]
        );
        if (!$actualizado[0]) {
            if ($filename !== $filenameAnterior) {
                if (!eliminarImagenEvento($filename)) {
                    error_log('Unable to remove event image after failed event update.');
                    eventoRespuesta(false, 'evento', null, 'No fue posible actualizar el evento ni retirar la imagen nueva.');
                }
            }
            eventoRespuesta(false, 'evento', null, 'No fue posible actualizar el evento.');
        }

        registrarAuditoriaEvento('Editó el evento ' . $nombre . ' (ID ' . $id . ').');
        if ($filename !== $filenameAnterior && $filenameAnterior) {
            if (!eliminarImagenEvento((string) $filenameAnterior)) {
                error_log('Unable to remove previous event image after event update.');
                eventoRespuesta(false, 'archivo', ['id' => (int) $id], 'El evento se actualizó, pero no fue posible eliminar la imagen anterior.');
            }
        }
        eventoRespuesta(true, 'evento_actualizado', ['id' => (int) $id], '');

    case 'ver':
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            eventoRespuesta(false, 'evento', null, 'Evento no válido.');
        }
        $consulta = doQuery(
            'SELECT e.id, e.nombre, e.description, e.cuando, e.donde, e.link, e.costo,
                    e.filename, e.is_solofile, e.aforo, e.etiqueta_id,
                    ru.alias AS responsable, t.nombre AS etiqueta,
                    l.id AS libro_id, l.nombre AS libro_nombre
             FROM aqlr_eventos e
             LEFT JOIN aqlr_usuarios ru ON ru.id = e.responsable_id
             LEFT JOIN aqlr_etiquetas t ON t.id = e.etiqueta_id
             LEFT JOIN aqlr_libros l ON l.id = e.libro_id
             WHERE e.id = ? AND e.is_activo = 1',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            eventoRespuesta(false, 'evento', null, 'Evento no encontrado.');
        }

        $evento = $consulta[1][0];
        $evento['responsable'] = $evento['responsable'];
        $evento['etiqueta'] = $evento['etiqueta'];
        $evento['libro'] = $evento['libro_id'] ? [
            'id' => (int) $evento['libro_id'],
            'nombre' => $evento['libro_nombre']
        ] : null;
        doQuery('UPDATE aqlr_usuarios SET actividad = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $_SESSION['usuario_id']]);
        eventoRespuesta(true, 'evento', $evento, '');

    case 'interacciones':
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            eventoRespuesta(false, 'interacciones', null, 'Evento no válido.');
        }
        $activo = doQuery('SELECT id FROM aqlr_eventos WHERE id = ? AND is_activo = 1', [(int) $id]);
        if (!$activo[0] || !isset($activo[1][0])) {
            eventoRespuesta(false, 'evento', null, 'El evento no está disponible.');
        }
        if (!eventoPuedeInteractuar()) {
            eventoRespuesta(true, 'interacciones', ['items' => [], 'asistencias' => [], 'puede_interactuar' => false], '');
        }
        $items = cargarInteraccionesEvento($id);
        $asistencias = doQuery('SELECT id, nombre FROM aqlr_asistencias ORDER BY id ASC');
        eventoRespuesta(true, 'interacciones', [
            'items' => $items,
            'asistencias' => $asistencias[0] ? $asistencias[1] : [],
            'puede_interactuar' => true
        ], '');

    case 'interaccion':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            eventoRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrfEvento();
        if (!eventoPuedeInteractuar()) {
            eventoRespuesta(false, 'permiso', null, 'Tu estado no permite interactuar con eventos.');
        }

        $id = filter_var($_POST['evento_id'] ?? null, FILTER_VALIDATE_INT);
        $asistenciaId = filter_var($_POST['asistencia_id'] ?? 6, FILTER_VALIDATE_INT);
        $comentario = trim((string) ($_POST['comentario'] ?? ''));
        $longitudComentario = longitudEventoTexto($comentario);
        if (!$id || $asistenciaId === false || $asistenciaId < 1
            || $longitudComentario === false || $longitudComentario > 2000) {
            eventoRespuesta(false, 'interaccion', null, 'Los datos de la interacción no son válidos.');
        }
        $evento = doQuery('SELECT id FROM aqlr_eventos WHERE id = ? AND is_activo = 1', [(int) $id]);
        if (!$evento[0] || !isset($evento[1][0])) {
            eventoRespuesta(false, 'evento', null, 'El evento no está disponible.');
        }
        $asistencia = doQuery('SELECT id FROM aqlr_asistencias WHERE id = ?', [(int) $asistenciaId]);
        if (!$asistencia[0] || !isset($asistencia[1][0])) {
            eventoRespuesta(false, 'interaccion', null, 'La respuesta de asistencia no es válida.');
        }

        global $pdo;
        try {
            $pdo->beginTransaction();
            if ((int) $asistenciaId === 6 && $comentario === '') {
                $stmt = $pdo->prepare(
                    'DELETE FROM aqlr_usuarios_eventos WHERE evento_id = ? AND usuario_id = ?'
                );
                $stmt->execute([(int) $id, (int) $_SESSION['usuario_id']]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO aqlr_usuarios_eventos (evento_id, usuario_id, asistencia_id, comentario)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE asistencia_id = VALUES(asistencia_id),
                                             comentario = VALUES(comentario),
                                             actualiza = CURRENT_TIMESTAMP'
                );
                $stmt->execute([
                    (int) $id,
                    (int) $_SESSION['usuario_id'],
                    (int) $asistenciaId,
                    $comentario !== '' ? $comentario : null
                ]);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            eventoRespuesta(false, 'interaccion', null, 'No fue posible guardar tu interacción.');
        }

        eventoRespuesta(true, 'interaccion_guardada', ['evento_id' => (int) $id], '');

    default:
        eventoRespuesta(false, 'accion', null, 'Acción no válida.');
}