<?php
session_start();
require '../conn/baglan.php';

// --- GÜVENLİK ---
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$my_id = $_SESSION['user_id'];
$me = $conn->query("SELECT role FROM users WHERE id = $my_id")->fetch_assoc();
if ($me['role'] != 'admin') { header("Location: ../Proje/index.php"); exit; }

// --- GENEL TOPLAMLAR ---
$total_users = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$total_games = $conn->query("SELECT COUNT(*) as c FROM games")->fetch_assoc()['c'];
$total_comments = $conn->query("SELECT COUNT(*) as c FROM comments")->fetch_assoc()['c'];

// --- ZAMAN FİLTRESİ AYARLARI (ORTAK) ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'weekly';
$time_labels = [];
$date_ranges = []; // Sorgular için tarih aralıklarını tutar

// Döngü sınırlarını belirle
if ($filter == 'daily') {
    $loop = 24; $step = 'hours'; $format = 'H:i'; $title_suffix = "Son 24 Saat";
} elseif ($filter == 'monthly') {
    $loop = 30; $step = 'days'; $format = 'd.m'; $title_suffix = "Son 30 Gün";
} elseif ($filter == 'yearly') {
    $loop = 12; $step = 'months'; $format = 'M Y'; $title_suffix = "Son 1 Yıl";
} else { // weekly
    $loop = 7; $step = 'days'; $format = 'D'; $title_suffix = "Son 7 Gün";
}

// Tarih etiketlerini ve aralıklarını oluştur
for ($i = $loop - 1; $i >= 0; $i--) {
    if ($filter == 'daily') {
        $start = date('Y-m-d H:00:00', strtotime("-$i hours"));
        $end = date('Y-m-d H:59:59', strtotime("-$i hours"));
    } elseif ($filter == 'yearly') {
        $start = date('Y-m-01', strtotime("-$i months"));
        $end = date('Y-m-t', strtotime("-$i months"));
    } else {
        $d = date('Y-m-d', strtotime("-$i days"));
        $start = "$d 00:00:00"; $end = "$d 23:59:59";
    }
    $time_labels[] = date($format, strtotime($start));
    $date_ranges[] = ['start' => $start, 'end' => $end];
}

// --- GRAFİK 1: OYUNLAR ---
$game_data = [];
foreach ($date_ranges as $range) {
    $s = $range['start']; $e = $range['end'];
    $sql = "SELECT COUNT(*) as c FROM games WHERE created_at BETWEEN '$s' AND '$e'";
    $game_data[] = $conn->query($sql)->fetch_assoc()['c'];
}

// --- GRAFİK 2: KULLANICILAR ---
// Filtre: 'new' (Yeni Kayıtlar) veya 'active' (Giriş Yapanlar)
$user_type = isset($_GET['user_type']) ? $_GET['user_type'] : 'new';
$user_data = [];
$user_chart_label = ($user_type == 'active') ? 'Giriş Yapan Kullanıcılar' : 'Yeni Kayıt Olanlar';
$user_chart_color = ($user_type == 'active') ? '#f1c40f' : '#3498db'; // Sarı veya Mavi

foreach ($date_ranges as $range) {
    $s = $range['start']; $e = $range['end'];
    
    if ($user_type == 'active') {
        // O tarihte giriş yapmış olanlar (last_login)
        $sql = "SELECT COUNT(*) as c FROM users WHERE last_login BETWEEN '$s' AND '$e'";
    } else {
        // O tarihte kayıt olmuş olanlar (created_at)
        // created_at sütunu yoksa 'reg_date' vs olabilir, kontrol et!
        // Varsayılan olarak created_at kullanıyoruz.
        $sql = "SELECT COUNT(*) as c FROM users WHERE created_at BETWEEN '$s' AND '$e'";
    }
    $user_data[] = $conn->query($sql)->fetch_assoc()['c'];
}

// --- LİSTELEME ---
$search_user = isset($_GET['search_user']) ? $_GET['search_user'] : '';
$users = $conn->query("SELECT * FROM users WHERE username LIKE '%$search_user%' ORDER BY id DESC LIMIT 10");

$search_game = isset($_GET['search_game']) ? $_GET['search_game'] : '';
$games = $conn->query("SELECT g.*, u.username FROM games g JOIN users u ON g.user_id = u.id WHERE g.title LIKE '%$search_game%' ORDER BY g.created_at DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../style/main.css">
    <link rel="stylesheet" href="../style/navbar.css">
    
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #16213e; padding: 20px; border-radius: 10px; border-left: 5px solid #e94560; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .stat-info h3 { margin: 0; font-size: 2.5rem; color: white; }
        .stat-info p { margin: 0; color: #a0a0a0; font-size: 0.9rem; text-transform: uppercase; }
        .stat-icon { font-size: 2.5rem; color: #e94560; opacity: 0.5; }

        .panel-box { background: #16213e; padding: 20px; border-radius: 10px; margin-bottom: 30px; border: 1px solid #333; }
        .panel-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 10px; }
        .panel-title { color: white; font-size: 1.2rem; font-weight: bold; }
        
        /* FİLTRE BUTONLARI */
        .chart-filters { display: flex; gap: 10px; flex-wrap: wrap; }
        .filter-group { display: flex; gap: 5px; background: #0f0f1a; padding: 5px; border-radius: 5px; border: 1px solid #333; }
        .filter-btn { padding: 5px 12px; border-radius: 4px; color: #aaa; text-decoration: none; font-size: 0.85rem; transition: 0.3s; }
        .filter-btn:hover { color: white; }
        .filter-btn.active { background: #e94560; color: white; }
        .filter-btn.active-blue { background: #3498db; color: white; }
        
        table { width: 100%; border-collapse: collapse; color: #ddd; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #333; }
        th { background: #0f0f1a; color: #e94560; font-weight: bold; }
        tr:hover { background: #1a1a2e; }
        .btn-sm { padding: 5px 10px; font-size: 0.8rem; border-radius: 4px; color: white; text-decoration: none; }
        .btn-del { background: #c0392b; }
        .btn-view { background: #2980b9; }
        .search-input { background: #0f0f1a; border: 1px solid #444; color: white; padding: 5px 10px; border-radius: 5px; }
        .search-btn { background: #e94560; border: none; color: white; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <h1 style="color:white; margin-bottom:20px;">👑 Admin Dashboard</h1>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Toplam Kullanıcı</p>
                </div>
                <div class="stat-icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $total_games; ?></h3>
                    <p>Toplam Oyun</p>
                </div>
                <div class="stat-icon"><i class="fas fa-gamepad"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $total_comments; ?></h3>
                    <p>Toplam Yorum</p>
                </div>
                <div class="stat-icon"><i class="fas fa-comments"></i></div>
            </div>
        </div>
        
        <div style="margin-bottom: 20px; display:flex; justify-content:flex-end;">
             <div class="filter-group">
                <span style="color:#777; font-size:0.8rem; padding:5px;">Zaman:</span>
                <a href="?filter=daily&user_type=<?php echo $user_type; ?>" class="filter-btn <?php echo ($filter=='daily')?'active':''; ?>">24S</a>
                <a href="?filter=weekly&user_type=<?php echo $user_type; ?>" class="filter-btn <?php echo ($filter=='weekly')?'active':''; ?>">7G</a>
                <a href="?filter=monthly&user_type=<?php echo $user_type; ?>" class="filter-btn <?php echo ($filter=='monthly')?'active':''; ?>">30G</a>
                <a href="?filter=yearly&user_type=<?php echo $user_type; ?>" class="filter-btn <?php echo ($filter=='yearly')?'active':''; ?>">1Y</a>
            </div>
        </div>

        <div class="panel-box">
            <div class="panel-header">
                <span class="panel-title">🎮 Oyun Ekleme İstatistiği (<?php echo $title_suffix; ?>)</span>
            </div>
            <div style="height: 300px;">
                <canvas id="gameChart"></canvas>
            </div>
        </div>

        <div class="panel-box">
            <div class="panel-header">
                <span class="panel-title">👥 Kullanıcı Grafiği (<?php echo $title_suffix; ?>)</span>
                <div class="filter-group">
                    <a href="?filter=<?php echo $filter; ?>&user_type=new" class="filter-btn <?php echo ($user_type=='new')?'active-blue':''; ?>">
                        <i class="fas fa-user-plus"></i> Yeni Kayıt
                    </a>
                    <a href="?filter=<?php echo $filter; ?>&user_type=active" class="filter-btn <?php echo ($user_type=='active')?'active-blue':''; ?>">
                        <i class="fas fa-signal"></i> Aktif Olanlar
                    </a>
                </div>
            </div>
            <div style="height: 300px;">
                <canvas id="userChart"></canvas>
            </div>
        </div>

        <div class="panel-box">
            <div class="panel-header">
                <span class="panel-title">👥 Kullanıcılar</span>
                <form method="GET">
                    <input type="text" name="search_user" placeholder="Kullanıcı ara..." class="search-input" value="<?php echo htmlspecialchars($search_user); ?>">
                    <button type="submit" class="search-btn">Ara</button>
                </form>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Kullanıcı</th><th>Son Giriş</th><th>Rol</th><th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $u['id']; ?></td>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td>
                            <?php echo isset($u['last_login']) ? date("d.m.Y H:i", strtotime($u['last_login'])) : '<span style="color:#777">Hiç girmedi</span>'; ?>
                        </td>
                        <td><?php echo ($u['role']=='admin') ? '<b style="color:#e94560">ADMIN</b>' : 'User'; ?></td>
                        <td>
                            <?php if($u['id']!=$my_id): ?>
                            <a href="admin_islem.php?del_user=<?php echo $u['id']; ?>" class="btn-sm btn-del" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="panel-box">
            <div class="panel-header">
                <span class="panel-title">🎮 Oyunlar</span>
                <form method="GET">
                    <input type="text" name="search_game" placeholder="Oyun ara..." class="search-input" value="<?php echo htmlspecialchars($search_game); ?>">
                    <button type="submit" class="search-btn">Ara</button>
                </form>
            </div>
            <table>
                <thead>
                    <tr><th>Resim</th><th>Oyun</th><th>Ekleyen</th><th>Puan</th><th>İşlem</th></tr>
                </thead>
                <tbody>
                    <?php while($g = $games->fetch_assoc()): ?>
                    <tr>
                        <td><img src="uploads/<?php echo $g['image_path']; ?>" width="40" style="border-radius:4px;"></td>
                        <td><?php echo htmlspecialchars($g['title']); ?></td>
                        <td><?php echo htmlspecialchars($g['username']); ?></td>
                        <td><?php echo $g['score']; ?></td>
                        <td>
                            <a href="oyun_detay.php?id=<?php echo $g['id']; ?>" class="btn-sm btn-view" target="_blank"><i class="fas fa-eye"></i></a>
                            <a href="admin_islem.php?del_game=<?php echo $g['id']; ?>" class="btn-sm btn-del" onclick="return confirm('Sil?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // ORTAK AYARLAR
        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { color: 'white' } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#333' }, ticks: { color: '#aaa', precision: 0 } },
                x: { grid: { color: '#333' }, ticks: { color: '#aaa' } }
            }
        };

        // 1. OYUN GRAFİĞİ
        new Chart(document.getElementById('gameChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($time_labels); ?>,
                datasets: [{
                    label: 'Eklenen Oyun',
                    data: <?php echo json_encode($game_data); ?>,
                    borderColor: '#e94560',
                    backgroundColor: 'rgba(233, 69, 96, 0.2)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: commonOptions
        });

        // 2. KULLANICI GRAFİĞİ
        new Chart(document.getElementById('userChart'), {
            type: 'bar', // Bar grafiği kullanıcılar için daha iyi
            data: {
                labels: <?php echo json_encode($time_labels); ?>,
                datasets: [{
                    label: '<?php echo $user_chart_label; ?>',
                    data: <?php echo json_encode($user_data); ?>,
                    backgroundColor: '<?php echo $user_chart_color; ?>', // Mavi veya Sarı
                    borderWidth: 0,
                    borderRadius: 4
                }]
            },
            options: commonOptions
        });
    </script>
</body>
</html>