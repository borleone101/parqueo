<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer.php';
require 'SMTP.php';
require 'Exception.php';
require 'db.php';

// Verificación de cuenta
function enviarCorreoVerificacion($correo, $token) {
    global $conn;

    $nombre = "Usuario";
    $stmt = $conn->prepare("SELECT nombre FROM usuarios WHERE correo = ?");
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $stmt->bind_result($nombreDB);
    if ($stmt->fetch()) {
        $nombre = htmlspecialchars($nombreDB);
    }
    $stmt->close();

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'juanrevollo001@gmail.com';
        $mail->Password = 'ezlm lfql rehv swqc'; // ⚠️ Usa una variable segura en producción
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('juanrevollo001@gmail.com', 'TuApp');
        $mail->addAddress($correo);
        $mail->isHTML(true);
        $mail->Subject = 'Verifica tu cuenta en TuApp';

        $link = "http://juanrevollo.wuaze.com/verificar.php?token=$token";

        $mail->Body = "
        <div style='font-family: Roboto, Arial, sans-serif; background: #ffffff; padding: 30px; border-radius: 12px; max-width: 600px; margin: auto; color: #202124; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: 1px solid #e0e0e0;'>
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='https://play-lh.googleusercontent.com/jJcG1BSbvKaklFFl0M77DIut9BfNY90NBg0uxVFqkxQNcre_LX5vMOOUIyRWL-u69X4p' alt='Bienvenida TuApp' style='width: 100%; max-width: 200px; border-radius: 8px;'>
            </div>

            <h2 style='text-align: center; color: #1a73e8; margin-bottom: 10px;'>¡Bienvenido a TuApp, $nombre!</h2>

            <p style='font-size: 16px; line-height: 1.6; text-align: center;'>
                Gracias por registrarte. Estamos emocionados de tenerte como parte de nuestra comunidad.
            </p>

            <p style='font-size: 16px; text-align: center; margin-top: 20px;'>
                Para activar tu cuenta y comenzar a disfrutar de nuestros servicios, haz clic en el siguiente botón:
            </p>

            <div style='text-align: center; margin: 30px 0;'>
                <a href='$link' style='background-color: #1a73e8; color: white; padding: 14px 30px; text-decoration: none; border-radius: 6px; font-size: 16px; display: inline-block;'>Verificar mi cuenta</a>
            </div>

            <p style='font-size: 14px; text-align: center; color: #5f6368;'>
                Si no creaste esta cuenta, simplemente ignora este mensaje.
            </p>

            <hr style='border: none; border-top: 1px solid #dadce0; margin: 40px 0;'>

            <p style='font-size: 12px; text-align: center; color: #9aa0a6;'>
                © 2025 TuApp · Todos los derechos reservados
            </p>
        </div>";
        
        $mail->send();
    } catch (Exception $e) {
        echo "Error al enviar correo de verificación: " . $mail->ErrorInfo;
    }
}

// Recuperación de contraseña
function enviarCorreoRecuperacion($correo, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'juanrevollo001@gmail.com';
        $mail->Password = 'ezlm lfql rehv swqc';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('juanrevollo001@gmail.com', 'TuApp');
        $mail->addAddress($correo);
        $mail->isHTML(true);
        $mail->Subject = 'Restablecer passsword - TuApp';

        $link = "http://juanrevollo.wuaze.com/reset.php?token=$token";

        $mail->Body = "
        <div style='font-family: Roboto, Arial, sans-serif; background: #ffffff; padding: 30px; border-radius: 12px; max-width: 600px; margin: auto; color: #202124; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: 1px solid #e0e0e0;'>
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='https://img.freepik.com/vector-premium/recuperacion-contrasena-correo-electronico-solicitud-restablecimiento-acceso-datos_530733-1426.jpg' alt='Recuperar contraseña' style='width: 100%; max-width: 220px; border-radius: 8px;'>
            </div>

            <h2 style='text-align: center; color: #1a73e8; margin-bottom: 10px;'>¿Olvidaste tu contraseña?</h2>

            <p style='font-size: 16px; text-align: center;'>No te preocupes. Puedes restablecerla fácilmente haciendo clic en el botón:</p>

            <div style='text-align: center; margin: 30px 0;'>
                <a href='$link' style='background-color: #d93025; color: white; padding: 14px 30px; text-decoration: none; border-radius: 6px; font-size: 16px;'>Restablecer contraseña</a>
            </div>

            <p style='font-size: 14px; text-align: center; color: #5f6368;'>Este enlace es válido por 1 hora. Si no lo solicitaste, ignora este mensaje.</p>

            <hr style='border: none; border-top: 1px solid #dadce0; margin: 40px 0;'>

            <p style='font-size: 12px; text-align: center; color: #9aa0a6;'>© 2025 TuApp · Seguridad primero</p>
        </div>";
        
        $mail->send();
    } catch (Exception $e) {
        echo "Error al enviar correo de recuperación: " . $mail->ErrorInfo;
    }
}

function enviarCorreoBienvenida($correo, $nombre, $plan) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'juanrevollo001@gmail.com';
        $mail->Password = 'ezlm lfql rehv swqc'; // ⚠️ Usa una variable segura en producción
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('juanrevollo001@gmail.com', 'TuApp');
        $mail->addAddress($correo);
        $mail->isHTML(true);
        $mail->Subject = 'Bienvenido a TuApp - Plan ' . $plan['nombre'];

        // Contenido del correo según el plan
        $mensaje = "
        <div style='font-family: Roboto, Arial, sans-serif; background: #ffffff; padding: 30px; border-radius: 12px; max-width: 600px; margin: auto; color: #202124; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border: 1px solid #e0e0e0;'>
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='https://play-lh.googleusercontent.com/jJcG1BSbvKaklFFl0M77DIut9BfNY90NBg0uxVFqkxQNcre_LX5vMOOUIyRWL-u69X4p' alt='Bienvenida TuApp' style='width: 100%; max-width: 200px; border-radius: 8px;'>
            </div>

            <h2 style='text-align: center; color: #1a73e8; margin-bottom: 10px;'>¡Bienvenido a TuApp, $nombre!</h2>

            <p style='font-size: 16px; line-height: 1.6; text-align: center;'>Gracias por unirte a nuestra comunidad. Has seleccionado el plan <strong>$plan[nombre]</strong>.</p>

            <p style='font-size: 16px; text-align: center;'>A continuación, podrás disfrutar de todos los beneficios de tu plan:</p>

            <ul style='font-size: 16px; text-align: center;'>
                <li>$plan[descripcion]</li>
                <li>Precio: $ $plan[precio]</li>
                <li>Duración: 30 días</li>
            </ul>

            <p style='font-size: 14px; text-align: center; color: #5f6368;'>Si tienes alguna pregunta, no dudes en contactarnos.</p>

            <hr style='border: none; border-top: 1px solid #dadce0; margin: 40px 0;'>
            
            <p style='font-size: 12px; text-align: center; color: #9aa0a6;'>© 2025 TuApp · Todos los derechos reservados</p>
        </div>";

        $mail->Body = $mensaje;

        $mail->send();
    } catch (Exception $e) {
        echo "Error al enviar correo de bienvenida: " . $mail->ErrorInfo;
    }
}

?>
