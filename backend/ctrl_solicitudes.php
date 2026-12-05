<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/serv_libros.php';

header('Content-Type: application/json; charset=UTF-8');

function solicitudRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode([
        'success' => $success,
        'tipo' => $tipo,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function validarSolicitudCsrf()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        solicitudRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

function solicitudEsAdmin()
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

function registrarAuditoriaSolicitud($accion)
{
    doQuery(
        'INSERT INTO aqlr_auditorias (usuario_id, accion) VALUES (?, ?)',
        [(int) $_SESSION['usuario_id'], $accion]
    );
}

if (!isset($_SESSION['usuario_id'])) {
    solicitudRespuesta(false, 'sesion', null, 'Debes iniciar sesión.');
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

$estado = doQuery(
    'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
    [(int) $_SESSION['usuario_id']]
);
$estadoNombre = $estado[0] && isset($estado[1][0]) ? $estado[1][0]['nombre'] : null;
if ($estadoNombre === 'Restringido') {
    solicitudRespuesta(false, 'permiso', null, 'Tu estado no permite usar solicitudes.');
}

switch ($accion) {
    case 'buscar_admin':
    case 'vigentes':
        if (!solicitudEsAdmin()) {
            solicitudRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }
        $filtroPdf = $_GET['pdf'] ?? '';
        $cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT);
        $cursor = $cursor ? (int) $cursor : 0;
        $sql = 'SELECT s.id, s.filename, s.comentario, s.registro, u.alias
                FROM aqlr_solicitudes s
                JOIN aqlr_usuarios u ON u.id = s.usuario_id
                WHERE s.atendedor_id IS NULL';
        $valores = [];
        if ($filtroPdf === 'con') {
            $sql .= ' AND s.filename IS NOT NULL';
        } elseif ($filtroPdf === 'sin') {
            $sql .= ' AND s.filename IS NULL';
        }
        if ($cursor > 0) {
            $sql .= ' AND s.id < ?';
            $valores[] = $cursor;
        }
        $sql .= ' ORDER BY s.registro DESC, s.id DESC LIMIT 21';
        $consulta = doQuery($sql, $valores);
        $items = $consulta[0] ? $consulta[1] : [];
        $tieneMas = count($items) > 20;
        if ($tieneMas) {
            array_pop($items);
        }
        $nuevoCursor = $items ? (int) end($items)['id'] : null;
        solicitudRespuesta(true, 'solicitudes', [
            'items' => $items,
            'cursor' => $tieneMas ? $nuevoCursor : null,
            'tiene_mas' => $tieneMas
        ], '');

    case 'cerrar':
    case 'rechazar_pdf':
    case 'convertir_libro':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            solicitudRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarSolicitudCsrf();
        if (!solicitudEsAdmin()) {
            solicitudRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            solicitudRespuesta(false, 'solicitud', null, 'Solicitud no válida.');
        }
        $consulta = doQuery(
            'SELECT id, filename, comentario, atendedor_id FROM aqlr_solicitudes WHERE id = ?',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0]) || $consulta[1][0]['atendedor_id'] !== null) {
            solicitudRespuesta(false, 'solicitud', null, 'La solicitud no está vigente.');
        }
        $solicitud = $consulta[1][0];

        if ($accion === 'cerrar') {
            if ($solicitud['filename']) {
                solicitudRespuesta(false, 'solicitud', null, 'Una solicitud con PDF debe rechazarse o convertirse.');
            }
            global $pdo;
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'UPDATE aqlr_solicitudes
                     SET atendedor_id = ?
                     WHERE id = ? AND atendedor_id IS NULL AND filename IS NULL'
                );
                $stmt->execute([(int) $_SESSION['usuario_id'], (int) $id]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('La solicitud ya fue atendida.');
                }
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                solicitudRespuesta(false, 'solicitud', null, 'No fue posible cerrar la solicitud.');
            }
            registrarAuditoriaSolicitud('Cerró la solicitud ' . $id . '.');
            solicitudRespuesta(true, 'solicitud_cerrada', ['id' => (int) $id], '');
        }

        if ($accion === 'rechazar_pdf') {
            if (!$solicitud['filename']) {
                solicitudRespuesta(false, 'solicitud', null, 'La solicitud no tiene PDF.');
            }
            global $pdo;
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'UPDATE aqlr_solicitudes
                     SET atendedor_id = ?
                     WHERE id = ? AND atendedor_id IS NULL AND filename IS NOT NULL'
                );
                $stmt->execute([(int) $_SESSION['usuario_id'], (int) $id]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('La solicitud ya fue atendida.');
                }
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                solicitudRespuesta(false, 'solicitud', null, 'No fue posible rechazar la solicitud.');
            }
            registrarAuditoriaSolicitud('Rechazó el PDF de la solicitud ' . $id . '.');
            if (!servLibroEliminarPdf('solicitudes', (string) $solicitud['filename'])) {
                error_log('Unable to remove rejected request PDF.');
                solicitudRespuesta(false, 'archivo', ['id' => (int) $id], 'La solicitud se rechazó, pero no fue posible eliminar el PDF enviado.');
            }
            solicitudRespuesta(true, 'solicitud_rechazada', ['id' => (int) $id], '');
        }

        if (!$solicitud['filename']) {
            solicitudRespuesta(false, 'solicitud', null, 'La solicitud no tiene PDF para convertir.');
        }
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $autorId = filter_var($_POST['autor_id'] ?? null, FILTER_VALIDATE_INT);
        $idiomaId = filter_var($_POST['idioma_id'] ?? null, FILTER_VALIDATE_INT);
        $paisId = filter_var($_POST['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $publicado = trim((string) ($_POST['publicado'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $etiquetas = is_array($_POST['etiqueta_id'] ?? null) ? $_POST['etiqueta_id'] : [];
        if ($nombre === '') {
            solicitudRespuesta(false, 'libro', null, 'El nombre del libro es obligatorio.');
        }

        global $pdo;
        $filename = '';
        $copiado = false;
        $errorPublico = 'No fue posible convertir la solicitud.';
        try {
            $pdo->beginTransaction();
            $stmtSolicitud = $pdo->prepare(
                'SELECT id, filename, atendedor_id
                 FROM aqlr_solicitudes
                 WHERE id = ?
                 FOR UPDATE'
            );
            $stmtSolicitud->execute([(int) $id]);
            $solicitudActual = $stmtSolicitud->fetch(PDO::FETCH_ASSOC);
            if (!$solicitudActual || $solicitudActual['atendedor_id'] !== null) {
                $pdo->rollBack();
                solicitudRespuesta(false, 'solicitud', null, 'La solicitud ya fue atendida.');
            }
            if (!$solicitudActual['filename']) {
                $pdo->rollBack();
                solicitudRespuesta(false, 'solicitud', null, 'La solicitud no tiene PDF para convertir.');
            }

            $filename = (string) $solicitudActual['filename'];
            $origen = servLibroRutaPdf('solicitudes', $filename);
            $destino = servLibroRutaPdf('libros', $filename);
            if ($origen === null || $destino === null) {
                $pdo->rollBack();
                solicitudRespuesta(false, 'archivo', null, 'El nombre del PDF registrado no es válido.');
            }
            if (!is_file($origen)) {
                $pdo->rollBack();
                solicitudRespuesta(false, 'archivo', null, 'El PDF de la solicitud no existe.');
            }
            if (file_exists($destino) || is_link($destino)) {
                $pdo->rollBack();
                solicitudRespuesta(false, 'archivo', null, 'Ya existe un PDF oficial con ese nombre.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO aqlr_libros
                 (filename, usuario_id, nombre, autor_id, idioma_id, pais_id, publicado, description, is_activo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $filename,
                (int) $_SESSION['usuario_id'],
                $nombre,
                $autorId ? (int) $autorId : null,
                $idiomaId ? (int) $idiomaId : null,
                $paisId ? (int) $paisId : null,
                $publicado ?: null,
                $description ?: null
            ]);
            $libroId = (int) $pdo->lastInsertId();

            $stmtEtiqueta = $pdo->prepare(
                'INSERT IGNORE INTO aqlr_etiquetas_libros (libro_id, etiqueta_id) VALUES (?, ?)'
            );
            foreach ($etiquetas as $etiquetaId) {
                $etiquetaId = filter_var($etiquetaId, FILTER_VALIDATE_INT);
                if ($etiquetaId) {
                    $stmtEtiqueta->execute([$libroId, (int) $etiquetaId]);
                }
            }
            $stmtCerrar = $pdo->prepare(
                'UPDATE aqlr_solicitudes
                 SET atendedor_id = ?, filename = NULL
                 WHERE id = ? AND atendedor_id IS NULL AND filename = ?'
            );
            $stmtCerrar->execute([(int) $_SESSION['usuario_id'], (int) $id, $filename]);
            if ($stmtCerrar->rowCount() !== 1) {
                throw new RuntimeException('La solicitud ya fue atendida.');
            }
            if (!servLibroCopiarArchivoExclusivo($origen, $destino)) {
                $errorPublico = 'No fue posible mover el PDF al archivo oficial.';
                throw new RuntimeException($errorPublico);
            }
            $copiado = true;
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($copiado && !servLibroEliminarPdf('libros', $filename)) {
                error_log('Unable to remove copied book PDF after failed request conversion.');
                solicitudRespuesta(false, 'solicitud', null, 'Falló la conversión y no fue posible retirar la copia del PDF.');
            }
            solicitudRespuesta(false, 'solicitud', null, $errorPublico);
        }

        registrarAuditoriaSolicitud('Convirtió la solicitud ' . $id . ' en el libro ' . $libroId . '.');
        if (!servLibroEliminarPdf('solicitudes', $filename)) {
            error_log('Unable to remove source request PDF after conversion.');
            solicitudRespuesta(false, 'archivo', ['id' => (int) $id, 'libro_id' => $libroId], 'El libro se creó, pero no fue posible eliminar el PDF original de la solicitud.');
        }
        solicitudRespuesta(true, 'solicitud_convertida', [
            'id' => (int) $id,
            'libro_id' => $libroId
        ], '');

    case 'vigentes':
        $estadoAdmin = doQuery(
            'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
            [(int) $_SESSION['usuario_id']]
        );
        if (!$estadoAdmin[0] || !isset($estadoAdmin[1][0]) || !in_array($estadoAdmin[1][0]['nombre'], ['Administrador', 'Master'], true)) {
            solicitudRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }
        $consulta = doQuery(
            'SELECT s.id, s.filename, s.comentario, s.registro, u.alias
             FROM aqlr_solicitudes s
             JOIN aqlr_usuarios u ON u.id = s.usuario_id
             WHERE s.atendedor_id IS NULL
             ORDER BY s.registro DESC, s.id DESC LIMIT 50'
        );
        solicitudRespuesta(true, 'solicitudes', ['items' => $consulta[0] ? $consulta[1] : []], '');

    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            solicitudRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarSolicitudCsrf();
        $comentario = trim((string) ($_POST['comentario'] ?? ''));
        $tieneArchivo = isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE;

        if (!$tieneArchivo && $comentario === '') {
            solicitudRespuesta(false, 'solicitud', null, 'Debes adjuntar un PDF o escribir un comentario.');
        }

        $filename = null;
        $archivoGuardado = false;
        if ($tieneArchivo) {
            $archivo = $_FILES['pdf'];
            [$archivoGuardado, $filename, $errorPdf] = servLibroGuardarPdfSubido(
                $archivo,
                'solicitudes',
                null,
                20971520
            );
            if (!$archivoGuardado) {
                solicitudRespuesta(false, 'archivo', null, $errorPdf);
            }
        }

        $insertada = doQuery(
            'INSERT INTO aqlr_solicitudes (usuario_id, filename, comentario, atendedor_id)
             VALUES (?, ?, ?, NULL)',
            [(int) $_SESSION['usuario_id'], $filename, $comentario ?: null]
        );
        if (!$insertada[0]) {
            if ($archivoGuardado && !servLibroEliminarPdf('solicitudes', $filename)) {
                error_log('Unable to remove request PDF after failed request creation.');
                solicitudRespuesta(false, 'solicitud', null, 'No fue posible crear la solicitud ni retirar el PDF subido.');
            }
            solicitudRespuesta(false, 'solicitud', null, 'No fue posible crear la solicitud.');
        }

        solicitudRespuesta(true, 'solicitud_creada', ['id' => (int) $insertada[1][0]], '');

    case 'mis_solicitudes':
        $cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT);
        $cursor = $cursor ? (int) $cursor : 0;
        $sql = 'SELECT id, filename, comentario, registro
                FROM aqlr_solicitudes
                WHERE usuario_id = ? AND atendedor_id IS NULL';
        $valores = [(int) $_SESSION['usuario_id']];
        if ($cursor > 0) {
            $sql .= ' AND id < ?';
            $valores[] = $cursor;
        }
        $sql .= ' ORDER BY registro DESC, id DESC LIMIT 21';
        $consulta = doQuery($sql, $valores);
        $items = $consulta[0] ? $consulta[1] : [];
        $tieneMas = count($items) > 20;
        if ($tieneMas) {
            array_pop($items);
        }
        $nuevoCursor = $items ? (int) end($items)['id'] : null;
        solicitudRespuesta(true, 'solicitudes', [
            'items' => $items,
            'cursor' => $tieneMas ? $nuevoCursor : null,
            'tiene_mas' => $tieneMas
        ], '');

    default:
        solicitudRespuesta(false, 'accion', null, 'Acción no válida.');
}