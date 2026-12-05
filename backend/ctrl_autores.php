<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=UTF-8');

function autorRespuesta($success, $tipo, $data, $error = '')
{
    echo json_encode(['success' => $success, 'tipo' => $tipo, 'data' => $data, 'error' => $error], JSON_UNESCAPED_UNICODE);
    exit;
}

function validarCsrfAutor()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        autorRespuesta(false, 'csrf', null, 'La solicitud no pudo ser validada.');
    }
}

$estado = doQuery(
    'SELECT e.nombre FROM aqlr_usuarios u JOIN aqlr_estados e ON e.id = u.estado_id WHERE u.id = ?',
    [isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : 0]
);
if (!$estado[0] || !isset($estado[1][0]) || !in_array($estado[1][0]['nombre'], ['Administrador', 'Master'], true)) {
    autorRespuesta(false, 'permiso', null, 'Se requieren permisos administrativos.');
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'buscar';
switch ($accion) {
    case 'buscar':
        $nombre = trim((string) ($_GET['nombre'] ?? ''));
        $cursor = filter_var($_GET['cursor'] ?? null, FILTER_VALIDATE_INT);
        $cursor = $cursor ? (int) $cursor : 0;
        $sql = 'SELECT id, nombre, nacimiento, genero_id FROM aqlr_autors';
        $valores = [];
        if ($nombre !== '') {
            $sql .= ' WHERE nombre LIKE ?';
            $valores[] = '%' . $nombre . '%';
        }
        if ($cursor > 0) {
            $sql .= ($nombre !== '' ? ' AND' : ' WHERE') . ' id > ?';
            $valores[] = $cursor;
        }
        $sql .= ' ORDER BY nombre ASC, id ASC LIMIT 21';
        $consulta = doQuery($sql, $valores);
        $items = $consulta[0] ? $consulta[1] : [];
        $tieneMas = count($items) > 20;
        if ($tieneMas) array_pop($items);
        autorRespuesta(true, 'autores', ['items' => $items, 'cursor' => $tieneMas ? end($items)['id'] : null, 'tiene_mas' => $tieneMas], '');
    case 'crear':
    case 'editar':
        validarCsrfAutor();
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $nacimiento = trim((string) ($_POST['nacimiento'] ?? ''));
        $genero = filter_var($_POST['genero_id'] ?? null, FILTER_VALIDATE_INT);
        if ($nombre === '' || !$genero) autorRespuesta(false, 'autor', null, 'Nombre y género son obligatorios.');
        if ($accion === 'crear') {
            $resultado = doQuery('INSERT INTO aqlr_autors (nombre, nacimiento, genero_id) VALUES (?, ?, ?)', [$nombre, $nacimiento ?: null, (int) $genero]);
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) autorRespuesta(false, 'autor', null, 'Autor no válido.');
            $resultado = doQuery('UPDATE aqlr_autors SET nombre = ?, nacimiento = ?, genero_id = ? WHERE id = ?', [$nombre, $nacimiento ?: null, (int) $genero, (int) $id]);
        }
        autorRespuesta($resultado[0], 'autor_guardado', $resultado[0] ? ['id' => $resultado[1][0] ?? null] : null, $resultado[0] ? '' : 'No fue posible guardar el autor.');
    case 'eliminar':
        validarCsrfAutor();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $usado = doQuery('SELECT id FROM aqlr_libros WHERE autor_id = ? LIMIT 1', [(int) $id]);
        if ($usado[0] && $usado[1]) autorRespuesta(false, 'autor', null, 'El autor está asociado a libros.');
        $resultado = doQuery('DELETE FROM aqlr_autors WHERE id = ?', [(int) $id]);
        autorRespuesta($resultado[0], 'autor_eliminado', null, $resultado[0] ? '' : 'No fue posible eliminar el autor.');
    default:
        autorRespuesta(false, 'accion', null, 'Acción no válida.');
}