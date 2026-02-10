<?php
// partners.php
include 'db.php'; 

$finalPartners = [];
if (isset($conn) && !$conn->connect_error) {
    $query = "SELECT * FROM partners ORDER BY id ASC";
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) { $finalPartners[] = $row; }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Official Partners - RRQ Arena Manado</title>
    <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
    <link rel="stylesheet" href="assets/css/home.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Meredam background oranye agar konten tidak tenggelam */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: -1;
        }

        .partners-page-header { padding: 120px 0 40px; text-align: center; }

        /* GRID OPTIMIZATION: Menggunakan Flexbox agar ShopeePay otomatis di tengah */
        .partners-detail-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 20px; /* Jarak antar kotak diperkecil */
            justify-content: center; 
            padding-bottom: 60px;
        }

        /* UKURAN KOTAK: Diperkecil agar bisa muat 3-4 per baris */
        .partner-detail-card {
            flex: 0 1 270px; /* Diubah dari 320px ke 270px agar tidak memakan tempat */
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 25px 20px; /* Padding diperkecil agar lebih padat */
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 380px; /* Tinggi seragam agar rapi */
        }

        .partner-detail-card:hover {
            transform: translateY(-8px);
            border-color: #E60024;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
        }

        .partner-logo-box {
            height: 80px; /* Tinggi logo diperkecil */
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .partner-logo-box img {
            max-width: 300px;
            max-height: 150px;
            object-fit: contain;
        }

        .partner-info h3 {
            font-family: 'Orbitron';
            color: #FFC107;
            font-size: 1.1em;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .partner-info p {
            color: #ccc;
            font-size: 0.85em; /* Font deskripsi sedikit diperkecil agar compact */
            line-height: 1.5;
            margin-bottom: 15px;
        }

        .visit-link {
            display: inline-block;
            background: transparent;
            color: #fff;
            padding: 8px 15px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
            transition: 0.3s;
        }
        .visit-link:hover { background: #E60024; border-color: #E60024; }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<header class="partners-page-header">
    <div class="container">
        <h1 class="divisions-title" style="margin:0;"><span class="highlight-text">OUR</span> PARTNERS</h1>
    </div>
</header>

<div class="container">
    <div class="partners-detail-grid">
        <?php if (!empty($finalPartners)): ?>
            <?php foreach($finalPartners as $row): ?>
                <div class="partner-detail-card">
                    <div class="partner-logo-box">
                        <img src="<?php echo htmlspecialchars($row['logo_path']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
                    </div>
                    <div class="partner-info">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p><?php echo htmlspecialchars($row['description']); ?></p>
                    </div>
                    <a href="<?php echo htmlspecialchars($row['website_url']); ?>" target="_blank" class="visit-link">VISIT WEBSITE</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
</body>
</html>