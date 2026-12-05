<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=UTF-8');

function etiquetaRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode(['success' => $success, 'tipo' => $tipo, 'data' => $data, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

function validarCsrfEtiqueta()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        etiquetaRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

$estado = doQuery(
    'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
    [isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : 0]
);
if (!$estado[0] || !isset($estado[1][0]) || !in_array($estado[1][0]['nombre'], ['Administrador', 'Master'], true)) {
    etiquetaRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';
switch ($accion) {
    case 'listar':
        $consulta = doQuery('SELECT id, nombre, alias, description FROM aqlr_etiquetas ORDER BY nombre ASC');
        etiquetaRespuesta(true, 'etiquetas', ['items' => $consulta[0] ? $consulta[1] : []], '');
    case 'crear':
    case 'editar':
        validarCsrfEtiqueta();
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $alias = trim((string) ($_POST['alias'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($nombre === '' || $alias === '') etiquetaRespuesta(false, 'etiqueta', null, 'Nombre y alias son obligatorios.');
        if ($accion === 'crear') {
            $resultado = doQuery('INSERT INTO aqlr_etiquetas (nombre, alias, description) VALUES (?, ?, ?)', [$nombre, $alias, $description ?: null]);
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) etiquetaRespuesta(false, 'etiqueta', null, 'Etiqueta no válida.');
            $resultado = doQuery('UPDATE aqlr_etiquetas SET nombre = ?, alias = ?, description = ? WHERE id = ?', [$nombre, $alias, $description ?: null, (int) $id]);
        }
        etiquetaRespuesta($resultado[0], 'etiqueta_guardada', $resultado[0] ? ['id' => $resultado[1][0] ?? null] : null, $resultado[0] ? '' : 'No fue posible guardar la etiqueta.');
    case 'eliminar':
        validarCsrfEtiqueta();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $usado = doQuery('SELECT id FROM aqlr_etiquetas_libros WHERE etiqueta_id = ? LIMIT 1', [(int) $id]);
        if ($usado[0] && $usado[1]) etiquetaRespuesta(false, 'etiqueta', null, 'La etiqueta está en uso.');
        $resultado = doQuery('DELETE FROM aqlr_etiquetas WHERE id = ?', [(int) $id]);
        etiquetaRespuesta($resultado[0], 'etiqueta_eliminada', null, $resultado[0] ? '' : 'No fue posible eliminar la etiqueta.');
    default:
        etiquetaRespuesta(false, 'accion', null, 'Acción no válida.');
}