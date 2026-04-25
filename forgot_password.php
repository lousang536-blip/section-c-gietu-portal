<?php
session_start();
include 'db.php';
include 'mail_helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reg = trim($_POST['reg_no']);
    $stmt = $conn->prepare("SELECT email, name FROM students WHERE reg_no = ?");
    $stmt->bind_param("s", $reg);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    
    if ($u && !empty($u['email'])) {
        $otp = rand(100000, 999999);
        $conn->query("UPDATE students SET otp = '$otp' WHERE reg_no = '$reg'");
        if(sendOTP($u['email'], $otp, $u['name'])) {
            $_SESSION['verify_reg'] = $reg;
            header("Location: verify_otp.php"); exit();
        } else { $error = "Failed to send email. Check SMTP setup."; }
    } else { $error = "Registration ID not found."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | GIETU Portal</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;800&display=swap');
        html, body { margin: 0; padding: 0; min-height: 100vh; font-family: 'Manrope', sans-serif; background: #eceaf6; display: flex; align-items: center; padding: 0 6vw; overflow: hidden;}
        body::after { content: ""; position: fixed; top: 48px; right: 6vw; width: calc(50vw - 6vw); height: calc(100vh - 96px); border-radius: 20px; background-color: #2b1b6b; background-image: radial-gradient(circle at 62% 46%, #ffcf3a 0 10px, transparent 11px), conic-gradient(from 0deg at 62% 46%, #ffcf3a 0deg 12deg, transparent 12deg 30deg, #ffcf3a 30deg 42deg, transparent 42deg 60deg, #ffcf3a 60deg 72deg, transparent 72deg 90deg, #ffcf3a 90deg 102deg, transparent 102deg 120deg, #ffcf3a 120deg 132deg, transparent 132deg 150deg, #ffcf3a 150deg 162deg, transparent 162deg 180deg, #ffcf3a 180deg 192deg, transparent 192deg 210deg, #ffcf3a 210deg 222deg, transparent 222deg 240deg, #ffcf3a 240deg 252deg, transparent 252deg 270deg, #ffcf3a 270deg 282deg, transparent 282deg 300deg, #ffcf3a 300deg 312deg, transparent 312deg 330deg, #ffcf3a 330deg 342deg, transparent 342deg 360deg), linear-gradient(135deg, transparent 78%, #ff6b6b 78% 100%), radial-gradient(circle at 38% 58%, #ff6b6b 0 60px, transparent 61px), linear-gradient(45deg, transparent 42%, #6b5ef0 42% 48%, transparent 48%), radial-gradient(circle at 25% 30%, #8a6bff 0 90px, transparent 91px), radial-gradient(circle at 85% 22%, #4e3cc9 0 80px, transparent 81px), repeating-linear-gradient(90deg, transparent 0 14px, rgba(255,255,255,0.08) 14px 16px), linear-gradient(160deg, #3b2590 0%, #1e1354 60%, #120a3e 100%); z-index: 0; }
        form { position: relative; z-index: 2; width: 100%; max-width: 440px; padding: 40px 48px; background: #ffffff; border-radius: 20px; box-shadow: 0 30px 80px -20px rgba(0,0,0,0.2); }
        .logo-maa { display: flex; align-items: center; justify-content: center; width: 70px; height: 70px; margin: -75px auto 20px auto; background: linear-gradient(135deg, #ff4757 0%, #ff6b81 100%); color: #ffffff; font-size: 36px; font-weight: 800; border-radius: 50%; border: 4px solid #ffffff; box-shadow: 0 10px 25px rgba(255, 71, 87, 0.4); text-shadow: 2px 2px 4px rgba(0,0,0,0.2); }
        input { width: 100%; padding: 14px; margin-bottom: 10px; border: 1.5px solid #e3e5ef; border-radius: 10px; outline: none; box-sizing: border-box; }
        button { width: 100%; padding: 15px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #ff6b6b 0%, #ee5253 100%); border: none; border-radius: 10px; cursor: pointer; }
        @media (max-width: 900px) { body::after { display: none; } form{margin: 0 auto; padding: 30px;} }
    </style>
</head>
<body>
    <form method="POST">
        <div class="logo-maa">&#x0B2E;&#x0B3E;&#x0B01;</div>
        <h2 style="margin:0;">Account Recovery</h2>
        <p style="font-size:14px; color:#666; margin-bottom: 15px;">We will send a code to your email 25cseaiml********.edu</p>
        <?php if(isset($error)) echo "<p style='color:#ff4757; font-size:13px;'>$error</p>"; ?>
        <input type="text" name="reg_no" placeholder="Registration ID" required autofocus>
        <button type="submit">Send Recovery Code</button>
        <p style="text-align:center; margin-top:15px;"><a href="index.php" style="color:#6b5ef0; text-decoration:none; font-size:12px; font-weight:bold;">Back to Login</a></p>
    </form>
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.onkeydown = function(e) { if(e.keyCode==123 || (e.ctrlKey&&e.shiftKey&&e.keyCode==73) || (e.ctrlKey&&e.shiftKey&&e.keyCode==74) || (e.ctrlKey&&e.keyCode==85)){return false;} };
    </script>
</body>
</html>