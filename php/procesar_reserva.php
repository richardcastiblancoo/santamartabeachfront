<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

include '../../auth/conexion_be.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Recoger y limpiar datos del formulario
    $id_apartamento = $_POST['id_apartamento'] ?? '';
    $nombre         = htmlspecialchars(trim($_POST['nombre'] ?? ''));
    $apellido       = htmlspecialchars(trim($_POST['apellido'] ?? ''));
    $email_cliente  = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $telefono       = htmlspecialchars(trim($_POST['telefono'] ?? ''));
    $checkin        = htmlspecialchars(trim($_POST['checkin'] ?? ''));
    $checkout       = htmlspecialchars(trim($_POST['checkout'] ?? ''));
    $huespedes      = nl2br(htmlspecialchars(trim($_POST['huespedes_nombres'] ?? '')));
    $total          = htmlspecialchars(trim($_POST['total_price'] ?? ''));

    // 2. (Opcional) Guardar en Base de Datos primero
    // ...

    $mail = new PHPMailer(true);

    try {
        // Configuración del servidor SMTP (Hostinger)
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'mauroperlaza@santamartabeachfront.com';
        $mail->Password   = 'AQUI_LA_CLAVE_DEL_BUZON';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        // Remitente oficial (siempre debe coincidir con $mail->Username)
        $mail->setFrom('mauroperlaza@santamartabeachfront.com', 'Santamarta Beachfront');
        $mail->isHTML(true);

        // =========================================================================
        // CORREO 1: NOTIFICACIÓN PARA TI / ADMINISTRACIÓN
        // =========================================================================
        $mail->addAddress('mauroperlaza@santamartabeachfront.com');

        if (!empty($email_cliente) && filter_var($email_cliente, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($email_cliente, "$nombre $apellido");
        }

        $mail->Subject = "Nueva Solicitud de Reserva - $nombre $apellido";
        $mail->Body = "
            <div style='font-family: sans-serif; border: 1px solid #eee; padding: 20px; max-width: 600px;'>
                <h2 style='color: #13a4ec; margin-top: 0;'>¡Nueva Solicitud de Reserva!</h2>
                <p><strong>Cliente:</strong> $nombre $apellido</p>
                <p><strong>Email:</strong> $email_cliente</p>
                <p><strong>Teléfono:</strong> +57 $telefono</p>
                <hr style='border: none; border-top: 1px solid #eee;'>
                <p><strong>Check-in:</strong> $checkin</p>
                <p><strong>Check-out:</strong> $checkout</p>
                <p><strong>Lista de Huéspedes:</strong><br> $huespedes</p>
                <h3 style='background: #f6f7f8; padding: 12px; border-radius: 6px;'>Total: $$total COP</h3>
            </div>
        ";

        $mail->send();

        // =========================================================================
        // CORREO 2: CONFIRMACIÓN PARA EL HUÉSPED
        // =========================================================================
        if (!empty($email_cliente) && filter_var($email_cliente, FILTER_VALIDATE_EMAIL)) {
            // Limpiamos destinatarios y Reply-To anteriores para no enviarte copia doble
            $mail->clearAddresses();
            $mail->clearReplyTos();

            $mail->addAddress($email_cliente, "$nombre $apellido");
            $mail->addReplyTo('mauroperlaza@santamartabeachfront.com', 'Santamarta Beachfront');

            $mail->Subject = "Confirmación de solicitud de reserva - Santamarta Beachfront";
            $mail->Body = "
                <div style='font-family: sans-serif; border: 1px solid #eee; padding: 24px; max-width: 600px; color: #333;'>
                    <h2 style='color: #13a4ec; margin-top: 0;'>¡Hola, $nombre!</h2>
                    <p>Hemos recibido tu solicitud de reserva en <strong>Santamarta Beachfront (Reserva del Mar 1)</strong>.</p>
                    <p>En breve verificaremos la disponibilidad y nos pondremos en contacto contigo por correo o WhatsApp para confirmar los detalles finales.</p>
                    
                    <div style='background: #f6f7f8; padding: 16px; border-radius: 8px; margin: 20px 0;'>
                        <h4 style='margin-top: 0; color: #101c22;'>Resumen de tu solicitud:</h4>
                        <p style='margin: 6px 0;'><strong>Check-in:</strong> $checkin</p>
                        <p style='margin: 6px 0;'><strong>Check-out:</strong> $checkout</p>
                        <p style='margin: 6px 0;'><strong>Huéspedes registrados:</strong><br> $huespedes</p>
                        <p style='margin: 12px 0 0 0; font-size: 16px;'><strong>Total estimado:</strong> $$total COP</p>
                    </div>

                    <p style='font-size: 14px; color: #666;'>Si tienes alguna duda o deseas modificar algún dato, simplemente responde a este correo.</p>
                    <p style='margin-bottom: 0;'>Saludos cordiales,<br><strong>Equipo Santamarta Beachfront</strong></p>
                </div>
            ";

            $mail->send();
        }

        // 3. Redirigir al usuario a la página de gracias
        header("Location: ../php/gracias.php");
        exit;
    } catch (Exception $e) {
        echo "Error al enviar el correo: {$mail->ErrorInfo}";
    }
}
