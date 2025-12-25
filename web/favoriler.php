<?php
session_start();
require '../conn/baglan.php';

// Giriş kontrolü
if (!isset($_SESSION['loggedin'])) { header("location: login.php"); exit; }

$user_id = $_SESSION['user_id'];

// --- SAYFALAMA VE FİLTRE AYARLARI ---
$limit = 10; // Sayfa başı kaç oyun
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filtre Değişkenleri
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$genre = isset($_GET['genre']) ? $_GET['genre'] : "";
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : "";
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : "";

// --- SORGUYU OLUŞTURMA (DİNAMİK) ---
// Temel sorgu: Favoriler tablosu ile Oyunlar tablosunu birleştir
$sql_base = "FROM favorites f JOIN games g ON f.game_id = g.id WHERE f.user_id = $user_id";

// Filtreleri ekle
if (!empty($search)) {
    $sql_base .= " AND g.title LIKE '%" . $conn->real_escape_string($search) . "%'";
}
if (!empty($genre)) {
    $sql_base .= " AND g.genre = '" . $conn->real_escape_string($genre) . "'";
}
if (!empty($start_date)) {
    $sql_base .= " AND f.created_at >= '$start_date 00:00:00'";
}
if (!empty($end_date)) {
    $sql_base .= " AND f.created_at <= '$end_date 23:59:59'";
}

// 1. TOPLAM SAYIYI BUL (Sayfalama için)
$total_sql = "SELECT COUNT(*) as total " . $sql_base;
$total_result = $conn->query($total_sql);
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// 2. VERİLERİ ÇEK (Sıralama ve Limit ile)
// Varsayılan sıralama: En son eklenen favori en üstte (f.created_at DESC)
$main_sql = "SELECT g.*, f.created_at as fav_date " . $sql_base . " ORDER BY f.created_at DESC LIMIT $offset, $limit";
$result = $conn->query($main_sql);

// URL parametrelerini korumak için fonksiyon (Sayfa değiştirince filtre gitmesin diye)
function build_url($new_page) {
    $params = $_GET;
    $params['page'] = $new_page;
    return '?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Favorilerim</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/dashboard.css">
    
    <style>
        /* Filtre Alanı Tasarımı */
        .filter-bar {
            background: #16213e;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 5px solid #e94560;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: end;
        }
        .filter-group { flex: 1; min-width: 150px; }
        .filter-group label { display: block; color: #a0a0a0; font-size: 0.9rem; margin-bottom: 5px; }
        .filter-input {
            width: 100%; padding: 10px; background: #0f0f1a; border: 1px solid #333;
            color: white; border-radius: 5px; font-size: 0.9rem;
        }
        .filter-btn {
            padding: 10px 25px; background: #e94560; color: white; border: none;
            border-radius: 5px; cursor: pointer; font-weight: bold; height: 38px;
        }
        
        /* Oyun Listesi (Grid yerine Liste tercih ettim detaylar görünsün diye, istersen Grid yapabiliriz) */
        .fav-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .fav-card {
            background: #16213e; border-radius: 10px; overflow: hidden; position: relative;
            transition: transform 0.3s; border: 1px solid #333;
        }
        .fav-card:hover { transform: translateY(-5px); border-color: #e94560; }
        .fav-img { width: 100%; height: 350px; object-fit: cover; }
        .fav-content { padding: 15px; }
        .fav-title { font-size: 1.1rem; font-weight: bold; color: white; margin-bottom: 5px; display: block; text-decoration: none; }
        .fav-date { font-size: 0.8rem; color: #777; margin-top: 10px; display: block; }
        .remove-fav {
            position: absolute; top: 10px; right: 10px; background: rgba(0,0,0,0.7);
            color: #e94560; width: 30px; height: 30px; border-radius: 50%;
            display: flex; justify-content: center; align-items: center; cursor: pointer;
            transition: 0.3s;
        }
        .remove-fav:hover { background: #e94560; color: white; }

        /* Sayfalama */
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 30px; }
        .page-link {
            padding: 8px 15px; background: #16213e; color: white; border-radius: 5px;
            text-decoration: none; border: 1px solid #333; transition: 0.3s;
        }
        .page-link:hover, .page-link.active { background: #e94560; border-color: #e94560; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <h2 style="color:#e94560; border-bottom:1px solid #333; padding-bottom:15px;">
            <i class="fas fa-heart"></i> FAVORİLERİM
        </h2>

        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label>Oyun Adı</label>
                <input type="text" name="search" class="filter-input" placeholder="Oyun ara..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="filter-group">
                <label>Tür</label>
                <select name="genre" class="filter-input">
                    <option value="">Tümü</option>
                    <?php
                    // Türleri veritabanından çekmek daha mantıklı ama şimdilik manuel liste
                    $genres = ["Aksiyon", "Macera", "RPG", "FPS", "Strateji", "Spor", "Yarış", "Korku", "Simülasyon", "Diğer"];
                    foreach($genres as $g) {
                        $sel = ($genre == $g) ? 'selected' : '';
                        echo "<option value='$g' $sel>$g</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Başlangıç Tarihi</label>
                <input type="date" name="start_date" class="filter-input" value="<?php echo htmlspecialchars($start_date); ?>">
            </div>

            <div class="filter-group">
                <label>Bitiş Tarihi</label>
                <input type="date" name="end_date" class="filter-input" value="<?php echo htmlspecialchars($end_date); ?>">
            </div>

            <button type="submit" class="filter-btn"><i class="fas fa-filter"></i> Filtrele</button>
            <?php if(!empty($search) || !empty($genre) || !empty($start_date)): ?>
                <a href="favoriler.php" style="color:#aaa; text-decoration:underline; font-size:0.9rem; align-self:center; margin-bottom:5px;">Temizle</a>
            <?php endif; ?>
        </form>

        <?php if ($result->num_rows > 0): ?>
            <div class="fav-grid">
                <?php while($row = $result->fetch_assoc()): ?>
                    <div class="fav-card">
                        <a href="oyun_detay.php?id=<?php echo $row['id']; ?>&action=fav" class="remove-fav" title="Favorilerden Çıkar" onclick="return confirm('Favorilerden çıkarmak istiyor musun?');">
                            <i class="fas fa-times"></i>
                        </a>

                        <a href="oyun_detay.php?id=<?php echo $row['id']; ?>">
                            <img src="uploads/<?php echo $row['image_path']; ?>" class="fav-img">
                        </a>
                        
                        <div class="fav-content">
                            <a href="oyun_detay.php?id=<?php echo $row['id']; ?>" class="fav-title">
                                <?php echo htmlspecialchars($row['title']); ?>
                            </a>
                            
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span style="background:#333; padding:2px 8px; border-radius:4px; font-size:0.8rem; color:#ccc;">
                                    <?php echo $row['genre']; ?>
                                </span>
                                <span style="color:#e94560; font-weight:bold;">
                                    <?php echo $row['score']; ?>/10
                                </span>
                            </div>

                            <span class="fav-date">
                                <i class="far fa-calendar-alt"></i> Eklendi: <?php echo date("d.m.Y", strtotime($row['fav_date'])); ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?>
                        <a href="<?php echo build_url($page - 1); ?>" class="page-link"><i class="fas fa-chevron-left"></i> Önceki</a>
                    <?php endif; ?>

                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="<?php echo build_url($i); ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if($page < $total_pages): ?>
                        <a href="<?php echo build_url($page + 1); ?>" class="page-link">Sonraki <i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div style="text-align:center; padding:50px; color:#777;">
                <i class="far fa-heart" style="font-size:3rem; margin-bottom:15px;"></i><br>
                <?php if(!empty($search) || !empty($genre)): ?>
                    Aradığın kriterlere uygun favori bulunamadı.
                <?php else: ?>
                    Henüz favorilerine oyun eklememişsin.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>