<?php
session_start();

// 1. Giriş Kontrolü
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}

// 2. Veritabanı Bağlantısı
require '../conn/baglan.php';

// --- KİMLİK KONTROLÜ ---
$my_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

if ($my_id == 0) {
    session_destroy();
    header("location: login.php");
    exit;
}
// -----------------------

// 3. İstatistikler (SADECE BENİM OYUNLARIM)
$sql_count = "SELECT COUNT(*) as total FROM games WHERE user_id = $my_id";
$res_count = $conn->query($sql_count);
$total = ($res_count) ? $res_count->fetch_assoc()['total'] : 0;

$sql_max = "SELECT MAX(score) as max_score FROM games WHERE user_id = $my_id";
$res_max = $conn->query($sql_max);
$high_score = ($res_max) ? ($res_max->fetch_assoc()['max_score'] ?? 0) : 0;

// 4. Liste (SADECE BENİM OYUNLARIM)
$sql_recent = "SELECT * FROM games WHERE user_id = $my_id ORDER BY id DESC LIMIT 5";
$recent_games = $conn->query($sql_recent);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kütüphane Paneli</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css"> </head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container">
        
        <div style="margin-bottom:20px; color:#a0a0a0; font-size:0.9rem;">
            Hoşgeldin, <strong style="color:#e94560;"><?php echo strtoupper($_SESSION['username']); ?></strong>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><i class="fas fa-gamepad"></i> Senin Oyunların</h3>
                <div class="number" style="color: #e94560;"><?php echo $total; ?></div>
            </div>
            <div class="stat-card">
                <h3><i class="fas fa-trophy"></i> En Yüksek Puanın</h3>
                <div class="number" style="color: #4ecca3;"><?php echo $high_score; ?></div>
            </div>
            <div class="stat-card">
                <h3><i class="far fa-clock"></i> Sistem Saati</h3>
                <div class="number" style="color: #f1c40f;"><?php echo date("H:i"); ?></div>
            </div>
        </div>

        <h2 style="color: #fff; margin-bottom: 15px; border-left: 4px solid #e94560; padding-left: 15px;">
            Oyun Listen
        </h2>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="80">Görsel</th>
                        <th>Oyun Adı</th>
                        <th>Tür</th>
                        <th>Puan</th>
                        <th style="text-align:center;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_games && $recent_games->num_rows > 0): ?>
                        <?php while($row = $recent_games->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <img src="../style/<?php echo htmlspecialchars($row['image_path']); ?>" 
                                     class="table-img" 
                                     onerror="this.src='https://via.placeholder.com/50x70?text=IMG'">
                            </td>
                            <td style="font-weight:bold; font-size:1.1rem;"><?php echo htmlspecialchars($row['title']); ?></td>
                            <td>
                                <span style="background:#0f3460; padding:4px 8px; border-radius:4px; font-size:0.8rem; color:#fff;">
                                    <?php echo htmlspecialchars($row['genre']); ?>
                                </span>
                            </td>
                            <td>
                                <span style="color:#e94560; font-weight:bold;"><?php echo $row['score']; ?></span>/10
                            </td>
                            <td style="text-align:center;">
                                <a href="duzenle.php?id=<?php echo $row['id']; ?>" class="btn-action btn-edit"><i class="fas fa-pen"></i></a>
                                <a href="sil.php?id=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Silmek istediğine emin misin?');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 40px; color: #666;">
                                <i class="fas fa-ghost empty-state-icon"></i>
                                Bu hesapta henüz oyun yok. Yukarıdan "Oyun Ekle" diyerek başla!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>