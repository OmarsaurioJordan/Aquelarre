<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=UTF-8');

function idiomaRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode(['success' => $success, 'tipo' => $tipo, 'data' => $data, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

function validarCsrfIdioma()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        idiomaRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

$consultaEstado = doQuery(
    'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
    [isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : 0]
);
if (!$consultaEstado[0] || !isset($consultaEstado[1][0]) || !in_array($consultaEstado[1][0]['nombre'], ['Administrador', 'Master'], true)) {
    idiomaRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';
switch ($accion) {
    case 'listar':
        $consulta = doQuery('SELECT id, nombre, alias FROM aqlr_idiomas ORDER BY nombre ASC');
        idiomaRespuesta(true, 'idiomas', ['items' => $consulta[0] ? $consulta[1] : []], '');
    case 'crear':
    case 'editar':
        validarCsrfIdioma();
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $alias = strtoupper(trim((string) ($_POST['alias'] ?? '')));
        if ($nombre === '' || $alias === '') idiomaRespuesta(false, 'idioma', null, 'Nombre y alias son obligatorios.');
        if ($accion === 'crear') {
            $resultado = doQuery('INSERT INTO aqlr_idiomas (nombre, alias) VALUES (?, ?)', [$nombre, $alias]);
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) idiomaRespuesta(false, 'idioma', null, 'Idioma no válido.');
            $resultado = doQuery('UPDATE aqlr_idiomas SET nombre = ?, alias = ? WHERE id = ?', [$nombre, $alias, (int) $id]);
        }
        idiomaRespuesta($resultado[0], 'idioma_guardado', $resultado[0] ? ['id' => $resultado[1][0] ?? null] : null, $resultado[0] ? '' : 'No fue posible guardar el idioma.');
    case 'eliminar':
        validarCsrfIdioma();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $usado = doQuery('SELECT id FROM aqlr_libros WHERE idioma_id = ? LIMIT 1', [(int) $id]);
        if ($usado[0] && $usado[1]) idiomaRespuesta(false, 'idioma', null, 'El idioma está en uso.');
        $resultado = doQuery('DELETE FROM aqlr_idiomas WHERE id = ?', [(int) $id]);
        idiomaRespuesta($resultado[0], 'idioma_eliminado', null, $resultado[0] ? '' : 'No fue posible eliminar el idioma.');
    default:
        idiomaRespuesta(false, 'accion', null, 'Acción no válida.');
}