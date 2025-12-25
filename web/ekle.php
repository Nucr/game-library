<?php
session_start();
// Bir üst klasördeki bağlantı dosyasına gidiyoruz
require '../conn/baglan.php';

// Giriş yapılmamışsa login sayfasına at
if (!isset($_SESSION['loggedin'])) { header("location: login.php"); exit; }

$my_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

if ($my_id == 0) {
    echo "HATA: Kullanıcı ID'si bulunamadı. Lütfen çıkış yapıp tekrar giriş yap.";
    exit;
}

$msg = "";

// Form gönderildiğinde çalışacak kısım
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $genre = $_POST['genre']; // Açılır menüden gelen veri
    $score = $_POST['score'];
    $desc  = $_POST['description'];
    
    // Resim Yükleme Ayarları
    // Resimler web klasörünün içindeki uploads klasörüne gidecek
    $target_dir = "uploads/"; 
    
    // Klasör yoksa oluştur (Garanti olsun)
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

    // Dosya ismini benzersiz yap (çakışma olmasın diye time ekliyoruz)
    $file_name = time() . "_" . basename($_FILES["image"]["name"]);
    $target_file = $target_dir . $file_name;
    
    // Veritabanına sadece dosya adını kaydediyoruz
    $db_path = $file_name;

    // Resmi klasöre taşı
    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
        
        $stmt = $conn->prepare("INSERT INTO games (user_id, title, genre, score, description, image_path) VALUES (?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("ississ", $my_id, $title, $genre, $score, $desc, $db_path);

    if ($stmt->execute()) { 
            echo "
            <script>
                alert('✅ Oyun başarıyla arşive eklendi!');
                // Tarayıcıya tam adresi veriyoruz: localhost -> Proje -> index.php
                window.location.href = '../Proje/index.php';
            </script>";
            exit; 
        } else { 
            $msg = "Veritabanı hatası: " . $stmt->error; 
        }
    } else {
        $msg = "Resim yüklenirken hata oluştu. Lütfen dosya boyutunu veya türünü kontrol et.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Oyun Ekle</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css">
    
    <style>
    /* Responsive Form Düzeni */
    .form-row-responsive { display: flex; gap: 15px; margin-bottom: 15px; }
    .container { max-width: 600px; margin: 30px auto; }
    
    /* Input Tasarımları */
    .dark-input {
        width: 100%;
        padding: 12px;
        background: #0f0f1a;
        border: 1px solid #333;
        color: white;
        border-radius: 6px;
        box-sizing: border-box;
        font-size: 1rem;
        transition: border-color 0.3s;
    }
    .dark-input:focus {
        border-color: #e94560;
        outline: none;
    }
    
    .input-label {
        color: #a0a0a0;
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        font-size: 0.9rem;
    }

    /* Mobilde Alt Alta Geçsin */
    @media (max-width: 600px) {
        .form-row-responsive { flex-direction: column; } 
        .puan-kutusu { width: 100% !important; flex: auto !important; }
    }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="stat-card" style="padding: 30px; text-align: left; border-top: 4px solid #e94560;">
            <h2 style="color:#e94560; border-bottom:1px solid #333; padding-bottom:15px; margin-top:0;">
                <i class="fas fa-plus-circle"></i> YENİ OYUN EKLE
            </h2>
            
            <?php if($msg) echo "<div style='background:#c0392b; color:white; padding:10px; border-radius:5px; margin-bottom:20px;'>$msg</div>"; ?>
            
            <form method="post" enctype="multipart/form-data">
                
               <div class="form-row-responsive">
                    <div style="flex:1;">
                        <label class="input-label">Oyun Adı</label>
                        <input type="text" name="title" class="dark-input" placeholder="Örn: The Witcher 3" required>
                    </div>
        
                    <div class="puan-kutusu" style="flex: 0 0 100px;">
                        <label class="input-label">Puan</label>
                        <input type="number" name="score" min="1" max="10" value="8" class="dark-input" required>
                    </div>
                </div>

                <div style="margin-bottom:20px;">
                    <label class="input-label">Oyun Türü</label>
                    <select name="genre" class="dark-input" required style="cursor: pointer;">
                        <option value="" disabled selected>Bir tür seçin...</option>
                        <option value="Aksiyon">Aksiyon</option>
                        <option value="Macera">Macera</option>
                        <option value="RPG (Rol Yapma)">RPG (Rol Yapma)</option>
                        <option value="FPS (Nişancı)">FPS (Nişancı)</option>
                        <option value="Strateji">Strateji</option>
                        <option value="Spor">Spor</option>
                        <option value="Yarış">Yarış</option>
                        <option value="Korku">Korku</option>
                        <option value="Simülasyon">Simülasyon</option>
                        <option value="Puzzle">Puzzle</option>
                        <option value="Diğer">Diğer</option>
                    </select>
                </div>

                <div style="margin-bottom:20px;">
                    <label class="input-label">Kapak Görseli</label>
                    <label for="file-upload" style="border:2px dashed #333; padding:20px; display:block; text-align:center; cursor:pointer; color:#e94560; border-radius:6px; transition:0.3s;" onmouseover="this.style.borderColor='#e94560'" onmouseout="this.style.borderColor='#333'">
                        <i class="fas fa-cloud-upload-alt" style="font-size:24px; margin-bottom:10px;"></i><br>
                        <span id="file-label">Resim seçmek için tıklayın veya sürükleyin</span>
                    </label>
                    <input id="file-upload" type="file" name="image" required onchange="onFileSelected(event)" style="display:none;" accept="image/*">
                    
                    <div id="preview-box" style="display:none; margin-top:15px; text-align:center;">
                        <img id="preview-img" src="" style="max-height:200px; border-radius:6px; box-shadow: 0 4px 10px rgba(0,0,0,0.5);">
                    </div>
                </div>

                <div style="margin-bottom:20px;">
                    <label class="input-label">Açıklama / İnceleme</label>
                    <textarea name="description" rows="5" class="dark-input" placeholder="Oyun hakkında düşüncelerin, hikayesi veya notların..." style="font-family: inherit; resize: vertical;"></textarea>
                </div>

                <button type="submit" style="background:#e94560; color:white; border:none; padding:15px 20px; border-radius:6px; font-weight:bold; cursor:pointer; width:100%; font-size:1.1rem; transition:0.3s; display:flex; align-items:center; justify-content:center; gap:10px;">
                    <i class="fas fa-save"></i> 
                    ARŞİVE EKLE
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

            if(selectedFile){
                label.innerText = "Seçilen: " + selectedFile.name;
                label.style.color = "#4cd137"; // Seçilince yeşil yap
                
                reader.onload = function(event) {
                    imgtag.src = event.target.result;
                    box.style.display = "block";
                };
                reader.readAsDataURL(selectedFile);
            }
        }
    </script>
</body>
</html>