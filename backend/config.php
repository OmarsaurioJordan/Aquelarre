<?php
// constantes de la DB
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'aqlr_db';

// conexion a la DB
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $password);
    $pdo -> setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}
catch (PDOException $e) {
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
        "success" => false,
        "tipo" => "",
        "data" => null,
        "error" => "fallo al hacer conexión"
    ]);
    exit;
}

// funcion general para consultas SQL
function doQuery($sql="", $values=[]) {
    // doQuery("SELECT id FROM gente WHERE nombre=? AND edad=?", [$nombre, $edad]);
    // return [exito:bool, data:[]]
    // si es INSERT devuelve data:[id]
    // si es UPDATE devuelve data:[num_updateados]
    global $pdo;
    $stmt = $pdo -> prepare($sql);
    try {
        if ($stmt -> execute($values)) {
            $tipo = strtoupper(strtok(trim($sql), " "));
            switch ($tipo) {
                case "SELECT":
                    return [true, $stmt -> fetchAll(PDO::FETCH_ASSOC)];
                case "INSERT":
                    return [true, [$pdo->lastInsertId()]];
                case "UPDATE":
                    return [true, [$stmt->rowCount()]];
                default:
                    return [true, []];
            }
        }
        else {
            return [false, []];
        }
    }
    catch (PDOException $e) {
        return [false, []];
    }
}

// para obtener la lista de cosas de una tabla con id,nombre,atrib_ext
function getList($tabla="", $atrib_ext="") {
    if ($atrib_ext === "") {
        return doQuery("SELECT id, nombre FROM $tabla");
    }
    else {
        return doQuery("SELECT id, nombre, $atrib_ext FROM $tabla");
    }
    return [false, []];
}

function new_token() {
    return bin2hex(random_bytes(32));
}

function new_clave() {
    $chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
    $clave = "";
    for ($i = 0; $i < 6; $i++) {
        $clave .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $clave;
}

?>
