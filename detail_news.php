<?php
// detail_news.php

// ---------------------- 1. DUMMY DATA ARRAY (Fallback) ----------------------
// Data ini harus ada di sini, lengkap
$newsData = [
    [
        'id' => 1, 'title' => 'RRQ Hoshi Lolos ke Grand Final MSC 2024: King is Back!',
        'content' => 'Setelah perjuangan sengit, sang raja kembali menunjukkan dominasi mereka di kancah Asia. Simak analisis mendalam game penentu. Ini adalah berita global yang harus menjadi fokus utama.
        
        <p>Performa luar biasa yang ditunjukkan oleh tim RRQ Hoshi di babak playoff MSC 2024 menuai banyak pujian. Kemenangan dramatis di babak final upper bracket memastikan tiket mereka ke Grand Final, menunggu lawan dari babak lower bracket.</p>
        
        <p>Analisis dari pelatih tim, Coach X, menyebutkan bahwa kunci kemenangan terletak pada draft pick hero tank yang fleksibel serta rotasi cepat di menit-menit awal. Dukungan komunitas RRQ Manado juga menjadi faktor pendorong utama!</p>
        
        <p>Fans di RRQ Arena Manado merayakan kemenangan ini dengan nonton bareng yang meriah hingga dini hari, menunjukkan semangat "King is Back" yang menggelora.</p>',
        'image_path' => 'assets/images/bg1.jpg', 
        'type' => 'rrq_global', 'created_at' => '2025-10-27 10:00:00'
    ],
    [
        'id' => 2, 'title' => 'Rekor Peserta Turnamen MLBB Mingguan RRQ Arena Pecah!',
        'content' => 'Antusiasme luar biasa terlihat pada turnamen MLBB mingguan. Total 50 tim lokal bersaing memperebutkan hadiah mingguan. Kompetisi ini diadakan untuk memfasilitasi tim-tim Manado yang ingin mengasah skill kompetitif mereka.
        
        <p>Divisi MLBB di RRQ Arena Manado saat ini menjadi yang paling diminati. Dengan sistem registrasi online via Google Forms yang efisien, proses pendaftaran berjalan lancar. Manajemen RRQ Arena Manado menyambut baik inovasi dan antusiasme ini, melihatnya sebagai peluang besar untuk mengembangkan bibit-bibit esports lokal.</p>
        
        <p>Rencananya, turnamen bulanan dengan hadiah yang lebih besar akan segera diselenggarakan, dengan fitur manajemen tim dan bracket di website baru yang sedang dikembangkan.</p>',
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

// Fungsi helper untuk menentukan label kategori
function getCategoryLabel($type) {
    switch ($type) {
        case 'rrq_global': return ['label' => 'RRQ GLOBAL', 'class' => 'global'];
        case 'rrq_arena': return ['label' => 'RRQ MANADO', 'class' => 'manado'];
        case 'esport_umum': return ['label' => 'ESPORTS UMUM', 'class' => 'general'];
        default: return ['label' => 'UNKNOWN', 'class' => 'general'];
    }
}

// ---------------------- 2. LOGIKA PENGAMBILAN DATA ARTIKEL ----------------------

// KOREKSI KRITIS UTAMA: Pastikan ID dari URL adalah integer!
$newsId = (int)($_GET['id'] ?? 0); 
$article = null;
$relatedNews = [];

// Asumsi db.php berada di level yang sama atau sudah dihandle path-nya
if (file_exists('db.php')) {
    include 'db.php';
} else {
    $conn = null;
}

$useDummy = true; // Force dummy mode for testing
// $useDummy = ($conn === null || (isset($conn->connect_error) && $conn->connect_error)); // Logika koneksi db sederhana

if (!$useDummy && $newsId > 0) {
    // Mode Live DB (Jika implementasi DB sudah ada dan berfungsi)
    // ... (Logika DB Anda di sini) ...

} else {
    // Mode DUMMY ARRAY (Mode Testing - INI YANG KITA PAKAI SEKARANG)
    foreach ($newsData as $data) {
        // PERHATIKAN: $newsId sekarang pasti integer, sehingga cocok dengan $data['id']
        if ($data['id'] === $newsId) { 
            $article = $data;
            break;
        }
    }
    
    // Ambil 3 Berita Terkait (3 terbaru, tidak termasuk artikel saat ini)
    $count = 0;
    foreach ($newsData as $data) {
        if ($data['id'] !== $newsId && $count < 3) {
            $relatedNews[] = $data;
            $count++;
        }
    }
}

// Jika artikel tidak ditemukan (setelah dicari di array/DB)
if (!$article) {
    header("HTTP/1.0 404 Not Found");
    die("Artikel tidak ditemukan.");
}

$category = getCategoryLabel($article['type']);
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($article['title']); ?> | RRQ Arena Manado</title>
  <link rel="stylesheet" href="assets/css/home.css"> 
  <link rel="stylesheet" href="assets/css/news.css"> 
  
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<?php include 'includes/header.php'; ?>

<section class="detail-section">
    <div class="container"> 
        <div class="detail-layout">
            
            <article class="main-article">
                
                <span class="category-tag <?php echo $category['class']; ?>"><?php echo $category['label']; ?></span>
                
                <h1 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h1>
                <p class="article-meta">
                    Dipublikasikan oleh: RRQ Arena Manado | Tanggal: <?php echo date('d F Y', strtotime($article['created_at'])); ?>
                </p>

                <div class="article-image-container">
                    <img src="<?php echo htmlspecialchars($article['image_path']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" class="article-main-image">
                </div>

                <div class="article-content">
                    <?php 
                    echo $article['content'];
                    ?>
                </div>
                
                <hr class="separator">
                <div class="social-share">
                    Bagikan: 
                    <div class="share-icons">
                        <?php $shareUrl = urlencode("http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>
                        <?php $shareTitle = urlencode($article['title']); ?>
                        
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $shareUrl; ?>" target="_blank" class="share-icon facebook" title="Bagikan ke Facebook">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.77 7.46H16.4V5.72c0-1.04.54-1.55 2.1-1.55h1.76V1.82s-1.58-.27-3.09-.27c-3.19 0-5.35 1.94-5.35 5.56v2.9H9.36V14h3.58v9.98c.71.02 1.41.03 2.13.03 0-.01 0-.02 0-.02V14h3.81l.59-3.41h-4.4v-3.13c0-1.04.28-1.74 1.76-1.74h2.12l.14-.54z"/></svg>
                        </a>
                        
                        <a href="https://twitter.com/intent/tweet?url=<?php echo $shareUrl; ?>&text=<?php echo $shareTitle; ?>" target="_blank" class="share-icon twitter" title="Bagikan ke X (Twitter)">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25c.045.69.071 1.4.071 2.11 0 1.285-.236 2.53-.7 3.71-.464 1.18-1.127 2.29-1.97 3.28-.843.99-1.854 1.87-2.993 2.62-1.139.75-2.39 1.28-3.737 1.58-1.347.3-2.73.45-4.144.45-.726 0-1.44-.067-2.14-.2-1.27-.247-2.48-.68-3.63-1.3-.122-.064-.25-.124-.38-.184l-.53-.25c.78.11 1.57.17 2.37.17.96 0 1.9-.17 2.76-.51.86-.34 1.63-.84 2.29-1.5.07-.07.13-.15.19-.23.09-.13.16-.27.23-.42.06-.15.11-.3.15-.46l.04-.15c-.93-.24-1.84-.66-2.72-1.27-.88-.61-1.67-1.35-2.36-2.22-.69-.87-1.24-1.83-1.64-2.88-.4-1.05-.6-2.16-.6-3.32 0-.66.07-1.3.2-1.92.12-.62.3-1.23.54-1.83.24-.6.54-1.18.9-1.76.36-.58.77-1.14 1.23-1.67.46-.53.97-1.04 1.52-1.52.55-.48 1.15-.92 1.79-1.32.64-.4 1.33-.76 2.05-1.08.72-.32 1.48-.59 2.28-.8.8-.21 1.63-.33 2.47-.36h.04c.83 0 1.65.12 2.44.37.79.25 1.55.61 2.25 1.1.7.49 1.35 1.07 1.94 1.74.59.67 1.1 1.42 1.53 2.24.43.82.74 1.69.93 2.61.19.92.29 1.87.29 2.84 0 .34-.02.68-.06 1.02z"/></svg>
                        </a>
                        
                        <a href="javascript:void(0);" onclick="copyArticleLink()" class="share-icon copy-link" title="Salin Link">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M16 1H4C2.9 1 2 1.9 2 3v14h2V3h12V1zm3 4H8C6.9 5 6 5.9 6 7v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                        </a>
                    </div>
                </div>
            </article>
            
            <aside class="related-sidebar">
                <h2>Berita Terkait</h2>
                <?php foreach ($relatedNews as $related): ?>
                <?php $relatedCat = getCategoryLabel($related['type']); ?>
                <a href="detail_news.php?id=<?php echo $related['id']; ?>" class="related-snippet">
                    <img src="<?php echo htmlspecialchars($related['image_path']); ?>" alt="<?php echo htmlspecialchars($related['title']); ?>">
                    <div class="related-info">
                        <span class="category-tag-small <?php echo $relatedCat['class']; ?>"><?php echo $relatedCat['label']; ?></span>
                        <h4><?php echo htmlspecialchars($related['title']); ?></h4>
                        <small><?php echo date('d M Y', strtotime($related['created_at'])); ?></small>
                    </div>
                </a>
                <?php endforeach; ?>
                
                <div class="cta-tournament">
                    <h3>Jangan Lewatkan!</h3>
                    <p>Daftarkan tim Anda di turnamen mingguan RRQ Arena Manado.</p>
                    <a href="#" class="btn-primary">Daftar Sekarang</a>
                </div>
            </aside>

        </div>
    </div>
</section>

<script>
    function copyArticleLink() {
        const link = window.location.href;
        navigator.clipboard.writeText(link).then(() => {
            alert("Link Berita berhasil disalin ke clipboard!");
        }).catch(err => {
            console.error('Gagal menyalin link: ', err);
            alert('Gagal menyalin link. Silakan salin manual.');
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>