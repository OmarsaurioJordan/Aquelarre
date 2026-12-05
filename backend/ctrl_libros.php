<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/serv_libros.php';

header('Content-Type: application/json; charset=UTF-8');

function libroRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode([
        'success' => $success,
        'tipo' => $tipo,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function libroEstado()
{
    $consulta = doQuery(
        'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
        [(int) $_SESSION['usuario_id']]
    );
    return $consulta[0] && isset($consulta[1][0]) ? $consulta[1][0]['nombre'] : null;
}

function libroEsAdmin()
{
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }
    return in_array(libroEstado(), ['Administrador', 'Master'], true);
}

function registrarAuditoriaLibro($accion)
{
    doQuery(
        'INSERT INTO aqlr_auditorias (usuario_id, accion) VALUES (?, ?)',
        [(int) $_SESSION['usuario_id'], $accion]
    );
}

function validarCsrfLibro()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        libroRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

function libroPuedeInteractuar()
{
    return in_array(libroEstado(), ['Miembro', 'Restringido', 'Administrador', 'Master'], true);
}

function longitudLibroTexto($texto)
{
    $coincidencias = [];
    return preg_match_all('/./us', $texto, $coincidencias);
}

function cargarInteraccionesLibro($libroId)
{
    $interacciones = doQuery(
        'SELECT ul.usuario_id, ul.calificacion, ul.comentario, ul.actualiza,
                u.alias, u.filename
         FROM aqlr_usuarios_libros ul
         JOIN aqlr_usuarios u ON u.id = ul.usuario_id
         WHERE ul.libro_id = ?
         ORDER BY CASE WHEN ul.usuario_id = ? THEN 0 ELSE 1 END,
                  ul.actualiza DESC, ul.id DESC',
        [(int) $libroId, (int) $_SESSION['usuario_id']]
    );
    return $interacciones[0] ? array_map(
        function ($interaccion) {
            $interaccion['is_propia'] = (int) $interaccion['usuario_id'] === (int) $_SESSION['usuario_id'];
            return $interaccion;
        },
        $interacciones[1]
    ) : [];
}

if (!isset($_SESSION['usuario_id'])) {
    libroRespuesta(false, 'sesion', null, 'Debes iniciar sesión.');
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

switch ($accion) {
    case 'buscar':
        $nombre = trim((string) ($_GET['nombre'] ?? ''));
        $autor = trim((string) ($_GET['autor'] ?? ''));
        $idioma = filter_var($_GET['idioma_id'] ?? null, FILTER_VALIDATE_INT);
        $pais = filter_var($_GET['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $activo = filter_var($_GET['is_activo'] ?? null, FILTER_VALIDATE_INT);
        $cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT);
        $cursor = $cursor ? (int) $cursor : 0;
        $ordenes = [
            'registro' => 'l.registro DESC',
            'calificacion' => 'l.calificacion DESC',
            'downloads' => 'l.downloads DESC',
            'vistas' => 'l.vistas DESC',
            'publicado' => 'l.publicado DESC'
        ];
        $orden = $ordenes[$_GET['orden'] ?? 'registro'] ?? $ordenes['registro'];

        $sql = 'SELECT l.id, l.nombre, l.calificacion, l.vistas, l.downloads,
                       l.publicado, a.nombre AS autor
                FROM aqlr_libros l
                LEFT JOIN aqlr_autors a ON a.id = l.autor_id
                WHERE 1=1';
        $valores = [];
        if (libroEsAdmin() && $activo !== false && $activo !== null) {
            $sql .= ' AND l.is_activo = ?';
            $valores[] = (int) $activo;
        } else {
            $sql .= ' AND l.is_activo = 1';
        }
        if ($nombre !== '') {
            $sql .= ' AND l.nombre LIKE ?';
            $valores[] = '%' . $nombre . '%';
        }
        if ($autor !== '') {
            $sql .= ' AND a.nombre LIKE ?';
            $valores[] = '%' . $autor . '%';
        }
        if ($idioma) {
            $sql .= ' AND l.idioma_id = ?';
            $valores[] = (int) $idioma;
        }
        if ($pais) {
            $sql .= ' AND l.pais_id = ?';
            $valores[] = (int) $pais;
        }
        if ($cursor > 0) {
            $sql .= ' AND l.id < ?';
            $valores[] = $cursor;
        }
        $sql .= ' ORDER BY ' . $orden . ', l.id DESC LIMIT 21';

        $consulta = doQuery($sql, $valores);
        $items = $consulta[0] ? $consulta[1] : [];
        $tieneMas = count($items) > 20;
        if ($tieneMas) {
            array_pop($items);
        }
        $nuevoCursor = $items ? (int) end($items)['id'] : null;
        libroRespuesta(true, 'libros', [
            'items' => $items,
            'cursor' => $tieneMas ? $nuevoCursor : null,
            'tiene_mas' => $tieneMas
        ], '');

    case 'ver_admin':
        if (!libroEsAdmin()) {
            libroRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            libroRespuesta(false, 'libro', null, 'Libro no válido.');
        }
        $consulta = doQuery(
            'SELECT id, filename, nombre, autor_id, idioma_id, pais_id, publicado,
                    description, is_activo, vistas, downloads, calificacion
             FROM aqlr_libros WHERE id = ?',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            libroRespuesta(false, 'libro', null, 'Libro no encontrado.');
        }
        $libro = $consulta[1][0];
        $etiquetas = doQuery(
            'SELECT etiqueta_id FROM aqlr_etiquetas_libros WHERE libro_id = ? ORDER BY etiqueta_id',
            [(int) $id]
        );
        $libro['etiquetas'] = $etiquetas[0] ? array_map(
            function ($fila) {
                return (int) $fila['etiqueta_id'];
            },
            $etiquetas[1]
        ) : [];
        libroRespuesta(true, 'libro_administrativo', $libro, '');

    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            libroRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrfLibro();
        if (!libroEsAdmin()) {
            libroRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $autorId = filter_var($_POST['autor_id'] ?? null, FILTER_VALIDATE_INT);
        $idiomaId = filter_var($_POST['idioma_id'] ?? null, FILTER_VALIDATE_INT);
        $paisId = filter_var($_POST['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $publicado = trim((string) ($_POST['publicado'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $activo = isset($_POST['is_activo']) ? 1 : 0;
        $etiquetas = is_array($_POST['etiqueta_id'] ?? null) ? $_POST['etiqueta_id'] : [];

        if ($nombre === '' || !isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
            libroRespuesta(false, 'libro', null, 'El nombre y el PDF son obligatorios.');
        }
        $pdf = $_FILES['pdf'];
        [$guardado, $filename, $errorPdf] = servLibroGuardarPdfSubido($pdf, 'libros', null, 52428800);
        if (!$guardado) {
            libroRespuesta(false, 'archivo', null, $errorPdf);
        }

        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO aqlr_libros
                 (filename, usuario_id, nombre, autor_id, idioma_id, pais_id, publicado, description, is_activo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $filename,
                (int) $_SESSION['usuario_id'],
                $nombre,
                $autorId ? (int) $autorId : null,
                $idiomaId ? (int) $idiomaId : null,
                $paisId ? (int) $paisId : null,
                $publicado ?: null,
                $description ?: null,
                $activo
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
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!servLibroEliminarPdf('libros', $filename)) {
                error_log('Unable to remove uploaded book PDF after failed book creation.');
                libroRespuesta(false, 'libro', null, 'No fue posible crear el libro ni retirar el PDF subido.');
            }
            libroRespuesta(false, 'libro', null, 'No fue posible crear el libro.');
        }

        registrarAuditoriaLibro('Creó el libro ' . $nombre . ' (ID ' . $libroId . ').');
        libroRespuesta(true, 'libro_creado', ['id' => $libroId], '');

    case 'editar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            libroRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrfLibro();
        if (!libroEsAdmin()) {
            libroRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $autorId = filter_var($_POST['autor_id'] ?? null, FILTER_VALIDATE_INT);
        $idiomaId = filter_var($_POST['idioma_id'] ?? null, FILTER_VALIDATE_INT);
        $paisId = filter_var($_POST['pais_id'] ?? null, FILTER_VALIDATE_INT);
        $publicado = trim((string) ($_POST['publicado'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $activo = isset($_POST['is_activo']) ? 1 : 0;
        $etiquetas = is_array($_POST['etiqueta_id'] ?? null) ? $_POST['etiqueta_id'] : [];

        if (!$id || $nombre === '') {
            libroRespuesta(false, 'libro', null, 'Los datos requeridos no son válidos.');
        }
        $actual = doQuery('SELECT filename FROM aqlr_libros WHERE id = ?', [(int) $id]);
        if (!$actual[0] || !isset($actual[1][0])) {
            libroRespuesta(false, 'libro', null, 'Libro no encontrado.');
        }

        $filename = $actual[1][0]['filename'];
        $nombreAnterior = (string) $filename;
        $nombreNuevo = null;
        $rutaTemporal = null;
        $rutaAnterior = null;
        $rutaNueva = null;
        $rutaRespaldo = null;
        $respaldoCreado = false;
        $archivoNuevoInstalado = false;
        if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
                libroRespuesta(false, 'archivo', null, 'No fue posible subir el PDF.');
            }
            [$valido, $nombreNuevo, $errorPdf] = servLibroValidarPdfSubido($_FILES['pdf'], 52428800);
            if (!$valido) {
                libroRespuesta(false, 'archivo', null, $errorPdf);
            }
            $rutaAnterior = servLibroRutaPdf('libros', $nombreAnterior);
            $rutaNueva = servLibroRutaPdf('libros', $nombreNuevo);
            if ($rutaAnterior === null || $rutaNueva === null) {
                libroRespuesta(false, 'archivo', null, 'El nombre del PDF registrado no es válido.');
            }
            $duplicado = doQuery(
                'SELECT id FROM aqlr_libros WHERE filename = ? AND id <> ?',
                [$nombreNuevo, (int) $id]
            );
            if (!$duplicado[0] || isset($duplicado[1][0])) {
                libroRespuesta(false, 'archivo', null, 'Ya existe un libro con ese nombre de archivo.');
            }
            if ($nombreNuevo !== $nombreAnterior && (file_exists($rutaNueva) || is_dir($rutaNueva))) {
                libroRespuesta(false, 'archivo', null, 'Ya existe un PDF con ese nombre.');
            }
            $rutaTemporalNombre = '.upload-' . bin2hex(random_bytes(16)) . '.pdf';
            [$temporalGuardado, , $errorTemporal] = servLibroGuardarPdfSubido(
                $_FILES['pdf'],
                'libros',
                $rutaTemporalNombre,
                52428800
            );
            if (!$temporalGuardado) {
                libroRespuesta(false, 'archivo', null, $errorTemporal);
            }
            $rutaTemporal = servLibroRutaPdf('libros', $rutaTemporalNombre);
            $filename = $nombreNuevo;
        }

        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'UPDATE aqlr_libros
                 SET filename = ?, nombre = ?, autor_id = ?, idioma_id = ?, pais_id = ?,
                     publicado = ?, description = ?, is_activo = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $filename,
                $nombre,
                $autorId ? (int) $autorId : null,
                $idiomaId ? (int) $idiomaId : null,
                $paisId ? (int) $paisId : null,
                $publicado ?: null,
                $description ?: null,
                $activo,
                (int) $id
            ]);
            $pdo->prepare('DELETE FROM aqlr_etiquetas_libros WHERE libro_id = ?')->execute([(int) $id]);
            $stmtEtiqueta = $pdo->prepare(
                'INSERT IGNORE INTO aqlr_etiquetas_libros (libro_id, etiqueta_id) VALUES (?, ?)'
            );
            foreach ($etiquetas as $etiquetaId) {
                $etiquetaId = filter_var($etiquetaId, FILTER_VALIDATE_INT);
                if ($etiquetaId) {
                    $stmtEtiqueta->execute([(int) $id, (int) $etiquetaId]);
                }
            }
            if ($rutaTemporal !== null) {
                if (file_exists($rutaNueva) || is_dir($rutaNueva)) {
                    if ($nombreNuevo !== $nombreAnterior || !is_file($rutaNueva)) {
                        throw new RuntimeException('El destino del PDF ya existe.');
                    }
                }
                if (is_dir($rutaAnterior)) {
                    throw new RuntimeException('La ruta del PDF anterior no es válida.');
                }
                if (is_file($rutaAnterior)) {
                    $rutaRespaldo = servLibroRutaPdf(
                        'libros',
                        '.backup-' . bin2hex(random_bytes(16)) . '.pdf'
                    );
                    if ($rutaRespaldo === null || !@rename($rutaNueva, $rutaRespaldo)) {
                        throw new RuntimeException('No fue posible respaldar el PDF anterior.');
                    }
                    $respaldoCreado = true;
                }
                if (!servLibroCopiarArchivoExclusivo($rutaTemporal, $rutaNueva)) {
                    throw new RuntimeException('No fue posible instalar el PDF nuevo.');
                }
                $archivoNuevoInstalado = true;
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($archivoNuevoInstalado && is_file($rutaNueva) && !@unlink($rutaNueva)) {
                error_log('Unable to remove new book PDF after failed update.');
            }
            if ($respaldoCreado && is_file($rutaRespaldo) && !@rename($rutaRespaldo, $rutaAnterior)) {
                error_log('Unable to restore previous book PDF after failed update.');
            }
            if ($rutaTemporal !== null && is_file($rutaTemporal) && !@unlink($rutaTemporal)) {
                error_log('Unable to remove staged book PDF after failed update.');
            }
            libroRespuesta(false, 'libro', null, 'No fue posible actualizar el libro.');
        }

        registrarAuditoriaLibro('Editó el libro ' . $nombre . ' (ID ' . $id . ').');
        if ($respaldoCreado && is_file($rutaRespaldo) && !@unlink($rutaRespaldo)) {
            error_log('Unable to remove backup book PDF after successful update.');
            libroRespuesta(false, 'archivo', ['id' => (int) $id], 'El libro se actualizó, pero no fue posible retirar el respaldo del PDF anterior.');
        }
        if ($rutaTemporal !== null && is_file($rutaTemporal) && !@unlink($rutaTemporal)) {
            error_log('Unable to remove staged book PDF after successful update.');
            libroRespuesta(false, 'archivo', ['id' => (int) $id], 'El libro se actualizó, pero no fue posible retirar el archivo temporal.');
        }

        libroRespuesta(true, 'libro_actualizado', ['id' => (int) $id], '');

    case 'ver':
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            libroRespuesta(false, 'libro', null, 'Libro no válido.');
        }

        $consulta = doQuery(
            'SELECT l.id, l.filename, l.nombre, l.description, l.publicado, l.vistas,
                    l.downloads, l.calificacion, a.nombre AS autor,
                    i.nombre AS idioma, p.nombre AS pais
             FROM aqlr_libros l
             LEFT JOIN aqlr_autors a ON a.id = l.autor_id
             LEFT JOIN aqlr_idiomas i ON i.id = l.idioma_id
             LEFT JOIN aqlr_paises p ON p.id = l.pais_id
             WHERE l.id = ? AND l.is_activo = 1',
            [(int) $id]
        );
        if (!$consulta[0] || !isset($consulta[1][0])) {
            libroRespuesta(false, 'libro', null, 'Libro no encontrado.');
        }

        doQuery('UPDATE aqlr_libros SET vistas = vistas + 1 WHERE id = ?', [(int) $id]);
        doQuery('UPDATE aqlr_usuarios SET actividad = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $_SESSION['usuario_id']]);
        $libro = $consulta[1][0];
        $libro['vistas'] = (int) $libro['vistas'] + 1;
        $libro['pdf_disponible'] = libroEstado() !== 'Restringido';
        $libro['puede_interactuar'] = libroPuedeInteractuar();
        $libro['interacciones'] = $libro['puede_interactuar'] ? cargarInteraccionesLibro($id) : [];
        libroRespuesta(true, 'libro', $libro, '');

    case 'interacciones':
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            libroRespuesta(false, 'interacciones', null, 'Libro no válido.');
        }
        $puedeInteractuar = libroPuedeInteractuar();
        $libro = doQuery('SELECT calificacion FROM aqlr_libros WHERE id = ? AND is_activo = 1', [(int) $id]);
        if (!$libro[0] || !isset($libro[1][0])) {
            libroRespuesta(false, 'libro', null, 'El libro no está disponible.');
        }
        libroRespuesta(true, 'interacciones', [
            'items' => $puedeInteractuar ? cargarInteraccionesLibro($id) : [],
            'calificacion' => (float) $libro[1][0]['calificacion'],
            'puede_interactuar' => $puedeInteractuar
        ], '');

    case 'interaccion':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            libroRespuesta(false, 'metodo', null, 'Método no permitido.');
        }
        validarCsrfLibro();
        if (!libroPuedeInteractuar()) {
            libroRespuesta(false, 'permiso', null, 'Tu estado no permite interactuar con libros.');
        }
        $id = filter_var($_POST['libro_id'] ?? null, FILTER_VALIDATE_INT);
        $calificacion = filter_var($_POST['calificacion'] ?? null, FILTER_VALIDATE_INT);
        $comentario = trim((string) ($_POST['comentario'] ?? ''));
        if (!$id || $calificacion === false || $calificacion < 0 || $calificacion > 5) {
            libroRespuesta(false, 'interaccion', null, 'La calificación debe estar entre 0 y 5.');
        }
        $longitudComentario = longitudLibroTexto($comentario);
        if ($longitudComentario === false || $longitudComentario > 2000) {
            libroRespuesta(false, 'interaccion', null, 'El comentario supera el límite permitido.');
        }

        $activo = doQuery('SELECT id FROM aqlr_libros WHERE id = ? AND is_activo = 1', [(int) $id]);
        if (!$activo[0] || !isset($activo[1][0])) {
            libroRespuesta(false, 'libro', null, 'El libro no está disponible.');
        }

        global $pdo;
        try {
            $pdo->beginTransaction();
            if ($calificacion === 0 && $comentario === '') {
                $stmt = $pdo->prepare(
                    'DELETE FROM aqlr_usuarios_libros WHERE libro_id = ? AND usuario_id = ?'
                );
                $stmt->execute([(int) $id, (int) $_SESSION['usuario_id']]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO aqlr_usuarios_libros (libro_id, usuario_id, calificacion, comentario)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion),
                                             comentario = VALUES(comentario),
                                             actualiza = CURRENT_TIMESTAMP'
                );
                $stmt->execute([
                    (int) $id,
                    (int) $_SESSION['usuario_id'],
                    (int) $calificacion,
                    $comentario !== '' ? $comentario : null
                ]);
            }
            $stmt = $pdo->prepare(
                'UPDATE aqlr_libros
                 SET calificacion = COALESCE(
                     (SELECT AVG(calificacion)
                      FROM aqlr_usuarios_libros
                      WHERE libro_id = ? AND calificacion > 0),
                     0
                 )
                 WHERE id = ?'
            );
            $stmt->execute([(int) $id, (int) $id]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            libroRespuesta(false, 'interaccion', null, 'No fue posible guardar tu interacción.');
        }

        $calificacionActual = doQuery('SELECT calificacion FROM aqlr_libros WHERE id = ?', [(int) $id]);
        libroRespuesta(true, 'interaccion_guardada', [
            'libro_id' => (int) $id,
            'calificacion' => $calificacionActual[0] && isset($calificacionActual[1][0])
                ? (float) $calificacionActual[1][0]['calificacion'] : 0
        ], '');

    case 'abrir':
    case 'descargar':
        if (libroEstado() === 'Restringido') {
            libroRespuesta(false, 'permiso', null, 'Tu estado no permite acceder a PDF.');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $consulta = doQuery('SELECT filename, nombre FROM aqlr_libros WHERE id = ? AND is_activo = 1', [(int) $id]);
        if (!$consulta[0] || !isset($consulta[1][0])) {
            http_response_code(404);
            exit('PDF no encontrado.');
        }
        $filename = (string) $consulta[1][0]['filename'];
        $ruta = servLibroRutaPdf('libros', $filename);
        $disposition = servLibroContentDisposition(
            $accion === 'descargar' ? 'attachment' : 'inline',
            $filename
        );
        if ($ruta === null || $disposition === null || !is_file($ruta)) {
            http_response_code(404);
            exit('PDF no encontrado.');
        }
        if ($accion === 'descargar') {
            doQuery('UPDATE aqlr_libros SET downloads = downloads + 1 WHERE id = ?', [(int) $id]);
        }
        header('Content-Disposition: ' . $disposition);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;

    default:
        libroRespuesta(false, 'accion', null, 'Acción no válida.');
}