<?php
// galeri.php
include 'db.php'; 

// 1. LOGIKA HYBRID (Database + Dummy sebagai Fallback)
$galleryDummy = [
    ['id' => 101, 'title' => 'Gaming Station High-End', 'image_path' => 'assets/images/galery/bg1.jpg'],
    ['id' => 102, 'title' => 'RRQ Kingdom Manado', 'image_path' => 'assets/images/galery/bg2.jpg'],
    ['id' => 103, 'title' => 'Grand Opening Ceremony', 'image_path' => 'assets/images/galery/bg3.jpg'],
    ['id' => 104, 'title' => 'Technical Room', 'image_path' => 'assets/images/galery/bg4.jpg']
];

$finalGalleryData = [];
if (isset($conn) && !$conn->connect_error) {
    $query = "SELECT * FROM gallery ORDER BY created_at DESC";
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) { $finalGalleryData[] = $row; }
    }
}

// Jika database kosong, gunakan dummy agar tidak kosong
if (empty($finalGalleryData)) {
    $finalGalleryData = $galleryDummy;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Gallery Archive - RRQ Arena Manado</title>
    <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
    <link rel="stylesheet" href="assets/css/home.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        /* --- PENYESUAIAN BACKGROUND TERANG --- */
        body {
            position: relative;
            background: url('assets/images/rrqbg.png') no-repeat center center fixed;
            background-size: cover;
        }

        /* Lapisan Gelap untuk meredam warna oranye yang terlalu terang */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5); /* Menghitamkan background oranye */
            z-index: -1;
        }

        .archive-header { 
            padding: 100px 0 60px; 
            text-align: center; 
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        /* --- GALLERY GRID UPGRADE --- */
        .full-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
            gap: 30px; 
            padding: 60px 0; 
        }

        .gallery-card {
            position: relative;
            height: 350px;
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: #111;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .gallery-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7) grayscale(0.5); /* Awalnya agak gelap & abu-abu */
            transition: all 0.6s ease;
        }

        /* Hover: Gambar jadi terang dan berwarna */
        .gallery-card:hover img {
            filter: brightness(1) grayscale(0);
            transform: scale(1.1);
        }

        /* --- OVERLAY & BUTTON (HIDDEN BY DEFAULT) --- */
        .gallery-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, transparent 60%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            padding: 30px;
            opacity: 0; /* Sembunyi secara default */
            transform: translateY(20px);
            transition: all 0.4s ease;
        }

        .gallery-card:hover .gallery-overlay {
            opacity: 1; /* Muncul saat hover */
            transform: translateY(0);
        }

        .gallery-overlay h4 {
            margin-bottom: 20px;
            font-family: 'Orbitron', sans-serif;
            font-size: 1.1em;
            text-align: center;
            color: #fff;
            text-shadow: 0 2px 10px rgba(0,0,0,0.8);
        }

        /* Download Button: Tactical Style */
        .download-btn {
            background: var(--rrq-red);
            color: white;
            padding: 12px 25px;
            border-radius: 5px;
            font-size: 0.8em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            border: none;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 5px 15px rgba(230, 0, 36, 0.3);
        }

        .download-btn:hover {
            background: white;
            color: var(--rrq-red);
            box-shadow: 0 0 20px #fff;
        }

        .path-error {
            position: absolute;
            top: 10px;
            background: rgba(230, 0, 36, 0.8);
            color: white;
            font-size: 0.7em;
            padding: 5px 10px;
            z-index: 10;
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<header class="archive-header">
    <div class="container">
        <h1 class="divisions-title" style="margin:0;"><span class="highlight-text">FULL</span> ARCHIVE</h1>
        <p style="color: #ffffff; margin-top: 15px; font-family: 'Orbitron';">Eksplorasi visual sistem dan fasilitas RRQ Arena Manado.</p>
    </div>
</header>

<div class="container">
    <div class="full-grid">
        <?php foreach($finalGalleryData as $row): 
            $path = $row['image_path'];
            $file_exists = file_exists($path);
        ?>
            <div class="gallery-card">
                <?php if (!$file_exists): ?>
                    <div class="path-error">File Not Found: <?php echo htmlspecialchars($path); ?></div>
                <?php endif; ?>
                
                <img src="<?php echo htmlspecialchars($path); ?>" 
                     alt="<?php echo htmlspecialchars($row['title']); ?>"
                     onerror="this.src='assets/images/bg1.jpg';">
                
                <div class="gallery-overlay">
                    <h4><?php echo htmlspecialchars($row['title']); ?></h4>
                    <a href="<?php echo htmlspecialchars($path); ?>" download class="download-btn">
                         DOWNLOAD
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>