<?php
session_start();
require '../conn/baglan.php';

// Giriş kontrolü
if (!isset($_SESSION['loggedin'])) { header("location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// 1. İSTATİSTİKLERİ HESAPLA
// Toplam Paylaşılan Oyun
$total_games = $conn->query("SELECT COUNT(*) as sayi FROM games WHERE user_id = $user_id")->fetch_assoc()['sayi'];

// Toplam Yapılan Yorum
$total_comments = $conn->query("SELECT COUNT(*) as sayi FROM comments WHERE user_id = $user_id")->fetch_assoc()['sayi'];

// Toplam Alınan Beğeni (Reputasyon) - Senin yorumlarına gelen like'lar
$total_likes_received = $conn->query("
    SELECT SUM(likes) as sayi FROM comments WHERE user_id = $user_id
")->fetch_assoc()['sayi'];
if(!$total_likes_received) $total_likes_received = 0;

// Online Durumu (Son 5 dakika içinde işlem yaptıysa online)
$user_info = $conn->query("SELECT last_activity FROM users WHERE id = $user_id")->fetch_assoc();
$is_online = false;
if ($user_info['last_activity']) {
    $last_active_time = strtotime($user_info['last_activity']);
    if (time() - $last_active_time < 300) { // 300 saniye = 5 dakika
        $is_online = true;
    }
}

// 2. FAVORİLERİ ÇEK
$fav_sql = "SELECT g.id, g.title, g.image_path FROM favorites f JOIN games g ON f.game_id = g.id WHERE f.user_id = $user_id ORDER BY f.created_at DESC";
$favs = $conn->query($fav_sql);

// 3. SON YORUMLAR (Son 3)
$last_comments = $conn->query("SELECT c.*, g.title FROM comments c JOIN games g ON c.game_id = g.id WHERE c.user_id = $user_id ORDER BY c.created_at DESC LIMIT 3");

// 4. SON PAYLAŞILAN OYUNLAR (Son 3)
$last_games = $conn->query("SELECT * FROM games WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 3");

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Profilim - <?php echo htmlspecialchars($username); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css">
    
    <style>
        .profile-header { background: #16213e; padding: 30px; border-radius: 10px; display: flex; align-items: center; gap: 20px; margin-bottom: 30px; }
        .avatar-circle { width: 80px; height: 80px; background: #e94560; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 2rem; color: white; font-weight: bold; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .online { background: #2ecc71; color: #000; }
        .offline { background: #95a5a6; color: #fff; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-box { background: #0f0f1a; padding: 20px; border-radius: 8px; text-align: center; border-bottom: 3px solid #e94560; }
        .stat-number { font-size: 1.8rem; font-weight: bold; color: white; display: block; }
        .stat-label { color: #a0a0a0; font-size: 0.9rem; }

        .section-title { border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 20px; color: #e94560; }
        
        .list-item { background: #0f0f1a; padding: 15px; margin-bottom: 10px; border-radius: 5px; display: flex; align-items: center; gap: 15px; }
        .list-img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="profile-header">
            <div class="avatar-circle">
                <?php echo strtoupper(substr($username, 0, 1)); ?>
            </div>
            <div>
                <h1 style="margin:0;"><?php echo htmlspecialchars($username); ?></h1>
                <div style="margin-top:5px;">
                    <?php if($is_online): ?>
                        <span class="status-badge online"><i class="fas fa-circle"></i> Çevrimiçi</span>
                    <?php else: ?>
                        <span class="status-badge offline"><i class="fas fa-moon"></i> Çevrimdışı</span>
                    <?php endif; ?>
                    <span style="color:#777; font-size:0.9rem; margin-left:10px;">ID: #<?php echo $user_id; ?></span>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-box">
                <span class="stat-number"><?php echo $total_games; ?></span>
                <span class="stat-label">Oyun Paylaştı</span>
            </div>
            <div class="stat-box">
                <span class="stat-number"><?php echo $total_comments; ?></span>
                <span class="stat-label">Yorum Yaptı</span>
            </div>
            <div class="stat-box">
                <span class="stat-number"><?php echo $total_likes_received; ?></span>
                <span class="stat-label">Topluluk Beğenisi</span>
            </div>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 30px;">
            
            <div style="flex: 1; min-width: 300px;">
                <h3 class="section-title"><i class="fas fa-heart"></i> Favori Oyunlarım</h3>
                <?php if($favs->num_rows > 0): ?>
                    <?php while($f = $favs->fetch_assoc()): ?>
                        <div class="list-item">
                            <img src="uploads/<?php echo $f['image_path']; ?>" class="list-img">
                            <div>
                                <a href="oyun_detay.php?id=<?php echo $f['id']; ?>" style="color:white; text-decoration:none; font-weight:bold;">
                                    <?php echo htmlspecialchars($f['title']); ?>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:#666;">Henüz favori oyunun yok.</p>
                <?php endif; ?>

                <h3 class="section-title" style="margin-top:30px;"><i class="fas fa-share-alt"></i> Son Paylaştıklarım</h3>
                <?php if($last_games->num_rows > 0): ?>
                    <?php while($lg = $last_games->fetch_assoc()): ?>
                        <div class="list-item">
                            <img src="uploads/<?php echo $lg['image_path']; ?>" class="list-img">
                            <div>
                                <a href="oyun_detay.php?id=<?php echo $lg['id']; ?>" style="color:white; text-decoration:none; font-weight:bold;">
                                    <?php echo htmlspecialchars($lg['title']); ?>
                                </a>
                                <div style="font-size:0.8rem; color:#888;"><?php echo date("d.m.Y", strtotime($lg['created_at'])); ?></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:#666;">Hiç oyun paylaşmadın.</p>
                <?php endif; ?>
            </div>

            <div style="flex: 1; min-width: 300px;">
                <h3 class="section-title"><i class="fas fa-comment"></i> Son Yorumlarım</h3>
                <?php if($last_comments->num_rows > 0): ?>
                    <?php while($lc = $last_comments->fetch_assoc()): ?>
                        <div class="list-item" style="flex-direction: column; align-items: flex-start;">
                            <div style="width:100%; display:flex; justify-content:space-between;">
                                <a href="oyun_detay.php?id=<?php echo $lc['game_id']; ?>" style="color:#e94560; font-weight:bold; text-decoration:none;">
                                    <?php echo htmlspecialchars($lc['title']); ?>
                                </a>
                                <span style="font-size:0.8rem; color:#666;"><?php echo date("d.m.Y", strtotime($lc['created_at'])); ?></span>
                            </div>
                            <p style="color:#ccc; font-size:0.9rem; margin:5px 0;">
                                "<?php echo htmlspecialchars(substr($lc['comment'], 0, 100)) . (strlen($lc['comment'])>100 ? '...' : ''); ?>"
                            </p>
                            <div style="font-size:0.8rem; color:#aaa;">
                                <i class="fas fa-star" style="color:gold;"></i> <?php echo $lc['score']; ?>/10 &nbsp;|&nbsp; 
                                <i class="fas fa-thumbs-up"></i> <?php echo $lc['likes']; ?> Beğeni
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color:#666;">Henüz yorum yapmadın.</p>
                <?php endif; ?>
            </div>

        </div>
    </div>
</body>
</html>