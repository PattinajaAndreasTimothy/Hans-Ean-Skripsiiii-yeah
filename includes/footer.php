<?php 
/**
 * footer.php - Tactical & Integrated Footer for RRQ Arena Manado
 * Menggunakan Font Awesome untuk ikon otomatis.
 */
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    /* ------------------- INTEGRATED FOOTER STYLING ------------------- */
    .tactical-footer {
        /* Menggunakan transparansi agar background oranye tetap terlihat samar */
        background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(20,20,20,0.8) 100%);
        backdrop-filter: blur(10px); /* Efek kaca agar menyatu dengan background */
        padding: 60px 0 30px;
        border-top: 2px solid #E60024;
        position: relative;
        color: #fff;
        font-family: 'Poppins', sans-serif;
    }

    /* Penyesuaian layout agar sejajar dengan container 1200px */
    .footer-layout {
        display: grid;
        grid-template-columns: 2fr 1fr 1.5fr;
        gap: 60px;
        margin-bottom: 50px;
    }

    .footer-brand .footer-logo {
        font-family: 'Orbitron', sans-serif;
        font-size: 1.6em;
        font-weight: 700;
        margin-bottom: 20px;
        letter-spacing: 2px;
    }

    .location-tag {
        font-size: 0.5em;
        background: #E60024;
        padding: 3px 10px;
        vertical-align: middle;
        border-radius: 4px;
        margin-left: 8px;
    }

    .footer-vision {
        color: #ccc;
        font-size: 0.9em;
        line-height: 1.6;
        margin-bottom: 25px;
    }

    /* Ikon Sosial Otomatis (Font Awesome) */
    .social-pulse { display: flex; gap: 15px; }
    .pulse-icon {
        width: 45px; height: 45px;
        background: rgba(255, 255, 255, 0.05);
        display: flex; align-items: center; justify-content: center;
        border-radius: 50%;
        border: 1px solid rgba(255,255,255,0.2);
        transition: 0.4s;
        color: #fff;
        text-decoration: none;
        font-size: 1.2em;
    }
    .pulse-icon:hover {
        border-color: #FFC107;
        color: #FFC107;
        box-shadow: 0 0 15px rgba(255, 193, 7, 0.4);
        transform: translateY(-5px);
    }

    .footer-nav h4, .footer-contact h4 {
        font-family: 'Orbitron', sans-serif;
        color: #FFC107;
        margin-bottom: 25px;
        font-size: 0.95em;
        letter-spacing: 2px;
    }

    .footer-nav ul { list-style: none; padding: 0; margin: 0; }
    .footer-nav ul li { margin-bottom: 12px; }
    .footer-nav ul li a { 
        color: #aaa; font-size: 0.85em; transition: 0.3s; text-decoration: none;
    }
    .footer-nav ul li a:hover { color: #fff; padding-left: 8px; }

    .footer-contact p { color: #ccc; font-size: 0.85em; margin-bottom: 15px; }
    .footer-contact i { margin-right: 10px; color: #E60024; }

    /* Arena Status Pulse */
    .status-badge {
        display: inline-block;
        background: rgba(230, 0, 36, 0.1);
        border: 1px solid #E60024;
        padding: 8px 15px;
        border-radius: 4px;
        font-size: 0.7em;
        font-weight: 700;
        font-family: 'Orbitron', sans-serif;
    }
    .status-badge .dot {
        height: 8px; width: 8px; background-color: #00ff00;
        border-radius: 50%; display: inline-block; margin-right: 8px;
        box-shadow: 0 0 10px #00ff00;
        animation: footer-pulse-green 2s infinite;
    }

    @keyframes footer-pulse-green {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 255, 0, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(0, 255, 0, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 255, 0, 0); }
    }

    .footer-bottom {
        padding-top: 25px;
        border-top: 1px solid rgba(255,255,255,0.1);
        text-align: center;
        font-size: 0.75em; color: #888;
    }

    @media (max-width: 992px) {
        .footer-layout { grid-template-columns: 1fr; gap: 40px; text-align: center; }
        .social-pulse { justify-content: center; }
    }
</style>

<footer class="tactical-footer">
    <div class="container">
        <div class="footer-layout">
            <div class="footer-brand">
                <div class="footer-logo">
                    <span style="color:#FFC107">RRQ</span> ARENA <span class="location-tag">MANADO</span>
                </div>
                <p class="footer-vision">
                    Pusat inovasi esports Sulawesi Utara. Kami menyediakan fasilitas kasta tertinggi untuk pengembangan komunitas dan atlet masa depan.
                </p>
                <div class="social-pulse">
                    <a href="https://instagram.com/rrq_arena" target="_blank" class="pulse-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="pulse-icon"><i class="fab fa-youtube"></i></a>
                    <a href="#" class="pulse-icon"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>

            <div class="footer-nav">
                <h4>QUICK ACCESS</h4>
                <ul>
                    <li><a href="home.php">BERANDA</a></li>
                    <li><a href="news.php">NEWS HUB</a></li>
                    <li><a href="galeri.php">GALLERY</a></li>
                    <li><a href="partners.php">PARTNERS</a></li>
                </ul>
            </div>

            <div class="footer-contact">
                <h4>ARENA INFO</h4>
                <p><i class="fas fa-map-marker-alt"></i> Jl. Pierre Tendean, Manado, Sulawesi Utara</p>
                <p><i class="fas fa-envelope"></i> arena.manado@teamrrq.com</p>
                <div class="status-badge">
                    <span class="dot"></span> ARENA STATUS: <span style="color:#fff">OPEN FOR TRAINING</span>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2026 RRQ Arena Manado. All Rights Reserved.</p>
        </div>
    </div>
</footer>