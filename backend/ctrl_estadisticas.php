<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/serv_libros.php';

function estadisticaRespuesta($success, $tipo, $data, $error = '', $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, private');
    echo json_encode([
        'success' => $success,
        'tipo' => $tipo,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function estadisticaNumero($sql, $valores = [])
{
    $resultado = doQuery($sql, $valores);
    if (!$resultado[0] || !isset($resultado[1][0]['valor'])) {
        estadisticaRespuesta(false, 'estadisticas', null, 'No fue posible calcular las estadísticas.', 500);
    }
    return (int) $resultado[1][0]['valor'];
}

function estadisticaFechaFiltro($valor, $final = false)
{
    if ($valor === '') {
        return null;
    }
    if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $valor)) {
        return false;
    }

    $zona = new DateTimeZone('America/Bogota');
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor, $zona);
    $errores = DateTimeImmutable::getLastErrors();
    if (!$fecha || ($errores && ($errores['warning_count'] || $errores['error_count']))
        || $fecha->format('Y-m-d') !== $valor) {
        return false;
    }
    if ($final) {
        $fecha = $fecha->modify('+1 day');
    }
    return $fecha->format('Y-m-d H:i:s');
}

function estadisticaParametroTexto($nombre)
{
    $valor = $_GET[$nombre] ?? '';
    return is_scalar($valor) ? trim((string) $valor) : false;
}

function estadisticaValorCsv($valor)
{
    if ($valor === null) {
        return '';
    }
    $valor = (string) $valor;
    if (preg_match('/\A[\x00-\x20]*[=+\-@]/', $valor)) {
        return "'" . $valor;
    }
    return $valor;
}

function estadisticaAgregarCsv($zip, $nombre, $encabezados, $sql)
{
    $consulta = doQuery($sql);
    if (!$consulta[0]) {
        throw new RuntimeException('No fue posible consultar los datos CSV.');
    }

    $flujo = fopen('php://temp', 'w+b');
    if (!$flujo) {
        throw new RuntimeException('No fue posible crear el CSV temporal.');
    }

    try {
        if (fwrite($flujo, "\xEF\xBB\xBF") === false
            || fputcsv($flujo, $encabezados, ',', '"', '') === false) {
            throw new RuntimeException('No fue posible escribir el encabezado CSV.');
        }
        foreach ($consulta[1] as $fila) {
            $fila = array_map('estadisticaValorCsv', array_values($fila));
            if (fputcsv($flujo, $fila, ',', '"', '') === false) {
                throw new RuntimeException('No fue posible escribir un registro CSV.');
            }
        }
        rewind($flujo);
        $contenido = stream_get_contents($flujo);
        if ($contenido === false || !$zip->addFromString($nombre, $contenido)) {
            throw new RuntimeException('No fue posible agregar el CSV al archivo ZIP.');
        }
    } finally {
        fclose($flujo);
    }
}

function estadisticaEnviarZip($nombre, $agregarContenido)
{
    if (!class_exists('ZipArchive') || !preg_match('/\A[a-z0-9._-]+\.zip\z/', $nombre)) {
        estadisticaRespuesta(false, 'exportacion', null, 'La exportación ZIP no está disponible.', 500);
    }

    $rutaTemporal = tempnam(sys_get_temp_dir(), 'aqlr-export-');
    if ($rutaTemporal === false) {
        estadisticaRespuesta(false, 'exportacion', null, 'No fue posible preparar la descarga.', 500);
    }
    $zip = new ZipArchive();
    if ($zip->open($rutaTemporal, ZipArchive::OVERWRITE) !== true) {
        @unlink($rutaTemporal);
        estadisticaRespuesta(false, 'exportacion', null, 'No fue posible preparar la descarga.', 500);
    }

    try {
        $agregarContenido($zip);
        if (!$zip->close()) {
            throw new RuntimeException('No fue posible finalizar el archivo ZIP.');
        }
    } catch (Throwable $error) {
        $zip->close();
        @unlink($rutaTemporal);
        error_log('Unable to build Aquelarre export archive: ' . $error->getMessage());
        estadisticaRespuesta(false, 'exportacion', null, 'No fue posible completar la exportación.', 500);
    }

    $tamano = filesize($rutaTemporal);
    if ($tamano === false) {
        @unlink($rutaTemporal);
        estadisticaRespuesta(false, 'exportacion', null, 'No fue posible preparar la descarga.', 500);
    }

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . $tamano);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, private');
    ignore_user_abort(true);
    if (readfile($rutaTemporal) === false) {
        error_log('Unable to stream Aquelarre export archive.');
    }
    @unlink($rutaTemporal);
    exit;
}

$estado = doQuery(
    'SELECT e.nombre
     FROM aqlr_usuarios u
     JOIN aqlr_estados e ON e.id = u.estado_id
     WHERE u.id = ?',
    [isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : 0]
);
if (!$estado[0]) {
    estadisticaRespuesta(false, 'permiso', null, 'No fue posible validar los permisos.', 500);
}
if (!isset($estado[1][0]) || !in_array($estado[1][0]['nombre'], ['Administrador', 'Master'], true)) {
    estadisticaRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.', 403);
}

$accion = $_GET['accion'] ?? 'estadisticas';

if ($accion === 'backup_libros') {
    $libros = doQuery('SELECT filename FROM aqlr_libros ORDER BY id ASC');
    if (!$libros[0]) {
        estadisticaRespuesta(false, 'exportacion', null, 'No fue posible consultar los libros.', 500);
    }
    estadisticaEnviarZip('libros-aquelarre.zip', function ($zip) use ($libros) {
        foreach ($libros[1] as $libro) {
            $filename = (string) $libro['filename'];
            $ruta = servLibroRutaPdf('libros', $filename);
            if ($ruta === null || !is_file($ruta) || !$zip->addFile($ruta, $filename)) {
                throw new RuntimeException('Un PDF oficial no está disponible para el respaldo.');
            }
        }
    });
}

if ($accion === 'csv_zip') {
    estadisticaEnviarZip('datos-aquelarre.zip', function ($zip) {
        estadisticaAgregarCsv(
            $zip,
            'libros.csv',
            ['id', 'filename', 'nombre', 'autor', 'idioma', 'pais', 'publicado', 'description',
                'is_activo', 'vistas', 'downloads', 'calificacion', 'etiquetas', 'usuario_id',
                'actualiza', 'registro'],
            "SELECT l.id AS libro_id, l.filename AS filename, l.nombre AS nombre,
                    a.nombre AS autor, i.nombre AS idioma, p.nombre AS pais,
                    l.publicado AS publicado, l.description AS description,
                    l.is_activo AS is_activo, l.vistas AS vistas, l.downloads AS downloads,
                    l.calificacion AS calificacion,
                    (SELECT GROUP_CONCAT(DISTINCT e.nombre ORDER BY e.nombre SEPARATOR ';')
                     FROM aqlr_etiquetas_libros el
                     JOIN aqlr_etiquetas e ON e.id = el.etiqueta_id
                     WHERE el.libro_id = l.id) AS etiquetas,
                    l.usuario_id AS usuario_id, l.actualiza AS actualiza, l.registro AS registro
             FROM aqlr_libros l
             LEFT JOIN aqlr_autors a ON a.id = l.autor_id
             LEFT JOIN aqlr_idiomas i ON i.id = l.idioma_id
             LEFT JOIN aqlr_paises p ON p.id = l.pais_id
             ORDER BY l.id"
        );
        estadisticaAgregarCsv(
            $zip,
            'usuarios.csv',
            ['id', 'alias', 'genero', 'pais', 'filename', 'zodiaco', 'description', 'link',
                'is_visible', 'estado', 'actividad'],
            "SELECT u.id AS id, u.alias AS alias,
                    CASE WHEN u.is_visible = 1 THEN g.nombre ELSE NULL END AS genero,
                    CASE WHEN u.is_visible = 1 THEN p.nombre ELSE NULL END AS pais,
                    u.filename AS filename,
                    CASE WHEN u.is_visible = 1 THEN u.zodiaco ELSE NULL END AS zodiaco,
                    CASE WHEN u.is_visible = 1 THEN u.description ELSE NULL END AS description,
                    CASE WHEN u.is_visible = 1 THEN u.link ELSE NULL END AS link,
                    u.is_visible AS is_visible, e.nombre AS estado,
                    CASE WHEN u.is_visible = 1 THEN u.actividad ELSE NULL END AS actividad
             FROM aqlr_usuarios u
             JOIN aqlr_generos g ON g.id = u.genero_id
             JOIN aqlr_paises p ON p.id = u.pais_id
             JOIN aqlr_estados e ON e.id = u.estado_id
             ORDER BY u.id"
        );
        estadisticaAgregarCsv(
            $zip,
            'eventos.csv',
            ['id', 'nombre', 'description', 'cuando', 'donde', 'usuario_id', 'etiqueta_id',
                'responsable_id', 'libro_id', 'link', 'costo', 'filename', 'is_solofile',
                'is_activo', 'aforo'],
            'SELECT id AS id, nombre AS nombre, description AS description, cuando AS cuando,
                    donde AS donde, usuario_id AS usuario_id, etiqueta_id AS etiqueta_id,
                    responsable_id AS responsable_id, libro_id AS libro_id, link AS link,
                    costo AS costo, filename AS filename, is_solofile AS is_solofile,
                    is_activo AS is_activo, aforo AS aforo
             FROM aqlr_eventos
             ORDER BY id'
        );
    });
}

if ($accion === 'auditorias') {
    $usuarioIdRaw = estadisticaParametroTexto('usuario_id');
    $usuarioId = $usuarioIdRaw === '' ? null : filter_var($usuarioIdRaw, FILTER_VALIDATE_INT);
    $cursorRaw = estadisticaParametroTexto('cursor');
    $cursor = $cursorRaw === '' ? 0 : filter_var($cursorRaw, FILTER_VALIDATE_INT);
    $tipo = estadisticaParametroTexto('tipo');
    $desdeRaw = estadisticaParametroTexto('desde');
    $hastaRaw = estadisticaParametroTexto('hasta');
    $desde = $desdeRaw === false ? false : estadisticaFechaFiltro($desdeRaw);
    $hasta = $hastaRaw === false ? false : estadisticaFechaFiltro($hastaRaw, true);
    if ($usuarioIdRaw === false || $cursorRaw === false || $tipo === false
        || $desdeRaw === false || $hastaRaw === false
        || ($usuarioIdRaw !== '' && ($usuarioId === false || $usuarioId < 1))
        || ($cursorRaw !== '' && ($cursor === false || $cursor < 1))
        || $desde === false || $hasta === false || strlen($tipo) > 200
        || ($desde !== null && $hasta !== null && $desde >= $hasta)) {
        estadisticaRespuesta(false, 'auditorias', null, 'Los filtros de auditoría no son válidos.', 400);
    }

    $sql = 'SELECT a.id, a.usuario_id, u.alias AS usuario, a.accion, a.registro
            FROM aqlr_auditorias a
            JOIN aqlr_usuarios u ON u.id = a.usuario_id
            WHERE 1=1';
    $valores = [];
    if ($usuarioId !== null) {
        $sql .= ' AND a.usuario_id = ?';
        $valores[] = (int) $usuarioId;
    }
    if ($desde !== null) {
        $sql .= ' AND a.registro >= ?';
        $valores[] = $desde;
    }
    if ($hasta !== null) {
        $sql .= ' AND a.registro < ?';
        $valores[] = $hasta;
    }
    if ($tipo !== '') {
        $sql .= ' AND a.accion LIKE ?';
        $valores[] = '%' . $tipo . '%';
    }
    if ($cursor > 0) {
        $sql .= ' AND a.id < ?';
        $valores[] = (int) $cursor;
    }
    $sql .= ' ORDER BY a.id DESC LIMIT 21';
    $consulta = doQuery($sql, $valores);
    if (!$consulta[0]) {
        estadisticaRespuesta(false, 'auditorias', null, 'No fue posible consultar las auditorías.', 500);
    }
    $items = $consulta[1];
    $tieneMas = count($items) > 20;
    if ($tieneMas) {
        array_pop($items);
    }
    $nuevoCursor = $items ? (int) end($items)['id'] : null;
    $administradores = doQuery(
        'SELECT DISTINCT u.id, u.alias
         FROM aqlr_auditorias a
         JOIN aqlr_usuarios u ON u.id = a.usuario_id
         ORDER BY u.alias'
    );
    if (!$administradores[0]) {
        estadisticaRespuesta(false, 'auditorias', null, 'No fue posible cargar los filtros de auditoría.', 500);
    }
    estadisticaRespuesta(true, 'auditorias', [
        'items' => $items,
        'cursor' => $tieneMas ? $nuevoCursor : null,
        'tiene_mas' => $tieneMas,
        'administradores' => $administradores[1]
    ]);
}

if ($accion === 'libros_catalogo') {
    $tipo = estadisticaParametroTexto('tipo');
    $idRaw = estadisticaParametroTexto('id');
    $id = $idRaw === false ? false : filter_var($idRaw, FILTER_VALIDATE_INT);
    $catalogos = [
        'etiqueta' => [
            'tabla' => 'aqlr_etiquetas',
            'sql' => 'SELECT COUNT(DISTINCT l.id) AS valor
                      FROM aqlr_libros l
                      JOIN aqlr_etiquetas_libros el ON el.libro_id = l.id
                      WHERE l.is_activo = 1 AND el.etiqueta_id = ?'
        ],
        'idioma' => [
            'tabla' => 'aqlr_idiomas',
            'sql' => 'SELECT COUNT(*) AS valor
                      FROM aqlr_libros WHERE is_activo = 1 AND idioma_id = ?'
        ],
        'pais' => [
            'tabla' => 'aqlr_paises',
            'sql' => 'SELECT COUNT(*) AS valor
                      FROM aqlr_libros WHERE is_activo = 1 AND pais_id = ?'
        ],
        'autor' => [
            'tabla' => 'aqlr_autors',
            'sql' => 'SELECT COUNT(*) AS valor
                      FROM aqlr_libros WHERE is_activo = 1 AND autor_id = ?'
        ]
    ];
    if ($tipo === false || !isset($catalogos[$tipo]) || $id === false || $id < 1) {
        estadisticaRespuesta(false, 'catalogo', null, 'El catálogo seleccionado no es válido.', 400);
    }
    $catalogo = $catalogos[$tipo];
    $existe = doQuery('SELECT id FROM ' . $catalogo['tabla'] . ' WHERE id = ?', [(int) $id]);
    if (!$existe[0]) {
        estadisticaRespuesta(false, 'catalogo', null, 'No fue posible validar el catálogo.', 500);
    }
    if (!isset($existe[1][0])) {
        estadisticaRespuesta(false, 'catalogo', null, 'El registro seleccionado no existe.', 404);
    }
    $cantidad = estadisticaNumero($catalogo['sql'], [(int) $id]);
    estadisticaRespuesta(true, 'libros_catalogo', [
        'tipo' => $tipo,
        'id' => (int) $id,
        'valor' => $cantidad
    ]);
}

if ($accion !== 'estadisticas') {
    estadisticaRespuesta(false, 'accion', null, 'Acción no válida.', 400);
}

$estadosActivos = ['Miembro', 'Restringido', 'Administrador', 'Master'];
$estadosNoAdministrativos = ['Miembro', 'Restringido'];
$marcadoresActivos = implode(', ', array_fill(0, count($estadosActivos), '?'));
$marcadoresNoAdministrativos = implode(', ', array_fill(0, count($estadosNoAdministrativos), '?'));
$ahora = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
$fin = $ahora->format('Y-m-d H:i:s');
$diasActividad = [
    ['Usuarios activos durante el último día', $ahora->sub(new DateInterval('P1D'))],
    ['Usuarios activos durante la última semana', $ahora->sub(new DateInterval('P7D'))],
    ['Usuarios activos durante el último mes', $ahora->sub(new DateInterval('P30D'))]
];

$consultas = [
    ['Eventos totales', 'SELECT COUNT(*) AS valor FROM aqlr_eventos', []],
    ['Eventos activos', 'SELECT COUNT(*) AS valor FROM aqlr_eventos WHERE is_activo = 1', []],
    ['Usuarios totales', 'SELECT COUNT(*) AS valor FROM aqlr_usuarios', []],
    ['Usuarios activos',
        'SELECT COUNT(*) AS valor
         FROM aqlr_usuarios u
         JOIN aqlr_estados e ON e.id = u.estado_id
         WHERE e.nombre IN (' . $marcadoresActivos . ')',
        $estadosActivos
    ],
    ['Usuarios administradores activos',
        "SELECT COUNT(*) AS valor
         FROM aqlr_usuarios u
         JOIN aqlr_estados e ON e.id = u.estado_id
         WHERE e.nombre IN ('Administrador', 'Master')",
        []
    ],
    ['Usuarios no administradores activos',
        'SELECT COUNT(*) AS valor
         FROM aqlr_usuarios u
         JOIN aqlr_estados e ON e.id = u.estado_id
         WHERE e.nombre IN (' . $marcadoresNoAdministrativos . ')',
        $estadosNoAdministrativos
    ],
    ['Libros activos', 'SELECT COUNT(*) AS valor FROM aqlr_libros WHERE is_activo = 1', []],
    ['Vistas de libros activos', 'SELECT COALESCE(SUM(vistas), 0) AS valor FROM aqlr_libros WHERE is_activo = 1', []],
    ['Descargas de libros activos', 'SELECT COALESCE(SUM(downloads), 0) AS valor FROM aqlr_libros WHERE is_activo = 1', []],
    ['Asistencias confirmadas',
        "SELECT COUNT(*) AS valor
         FROM aqlr_usuarios_eventos ue
         JOIN aqlr_asistencias a ON a.id = ue.asistencia_id
         WHERE a.nombre IN ('Estoy ahí', 'En camino', 'Yo iré')",
        []
    ],
    ['Asistencias confirmadas en eventos activos',
        "SELECT COUNT(*) AS valor
         FROM aqlr_usuarios_eventos ue
         JOIN aqlr_asistencias a ON a.id = ue.asistencia_id
         JOIN aqlr_eventos ev ON ev.id = ue.evento_id AND ev.is_activo = 1
         WHERE a.nombre IN ('Estoy ahí', 'En camino', 'Yo iré')",
        []
    ],
    ['Comentarios de libros',
        "SELECT COUNT(*) AS valor
         FROM aqlr_usuarios_libros
         WHERE comentario IS NOT NULL AND comentario <> ''",
        []
    ],
    ['Comentarios de eventos',
        "SELECT COUNT(*) AS valor
         FROM aqlr_usuarios_eventos
         WHERE comentario IS NOT NULL AND comentario <> ''",
        []
    ],
    ['Solicitudes totales', 'SELECT COUNT(*) AS valor FROM aqlr_solicitudes', []],
    ['Solicitudes vigentes', 'SELECT COUNT(*) AS valor FROM aqlr_solicitudes WHERE atendedor_id IS NULL', []]
];

$items = [];
foreach ($consultas as $consulta) {
    $items[] = [
        'nombre' => $consulta[0],
        'valor' => estadisticaNumero($consulta[1], $consulta[2])
    ];
}

foreach ($diasActividad as $actividad) {
    $items[] = [
        'nombre' => $actividad[0],
        'valor' => estadisticaNumero(
            'SELECT COUNT(*) AS valor
             FROM aqlr_usuarios u
             JOIN aqlr_estados e ON e.id = u.estado_id
             WHERE e.nombre IN (' . $marcadoresActivos . ')
               AND u.actividad >= ? AND u.actividad <= ?',
            array_merge($estadosActivos, [$actividad[1]->format('Y-m-d H:i:s'), $fin])
        )
    ];
}

$generos = doQuery(
    'SELECT g.nombre, COUNT(u.id) AS valor
     FROM aqlr_generos g
     LEFT JOIN aqlr_usuarios u
       ON u.genero_id = g.id
      AND u.estado_id IN (
          SELECT e.id FROM aqlr_estados e WHERE e.nombre IN (?, ?)
      )
     GROUP BY g.id, g.nombre
     ORDER BY g.nombre',
    $estadosNoAdministrativos
);
if (!$generos[0]) {
    estadisticaRespuesta(false, 'estadisticas', null, 'No fue posible calcular la distribución por género.', 500);
}
$distribucionGenero = array_map(function ($fila) {
    return ['nombre' => $fila['nombre'], 'valor' => (int) $fila['valor']];
}, $generos[1]);

estadisticaRespuesta(true, 'estadisticas', [
    'items' => $items,
    'distribucion_genero' => $distribucionGenero
]);
