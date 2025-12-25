<?php
session_start();
require '../conn/baglan.php';

if (!isset($_GET['id']) || empty($_GET['id'])) { header("location: ../Proje/index.php"); exit; }

$game_id = $_GET['id'];
$my_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// --- FAVORİ (KAYDETME) İŞLEMLERİ ---
if (isset($_GET['action']) && $_GET['action'] == 'fav') {
    if ($my_id > 0) {
        $check_fav = $conn->query("SELECT id FROM favorites WHERE user_id = $my_id AND game_id = $game_id");
        if($check_fav->num_rows > 0) {
            $conn->query("DELETE FROM favorites WHERE user_id = $my_id AND game_id = $game_id"); 
        } else {
            $conn->query("INSERT INTO favorites (user_id, game_id) VALUES ($my_id, $game_id)"); 
        }
        header("Location: oyun_detay.php?id=" . $game_id);
        exit;
    } else {
        header("Location: login.php");
        exit;
    }
}

// --- YORUM EKLEME ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_comment']) && $my_id > 0) {
    $yorum = trim($_POST['comment']); $puan = intval($_POST['score']);
    if (!empty($yorum)) {
        $stmt = $conn->prepare("INSERT INTO comments (game_id, user_id, comment, score) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisi", $game_id, $my_id, $yorum, $puan);
        $stmt->execute(); $stmt->close();
        header("Location: oyun_detay.php?id=" . $game_id); exit;
    }
}

// --- VERİLERİ ÇEK ---
$game = $conn->query("SELECT * FROM games WHERE id = $game_id")->fetch_assoc();
if(!$game) exit("Oyun yok");

$owner = $conn->query("SELECT username FROM users WHERE id = " . $game['user_id'])->fetch_assoc();
$owner_name = $owner ? $owner['username'] : "Bilinmiyor";

// İstatistikler
$fav_count = $conn->query("SELECT COUNT(*) as sayi FROM favorites WHERE game_id = $game_id")->fetch_assoc()['sayi'];
$rank = $conn->query("SELECT COUNT(*) as count FROM games WHERE score > " . $game['score'])->fetch_assoc()['count'] + 1;
$pop_sql = "SELECT COUNT(*) as count FROM (SELECT game_id, COUNT(*) as c FROM favorites GROUP BY game_id) as sub WHERE sub.c > $fav_count";
$popularity = $conn->query($pop_sql)->fetch_assoc()['count'] + 1;

// --- İKON RENGİ AYARI ---
$fav_color = "white"; 
$fav_title = "Listeye Kaydet";

if($my_id > 0) {
    $f_check = $conn->query("SELECT id FROM favorites WHERE user_id = $my_id AND game_id = $game_id");
    if($f_check->num_rows > 0) {
        $fav_color = "#e94560"; 
        $fav_title = "Listeden Çıkar";
    }
}

$comments = $conn->query("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.game_id = $game_id ORDER BY c.created_at DESC");
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($game['title']); ?> - Detay</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    
    <style>
        .container { max-width: 1100px; margin: 0 auto; padding: 20px; }
        
        .game-header-top {
            display: flex; gap: 30px; margin-bottom: 20px;
            background: #16213e; padding: 25px; border-radius: 5px; border-top: 3px solid #e94560;
        }
        
        /* --- RESİM AYARLARI (DİKEY POSTER MODU) --- */
        .game-cover img { 
            width: 300px;          /* Sabit genişlik */
            height: 480px;         /* Sabit yükseklik (Dikey olması için) */
            object-fit: cover;     /* Resmi sündürmeden kutuya doldurur, taşanı keser */
            object-position: top center; /* Resmin üst kısmını hizalar */
            border-radius: 5px; 
            border: 1px solid #333; 
            box-shadow: 0 0 20px rgba(0,0,0,0.6);
        }
        
        .game-meta { flex: 1; display: flex; flex-direction: column; justify-content: flex-start; }
        
        .game-title-row {
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 10px;
        }
        .game-title { font-size: 2.2rem; font-weight: bold; color: white; }
        
        /* KAYDET İKONU */
        .fav-btn {
            font-size: 2.2rem;
            transition: transform 0.2s ease-in-out;
            cursor: pointer;
            filter: drop-shadow(0 0 5px rgba(0,0,0,0.5));
            text-decoration: none;
        }
        .fav-btn:hover { transform: scale(1.1); }
        
        .game-subtitle { color: #a0a0a0; font-size: 1rem; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid #333; }
        
        /* İSTATİSTİK BARI */
        .stats-bar {
            background: #0f0f1a; border: 1px solid #333; border-radius: 5px;
            display: flex; align-items: center; padding: 15px 20px; margin-bottom: 25px;
            justify-content: space-between;
        }
        .score-box { text-align: center; padding-right: 20px; border-right: 1px solid #333; }
        .score-label { display: block; background: #e94560; color: white; font-size: 0.8rem; padding: 2px 10px; border-radius: 3px; font-weight: bold; margin-bottom: 5px; }
        .score-val { font-size: 2.8rem; font-weight: bold; color: white; line-height: 1; }
        .score-users { font-size: 0.7rem; color: #777; margin-top: 5px; }
        .stat-item { text-align: center; flex: 1; border-right: 1px solid #333; }
        .stat-val { font-size: 1.5rem; font-weight: bold; color: white; display: block; }
        .stat-label { font-size: 0.8rem; color: #a0a0a0; text-transform: uppercase; letter-spacing: 1px; }

        .main-content { background: #16213e; padding: 25px; border-radius: 5px; }
        .description { line-height: 1.7; color: #ddd; margin-bottom: 30px; white-space: pre-wrap; font-size: 1.05rem; }
        .action-btn { background: #e94560; color: white; padding: 10px 25px; border-radius: 4px; border:none; cursor:pointer; font-weight:bold; }
        .action-btn:hover { background: #ff5e78; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="game-header-top">
            <div class="game-cover">
                <img src="uploads/<?php echo $game['image_path']; ?>" alt="Cover">
            </div>

            <div class="game-meta">
                <div class="game-title-row">
                    <div class="game-title">
                        <?php echo htmlspecialchars($game['title']); ?>
                    </div>
                    
                    <a href="?id=<?php echo $game_id; ?>&action=fav" class="fav-btn" title="<?php echo $fav_title; ?>">
                        <i class="fas fa-bookmark" style="color: <?php echo $fav_color; ?>;"></i>
                    </a>
                </div>

                <div class="game-subtitle">
                    Paylaşan: <span style="color:white;"><?php echo $owner_name; ?></span> | 
                    Tür: <span style="color:white;"><?php echo $game['genre']; ?></span>
                </div>

                <div class="stats-bar">
                    <div class="score-box">
                        <span class="score-label">SCORE</span>
                        <div class="score-val"><?php echo $game['score']; ?></div>
                        <div class="score-users"><?php echo number_format($fav_count * 12); ?> users</div>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Ranked</span>
                        <span class="stat-val">#<?php echo $rank; ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Popularity</span>
                        <span class="stat-val">#<?php echo $popularity; ?></span>
                    </div>
                    <div class="stat-item" style="border:none;">
                        <span class="stat-label">Members</span>
                        <span class="stat-val"><?php echo number_format($fav_count); ?></span>
                    </div>
                </div>

                <h3 style="color:#e94560; border-bottom:1px solid #333; padding-bottom:10px; margin-bottom:15px;">Konu</h3>
                <div class="description"><?php echo htmlspecialchars($game['description']); ?></div>
            </div>
        </div>

        <div class="main-content">
            <h3 style="margin-bottom:20px;"><i class="fas fa-comments"></i> Oyuncu Yorumları</h3>
            
            <?php if($my_id > 0): ?>
            <form method="POST" style="margin-bottom:30px; background:#0f0f1a; padding:20px; border-radius:5px; border:1px solid #333;">
                <div style="display:flex; gap:15px; margin-bottom:15px;">
                    <div style="width:100px;">
                        <label style="display:block; color:#aaa; font-size:0.8rem; margin-bottom:5px;">Puan</label>
                        <input type="number" name="score" value="10" max="10" min="1" required style="width:100%; padding:12px; background:#16213e; border:1px solid #333; color:white; border-radius:4px;">
                    </div>
                    <div style="flex:1;">
                        <label style="display:block; color:#aaa; font-size:0.8rem; margin-bottom:5px;">Yorumun</label>
                        <input type="text" name="comment" placeholder="Oyun hakkında ne düşünüyorsun?" required style="width:100%; padding:12px; background:#16213e; border:1px solid #333; color:white; border-radius:4px;">
                    </div>
                </div>
                <div style="text-align:right;">
                    <button type="submit" name="submit_comment" class="action-btn">Yorumu Gönder</button>
                </div>
            </form>
            <?php endif; ?>

            <?php if($comments->num_rows > 0): ?>
                <?php while($c = $comments->fetch_assoc()): ?>
                    <div style="border-bottom:1px solid #333; padding:20px 0; display:flex; gap:20px;">
                        <div style="width:50px; height:50px; background:#e94560; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.2rem; font-weight:bold;">
                            <?php echo strtoupper(substr($c['username'],0,1)); ?>
                        </div>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                                <div>
                                    <span style="color:white; font-weight:bold; font-size:1.1rem;"><?php echo $c['username']; ?></span>
                                    <span style="color:#777; font-size:0.9rem; margin-left:10px;"><?php echo date("d.m.Y", strtotime($c['created_at'])); ?></span>
                                </div>
                                <span style="color:#f1c40f; font-weight:bold;"><i class="fas fa-star"></i> <?php echo $c['score']; ?>/10</span>
                            </div>
                            <p style="color:#ddd; line-height:1.5;"><?php echo htmlspecialchars($c['comment']); ?></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color:#777; text-align:center; padding:20px;">Henüz yorum yapılmamış. İlk yorumu sen yap!</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>