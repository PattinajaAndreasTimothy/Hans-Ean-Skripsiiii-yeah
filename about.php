<?php
// about.php
include 'db.php';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>About RRQ Arena Manado - The King's Home in North Sulawesi</title>
    <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: -1;
        }

        .about-header { padding: 140px 0 60px; text-align: center; }

        .about-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 60px;
            align-items: start;
            margin-bottom: 5px;
        }

        .about-text h2 {
            font-family: 'Orbitron', sans-serif;
            color: #FFC107;
            font-size: 2.5em;
            margin-bottom: 30px;
            text-transform: uppercase;
            margin-top: 0px;
        }

        .about-text p {
            color: #ddd;
            line-height: 1.8;
            margin-bottom: 1px;
            font-size: 1.1em;
            text-align: justify;
        }

        /* Stats & Specs */
        .specs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin: 40px 0;
        }

        .spec-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-left: 4px solid #E60024;
            border-radius: 5px;
        }

        .spec-item i { color: #FFC107; margin-right: 10px; font-size: 1.2em; }
        .spec-item span { color: #fff; font-weight: 600; display: block; margin-top: 5px; font-family: 'Orbitron'; }

        /* Pricing Card */
        .price-box {
            background: linear-gradient(145deg, #1a1a1a, #000);
            border: 1px solid #333;
            padding: 40px;
            border-radius: 20px;
            position: sticky;
            top: 120px;
        }

        .price-box h3 { font-family: 'Orbitron'; color: #fff; margin-bottom: 20px; text-align: center; }
        .price-tag { font-size: 2.5em; color: #E60024; font-weight: 700; text-align: center; display: block; margin: 15px 0; }

        .location-info {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #333;
            font-size: 0.9em;
            color: #aaa;
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<header class="about-header">
    <div class="container">
        <h1 class="divisions-title" style="margin:0;"><span class="highlight-text">ABOUT</span> RRQ ARENA</h1>
        <p style="color: #ffffff; margin-top: 15px; font-family: 'Orbitron';">The First of Its Kind in Indonesia</p>
    </div>
</header>

<div class="container">
    <div class="about-grid">
        <div class="about-text">
            <h2>NEW ERA OF ESPORTS</h2>
            <p>
                Diresmikan pada 26 April 2025, <strong>RRQ Arena Manado</strong> menandai sejarah baru sebagai kota pertama di Indonesia yang menghadirkan fasilitas gaming hub resmi dari Team RRQ. Langkah ini merupakan visi besar dari CEO RRQ, Pak AP, untuk memberikan wadah bagi talenta di luar Jakarta agar dapat merasakan semangat kompetisi profesional.
            </p>
            <p>
                Bukan sekadar tempat bermain, RRQ Arena didesain untuk menjadi "Rumah bagi Para Raja" di Sulawesi Utara. Di sini, komunitas gamer dapat berkumpul, mabar, dan mengasah skill dengan fasilitas standar dunia.
            </p>

            <div class="specs-grid">
                <div class="spec-item">
                    <i class="fas fa-gamepad"></i> Hardware
                    <span>22 UNIT PLAYSTATION 5</span>
                </div>
                <div class="spec-item">
                    <i class="fas fa-wifi"></i> Connection
                    <span>100 MBPS DEDICATED</span>
                </div>
                <div class="spec-item">
                    <i class="fas fa-vr-cardboard"></i> Experience
                    <span>MINI ARENA 5V5</span>
                </div>
                <div class="spec-item">
                    <i class="fas fa-coffee"></i> Lifestyle
                    <span>COZY CAFE AREA</span>
                </div>
            </div>

            <p>
                Salah satu fitur unggulan kami adalah <strong>Mini Arena 5v5</strong>. Fasilitas ini dirancang khusus untuk memberikan pengalaman bermain di atas panggung layaknya atlet profesional saat mengikuti turnamen atau sekadar bertanding bersama teman.
            </p>
        </div>

        <aside class="price-sidebar">
            <div class="price-box">
                <h3>MEMBERSHIP & RENT</h3>
                <p style="text-align:center; color:#888;">Normal Hourly Rate</p>
                <span class="price-tag">IDR 25K<small style="font-size: 0.4em; color: #fff;">/jam</small></span>
                
                <ul style="color: #aaa; padding: 0; list-style: none; font-size: 0.9em; line-height: 2;">
                    <li><i class="fas fa-check" style="color:#0f0;"></i> Full Access to PS5 Library</li>
                    <li><i class="fas fa-check" style="color:#0f0;"></i> High-Speed Gaming WiFi</li>
                    <li><i class="fas fa-check" style="color:#0f0;"></i> Priority Cafe Seating</li>
                </ul>

                <div class="location-info">
                    <i class="fas fa-map-marker-alt" style="color: #E60024;"></i> 
                    Jl. Babe Palar No.75, Tj. Batu, Kec. Wanea, Kota Manado.
                </div>
            </div>
        </aside>
    </div>

    <section style="text-align: center; margin-bottom: 50px; padding: 50px; background: rgba(230,0,36,0.05); border-radius: 40px; border: 1px solid rgba(230,0,36,0.1);">
        <h3 style="font-family: 'Orbitron'; font-size: 1.8em; color: #fff; margin-bottom: 20px;">"SEMOGA KITA BISA MELIHAT BINTANG-BINTANG BARU DARI SULAWESI UTARA"</h3>
        <p style="color: #FFC107; font-family: 'Orbitron'; font-weight: bold;">— ANDRIAN PAULINE (PAK AP), CEO RRQ</p>
    </section>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>