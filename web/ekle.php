<?php
session_start();
require '../conn/baglan.php';

if (!isset($_SESSION['loggedin'])) { header("location: web/login.php"); exit; }


$my_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

if ($my_id == 0) {
    echo "HATA: Kullanıcı ID'si bulunamadı. Lütfen çıkış yapıp tekrar giriş yap.";
    exit;
}

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $genre = $_POST['genre'];
    $score = $_POST['score'];
    $desc  = $_POST['description'];
    
    $target_dir = "../style/uploads/"; 
    $file_name = time() . "_" . basename($_FILES["image"]["name"]);
    $target_file = $target_dir . $file_name;
    $db_path = "uploads/" . $file_name;

    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
        
        $stmt = $conn->prepare("INSERT INTO games (user_id, title, genre, score, description, image_path) VALUES (?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("ississ", $my_id, $title, $genre, $score, $desc, $db_path);

        if ($stmt->execute()) { 
            header("location: /index.php"); 
            exit; 
        } else { 
            $msg = "Veritabanı hatası: " . $stmt->error; 
        }
    } else {
        $msg = "Resim yüklenirken hata oluştu.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Oyun Ekle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css">
     <style>
    /* Form Yan Yana Dursun Ama Mobilde Alt Alta Geçsin */
    .form-row-responsive {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
    }

    @media (max-width: 600px) {
        .form-row-responsive {
            flex-direction: column; /* Mobilde alt alta diz */
        }
        .col-score {
            flex: auto !important; /* Genişlik sınırını kaldır */
            width: 100%;
        }
    }
         .form-responsive { display: flex; gap: 15px; margin-bottom: 15px; }
    
    @media (max-width: 600px) {
        .form-responsive { flex-direction: column; } /* Mobilde alt alta diz */
        .puan-kutusu { flex: auto !important; width: 100%; } /* Puan kutusunu genişlet */
    }
</style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="stat-card" style="padding: 40px; text-align: left;">
            <h2 style="color:#e94560; border-bottom:1px solid #333; padding-bottom:15px; margin-top:0;">
                <i class="fas fa-gamepad"></i> YENİ OYUN EKLE
            </h2>
            
            <?php if($msg) echo "<div style='background:#c0392b; color:white; padding:10px; border-radius:5px; margin-bottom:20px;'>$msg</div>"; ?>
            
            <form method="post" enctype="multipart/form-data">
                
               <div class="form-responsive">
    			<div class="col" style="flex:1;">
       			 <label style="color:#a0a0a0; display:block; margin-bottom:5px;">Oyun Adı</label>
        			<input type="text" name="title" class="form-control" placeholder="Örn: God of War" required style="width:100%; padding:10px; background:#0f0f1a; border:1px solid #333; color:white; border-radius:4px;">
    			</div>
    
    			<div class="col puan-kutusu" style="flex: 0 0 150px;">
        			<label style="color:#a0a0a0; display:block; margin-bottom:5px;">Puan (1-10)</label>
        				<input type="number" name="score" min="1" max="10" class="form-control" value="8" required
               style="width:100%; padding:10px; background:#0f0f1a; border:1px solid #333; color:white; border-radius:4px;">
    			</div>
				</div>

                <div class="form-group" style="margin-bottom:15px;">
                    <label style="color:#a0a0a0; display:block; margin-bottom:5px;">Tür</label>
                    <input type="text" name="genre" class="form-control" placeholder="Örn: Aksiyon, Macera" required
                           style="width:100%; padding:10px; background:#0f0f1a; border:1px solid #333; color:white; border-radius:4px;">
                </div>

                <div class="form-group" style="margin-bottom:15px;">
                    <label style="color:#a0a0a0; display:block; margin-bottom:5px;">Kapak Görseli</label>
                    <label for="file-upload" class="custom-file-upload" 
                           style="border:1px dashed #e94560; padding:10px; display:block; text-align:center; cursor:pointer; color:#e94560;">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span id="file-label">Resim seçmek için tıklayın</span>
                    </label>
                    <input id="file-upload" type="file" name="image" required onchange="onFileSelected(event)" style="display:none;">
                    
                    <div id="preview-box" style="display:none; margin-top:10px; text-align:center;">
                        <img id="preview-img" src="" style="max-height:150px; border-radius:5px;">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:15px;">
                    <label style="color:#a0a0a0; display:block; margin-bottom:5px;">Açıklama</label>
                    <textarea name="description" rows="5" class="form-control" placeholder="Oyun hakkında kısa bilgi..."
                              style="width:100%; padding:10px; background:#0f0f1a; border:1px solid #333; color:white; border-radius:4px; font-family:inherit;"></textarea>
                </div>

                <button type="submit" class="btn-submit" 
                        style="background:#e94560; color:white; border:none; padding:12px 20px; border-radius:4px; font-weight:bold; cursor:pointer; width:100%;">
                    <i class="fas fa-save"></i> KAYDET
                </button>
            </form>
        </div>
    </div>

    <script>
        function onFileSelected(event) {
            var selectedFile = event.target.files[0];
            var reader = new FileReader();
            var imgtag = document.getElementById("preview-img");
            var label = document.getElementById("file-label");
            var box = document.getElementById("preview-box");

            imgtag.title = selectedFile.name;
            label.innerText = selectedFile.name;

            reader.onload = function(event) {
                imgtag.src = event.target.result;
                box.style.display = "block";
            };
            reader.readAsDataURL(selectedFile);
        }
    </script>
</body>
</html>