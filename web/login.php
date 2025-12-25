<?php
ob_start(); 
session_start();
error_reporting(E_ALL); 
ini_set('display_errors', 1);

require '../conn/baglan.php';

$mesaj = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $res = $stmt->get_result();
    

    if ($res->num_rows === 1) {
        $row = $res->fetch_assoc();
        
        if (password_verify($pass, $row['password'])) {
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];
            $uid = $row['id'];
            $conn->query("UPDATE users SET last_login = NOW() WHERE id = $uid");    
            echo "<div style='background:green; color:white; padding:20px; text-align:center;'>
                    GİRİŞ BAŞARILI! YÖNLENDİRİLİYORSUNUZ... <br>
                    (Otomatik gitmezse <a href='/index.php' style='color:yellow'>Tıkla</a>)
                  </div>";
            
            echo "<script>
                    setTimeout(function(){
                        window.location.href = '../Proje/index.php';
                    }, 1000);
                  </script>";
            exit;
            
        } else {
            $mesaj = "HATA: Girdiğin şifre veritabanındaki ile uyuşmuyor!";
        }
    } else {
        $mesaj = "HATA: Böyle bir kullanıcı adı bulunamadı!";
    }
}
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap</title>
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/auth.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <h2 style="color:#e94560; text-align:center;">GİRİŞ YAP</h2>
            
            <?php if(!empty($mesaj)): ?>
                <div style="background:#e94560; color:white; padding:10px; border-radius:5px; margin-bottom:10px; text-align:center;">
                    <?php echo $mesaj; ?>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <div class="form-group">
                    <label>Kullanıcı Adı</label>
                    <input type="text" name="username" class="form-control" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Şifre</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn-login" style="width:100%; margin-top:10px;">GİRİŞ YAP</button>
            </form>
            
            <div style="text-align:center; margin-top:15px; font-size:0.9rem; color:#ccc;">
                Hesabın yok mu? <a href="register.php" style="color:#e94560; text-decoration:none;">Kayıt Ol</a>
            </div>
        </div>
    </div>
</body>
</html>