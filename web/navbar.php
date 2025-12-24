<?php
if (!isset($seviye)) { $seviye = ""; }
if (!isset($_SESSION['username'])) { $kullanici_adi = "Misafir"; } else { $kullanici_adi = $_SESSION['username']; }
?>

<nav class="navbar">
    <div class="nav-brand" style="color:#e94560; font-weight:bold; font-size:1.5rem;">
        <i class="fas fa-gamepad"></i> GAME LIBRARY
    </div>
    
    <div class="nav-links">
        <a href="index.php">ÖZET</a>
        <a href="oyunlar.php">OYUN LİSTESİ</a>
        <a href="ekle.php">YENİ EKLE</a>
        
        <?php if($seviye == "admin"): ?>
            <a href="admin.php" style="color:#f1c40f;">YÖNETİM</a>
        <?php endif; ?>
    </div>

    <div class="user-info">
        <span style="color:#a0a0a0; margin-right:10px;">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($kullanici_adi); ?>
        </span>
        <a href="cikis.php" class="btn-logout" style="background:#e94560; padding:5px 15px; border-radius:4px; text-decoration:none; color:white; font-size:0.9rem;">
            ÇIKIŞ
        </a>
    </div>
</nav>