<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
// Ana dizinde olduğumuz için conn klasörüne direkt ulaşıyoruz
require 'conn/baglan.php';

// Giriş kontrolü (Dosya web klasöründe olduğu için web/login.php diyoruz)
if (!isset($_SESSION['loggedin'])) { header("location: web/login.php"); exit; }
$my_id = $_SESSION['user_id'];

// Kullanıcı adını çek
$stmt_user = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt_user->bind_param("i", $my_id);
$stmt_user->execute();
$res_user = $stmt_user->get_result();
$current_user = $res_user->fetch_assoc();
$my_username = $current_user['username'];

// İstatistikler
$sql_count = "SELECT COUNT(*) as total FROM games WHERE user_id = $my_id";
$res_count = $conn->query($sql_count);
$total_games = $res_count->fetch_assoc()['total'];

$sql_max = "SELECT MAX(score) as max_score FROM games WHERE user_id = $my_id";
$res_max = $conn->query($sql_max);
$row_max = $res_max->fetch_assoc();
$max_score = $row_max['max_score'] ? $row_max['max_score'] : 0;

// Oyunları Listele (Son 10)
$sql = "SELECT games.*, users.username 
        FROM games 
        JOIN users ON games.user_id = users.id 
        ORDER BY games.id DESC LIMIT 10"; 
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa - Topluluk Akışı</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="style/main.css">
    <link rel="stylesheet" href="style/navbar.css">
    <link rel="stylesheet" href="style/dashboard.css">
    
    <style>
        .user-badge {
            background-color: #252540;
            color: #f1c40f;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 10px;
        }
        /* Link Efekti */
        .game-link {
            text-decoration: none;
            color: white;
            transition: color 0.3s ease;
        }
        .game-link:hover {
            color: #e94560; /* Üzerine gelince pembe olsun */
        }
        /* Resim Linki */
        .img-link img {
            transition: transform 0.3s ease;
        }
        .img-link:hover img {
            transform: scale(1.05); /* Resmin üzerine gelince hafif büyüsün */
            cursor: pointer;
        }
    </style>
</head>
<body>

<?php include 'web/navbar.php'; ?>
    <div class="container">
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>TOPLAM OYUNUM</h3>
                <div class="number" style="color:#e94560;"><?php echo $total_games; ?></div>
            </div>
            <div class="stat-card">
                <h3>EN YÜKSEK SKORUM</h3>
                <div class="number" style="color:#00adb5;"><?php echo $max_score; ?></div>
            </div>
            <div class="stat-card">
                <h3>SİSTEM SAATİ</h3>
                <div class="number" style="color:#f1c40f;"><?php echo date("H:i"); ?></div>
            </div>
        </div>

        <h2 style="color:white; border-left: 5px solid #e94560; padding-left:15px; margin-bottom:20px;">
            SON EKLENENLER (TOPLULUK)
        </h2>

       <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="80">Görsel</th>
                        <th>Oyun Adı</th>
                        <th>Tür</th>
                        <th width="100" style="text-align:center;">Puan</th>
                        <th width="150" style="text-align:center;">Ekleyen</th>
                        <th width="100" style="text-align:center;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <a href="web/oyun_detay.php?id=<?php echo $row['id']; ?>" class="img-link">
                                    <img src="web/uploads/<?php echo htmlspecialchars($row['image_path']); ?>" class="table-img" onerror="this.src='https://via.placeholder.com/50x70?text=No+Img'">
                                </a>
                            </td>
                            
                            <td style="font-weight:bold;">
                                <a href="web/oyun_detay.php?id=<?php echo $row['id']; ?>" class="game-link">
                                    <?php echo htmlspecialchars($row['title']); ?>
                                </a>
                            </td>
                            
                            <td>
                                <span style="background:#333; padding:3px 8px; border-radius:4px; font-size:0.85rem;">
                                    <?php echo htmlspecialchars($row['genre']); ?>
                                </span>
                            </td>
                            
                            <td style="text-align:center;">
                                <span style="color:#e94560; font-weight:bold; font-size:1.1rem;">
                                    <?php echo $row['score']; ?>/10
                                </span>
                            </td>

                            <td style="text-align:center;">
                                <span class="user-badge" style="margin:0;"> <i class="fas fa-user-circle"></i> 
                                    <?php echo htmlspecialchars($row['username']); ?>
                                </span>
                            </td>

                            <td style="text-align:center;">
                                <a href="web/oyun_detay.php?id=<?php echo $row['id']; ?>" style="color:#00adb5; text-decoration:none; font-size:0.9rem;">
                                    <i class="fas fa-eye"></i> İncele
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center; padding:20px;">Henüz kimse oyun eklememiş.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>