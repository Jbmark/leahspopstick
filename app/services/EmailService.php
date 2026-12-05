
<?php

require_once __DIR__ . '/../phpmailer/Exception.php';
require_once __DIR__ . '/../phpmailer/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService
{
    public function sendStatusUpdate($order, $status)
    {
        if (
            empty($order['email']) ||
            !filter_var($order['email'], FILTER_VALIDATE_EMAIL)
        ) {
            return false;
        }

        try {
            $config = require __DIR__ . '/../../config/email.php';

            $mail = new PHPMailer(true);

            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->SMTPSecure = $config['encryption'];
            $mail->Port = $config['port'];

            $mail->setFrom(
                $config['username'],
                "Leah's Popstick"
            );

            $mail->addAddress(
                $order['email'],
                $order['customer_name']
            );

            $mail->isHTML(true);
            $mail->Subject = "Order #{$order['order_id']} Status Update";

            $customerName = htmlspecialchars(
                $order['customer_name'],
                ENT_QUOTES,
                'UTF-8'
            );

            $safeStatus = htmlspecialchars(
                $status,
                ENT_QUOTES,
                'UTF-8'
            );

            $mail->Body = "
                <h2>Leah's Popstick</h2>
                <p>Hello {$customerName},</p>
                <p>Your order <strong>#{$order['order_id']}</strong>
                has been updated.</p>
                <p>Current Status: <strong>{$safeStatus}</strong></p>
                <p>Thank you for choosing Leah's Popstick!</p>
            ";

            $mail->AltBody =
                "Hello " . $order['customer_name'] . ",\n\n" .
                "Your order #" . $order['order_id'] .
                " status is now: " . $status . ".\n\n" .
                "Thank you for choosing Leah's Popstick!";

            $mail->send();

            return true;

        } catch (Exception $e) {
            error_log("Email notification failed: " . $e->getMessage());
            return false;

        } catch (\Exception $e) {
            error_log("Email service error: " . $e->getMessage());
            return false;
        }
    }
}
