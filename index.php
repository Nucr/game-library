<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<?php
session_start();
require 'conn/baglan.php';

if (!isset($_SESSION['loggedin'])) { header("location: web/login.php"); exit; }
$my_id = $_SESSION['user_id'];

$stmt_user = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt_user->bind_param("i", $my_id);
$stmt_user->execute();
$res_user = $stmt_user->get_result();
$current_user = $res_user->fetch_assoc();
$my_username = $current_user['username'];

$sql_count = "SELECT COUNT(*) as total FROM games WHERE user_id = $my_id";
$res_count = $conn->query($sql_count);
$total_games = $res_count->fetch_assoc()['total'];

$sql_max = "SELECT MAX(score) as max_score FROM games WHERE user_id = $my_id";
$res_max = $conn->query($sql_max);
$row_max = $res_max->fetch_assoc();
$max_score = $row_max['max_score'] ? $row_max['max_score'] : 0;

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
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <img src="style/<?php echo htmlspecialchars($row['image_path']); ?>" class="table-img" onerror="this.src='https://via.placeholder.com/50x70?text=No+Img'">
                            </td>
                            
                            <td style="color:white; font-weight:bold;">
                                <?php echo htmlspecialchars($row['title']); ?>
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
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:20px;">Henüz kimse oyun eklememiş.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>