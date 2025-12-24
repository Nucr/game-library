<?php
$current_path = $_SERVER['SCRIPT_NAME'];
$in_web_folder = strpos($current_path, '/web/') !== false;

if ($in_web_folder) {
    $link_home = "../";       
    $link_list = "oyunlar";   
    $link_add  = "ekle";       
    $link_logout = "cikis";   
} else {
    $link_home = "./";        
    $link_list = "web/oyunlar";
    $link_add  = "web/ekle";
    $link_logout = "web/cikis";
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
        <a href="<?php echo $link_add; ?>"><i class="fas fa-plus-circle"></i> Oyun Ekle</a>

        <div class="dropdown">
            <button class="dropbtn" onclick="toggleUserMenu()">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($my_username); ?> 
                <i class="fas fa-caret-down"></i>
            </button>
            
            <div class="dropdown-content" id="userDropdown">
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