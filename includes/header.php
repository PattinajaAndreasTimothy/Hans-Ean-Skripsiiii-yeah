<?php
// session_start() sudah dipanggil di file utama yang include header ini, 
// tapi kita sertakan check jika belum agar session_start() tidak dipanggil dua kali
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Determine auth level based on session
$auth_level = 0; // default guest
$user_id = $_SESSION['user_id'] ?? null;
$username = 'User'; // default
$profile_img = '/RRQArena/assets/images/default_profile.png'; // default

// Fetch latest username and profile_img from database if logged in
if ($user_id) {
    include __DIR__ . '/../db.php'; // Include db connection
    $stmt = $conn->prepare("SELECT username, profile_img FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        $username = $user_data['username'];
        $profile_img = $user_data['profile_img'] ?: '/RRQArena/assets/images/default_profile.png';
    }
    $stmt->close();
}

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        $auth_level = 2;
    } else {
        $auth_level = 1;
    }
}
$body_class = ($auth_level === 2) ? "admin" : "";
?>
<header class="header" id="header">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <nav class="nav">
        <span class="brand">
            <img src="/RRQArena/assets/images/rrq-logo.png" alt="RRQ Logo">
            <span>RRQ Arena Manado</span>
        </span>

        <div class="menu">
            <a href="/RRQArena/home.php" class="menu-item">Beranda</a>

            <div class="dropdown">
                <a href="#">Divisions</a>
                <div class="dropdown-content">
                    <a href="/RRQArena/mobilelegends/divisions.php">Mobile Legends</a>
                    <a href="/RRQArena/divisions/efootball.php">eFootball</a>
                    <a href="/RRQArena/divisions/tekken-8.php">Tekken 8</a>
                </div>
            </div>

            <div class="dropdown">
                <a href="#">Arena</a>
                <div class="dropdown-content">
                    <a href="#">Top Up</a>
                    <a href="#">Pre order</a>
                </div>
            </div>

            <div class="dropdown">
                <a href="#">News & Media</a>
                <div class="dropdown-content">
                    <a href="/RRQArena/news.php">News</a>
                    <a href="#">Video</a>
                    <a href="/RRQArena/galeri.php">Gallery</a>
                </div>
            </div>

            <div class="dropdown">
                <a href="#">Company</a>
                <div class="dropdown-content">
                    <a href="#">About</a>
                    <a href="/RRQArena/partners.php">Partners</a>
                    <a href="#">Contacts</a>
                </div>
            </div>
        </div>

        <div class="cta">
            <?php if($auth_level === 0): ?>
                <a href="/RRQArena/auth.php" class="btn login-signup">Login/Sign Up</a>
            <?php else: ?>
                <?php if($auth_level === 2): ?>
                    <a href="/RRQArena/settings.php" class="settings-icon">
                        <img src="/RRQArena/assets/images/settings.png" alt="Settings" width="36" height="36">
                    </a>
                <?php endif; ?>
                <div class="dropdown profile-dropdown">
                    <div class="profile-icon user" style="background-image: url('<?php echo $profile_img; ?>');"></div>
                    <div class="dropdown-content profile-menu">
                        <div class="profile-summary">
                            <img src="<?php echo $profile_img; ?>" alt="Profile" class="summary-img">
                            <span class="summary-username"><?php echo htmlspecialchars($username); ?></span>
                        </div>
                        <a href="/RRQArena/profile.php">Lihat & Edit Profil</a>
                        <a href="/RRQArena/logout.php" class="logout-link">Logout</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </nav>
</header>

<style>
/* ===== HEADER BASE (KODE ANDA) ===== */
.header {
    position: fixed;
    inset: 0 0 auto 0;
    height: 80px;
    display: flex;
    align-items: center;
    z-index: 50;
    transition: all .5s ease-in-out;
    background: #ffffff;
    backdrop-filter: saturate(120%) blur(12px);
    border-bottom: 1px solid rgba(0,0,0,.08);
}
.header.shrink { height: 60px; background: #ffffff; box-shadow: 0 2px 14px rgba(0,0,0,0.08); }

.nav {
    width: 100%;
    margin: 0 auto;
    padding: 0 20px;
    display: grid;
    grid-template-columns: 200px 1fr 140px;
    gap: 16px;
    align-items: center;
    font-family: 'Poppins', sans-serif;
}

/* Logo & brand */
.brand {
    font-weight: 800;
    font-size: 1.5rem;
    color: #f3b233;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    letter-spacing: 1.2px;
    text-shadow: 0 0 6px rgba(243,178,51,0.8);
    white-space: nowrap;
}
.brand img {
    width: 60px;
    height: auto;
    transition: width .4s ease-in-out;
}
.header.shrink .brand img { width: 55px; }

/* Menu */
.menu {
    display: flex;
    gap: 18px;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
}
.menu a, .menu .menu-item {
    color: #000000;
    font-weight: 600;
    font-size: 1.05rem;
    text-decoration: none;
    padding: 10px 14px;
    transition: color .3s ease, font-size .4s ease-in-out, padding .4s ease-in-out;
    cursor: pointer;
}
.menu a:hover, .menu .menu-item:hover { 
    color: #f3b233; 
}

/* Dropdown */
.dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-content {
    display: none;
    position: absolute;
    background-color: #ffffff;
    min-width: 250px; /* Lebar lebih besar untuk profile summary */
    box-shadow: 0 8px 16px rgba(0,0,0,.2);
    z-index: 1000;
    top: 100%;
    right: 0; /* Pindah ke kanan agar dropdown muncul di bawah icon */
    left: auto; 
    transform: translateY(27px);
    transition: transform .3s ease, opacity .3s ease;
    border-radius: 6px;
}

.dropdown-content a {
    color: #000000;
    padding: 12px 16px;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    display: block;
    transition: all .35s ease;
}

.dropdown-content a:hover {
    background-color: #f3b233;
    color: #121212;
}

.dropdown:hover .dropdown-content {
    display: block;
}

/* Shrink dropdown tetap nempel di header */
.header.shrink .dropdown-content {
    transform: translateY(17px);
}
.header.shrink .dropdown-content a {
    font-size: 1rem;
    padding: 12px 16px;
}

/* CTA */
.cta {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    align-items: center;
}
.btn {
    display: inline-block;
    padding: 10px 16px;
    border-radius: 999px;
    border: 1px solid rgba(0,0,0,.12);
    background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    color: #000;
    font-weight: 700;
    cursor: pointer;
    transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
    text-decoration: none;      /* hilangkan garis bawah */
    text-align: center;         /* pastikan teks di tengah */
    font-size: 0.8rem;            /* samakan ukuran font */
    line-height: 1.2;           /* sesuaikan tinggi baris */
}
.btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,.4); }
.btn.settings { display: inline-block; }
.btn.login-signup {
    background: #f3b233;
    color: #121212;
    margin-left: 12px;
    white-space: nowrap;
}
body:not(.admin) .btn.settings { display: none; }

/* Profile icon */
.profile-icon.user {
    width: 60px; 
    height: 60px;
    border-radius: 33%;
    background-color: #222;
    background-size: cover;
    background-position: center;
    border: 2px solid #f3b233;
    cursor: pointer;
    transition: border-color .3s ease;
}
.profile-dropdown:hover .profile-icon.user {
    border-color: #e60024;
}

/* Profile Summary Styling (Baru) */
.profile-summary {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-bottom: 1px solid #ddd;
    margin-bottom: 5px;
}
.profile-summary .summary-img {
    width: 100px;
    height: 100px;
    border-radius: 30%;
    object-fit: cover;
    border: 2px solid #f3b233;
}
.profile-summary .summary-username {
    font-weight: 700;
    color: #121212;
    font-size: 1.1rem;
}
.logout-link {
    color: #e60024 !important; /* Warna merah untuk logout */
}
.logout-link:hover {
    background-color: #ffcccc !important;
}


/* Settings icon */
.settings-icon {
    display: inline-block;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #ffffffff;
    padding: 6px;
    transition: background-color .2s ease;
}
.settings-icon:hover {
    background-color: #f3b233;
}
.settings-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

/* Shrink CTA */
.header.shrink .cta .btn {
    padding: 8px 14px;
    font-size: .85rem;
}

/* ===== RESPONSIVE (KODE ANDA) ===== */
@media (max-width: 1024px) {
    .menu a, .menu .menu-item { font-size: 1rem; padding: 8px 12px; }
    .dropdown-content { min-width: 150px; }
}
@media (max-width: 768px) {
    .nav { grid-template-columns: 150px 1fr 100px; padding: 0 15px; }
    .menu { gap: 12px; flex-wrap: wrap; justify-content: flex-start; }
    .menu a, .menu .menu-item { font-size: .95rem; padding: 6px 10px; }
    .dropdown-content { min-width: 140px; }
}
</style>

<script>
// Shrink header on scroll
window.addEventListener("scroll", function(){
    const header = document.getElementById("header");
    if(window.scrollY > 50){
        header.classList.add("shrink");
    } else {
        header.classList.remove("shrink");
    }
});

const dropdowns = document.querySelectorAll('.dropdown');

dropdowns.forEach(drop => {
    let timeout;

    drop.addEventListener('mouseenter', () => {
        clearTimeout(timeout);
        drop.querySelector('.dropdown-content').style.display = 'block';
    });

    drop.addEventListener('mouseleave', () => {
        timeout = setTimeout(() => {
            drop.querySelector('.dropdown-content').style.display = 'none';
        }, 100);
    });
});
</script>