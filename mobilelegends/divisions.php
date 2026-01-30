<?php
// mobilelegends/divisions.php

// PENTING: Lakukan koneksi ke database Anda
if (file_exists('../db.php')) {
    include '../db.php';
    $conn = $conn ?? null; // Pastikan $conn diinisialisasi
} else {
    $conn = null;
}

// ---------------------- DUMMY DATA MLBB (Fallback) ----------------------

// Data Dummy Leaderboard (Local Squad) - 5 Entri
$leaderboard = [
    ['rank' => 1, 'team' => 'Naga Sakti', 'win_rate' => '89%', 'points' => 1540, 'streak' => 'W5'],
    ['rank' => 2, 'team' => 'Manado Pride', 'win_rate' => '81%', 'points' => 1480, 'streak' => 'L1'],
    ['rank' => 3, 'team' => 'Tarsius Squad', 'win_rate' => '77%', 'points' => 1450, 'streak' => 'W3'],
    ['rank' => 4, 'team' => 'Black Mantis', 'win_rate' => '72%', 'points' => 1390, 'streak' => 'W2'],
    ['rank' => 5, 'team' => 'Nocturnal', 'win_rate' => '65%', 'points' => 1310, 'streak' => 'L2'],
];

// Data Dummy Upcoming Tournaments - 6 Entri
$tournamentsData = [
    // Weekly Rookie
    ['id' => 101, 'title' => 'Weekly Rookie - Sesi Senin', 'date' => '17 Nov 2025', 'type' => 'Rookie', 'fee' => 'Gratis', 'slots' => 1, 'max' => 4, 'status' => 'upcoming', 'subtype' => 'rookie'],
    ['id' => 102, 'title' => 'Weekly Rookie - Sesi Rabu', 'date' => '19 Nov 2025', 'type' => 'Rookie', 'fee' => 'Gratis', 'slots' => 4, 'max' => 4, 'status' => 'finished', 'subtype' => 'rookie'],
    // Weekly Semi-Pro
    ['id' => 103, 'title' => 'Weekly Semi Pro - Sesi Selasa', 'date' => '18 Nov 2025', 'type' => 'Semi Pro', 'fee' => 'Rp 50.000', 'slots' => 2, 'max' => 4, 'status' => 'upcoming', 'subtype' => 'semipro'],
    ['id' => 104, 'title' => 'Weekly Semi Pro - Sesi Kamis', 'date' => '20 Nov 2025', 'type' => 'Semi Pro', 'fee' => 'Rp 50.000', 'slots' => 4, 'max' => 4, 'status' => 'ongoing', 'subtype' => 'semipro'],
    // Monthly Playoff
    ['id' => 201, 'title' => 'Monthly Playoff - November 2025', 'date' => '29-30 Nov 2025', 'type' => 'Playoff', 'fee' => 'N/A', 'slots' => 8, 'max' => 8, 'status' => 'upcoming', 'subtype' => 'playoff'],
];

// ---------------------- LOGIKA PENGAMBILAN DATA HYBRID ----------------------

$weeklyTournaments = [];
$monthlyTournaments = [];
$isDbConnected = ($conn !== null && $conn->connect_error === null);

if ($isDbConnected) {
    // LOGIKA DB: Ambil data dari tabel 'tournaments' di sini
    $finalTournaments = $tournamentsData; // Menggunakan dummy saat DB aktif
} else {
    // FALLBACK: Gunakan data dummy jika koneksi DB gagal
    $finalTournaments = $tournamentsData;
}

// Pisahkan data final ke dalam Weekly dan Monthly
foreach ($finalTournaments as $t) {
    if ($t['subtype'] === 'playoff') {
        $monthlyTournaments[] = $t;
    } else {
        $weeklyTournaments[] = $t;
    }
}

?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Mobile Legends | RRQ Arena Manado</title>
  <link rel="stylesheet" href="../assets/css/home.css">
  <link rel="stylesheet" href="../assets/css/divisions.css"> 
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<?php include '../includes/header.php'; ?>

<section class="division-hero-section">
    <!-- Hero BG sekarang hanya sebagai FADE, gambar aslinya ada di CSS ::before -->
    <div class="hero-bg"></div> 
    <div class="container hero-content">
        <h1 class="division-title">MOBILE LEGENDS SQUAD</h1>
        <p class="division-subtitle">Mengasah skill, menaklukkan Leaderboard, dan memenangkan turnamen lokal Manado.</p>
    </div>
</section>

<section class="division-content-tabs">
    <div class="container">
        <!-- Tab Navigasi: LEADERBOARD vs TOURNAMENTS -->
        <div class="tab-controls">
            <button class="tab-button active" onclick="showTab('leaderboard', this)">
                <span class="highlight-text">LOCAL</span> LEADERBOARD
            </button>
            <button class="tab-button" onclick="showTab('tournaments', this)">
                <span class="highlight-text">TOURNAMENT</span> HUB
            </button>
        </div>

        <!-- Konten Tab 1: LEADERBOARD -->
        <div id="leaderboard" class="tab-content active">
            <h2>🏆 Top 5 Local Squads (Season 4)</h2>
            <div class="leaderboard-table-wrap">
                <table class="leaderboard-table">
                    <thead>
                        <tr>
                            <th>RANK</th>
                            <th>NAMA SQUAD</th>
                            <th>WIN RATE</th>
                            <th>POINTS</th>
                            <th>STREAK</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaderboard as $team): ?>
                        <tr class="rank-<?php echo $team['rank']; ?>">
                            <td>#<?php echo $team['rank']; ?></td>
                            <td><?php echo $team['team']; ?></td>
                            <td><?php echo $team['win_rate']; ?></td>
                            <td><?php echo $team['points']; ?></td>
                            <td class="streak-<?php echo strtolower(substr($team['streak'], 0, 1)); ?>">
                                <?php echo $team['streak']; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="meta-info">Data diperbarui setiap minggu berdasarkan Turnamen dan Scrim Resmi Arena. <span class="highlight-text"><?php echo $isDbConnected ? "(Terkoneksi DB)" : "(Menggunakan Dummy Data)"; ?></span></p>
        </div>

        <!-- Konten Tab 2: TOURNAMENT HUB -->
        <div id="tournaments" class="tab-content">
            
            <!-- Sub-Tab Controls: WEEKLY vs MONTHLY -->
            <div class="sub-tab-controls">
                <button class="sub-tab-button active" onclick="showSubTab('weekly', this)">
                    <span class="highlight-text">WEEKLY</span> CHALLENGE
                </button>
                <button class="sub-tab-button" onclick="showSubTab('monthly', this)">
                    <span class="highlight-text">MONTHLY</span> GRAND PLAYOFF
                </button>
            </div>
            
            <!-- Sub-Konten 2.1: WEEKLY CHALLENGE -->
            <div id="weekly" class="sub-tab-content active">
                <h3>Weekly Challenge: Saring Rookie & Semi-Pro</h3>
                <p class="meta-info">Turnamen mingguan adalah babak kualifikasi untuk Playoff bulanan. Peserta otomatis terbagi menjadi **Rookie** (Mythic Bintang 49 kebawah) dan **Semi-Pro** (Bintang 50 ke atas). Tim campuran akan dihitung ulang oleh panitia (sesuai kriteria 11).</p>

                <div class="tournament-grid">
                    <?php 
                    foreach ($weeklyTournaments as $t): 
                        $isFull = $t['slots'] >= $t['max'];
                        $isFinished = $t['status'] === 'finished';
                        $isOngoing = $t['status'] === 'ongoing';
                        $class = strtolower(str_replace(' ', '-', $t['type']));
                    ?>
                    <div class="tournament-card type-<?php echo $class; ?>">
                        <div class="card-header">
                            <h3 title="<?php echo $t['title']; ?>"><?php echo $t['title']; ?></h3>
                            <span class="type-tag <?php echo strtolower(substr($t['type'], 0, 1)); ?>"><?php echo $t['type']; ?></span>
                        </div>
                        <div class="card-body">
                            <p><strong>Tanggal:</strong> <?php echo $t['date']; ?></p>
                            <p><strong>Biaya:</strong> <span class="prize-text"><?php echo $t['fee']; ?></span></p>
                            <p><strong>Slots:</strong> <?php echo $t['slots']; ?>/<?php echo $t['max']; ?></p>
                            <?php if ($isFinished): ?>
                                <a href="results.php?id=<?php echo $t['id']; ?>" class="btn-register finished">LIHAT HASIL >></a>
                            <?php elseif ($isOngoing): ?>
                                <a href="results.php?id=<?php echo $t['id']; ?>" class="btn-register ongoing">LIVE BRACKET >></a>
                            <?php elseif ($isFull): ?>
                                <a href="#" class="btn-register disabled">SLOT PENUH</a>
                            <?php else: ?>
                                <a href="register.php?id=<?php echo $t['id']; ?>" class="btn-register">DAFTAR SEKARANG >></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Sub-Konten 2.2: MONTHLY PLAYOFF -->
            <div id="monthly" class="sub-tab-content">
                <h3>Monthly Grand Playoff - Swiss Stage Bracket</h3>
                <p class="meta-info">Pertandingan puncak antara tim-tim terbaik pemenang Weekly Challenge. Menggunakan format **SWISS STAGE** lalu **Qualifier (Single Elimination BO3)** dan **Grand Final (BO3)**. Prizepool Monthly akan diumumkan melalui bracket final.</p>
                
                <?php
                foreach ($monthlyTournaments as $t): ?>
                <div class="monthly-card" style="background-image: url('../assets/images/tournament-banner.jpg');">
                    <div class="overlay-content">
                        <h3 class="monthly-title"><?php echo $t['title']; ?></h3>
                        <p class="monthly-date">Tanggal: <?php echo $t['date']; ?></p>
                        <p class="monthly-prize">Kualifikasi dari: <span class="highlight-text">Weekly Challenge</span></p>
                        <a href="bracket.php?id=monthly-nov" class="btn-bracket">LIHAT BRACKET & KLASEMEN</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<script>
function showTab(tabId, element) {
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });

    document.getElementById(tabId).classList.add('active');
    element.classList.add('active');
}

function showSubTab(subTabId, element) {
    document.querySelectorAll('.sub-tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.querySelectorAll('.sub-tab-button').forEach(button => {
        button.classList.remove('active');
    });

    document.getElementById(subTabId).classList.add('active');
    element.classList.add('active');
}

// Default load: Pastikan tab pertama dan sub-tab pertama aktif
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('tournaments') && document.getElementById('weekly')) {
        document.getElementById('weekly').classList.add('active');
        document.querySelector('.sub-tab-controls .sub-tab-button').classList.add('active');
    }
});
</script>
</body>
</html>