<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Only these three lines need the folder name update
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function sendOTP($toEmail, $otp, $name) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'bikashjyotish2006@gmail.com'; // YOUR GMAIL
        $mail->Password   = 'wxgv tkeg psbn nppn';   // YOUR 16-CHAR APP PASSWORD
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('your-gmail@gmail.com', 'GIETU Portal Admin');
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Security Code: GIETU Portal';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; border: 2px solid #1a73e8; padding: 25px; border-radius: 15px; max-width: 450px;'>
                <h2 style='color: #1a73e8;'>Identity Verification</h2>
                <p>Hello <b>$name</b>,</p>
                <p>Use the following code to verify your identity and access your account:</p>
                <div style='background: #f0f7ff; padding: 15px; text-align: center; border-radius: 10px;'>
                    <span style='font-size: 30px; font-weight: bold; color: #0d47a1; letter-spacing: 5px;'>$otp</span>
                </div>
                <p style='font-size: 12px; color: #666; margin-top: 20px;'>Valid for 10 minutes. If you didn't request this, secure your account.</p>
            </div>";

        return $mail->send();
    } catch (Exception $e) { return false; }
}
?>