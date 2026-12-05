<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=UTF-8');

function paisRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode(['success' => $success, 'tipo' => $tipo, 'data' => $data, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

function paisEsAdmin()
{
    if (!isset($_SESSION['usuario_id'])) return false;
    $consulta = doQuery(
        'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
        [(int) $_SESSION['usuario_id']]
    );
    return $consulta[0] && isset($consulta[1][0])
        && in_array($consulta[1][0]['nombre'], ['Administrador', 'Master'], true);
}

function paisUsuarioActivo()
{
    if (!isset($_SESSION['usuario_id'])) return false;
    $consulta = doQuery(
        'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
        [(int) $_SESSION['usuario_id']]
    );
    return $consulta[0] && isset($consulta[1][0])
        && in_array($consulta[1][0]['nombre'], ['Miembro', 'Restringido', 'Administrador', 'Master'], true);
}

function validarCsrfPais()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        paisRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar';
if ($accion === 'listar') {
    if (!paisUsuarioActivo()) paisRespuesta(false, 'permiso', null, 'Se requiere una cuenta activa.');
    $consulta = doQuery('SELECT id, nombre, alias FROM aqlr_paises ORDER BY nombre ASC');
    paisRespuesta(
        $consulta[0],
        'paises',
        $consulta[0] ? ['items' => $consulta[1]] : null,
        $consulta[0] ? '' : 'No fue posible cargar los países.'
    );
}

if (!paisEsAdmin()) paisRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');

switch ($accion) {
    case 'crear':
    case 'editar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') paisRespuesta(false, 'metodo', null, 'Método no permitido.');
        validarCsrfPais();
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $alias = strtoupper(trim((string) ($_POST['alias'] ?? '')));
        if ($nombre === '' || $alias === '') paisRespuesta(false, 'pais', null, 'Nombre y alias son obligatorios.');
        if ($accion === 'crear') {
            $resultado = doQuery('INSERT INTO aqlr_paises (nombre, alias) VALUES (?, ?)', [$nombre, $alias]);
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) paisRespuesta(false, 'pais', null, 'País no válido.');
            $resultado = doQuery('UPDATE aqlr_paises SET nombre = ?, alias = ? WHERE id = ?', [$nombre, $alias, (int) $id]);
        }
        paisRespuesta($resultado[0], $resultado[0] ? 'pais_guardado' : 'pais', $resultado[0] ? ['id' => $resultado[1][0] ?? null] : null, $resultado[0] ? '' : 'No fue posible guardar el país.');
    case 'eliminar':
        validarCsrfPais();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) paisRespuesta(false, 'pais', null, 'País no válido.');
        $usado = doQuery('SELECT id FROM aqlr_usuarios WHERE pais_id = ? LIMIT 1', [(int) $id]);
        if ($usado[0] && $usado[1]) paisRespuesta(false, 'pais', null, 'El país está en uso.');
        $usado = doQuery('SELECT id FROM aqlr_libros WHERE pais_id = ? LIMIT 1', [(int) $id]);
        if ($usado[0] && $usado[1]) paisRespuesta(false, 'pais', null, 'El país está en uso.');
        $resultado = doQuery('DELETE FROM aqlr_paises WHERE id = ?', [(int) $id]);
        paisRespuesta($resultado[0], 'pais_eliminado', null, $resultado[0] ? '' : 'No fue posible eliminar el país.');
    default:
        paisRespuesta(false, 'accion', null, 'Acción no válida.');
}