<?php
session_start();
include 'db.php';
include 'mail_helper.php';

if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
if (!isset($_SESSION['captcha_n1'])) { $_SESSION['captcha_n1'] = rand(1, 9); $_SESSION['captcha_n2'] = rand(1, 9); }

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) { die("CSRF Failure"); }
    if (intval($_POST['captcha_ans']) !== ($_SESSION['captcha_n1'] + $_SESSION['captcha_n2'])) {
        $error = "Incorrect Captcha!";
    } else {
        $reg = trim($_POST['reg_no']);
        $input = $_POST['auth_val'];
        $stmt = $conn->prepare("SELECT * FROM students WHERE reg_no = ?");
        $stmt->bind_param("s", $reg);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            if ($user['is_first_login'] == 1 || empty($user['password'])) {
                $otp = rand(100000, 999999);
                $conn->query("UPDATE students SET otp = '$otp' WHERE reg_no = '$reg'");
                if (sendOTP($user['email'], $otp, $user['name'])) {
                    $_SESSION['verify_reg'] = $reg;
                    header("Location: verify_otp.php"); exit();
                } else { $error = "Email failed. Check SMTP settings."; }
            } else {
                if (password_verify($input, $user['password'])) {
                    $_SESSION['reg_no'] = $reg;
                    header("Location: dashboard.php"); exit();
                } else { $error = "Invalid Password!"; }
            }
        } else { $error = "Registration ID not found!"; }
    }
    $_SESSION['captcha_n1'] = rand(1, 9); $_SESSION['captcha_n2'] = rand(1, 9);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | GIETU Portal</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;800&display=swap');
        body { margin:0; padding:0; height:100vh; display:flex; align-items:center; justify-content:center; font-family:'Manrope',sans-serif; background:#eceaf6; overflow:hidden;}
        body::after { content: ""; position: fixed; top: 48px; right: 6vw; width: calc(50vw - 6vw); height: calc(100vh - 96px); border-radius: 20px; background-color: #2b1b6b; background-image: radial-gradient(circle at 62% 46%, #ffcf3a 0 10px, transparent 11px), conic-gradient(from 0deg at 62% 46%, #ffcf3a 0deg 12deg, transparent 12deg 30deg, #ffcf3a 30deg 42deg, transparent 42deg 60deg, #ffcf3a 60deg 72deg, transparent 72deg 90deg, #ffcf3a 90deg 102deg, transparent 102deg 120deg, #ffcf3a 120deg 132deg, transparent 132deg 150deg, #ffcf3a 150deg 162deg, transparent 162deg 180deg, #ffcf3a 180deg 192deg, transparent 192deg 210deg, #ffcf3a 210deg 222deg, transparent 222deg 240deg, #ffcf3a 240deg 252deg, transparent 252deg 270deg, #ffcf3a 270deg 282deg, transparent 282deg 300deg, #ffcf3a 300deg 312deg, transparent 312deg 330deg, #ffcf3a 330deg 342deg, transparent 342deg 360deg), linear-gradient(135deg, transparent 78%, #3ad6c9 78% 100%), radial-gradient(circle at 38% 58%, #3ad6c9 0 60px, transparent 61px), linear-gradient(45deg, transparent 42%, #6b5ef0 42% 48%, transparent 48%), radial-gradient(circle at 25% 30%, #8a6bff 0 90px, transparent 91px), radial-gradient(circle at 85% 22%, #4e3cc9 0 80px, transparent 81px), repeating-linear-gradient(90deg, transparent 0 14px, rgba(255,255,255,0.08) 14px 16px), linear-gradient(160deg, #3b2590 0%, #1e1354 60%, #120a3e 100%); background-size: auto, auto, 100% 100%, auto, 100% 100%, auto, auto, 100% 22%, 100% 100%; box-shadow: 0 30px 80px -20px rgba(30, 19, 84, 0.45); z-index: 0; }
        .card { background:white; padding:40px; border-radius:20px; box-shadow:0 20px 50px rgba(0,0,0,0.1); width:90%; max-width:400px; z-index:2; margin-right: 25vw;}
        
        /* THE MAA LOGO EMBLEM */
        .logo-maa { display: flex; align-items: center; justify-content: center; width: 70px; height: 70px; margin: -75px auto 20px auto; background: linear-gradient(135deg, #ff4757 0%, #ff6b81 100%); color: #ffffff; font-size: 36px; font-weight: 800; border-radius: 50%; border: 4px solid #ffffff; box-shadow: 0 10px 25px rgba(255, 71, 87, 0.4); text-shadow: 2px 2px 4px rgba(0,0,0,0.2); }
        
        input { width:100%; padding:12px; margin:8px 0; border:1.5px solid #ddd; border-radius:10px; outline:none; box-sizing:border-box; }
        button { width:100%; padding:14px; background:#6b5ef0; color:white; border:none; border-radius:10px; font-weight:bold; cursor:pointer; margin-top:10px; }
        .links { display:flex; justify-content:space-between; font-size:12px; margin-top:15px; }
        .captcha { background:#f0f3ff; padding:10px; border-radius:10px; border:1px dashed #6b5ef0; margin:10px 0; font-weight:bold; color:#4b3ad4; }
        @media (max-width: 900px) { body::after { display: none; } .card { margin-right: 0; } }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo-maa">&#x0B2E;&#x0B3E;&#x0B01;</div>
        <h2 style="margin:0 0 5px 0;">Section-C GIETU Portal</h2>
        <p style="font-size:13px; color:#666; margin-bottom:20px;">Identity Verification Required</p>
        <?php if(isset($error)) echo "<p style='color:red; font-size:12px;'>$error</p>"; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="text" name="reg_no" placeholder="Registration ID" required>
            <input type="password" name="auth_val" placeholder="Password (Skip if first time)">
            <div class="captcha">Verify: <?php echo $_SESSION['captcha_n1']." + ".$_SESSION['captcha_n2']; ?> = ?
                <input type="number" name="captcha_ans" placeholder="Answer" required style="margin-top:5px; padding:8px;"></div>
            <button type="submit" name="login">Proceed</button>
        </form>
        <div class="links">
            <a href="forgot_password.php" style="color:#6b5ef0; text-decoration:none;">Forgot Password?</a>
            <a href="forgot_email.php" style="color:#6b5ef0; text-decoration:none;">Forgot Email?</a>
        </div>
    </div>
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.onkeydown = function(e) { if(e.keyCode==123 || (e.ctrlKey&&e.shiftKey&&e.keyCode==73) || (e.ctrlKey&&e.shiftKey&&e.keyCode==74) || (e.ctrlKey&&e.keyCode==85)){return false;} };
    </script>
</body>
</html>