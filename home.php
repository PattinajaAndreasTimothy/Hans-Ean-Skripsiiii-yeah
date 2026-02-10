<?php
// home.php - Mode Hybrid Database + Dummy

// ---------------------- 1. DUMMY DATA ARRAY (Fallback/Guaranteed Base) ----------------------
// Data ini adalah 6 data dasar yang dijamin muncul
$newsData = [
    [
        'id' => 1, 'title' => 'RRQ Hoshi Lolos ke Grand Final MSC 2024: King is Back!',
        'content' => 'Setelah perjuangan sengit, sang raja kembali menunjukkan dominasi mereka di kancah Asia. Simak analisis mendalam game penentu. Ini adalah berita global yang harus menjadi fokus utama.',
        'image_path' => 'assets/images/bg1.jpg', 
        'type' => 'rrq_global', 'created_at' => '2025-10-27 10:00:00'
    ],
    [
        'id' => 2, 'title' => 'Rekor Peserta Turnamen MLBB Mingguan RRQ Arena Pecah!',
        'content' => 'Antusiasme luar biasa terlihat pada turnamen MLBB mingguan. Total 50 tim lokal bersaing memperebutkan hadiah mingguan.',
        'image_path' => 'assets/images/bg2.jpg',
        'type' => 'rrq_arena', 'created_at' => '2025-10-26 14:30:00'
    ],
    [
        'id' => 3, 'title' => '5 Strategi Mikro DOTA 2 yang Mendominasi Patch Terbaru',
        'content' => 'Para ahli strategi menganalisis perubahan meta yang signifikan pada patch 7.36c. Sangat penting untuk diketahui oleh tim lokal Manado.',
        'image_path' => 'assets/images/bg3.jpg',
        'type' => 'esport_umum', 'created_at' => '2025-10-25 11:00:00'
    ],
    [
        'id' => 4, 'title' => 'Road to Local Champion: Tim Naga Sakti Puncaki Leaderboard VALORANT',
        'content' => 'Tim Naga Sakti berhasil mempertahankan posisi teratas setelah memenangkan 3 kali scrim berturut-turut di RRQ Arena Manado.',
        'image_path' => 'assets/images/bg4.jpg',
        'type' => 'rrq_arena', 'created_at' => '2025-10-24 16:00:00'
    ],
    [
        'id' => 5, 'title' => 'Turnamen Lokal PS5 FIFA 24 Hadir di RRQ Arena Manado!',
        'content' => 'Selain game utama, RRQ Arena Manado juga mengadakan kompetisi untuk game konsol guna memperluas komunitas.',
        'image_path' => 'assets/images/bg5.jpg',
        'type' => 'rrq_arena', 'created_at' => '2025-10-23 09:00:00'
    ],
    [
        'id' => 6, 'title' => 'RRQ Ryu Umumkan Roster Terbaru untuk PMPL ID',
        'content' => 'Berita tim PUBG Mobile RRQ yang baru saja merilis susunan pemain yang akan bertanding di liga utama.',
        'image_path' => 'assets/images/bg1.jpg',
        'type' => 'rrq_global', 'created_at' => '2025-10-22 18:00:00'
    ]
];

// --- LOGIKA GALERI HYBRID (Tanpa Kategori) ---
$galleryDummy = [
    ['id' => 101, 'title' => 'Gaming Station High-End', 'image_path' => 'assets/images/bg1.jpg'],
    ['id' => 102, 'title' => 'RRQ Kingdom Manado', 'image_path' => 'assets/images/bg2.jpg'],
    ['id' => 103, 'title' => 'Grand Opening Ceremony', 'image_path' => 'assets/images/bg3.jpg'],
    ['id' => 104, 'title' => 'Technical Room', 'image_path' => 'assets/images/bg4.jpg']
];

$finalGalleryData = $galleryDummy;

if (file_exists('db.php')) {
    include 'db.php';
    if (isset($conn) && !$conn->connect_error) {
        $q_gal = "SELECT * FROM gallery ORDER BY created_at DESC LIMIT 4";
        $res_gal = $conn->query($q_gal);
        if ($res_gal && $res_gal->num_rows > 0) {
            $dbGal = [];
            while($r = $res_gal->fetch_assoc()) { $dbGal[] = $r; }
            // Gabungkan data DB di depan, diikuti dummy jika perlu
            $finalGalleryData = array_merge($dbGal, $galleryDummy); 
        }
    }
}
$displayGallery = array_slice($finalGalleryData, 0, 4); // Ambil 4 foto terbaik

// Fungsi helper
function getCategoryLabel($type) {
    switch ($type) {
        case 'rrq_global': return ['label' => 'RRQ GLOBAL', 'class' => 'global'];
        case 'rrq_arena': return ['label' => 'RRQ MANADO', 'class' => 'manado'];
        case 'esport_umum': return ['label' => 'ESPORTS UMUM', 'class' => 'general'];
        default: return ['label' => 'UNKNOWN', 'class' => 'general'];
    }
}

// ---------------------- 2. LOGIKA PENGAMBILAN DATA HYBRID ----------------------

$finalNewsData = $newsData; // Mulai dengan data dummy

// Coba koneksi dan ambil data live
if (file_exists('db.php')) {
    include 'db.php';
    
    // Cek koneksi
    if (isset($conn) && !$conn->connect_error) {
        
        // Ambil SEMUA data dari DB
        $query = "SELECT id, title, content, image_path, type, created_at FROM news ORDER BY created_at DESC";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $dbNews = [];
            while($row = $result->fetch_assoc()) {
                $dbNews[] = $row;
            }
            
            $finalNewsData = $dbNews;
            
            // Logika Merge: Tambahkan dummy data yang TIDAK ADA di DB
            $dbIds = array_column($dbNews, 'id');

            foreach($newsData as $dummyItem) {
                // Periksa apakah ID dummy ada di list ID dari DB
                if (!in_array((int)$dummyItem['id'], $dbIds)) {
                    $finalNewsData[] = $dummyItem;
                }
            }
        }
        
    }
}

// 3. Sorting Data Akhir (Mengurutkan semua data, baik dummy maupun dari DB)
usort($finalNewsData, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// 4. Seleksi Konten untuk Homepage (Tactical Brief)

// Hero News (Global Terbaru - Ambil yang paling atas dari finalNewsData yang bertipe rrq_global)
$heroFilter = array_filter($finalNewsData, fn($n) => $n['type'] === 'rrq_global');
$heroNews = array_values($heroFilter); // Re-index array
$heroNews = !empty($heroNews) ? $heroNews[0] : null;

// Side Snippets (Ambil 2 lokal terbaru + 1 umum terbaru dari finalNewsData)
$arenaSnippets = array_slice(array_filter($finalNewsData, fn($n) => $n['type'] === 'rrq_arena'), 0, 2);
$umumSnippets = array_slice(array_filter($finalNewsData, fn($n) => $n['type'] === 'esport_umum'), 0, 1);
$snippetNews = array_merge($arenaSnippets, $umumSnippets);

// Sortir kembali snippetNews berdasarkan tanggal terbaru (diperlukan setelah merge)
usort($snippetNews, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>RRQ Arena Manado - Home</title>
  <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
  <link rel="stylesheet" href="assets/css/home.css">
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/header.php'; ?>

<section class="tactical-brief-section">
    <div class="brief-container">
        <div class="brief-title">
            <span class="highlight-text">RRQ</span> NEWS SECTION
        </div>

        <div class="brief-layout">
        
        <?php if ($heroNews): ?>
        <?php $heroCat = getCategoryLabel($heroNews['type']); ?>
        <a href="detail_news.php?id=<?php echo $heroNews['id']; ?>" class="hero-main-news">
            <img src="<?php echo htmlspecialchars($heroNews['image_path']); ?>" alt="<?php echo htmlspecialchars($heroNews['title']); ?>">
            <div class="hero-content">
                <span class="category-tag <?php echo $heroCat['class']; ?>"><?php echo $heroCat['label']; ?></span>
                <h2><?php echo htmlspecialchars($heroNews['title']); ?></h2>
                <p><?php echo htmlspecialchars(substr($heroNews['content'], 0, 120)); ?>... </p>
                <span class="read-more">BACA SELENGKAPNYA ></span>
            </div>
        </a>
        <?php endif; ?>

        <div class="side-news-snippets">
            <?php foreach ($snippetNews as $news): ?>
            <?php $snippetCat = getCategoryLabel($news['type']); ?>
            <a href="detail_news.php?id=<?php echo $news['id']; ?>" class="snippet-card">
                <img src="<?php echo htmlspecialchars($news['image_path']); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>">
                <div class="snippet-info">
                    <span class="category-tag-small <?php echo $snippetCat['class']; ?>"><?php echo $snippetCat['label']; ?></span>
                    <h4><?php echo htmlspecialchars($news['title']); ?></h4>
                    <small><?php echo date('d M Y', strtotime($news['created_at'])); ?></small>
                </div>
            </a>
            <?php endforeach; ?>
            
            <div class="view-all-link">
                <a href="news.php">Lihat Semua Berita di News Hub >></a>
            </div>
        </div>
    </div>
    </div>
</section>
<section class="divisions-section">
    <div class="container">
        <h3 class="divisions-title">
            <span class="highlight-text">THE BATTLEFIELD:</span> EXPLORE OUR DIVISIONS
        </h3>
        <div class="divisions-grid">
            
            <a href="mobilelegends/divisions.php" 
               class="division-card" 
               style="--division-accent: var(--rrq-red);"
            >
                <div class="bg-layer" style="background-image: url('assets/images/bg_mlbb.png');"></div>
                
                <div class="char-layer">
                    <img src="assets/images/char_mlbb.png" alt="MLBB Character" class="character-img">
                </div>
                
                <div class="card-overlay"></div>
                
                <div class="card-content">
                    <h4>MOBILE LEGENDS SQUAD</h4>
                    <span class="teaser-stat">40+ Tim Lokal Aktif | Leaderboard Tersedia</span> 
                </div>
            </a>

            <a href="divisions/efootball.php" 
               class="division-card" 
               style="--division-accent: var(--accent-yellow);"
            >
                <div class="bg-layer" style="background-image: url('assets/images/bg_efootball.png');"></div>
                <div class="char-layer">
                    <img src="assets/images/char_efootball.png" alt="eFootball Character" class="character-img">
                </div>
                
                <div class="card-overlay"></div>
                
                <div class="card-content">
                    <h4>EFOOTBALL PRO ARENA</h4>
                    <span class="teaser-stat">Turnamen Mingguan PS5 | Ranking Pemain Lokal</span>
                </div>
            </a>

            <a href="divisions/tekken-8.php" 
               class="division-card" 
               style="--division-accent: #00FFFF;"
            >
                <div class="bg-layer" style="background-image: url('assets/images/bg_tekken.png');"></div>
                <div class="char-layer">
                    <img src="assets/images/char_tekken.png" alt="Tekken 8 Character" class="character-img">
                </div>
                
                <div class="card-overlay"></div>
                
                <div class="card-content">
                    <h4>TEKKEN 8 DOJO</h4>
                    <span class="teaser-stat">Duel Harian | Puncaki Leaderboard Kazuya</span>
                </div>
            </a>
            
        </div>
    </div>
</section>
<section class="gallery-home-section">
    <div class="container">
        <h3 class="divisions-title">
            <span class="highlight-text">MOMENTS:</span> INSIDE RRQ ARENA
        </h3>
        
        <div class="gallery-grid">
            <?php foreach($displayGallery as $item): ?>
            <div class="gallery-card">
                <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                <div class="gallery-overlay">
                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                    <a href="<?php echo htmlspecialchars($item['image_path']); ?>" download class="download-btn">
                         DOWNLOAD IMAGE
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="view-all-container" style="text-align: center;">
            <a href="galeri.php" class="view-all-btn">LIHAT SEMUA GALERI >></a>
        </div>
    </div>
</section>
<section class="partners-section">
    <div class="container">
        <div class="partners-header">
            <h3 class="divisions-title" style="margin-bottom: 10px;">
                <span class="highlight-text">OFFICIAL</span> PARTNERS
            </h3>
            <p class="partners-subtitle">Ekosistem pendukung RRQ Arena Manado.</p>
        </div>

        <div class="partners-grid">
            <?php
            // Ambil data langsung dari database agar otomatis mengikuti input phpMyAdmin
            if (isset($conn) && !$conn->connect_error) {
                $q_part = "SELECT * FROM partners ORDER BY id ASC";
                $res_part = $conn->query($q_part);
                
                if ($res_part && $res_part->num_rows > 0) {
                    while ($p = $res_part->fetch_assoc()) { ?>
                        <a href="<?php echo htmlspecialchars($p['website_url']); ?>" target="_blank" class="partner-item">
                            <div class="partner-glass">
                                <img src="<?php echo htmlspecialchars($p['logo_path']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                            </div>
                        </a>
                    <?php }
                } else {
                    echo "<p style='text-align:center; grid-column: 1/-1;'>Partner akan segera hadir.</p>";
                }
            }
            ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
</body>
</html>