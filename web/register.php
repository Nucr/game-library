<?php
session_start();
require '../conn/baglan.php';

$mesaj = "";
$mesaj_tur = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $mesaj = "Lütfen tüm alanları doldurunuz.";
        $mesaj_tur = "hata";
    } else {
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $stmt_check = $conn->prepare($check_sql);
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $stmt_check->store_result();
        
        if ($stmt_check->num_rows > 0) {
            $mesaj = "Bu kullanıcı adı zaten kullanılıyor! Başka bir tane seç.";
            $mesaj_tur = "hata";
        } else {            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $insert_sql = "INSERT INTO users (username, password) VALUES (?, ?)";
            $stmt_insert = $conn->prepare($insert_sql);
            $stmt_insert->bind_param("ss", $username, $hashed_password);
            
            if ($stmt_insert->execute()) {
                $mesaj = "Kayıt Başarılı! Giriş sayfasına yönlendiriliyorsunuz...";
                $mesaj_tur = "basari";
                
                header("refresh:2;url=login.php");
            } else {
                $mesaj = "Bir hata oluştu: " . $conn->error;
                $mesaj_tur = "hata";
            }
        }
        $stmt_check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Ol</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/auth.css"> </head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <h2 style="color:#e94560; text-align:center; margin-bottom:20px;">KAYIT OL</h2>
            
            <?php if(!empty($mesaj)): ?>
                <div style="padding:10px; border-radius:5px; margin-bottom:15px; text-align:center; color:white;
                    background-color: <?php echo ($mesaj_tur == 'hata') ? '#c0392b' : '#27ae60'; ?>;">
                    <?php echo $mesaj; ?>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <div class="form-group">
                    <label>Kullanıcı Adı Seç</label>
                    <input type="text" name="username" class="form-control" required autocomplete="off" placeholder="Örn: gamer123">
                </div>
                
                <div class="form-group">
                    <label>Şifre Belirle</label>
                    <input type="password" name="password" class="form-control" required placeholder="********">
                </div>
                
                <button type="submit" class="btn-login" style="width:100%; margin-top:15px; background:#4ecca3; color:#1a1a2e;">
                    KAYIT OL
                </button>
            </form>
            
            <div style="text-align:center; margin-top:20px; font-size:0.9rem; color:#ccc; border-top:1px solid #333; padding-top:15px;">
                Zaten hesabın var mı? <br>
                <a href="web/login.php" style="color:#e94560; text-decoration:none; font-weight:bold;">Giriş Yap</a>
            </div>
        </div>
    </div>
</body>
</html>