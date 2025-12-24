<?php
session_start();
require '../conn/baglan.php';

if (!isset($_SESSION['loggedin'])) { header("location: login.php"); exit; }
$my_id = $_SESSION['user_id']; 

if (!isset($_GET['id'])) { header("location: index.php"); exit; }
$game_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM games WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $game_id, $my_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) { header("location: index.php"); exit; }

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $genre = $_POST['genre'];
    $score = $_POST['score'];
    $desc = $_POST['description'];
    
    if (!empty($_FILES['image']['name'])) {
        $target_dir = "../style/uploads/";
        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $file_name;
        $db_path = "uploads/" . $file_name;
        
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
        
        if(file_exists("../style/" . $row['image_path'])) { unlink("../style/" . $row['image_path']); }

        $upd = $conn->prepare("UPDATE games SET title=?, genre=?, score=?, description=?, image_path=? WHERE id=? AND user_id=?");
        $upd->bind_param("ssissii", $title, $genre, $score, $desc, $db_path, $game_id, $my_id);
    } else {
        $upd = $conn->prepare("UPDATE games SET title=?, genre=?, score=?, description=? WHERE id=? AND user_id=?");
        $upd->bind_param("ssisii", $title, $genre, $score, $desc, $game_id, $my_id);
    }

    if ($upd->execute()) {
        header("location: index.php");
        exit;
    } else {
        $msg = "Güncelleme hatası.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Düzenle</title>
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container">
        <div class="stat-card" style="padding:40px; text-align:left;">
            <h2 style="color:#f1c40f;">OYUNU DÜZENLE</h2>
            <?php if($msg) echo "<p style='color:red'>$msg</p>"; ?>
            
            <form method="post" enctype="multipart/form-data">
                <label style="color:#ccc;">Oyun Adı</label>
                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($row['title']); ?>" required style="margin-bottom:15px; width:100%; padding:10px;">
                
                <label style="color:#ccc;">Puan</label>
                <input type="number" name="score" class="form-control" value="<?php echo $row['score']; ?>" required style="margin-bottom:15px; width:100%; padding:10px;">
                
                <label style="color:#ccc;">Tür</label>
                <input type="text" name="genre" class="form-control" value="<?php echo htmlspecialchars($row['genre']); ?>" required style="margin-bottom:15px; width:100%; padding:10px;">
                
                <label style="color:#ccc;">Açıklama</label>
                <textarea name="description" class="form-control" rows="4" style="margin-bottom:15px; width:100%; padding:10px;"><?php echo htmlspecialchars($row['description']); ?></textarea>
                
                <label style="color:#ccc;">Resim Değiştir (İsteğe Bağlı)</label>
                <input type="file" name="image" class="form-control" style="margin-bottom:15px;">
                
                <button type="submit" class="btn-action btn-edit" style="width:100%; padding:10px; border:none; cursor:pointer;">GÜNCELLE</button>
            </form>
        </div>
    </div>
</body>
</html>