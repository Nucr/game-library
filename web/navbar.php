<?php
$current_path = $_SERVER['SCRIPT_NAME'];
$in_web_folder = strpos($current_path, '/web/') !== false;
$is_admin = false;

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    // Database bağlantısı $conn navbar'dan önce çağrılmış olmalı
    // Eğer hata verirse require '../conn/baglan.php'; ekle
    $u_check = $conn->query("SELECT role FROM users WHERE id = $uid");
    if($u_check && $u_check->fetch_assoc()['role'] == 'admin') {
        $is_admin = true;
    }
}

if ($in_web_folder) {
    // web klasöründeysek 
    $link_home = "../Proje/index.php";       
    $link_list = "oyunlar.php";   
    $link_add  = "ekle.php";       
    $link_profile = "profil.php"; 
    $link_logout = "cikis.php";  
    $link_fav = "favoriler.php"; 
} else {
    // Ana dizindeysek
    $link_home = "index.php";        
    $link_list = "web/oyunlar.php";
    $link_add  = "web/ekle.php";
    $link_profile = "web/profil.php";
    $link_logout = "web/cikis.php";
    $link_fav = "web/favoriler.php"; 
}

if (!isset($my_username)) {
    $my_username = isset($_SESSION['username']) ? $_SESSION['username'] : "Hesabım";
}
?>

<nav class="navbar">
    <div class="nav-brand">
       <a href="<?php echo $link_home; ?>" class="nav-brand">
        <i class="fas fa-gamepad" style="font-size: 1.5rem;"></i>
        <span>OYUN ARŞİVİM</span>
    </a>
    </div>

    <button class="hamburger-btn" onclick="toggleMenu()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="nav-links" id="navLinks">
    <a href="<?php echo $link_home; ?>"><i class="fas fa-home"></i> Ana Sayfa</a>
    <a href="<?php echo $link_list; ?>"><i class="fas fa-list"></i> Tüm Liste</a>

    <?php if($is_admin): ?>
        <a href="admin_panel.php" style="color: #e94560; font-weight: bold; border: 1px solid #e94560; border-radius: 5px; padding: 5px 10px;">
            <i class="fas fa-crown"></i> YÖNETİM
        </a>
    <?php endif; ?>
    <a href="<?php echo $link_add; ?>"><i class="fas fa-plus-circle"></i> Oyun Ekle</a>
    <a href="<?php echo $link_fav; ?>"><i class="fas fa-heart"></i> Favorilerim</a>

    <div class="dropdown">
        <button class="dropbtn" onclick="toggleUserMenu()">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($my_username); ?> 
            <i class="fas fa-caret-down"></i>
        </button>
        
        <div class="dropdown-content" id="userDropdown">
            <a href="<?php echo $link_profile; ?>">
                <i class="fas fa-user-circle"></i> Profilim
            </a>
            
            <?php if($is_admin): ?>
                <a href="admin_panel.php" style="color: #e94560;">
                    <i class="fas fa-crown"></i> Admin Paneli
                </a>
            <?php endif; ?>

            <div style="border-top: 1px solid #333; margin: 5px 0;"></div>
            
            <a href="<?php echo $link_logout; ?>" style="color:#e94560;">
                <i class="fas fa-sign-out-alt"></i> Çıkış Yap
            </a>
        </div>
    </div>
</div>
</nav>

<script>
    function toggleMenu() {
        var menu = document.getElementById("navLinks");
        menu.classList.toggle("active");
    }

    function toggleUserMenu() {
        document.getElementById("userDropdown").classList.toggle("show");
    }

    // Ekranda başka yere tıklayınca menüyü kapat
    window.onclick = function(event) {
        if (!event.target.closest('.dropbtn')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                var openDropdown = dropdowns[i];
                if (openDropdown.classList.contains('show')) {
                    openDropdown.classList.remove('show');
                }
            }
        }
    }
</script>