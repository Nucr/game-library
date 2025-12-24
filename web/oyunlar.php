<?php
session_start();
require '../conn/baglan.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}

$my_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if ($my_id == 0) { header("location: login.php"); exit; }

$sql = "SELECT * FROM games WHERE user_id = $my_id ORDER BY id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Tüm Oyunlar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <h2 style="color:white; border-bottom:1px solid #333; padding-bottom:10px; margin-bottom:20px;">
            TÜM OYUNLARIM
        </h2>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="80">Görsel</th>
                        <th>Oyun Adı</th>
                        <th>Tür</th>
                        <th>Puan</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><img src="../style/<?php echo htmlspecialchars($row['image_path']); ?>" class="table-img"></td>
                            <td style="color:white; font-weight:bold;"><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo htmlspecialchars($row['genre']); ?></td>
                            <td style="color:#e94560; font-weight:bold;"><?php echo $row['score']; ?></td>
                            <td>
                                <a href="duzenle.php?id=<?php echo $row['id']; ?>" class="btn-action btn-edit"><i class="fas fa-pen"></i></a>
                                <a href="sil.php?id=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Silmek istediğine emin misin?');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:30px; color:#999;">Listenizde hiç oyun yok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>