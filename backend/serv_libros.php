<?php
function servLibroCarpetaPdf($carpeta)
{
    $carpetasPermitidas = [
        'libros' => dirname(__DIR__) . '/data/libros',
        'solicitudes' => dirname(__DIR__) . '/data/solicitudes'
    ];
    return $carpetasPermitidas[$carpeta] ?? null;
}

function servLibroNombrePdfValido($nombre)
{
    if (!is_string($nombre) || $nombre === '' || basename(str_replace('\\', '/', $nombre)) !== $nombre) {
        return false;
    }
    if (preg_match('/[\x00-\x1F\x7F<>:"|?*]/u', $nombre)
        || substr($nombre, -1) === ' ' || substr($nombre, -1) === '.'
        || strtolower(pathinfo($nombre, PATHINFO_EXTENSION)) !== 'pdf'
        || preg_match('/\A(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(?:\.|$)/i', $nombre)) {
        return false;
    }
    $caracteres = [];
    $cantidad = preg_match_all('/./us', $nombre, $caracteres);
    return $cantidad !== false && $cantidad <= 255;
}

function servLibroValidarPdfSubido($archivo, $maxBytes)
{
    if (!is_array($archivo) || !isset($archivo['error'], $archivo['tmp_name'], $archivo['name'], $archivo['size'])
        || $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return [false, null, 'No fue posible recibir el PDF.'];
    }
    if ((int) $archivo['size'] < 8 || (int) $archivo['size'] > $maxBytes) {
        return [false, null, 'El PDF está vacío o supera el tamaño permitido.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) {
        return [false, null, 'No fue posible validar el tipo del archivo.'];
    }
    $mime = finfo_file($finfo, $archivo['tmp_name']);
    finfo_close($finfo);
    $cabecera = @file_get_contents($archivo['tmp_name'], false, null, 0, 1024);
    if ($mime !== 'application/pdf' || $cabecera === false || strpos($cabecera, '%PDF-') === false) {
        return [false, null, 'El archivo no contiene un PDF válido.'];
    }

    $nombre = str_replace('\\', '/', (string) $archivo['name']);
    $nombre = basename($nombre);
    if (!servLibroNombrePdfValido($nombre)) {
        return [false, null, 'El nombre original del PDF no es válido.'];
    }
    return [true, $nombre, ''];
}

function servLibroCopiarArchivoExclusivo($origen, $destino)
{
    $entrada = @fopen($origen, 'rb');
    if (!$entrada) {
        return false;
    }
    $salida = @fopen($destino, 'x+b');
    if (!$salida) {
        fclose($entrada);
        return false;
    }

    $estado = fstat($entrada);
    $tamano = is_array($estado) && isset($estado['size']) ? $estado['size'] : null;
    $copiados = @stream_copy_to_stream($entrada, $salida);
    $correcto = $tamano !== null && $copiados === $tamano && @fflush($salida);
    $cierreSalida = @fclose($salida);
    $cierreEntrada = @fclose($entrada);
    $correcto = $correcto && $cierreSalida && $cierreEntrada;
    if (!$correcto) {
        @unlink($destino);
    }
    return $correcto;
}

function servLibroGuardarPdfSubido($archivo, $carpeta, $nombreDestino = null, $maxBytes = 52428800)
{
    $rutaCarpeta = servLibroCarpetaPdf($carpeta);
    if ($rutaCarpeta === null) {
        return [false, null, 'La carpeta de destino no está permitida.'];
    }

    [$valido, $nombreOriginal, $error] = servLibroValidarPdfSubido($archivo, $maxBytes);
    if (!$valido) {
        return [false, null, $error];
    }
    $nombre = $nombreDestino === null ? $nombreOriginal : $nombreDestino;
    if (!servLibroNombrePdfValido($nombre)) {
        return [false, null, 'El nombre de destino del PDF no es válido.'];
    }

    $destino = $rutaCarpeta . '/' . $nombre;
    if (file_exists($destino) || is_link($destino)) {
        return [false, null, 'Ya existe un archivo con ese nombre.'];
    }
    if (!servLibroCopiarArchivoExclusivo($archivo['tmp_name'], $destino)) {
        return [false, null, 'No fue posible guardar el PDF.'];
    }
    return [true, $nombre, ''];
}

function servLibroRutaPdf($carpeta, $nombre)
{
    $rutaCarpeta = servLibroCarpetaPdf($carpeta);
    if ($rutaCarpeta === null || !servLibroNombrePdfValido($nombre)) {
        return null;
    }
    $ruta = $rutaCarpeta . '/' . $nombre;
    return is_link($ruta) ? null : $ruta;
}

function servLibroContentDisposition($tipo, $nombre)
{
    if (!in_array($tipo, ['inline', 'attachment'], true) || !servLibroNombrePdfValido($nombre)) {
        return null;
    }
    $fallback = preg_replace('/[^A-Za-z0-9._ -]/u', '_', $nombre);
    return $tipo . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($nombre);
}

function servLibroEliminarPdf($carpeta, $nombre)
{
    $ruta = servLibroRutaPdf($carpeta, $nombre);
    if ($ruta === null) {
        return false;
    }
    return !is_file($ruta) || @unlink($ruta);
}
?>