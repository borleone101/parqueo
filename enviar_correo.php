<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer.php';
require 'SMTP.php';
require 'Exception.php';
require 'config.php'; // Asegúrate de tener $conn aquí con conexión MySQLi

function enviarCorreoVerificacion($correo, $token, $nombre = "Usuario") {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'juanrevollo001@gmail.com';
        $mail->Password = 'ezlm lfql rehv swqc'; // ⚠️ Usar variables de entorno en producción
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('juanrevollo001@gmail.com', 'MiParqueo');
        $mail->addAddress($correo, $nombre);
        $mail->isHTML(true);
        $mail->Subject = 'Verifica tu cuenta en MiParqueo';

        $link = "https://33ff58c65d72.ngrok-free.app/parqueo/verificar.php?token=$token";

        $mail->Body = "
        <div style='font-family: Arial, sans-serif; background: #f9f9f9; padding: 30px; border-radius: 8px; color: #333;'>
            <img src='https://res.cloudinary.com/dv6d41ect/image/upload/v1755971336/parqueo_pihj5m.jpg' alt='MiParqueo Logo' style='max-width: 150px; display:block; margin: 0 auto 20px;' />
            <h2 style='text-align:center; color: #2c3e50;'>¡Hola, $nombre!</h2>
            <p style='text-align:center;'>Gracias por registrarte en <strong>MiParqueo</strong>. Para activar tu cuenta, haz clic en el siguiente botón:</p>
            <p style='text-align: center; margin: 30px 0;'>
                <a href='$link' style='background: #27ae60; color: #fff; padding: 12px 24px; border-radius: 6px; text-decoration: none;'>Verificar cuenta</a>
            </p>
            <p style='text-align:center;'>Si tú no creaste esta cuenta, simplemente ignora este mensaje.</p>
        </div>";
        
        $mail->send();
    } catch (Exception $e) {
        error_log("Error al enviar correo de verificación: " . $mail->ErrorInfo);
    }
}

function enviarCorreoRecuperacion($correo, $token, $nombre = "Usuario") {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'juanrevollo001@gmail.com';
        $mail->Password = 'ezlm lfql rehv swqc';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('juanrevollo001@gmail.com', 'MiParqueo');
        $mail->addAddress($correo, $nombre);
        $mail->isHTML(true);
        $mail->Subject = 'Recupera tu password - MiParqueo';

        $link = "https://33ff58c65d72.ngrok-free.app/parqueo/reset.php?token=$token";

        $mail->Body = "
        <div style='font-family: Arial, sans-serif; background: #f2f2f2; padding: 30px; border-radius: 8px; color: #333;'>
            <img src='https://revistabyte.es/wp-content/uploads/2019/09/como-recuperar-archivos-eliminados-o-perdidos-con-easeus-software.jpg' alt='Recuperar contraseña' style='max-width: 100%; border-radius: 6px; margin-bottom: 20px;' />
            <h2 style='color: #e67e22;'>Recupera tu contraseña</h2>
            <p>Hola <strong>$nombre</strong>, hemos recibido una solicitud para restablecer tu contraseña.</p>
            <p>Haz clic en el siguiente botón para crear una nueva contraseña segura:</p>
            <p style='text-align: center; margin: 25px 0;'>
                <a href='$link' style='background: #e67e22; color: white; padding: 12px 24px; border-radius: 6px; text-decoration: none;'>Restablecer contraseña</a>
            </p>
            <p>Si no solicitaste este cambio, puedes ignorar este mensaje sin problemas.</p>
            <hr>
            <small>© " . date('Y') . " MiParqueo. Todos los derechos reservados.</small>
        </div>";
        
        $mail->send();
    } catch (Exception $e) {
        error_log("Error al enviar correo de recuperación: " . $mail->ErrorInfo);
    }
}
?>
