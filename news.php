<?php
// news.php - Halaman Utama News Hub

// ---------------------- 1. DUMMY DATA ARRAY (Fallback) ----------------------
// Mengambil semua data dari file dummy yang sama
$newsData = [
    [
        'id' => 1, 'title' => 'RRQ Hoshi Lolos ke Grand Final MSC 2024: King is Back!',
        'content' => 'Setelah perjuangan sengit, sang raja kembali menunjukkan dominasi mereka di kancah Asia. Simak analisis mendalam game penentu.',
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
    ],
    // Tambahkan duplikasi untuk mengisi grid
    [ 'id' => 7, 'title' => 'Analisis Mendalam: Kenaikan Win Rate Midlaner', 'content' => 'Riset menunjukkan peningkatan hero mage yang signfikan.', 'image_path' => 'assets/images/bg4.jpg', 'type' => 'esport_umum', 'created_at' => '2025-10-21 15:00:00' ],
    [ 'id' => 8, 'title' => 'Kisah Sukses Tim Lokal Manado di Open Tournament', 'content' => 'Wawancara dengan kapten tim yang berhasil mencapai 8 besar.', 'image_path' => 'assets/images/bg2.jpg', 'type' => 'rrq_arena', 'created_at' => '2025-10-20 12:00:00' ],
];

// Fungsi helper untuk mengubah tipe ENUM menjadi label & class CSS
function getCategoryLabel($type) {
    switch ($type) {
        case 'rrq_global': return ['label' => 'RRQ GLOBAL', 'class' => 'global'];
        case 'rrq_arena': return ['label' => 'RRQ MANADO', 'class' => 'manado'];
        case 'esport_umum': return ['label' => 'ESPORTS UMUM', 'class' => 'general'];
        default: return ['label' => 'UNKNOWN', 'class' => 'general'];
    }
}

// ---------------------- 2. LOGIKA PENGAMBILAN DATA HYBRID (DB + DUMMY) ----------------------

$finalNewsData = $newsData; // Mulai dengan dummy data (sebagai base content)
$isHybrid = false;

// 1. Ambil dari Live Database (jika koneksi berhasil)
if (file_exists('db.php')) {
    include 'db.php';
    
    // Cek koneksi
    if (isset($conn) && !$conn->connect_error) {
        
        // Coba ambil data dari DB
        $query = "SELECT id, title, content, image_path, type, created_at FROM news ORDER BY created_at DESC";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $dbNews = [];
            while($row = $result->fetch_assoc()) {
                $dbNews[] = $row;
            }
            
            $mergedNews = $dbNews;
            $isHybrid = true;

            // Logika Merge: Tambahkan dummy data ke array gabungan hanya jika ID-nya TIDAK ada di DB
            foreach($newsData as $dummyItem) {
                $existsInDb = false;
                foreach($dbNews as $dbItem) {
                    // Cek duplikasi menggunakan ID
                    if ((int)$dbItem['id'] === (int)$dummyItem['id']) {
                        $existsInDb = true;
                        break;
                    }
                }

                // Jika ID dummy belum ada di DB, tambahkan ke array gabungan
                if (!$existsInDb) {
                    $mergedNews[] = $dummyItem;
                }
            }
            
            $finalNewsData = $mergedNews;

        } else {
            // DB KOSONG atau error, gunakan sepenuhnya data dummy (sudah diinisialisasi di awal)
        }
    }
}

// 2. Sorting Data Akhir (Mengurutkan semua data, baik dummy maupun dari DB)
usort($finalNewsData, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>News Hub | RRQ Arena Manado</title>
  <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
  <link rel="stylesheet" href="assets/css/news.css"> 
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/header.php'; ?>

<section class="detail-section">
    <div class="container">
        <div class="news-header-control">
            <h1 class="matrix-title"><span class="highlight-text">RRQ</span> NEWS HUB</h1>
            <p class="matrix-subtitle">Semua berita, update, dan informasi turnamen lokal RRQ Arena Manado. <?php if($isHybrid) echo " (Data hybrid dari Database dan Dummy)"; ?></p>
            
            <div class="control-bar">
                <select name="category" class="filter-select">
                    <option value="">Semua Kategori</option>
                    <option value="rrq_global">RRQ GLOBAL</option>
                    <option value="rrq_arena">RRQ MANADO</option>
                    <option value="esport_umum">ESPORTS UMUM</option>
                </select>
                <input type="text" placeholder="Cari Berita..." class="search-input">
                <button class="btn-primary filter-button">Filter</button>
            </div>
        </div>

        <div class="news-grid-matrix">
            <?php foreach ($finalNewsData as $news): ?>
            <?php $cat = getCategoryLabel($news['type']); ?>
            <a href="detail_news.php?id=<?php echo $news['id']; ?>" class="matrix-card">
                <img src="<?php echo htmlspecialchars($news['image_path']); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="card-image">
                <div class="card-content">
                    <span class="category-tag-small <?php echo $cat['class']; ?>"><?php echo $cat['label']; ?></span>
                    
                    <h3><?php echo htmlspecialchars($news['title']); ?></h3>
                    <p class="card-snippet"><?php echo htmlspecialchars(substr($news['content'], 0, 80)); ?>...</p>
                    <small class="card-date"><?php echo date('d M Y', strtotime($news['created_at'])); ?></small>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        
        <div class="pagination-area">
            <a href="#" class="btn-secondary load-more-btn">Muat Lebih Banyak Berita</a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('.search-input');
    const filterSelect = document.querySelector('.filter-select');
    const newsCards = document.querySelectorAll('.matrix-card');
    const filterButton = document.querySelector('.filter-button');

    // Fungsi utama untuk menjalankan filter dan pencarian
    const applyFilter = () => {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const selectedCategory = filterSelect.value;

        newsCards.forEach(card => {
            const title = card.querySelector('h3').textContent.toLowerCase();
            const categoryElement = card.querySelector('.category-tag-small');
            
            let cardCategory = '';
            if (categoryElement) {
                const categoryLabel = categoryElement.textContent.trim();
                
                // Peta Label ke Nilai ENUM
                if (categoryLabel === 'RRQ GLOBAL') cardCategory = 'rrq_global';
                else if (categoryLabel === 'RRQ MANADO') cardCategory = 'rrq_arena';
                else if (categoryLabel === 'ESPORTS UMUM') cardCategory = 'esport_umum';
            }

            // 1. Filter Pencarian (Cari berdasarkan Judul)
            const matchesSearch = title.includes(searchTerm);

            // 2. Filter Kategori
            const matchesCategory = selectedCategory === '' || cardCategory === selectedCategory;

            // Tampilkan atau sembunyikan kartu
            if (matchesSearch && matchesCategory) {
                card.style.display = 'flex'; // Tampilkan kartu
            } else {
                card.style.display = 'none'; // Sembunyikan kartu
            }
        });
    };

    // Event Listeners
    filterButton.addEventListener('click', applyFilter);
    
    // Opsional: Jalankan filter saat menekan Enter di kolom pencarian
    searchInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault(); // Mencegah form submit
            applyFilter();
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>