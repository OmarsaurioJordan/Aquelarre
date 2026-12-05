<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// constantes de mensajeria SMTP
$usuarioMail = "ojorcio@omwekiatl.xyz";
$usuarioMailPassword = "";
$usuarioMailPort = 587;
$usuarioMailHost = "smtp.hostinger.com";
$isDebug = true; // para pruebas sin mail, ej: en XAMPP
$dominios = [ // dominios validos para crear una cuenta
    "gmail.com",
    "hotmail.com",
    "outlook.com",
    "yahoo.com",
    "live.com",
    "icloud.com",
    "aol.com",
    "msn.com"
];

// cuerpo del mensaje de registro, los $$$ seran la clave
$mensaje = "Hola, este email proviene de:\n\n".
            "https://omwekiatl.xyz/Aquelarre".
            "\n\nUna página web piloto interactiva para el Aquelarre ".
            "con funciónes informativas y con enfoque en la biblioteca\n\n".
            "su contraseña: $".
            "\n\nSi tiene inquietudes, comuníquese a: email@algo.com";

// para verificar si el correo pertenece a algun dominio valido
function dominioValido($miMail="") {
    global $dominios, $isDebug;
    if ($isDebug) return true;
    $partes = explode("@", $miMail);
    if (count($partes) != 2) return false;
    return in_array($partes[1], $dominios);
}

function emailDebugLocalActivo() {
    global $isDebug;
    return $isDebug && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

// sistema sencillo de envio de mail, depende del hosting
function sendClave($mail_to="", $clave="") {
    global $usuarioMail, $mensaje, $isDebug, $usuarioMailPassword, $usuarioMailHost, $usuarioMailPort;

    if ($isDebug) {
        return emailDebugLocalActivo() ? [true, $clave] : [false, 'debug_local_only'];
    }

    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        return [false, 'mailer_unavailable'];
    }
    require_once $autoload;
    if (!class_exists(PHPMailer::class)) return [false, 'mailer_unavailable'];

    $msj = str_replace("$", $clave, $mensaje);

    $mail = new PHPMailer(true);
    try {
        // SMTP Hostinger
        $mail->isSMTP();
        $mail->Host = $usuarioMailHost;
        $mail->SMTPAuth = true;
        $mail->Username = $usuarioMail;
        $mail->Password = $usuarioMailPassword;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $usuarioMailPort;

        // Remitente
        $mail->setFrom($usuarioMail, 'Aquelarre');
        // Destinatario
        $mail->addAddress($mail_to);
        // Mensaje
        $mail->Subject = 'Aquelarre';
        $mail->isHTML(false);
        $mail->Body = $msj;
        $mail->send();
        return [true, "email_to: " . $mail_to];
    }
    catch (Exception $e) {
        return [false, "email_error: " . $mail->ErrorInfo];
    }
}
?>
