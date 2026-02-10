<?php
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>RRQ Arena Manado — Loading</title>

  <!-- Fonts -->
   <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

  <!-- Splash CSS -->
  <link rel="stylesheet" href="assets/css/splash.css">
</head>
<body>
  <div class="splash-root">

    <!-- Slideshow container -->
    <div class="bg-slideshow">
      <div class="bg-frame bg1"></div>
      <div class="bg-frame bg2"></div>
      <div class="bg-frame bg3"></div>
      <div class="bg-frame bg4"></div>
      <div class="bg-frame bg5"></div>
    </div>

    <!-- Cinematic logo block -->
    <div class="splash-content">
      <div class="logo-wrap">
        <img src="assets/images/rrq-logo.png" alt="RRQ Logo" class="rrq-logo">
      </div>
      <h1 class="brand-title">RRQ ARENA MANADO</h1>
      <div class="pulse-energy">
        <span class="pulse-core"></span>
        <span class="pulse-core pulse-core--soft"></span>
      </div>
      <div class="loading-caption">LOADING</div>
    </div>

    <!-- White flash -->
    <div id="flash-overlay" class="flash-overlay"></div>

  </div>

  <script>
    // Durasi total: 5000ms (5 detik)
    const TOTAL_DURATION = 5000;
    const FLASH_DURATION = 250;
    const REDIRECT_DELAY = 80;

    window.addEventListener('DOMContentLoaded', () => {
      setTimeout(() => {
        const flash = document.getElementById('flash-overlay');
        flash.classList.add('flash--in');
        setTimeout(() => window.location.replace('home.php'), FLASH_DURATION + REDIRECT_DELAY);
      }, TOTAL_DURATION);
    });
  </script>
</body>
</html>
