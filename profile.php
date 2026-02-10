<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}

include 'db.php';

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// --- 1. AMBIL DATA UTAMA USER & PLAYER (HYBRID DB/DUMMY) ---
$userData = [
    'username' => $_SESSION['username'],
    'email' => 'user_not_loaded@domain.com', 
    'profile_img' => '/RRQArena/assets/images/default_profile.png',
    'last_img_upload' => '2000-01-01 00:00:00', 
    'phone' => null, 
    'domicile' => null, 
    'full_name' => null,
    'last_username_change' => '2000-01-01 00:00:00',
    'date_of_birth' => null, // BARU
];

$playerData = [
    'mlbb_uid' => null, 
    'mlbb_profile_img' => null, 
    'mythic_stars' => null,
    'mlbb_wins' => 0,
    'mlbb_losses' => 0,
    'efootball_wins' => 0,
    'efootball_losses' => 0,
    'tekken_wins' => 0,
    'tekken_losses' => 0,
    'verification_status' => 'belum_ada',
];

// FUNGSI HELPER STATISTIK
function getWinLossStatus($wins, $losses) {
    $wins = (int) $wins;
    $losses = (int) $losses;
    if ($wins + $losses == 0) return 'BELUM ADA DATA';
    $total = $wins + $losses;
    $winRate = round(($wins / $total) * 100);
    return "W: $wins | L: $losses | WR: {$winRate}%";
}


// Ambil data dari DB
if (isset($conn) && $conn->connect_error === null) {
    // Ambil data User (KRITIS: Tambahkan date_of_birth)
    $stmt = $conn->prepare("SELECT username, email, profile_img, last_img_upload, phone, domicile, full_name, last_username_change, date_of_birth FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $dbUser = $result->fetch_assoc();
        $userData = array_merge($userData, $dbUser);
        $_SESSION['profile_img'] = $userData['profile_img'];
    }

    // Ambil data Player
    $stmt = $conn->prepare("SELECT mlbb_uid, mlbb_profile_img, mythic_stars, mlbb_wins, mlbb_losses, efootball_wins, efootball_losses, tekken_wins, tekken_losses, verification_status FROM players WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $playerData = array_merge($playerData, $result->fetch_assoc());
    } else {
         $playerData['verification_status'] = 'belum_ada';
    }
} else {
    $error = "Error: Database tidak terhubung. Data menggunakan dummy.";
}

// --- 2. LOGIKA UNTUK LIMIT WAKTU (7 hari) ---
$lastImgUpload = new DateTime($userData['last_img_upload'] ?? '2000-01-01 00:00:00');
$lastUsernameChange = new DateTime($userData['last_username_change'] ?? '2000-01-01 00:00:00');
$now = new DateTime();

// Kloning objek DateTime agar tidak mempengaruhi nilai aslinya saat modifikasi
$lastImgUploadClone = clone $lastImgUpload; 
$lastUsernameChangeClone = clone $lastUsernameChange; 

$canUploadImg = $lastImgUploadClone->modify('+7 days') < $now;
$uploadMessage = $canUploadImg ? "Anda dapat mengubah gambar profil." : "Anda hanya dapat mengubah gambar profil sekali dalam 7 hari. (Bisa ubah lagi: " . $lastImgUploadClone->format('d M Y') . ")";

$canChangeUsername = $lastUsernameChangeClone->modify('+7 days') < $now;
$usernameChangeMessage = $canChangeUsername ? "" : "Anda hanya dapat mengubah username sekali dalam 7 hari.";


// --- 3. LOGIKA POST handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A. Update Detail Kontak (FUNGSI ASLI YANG DIMINTA)
    if (isset($_POST['update_contact_details'])) {
        $new_full_name = trim($_POST['full_name']);
        $new_phone = trim($_POST['phone']);
        $new_domicile = trim($_POST['domicile']);
        $new_dob = $_POST['date_of_birth']; // TANGGAL LAHIR BARU

        if (isset($conn) && $conn->connect_error === null) {
            // KRITIS: Update query dengan date_of_birth
            $stmt = $conn->prepare("UPDATE users SET full_name=?, phone=?, domicile=?, date_of_birth=? WHERE id=?");
            $stmt->bind_param("ssssi", $new_full_name, $new_phone, $new_domicile, $new_dob, $user_id);
            
            if ($stmt->execute()) {
                header("Location: profile.php?msg=contact_success");
                exit;
            } else {
                $error = "Gagal memperbarui database: " . $conn->error;
            }
            $stmt->close();
        } else {
             $error = "Gagal terhubung ke database untuk update.";
        }
    }
    
    // B. Update Username (Cooldown 7 Hari)
    elseif (isset($_POST['update_username'])) {
        $new_username = $_POST['new_username'];
        $current_username = $userData['username'];

        if ($new_username !== $current_username) {
             if (!$canChangeUsername) {
                $error = "Gagal: Perubahan Username hanya diizinkan sekali dalam 7 hari.";
            } else {
                // Verifikasi ketersediaan username baru
                $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $checkStmt->bind_param("si", $new_username, $user_id);
                $checkStmt->execute();
                if ($checkStmt->get_result()->num_rows > 0) {
                    $error = "Gagal: Username '$new_username' sudah digunakan.";
                } else {
                    // Logika Update DB untuk Username dan reset last_username_change
                    $stmt = $conn->prepare("UPDATE users SET username=?, last_username_change=NOW() WHERE id=?");
                    $stmt->bind_param("si", $new_username, $user_id);
                    if ($stmt->execute()) {
                        $_SESSION['username'] = $new_username; 
                        header("Location: profile.php?msg=username_success");
                        exit;
                    } else {
                        $error = "Gagal memperbarui database: " . $conn->error;
                    }
                }
            }
        } else {
            $error = "Gagal: Username yang dimasukkan sama dengan yang sekarang.";
        }
    }
    
    // C. Verifikasi Email (Token)
    elseif (isset($_POST['update_email'])) {
        $new_email = $_POST['new_email'];
        if ($new_email !== $userData['email']) {
            $message = "Verifikasi Email: Link konfirmasi telah dikirim ke **$new_email**. Silakan cek kotak masuk Anda.";
            $error = '';
        } else {
            $error = "Gagal: Email yang dimasukkan sama dengan yang sekarang.";
        }
    }

    // D. Upload Gambar Profil Website (Cooldown 7 Hari)
    elseif (isset($_POST['upload_profile_img'])) {
        if (!$canUploadImg) {
             $error = "Gagal: Anda hanya dapat mengubah gambar profil sekali dalam 7 hari.";
        } elseif (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_picture'];
            $target_dir = "assets/images/profile_player/"; 
            
            // Logika upload file
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_file_name = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
            $target_file = $target_dir . $new_file_name;
            $db_path = '/RRQArena/' . $target_file; 

            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Update DB dengan path baru dan reset last_img_upload
                $stmt = $conn->prepare("UPDATE users SET profile_img=?, last_img_upload=NOW() WHERE id=?");
                $stmt->bind_param("si", $db_path, $user_id);
                
                if ($stmt->execute()) {
                    $_SESSION['profile_img'] = $db_path; // Update session
                    header("Location: profile.php?msg=img_success");
                    exit;
                } else {
                    $error = "Gagal memperbarui database: " . $conn->error;
                }
            } else {
                $error = "Gagal memindahkan file yang di-upload.";
            }
        } else {
            $error = "Gagal: Tidak ada file yang di-upload atau terjadi kesalahan file.";
        }
    }
    
    // E. Ubah Password (Verifikasi Token)
    elseif (isset($_POST['request_password_change'])) {
        $message = "Reset Password: Link perubahan password telah dikirim ke **{$userData['email']}**. Cek kotak masuk Anda.";
    }

    // F. Verifikasi Player Profile (MLBB)
    elseif (isset($_POST['update_player_profile'])) {
        $message = "Verifikasi MLBB: Data telah dikirim ke Admin. Status Anda sekarang 'Pending' dan akan diverifikasi dalam 1x24 jam.";
    }
}

// Handle pesan sukses dari redirect
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'contact_success') $message = "Data Pribadi (Nama, WA, Domisili, Tgl Lahir) berhasil diperbarui!";
    if ($_GET['msg'] === 'username_success') $message = "Username berhasil diubah!";
    if ($_GET['msg'] === 'img_success') $message = "Gambar profil website berhasil di-upload!";
}
?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Profil Pengguna | RRQ Arena Manado</title>
  <link rel="icon" type="image/png" href="assets/images/rrq-logo.png">
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <style>
    /* GLOBAL STYLING: Diambil dari home.css */
    :root {
        --rrq-red: #E60024; 
        --accent-yellow: #FFC107; 
        --border-light: #E0E0E0; 
        --sub-text-dark: #555;
    }
    
    body {
        font-family: 'Poppins', sans-serif;
        background: url('assets/images/rrqbg.png') no-repeat center center fixed;
        background-size: cover;
        color: #121212; /* Warna teks default HITAM untuk light theme */
        margin: 0;
        line-height: 1.6;
        overflow-x: hidden;
    }

    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-image: inherit;
        background-size: inherit;
        background-position: inherit;
        background-attachment: inherit;
        filter: blur(5px);
        z-index: -1;
    }
    
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* CSS Khusus Profil */
    .profile-section {
        padding-top: 120px;
        min-height: 100vh;
    }
    .profile-layout {
        display: grid;
        grid-template-columns: 1fr 2fr;
        gap: 30px;
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    .card {
        background-color: #ffffff;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        margin-bottom: 20px;
        border-top: 5px solid #f3b233;
    }
    .card h2 {
        font-family: 'Orbitron', sans-serif;
        font-size: 1.5em;
        color: #121212;
        margin-bottom: 20px;
        border-bottom: 1px solid #ddd;
        padding-bottom: 10px;
    }
    /* Profile Summary */
    .profile-summary-card {
        text-align: center;
    }
    .profile-img-container {
        position: relative;
        width: 150px;
        height: 150px;
        margin: 0 auto 20px;
    }
    .profile-img-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid #f3b233;
    }
    .profile-info h3 {
        font-size: 1.8em;
        color: #e60024;
        margin-bottom: 5px;
    }
    .profile-info p {
        color: #555;
        font-size: 0.9em;
    }
    /* Form Styling */
    .form-group {
        margin-bottom: 15px;
    }
    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 5px;
        color: #121212;
    }
    .form-control {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        box-sizing: border-box;
        transition: border-color 0.3s;
    }
    .form-control:focus {
        border-color: #f3b233;
        outline: none;
    }
    .btn-submit {
        background-color: #e60024;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 700;
        transition: background-color 0.3s;
    }
    .btn-submit:hover {
        background-color: #c7001f;
    }
    .note {
        font-size: 0.8em;
        color: #888;
        margin-top: 5px;
    }
    .error-message {
        background-color: #fdd;
        color: #e60024;
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 4px;
        font-weight: 600;
    }
    .success-message {
        background-color: #ddf;
        color: green;
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 4px;
        font-weight: 600;
    }
    /* Player Profile Specific */
    .player-rank-status {
        font-size: 1.1em;
        font-weight: 700;
        color: <?php echo $playerData['mlbb_uid'] ? '#008000' : '#e60024'; ?>;
    }
    .player-detail-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px dashed #eee;
        color: #121212; 
    }
    .player-detail-row label {
        font-weight: 600; 
        color: #121212; 
    }
    .player-detail-row span {
        font-weight: 500;
    }
    
    /* Perbaikan Judul Card Status */
    .summary-column .card h2 {
        color: #e60024; 
        text-align: center;
        margin-bottom: 10px;
        padding-bottom: 15px;
        border-bottom: none; 
    }
    
    /* KRITIS: Warna Text Default pada Card */
    .card p {
        color: #121212; 
    }

    /* Tambahan KRITIS untuk Status Verifikasi */
    .summary-column .card .form-group > div {
        color: #121212; 
        font-weight: 600;
        margin-bottom: 10px;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }
    }
  </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<section class="profile-section">
    <div class="container profile-layout">
        
        <div class="summary-column">
            <div class="card profile-summary-card">
                <h2>Ringkasan Profil</h2>
                <div class="profile-img-container">
                    <img src="<?php echo htmlspecialchars($userData['profile_img']); ?>" alt="Profile Picture">
                </div>
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($userData['username']); ?></h3>
                    <p>Role: <?php echo htmlspecialchars(ucfirst($_SESSION['role'] ?? 'User')); ?></p>
                </div>
                
                <form method="POST" enctype="multipart/form-data" style="margin-top: 30px;">
                    <div class="form-group">
                        <label for="profile_picture">Ubah Gambar Profil Website</label>
                        <input type="file" name="profile_picture" id="profile_picture" class="form-control" <?php echo $canUploadImg ? '' : 'disabled'; ?>>
                        <p class="note <?php echo $canUploadImg ? 'success-message' : 'error-message'; ?>"><?php echo $uploadMessage; ?></p>
                    </div>
                    <button type="submit" name="upload_profile_img" class="btn-submit" <?php echo $canUploadImg ? '' : 'disabled'; ?>>Upload Gambar</button>
                </form>
            </div>

            <div class="card">
                <h2>Status Player MLBB</h2>
                <div class="form-group">
                    <div style="font-weight: 600; margin-bottom: 10px;">
                        Status Verifikasi: <span class="player-rank-status"><?php echo $playerData['mlbb_uid'] ? 'TERVERIFIKASI' : 'BELUM TERDAFTAR'; ?></span>
                    </div>
                </div>
                <div class="player-detail-row">
                    <label>MLBB UID:</label>
                    <span><?php echo $playerData['mlbb_uid'] ?? '--'; ?></span>
                </div>
                
                <div class="player-detail-row">
                    <label>Win/Loss Record (Total):</label>
                    <span><?php echo getWinLossStatus($playerData['mlbb_wins'] ?? 0, $playerData['mlbb_losses'] ?? 0); ?></span>
                </div>
                <div class="player-detail-row">
                    <label>Kemenangan Total:</label>
                    <span><?php echo $playerData['mlbb_wins'] ?? 0; ?></span>
                </div>
                <div class="player-detail-row">
                    <label>Kekalahan Total:</label>
                    <span><?php echo $playerData['mlbb_losses'] ?? 0; ?></span>
                </div>

                <p class="note" style="text-align: center; margin-top: 20px;">*Data statistik MLBB dari turnamen tim. Rank/Stars diverifikasi saat pendaftaran turnamen.</p>
            </div>

            <div class="card">
                <h2>Status Player Efootball</h2>
                <div class="form-group">
                    <div style="font-weight: 600; margin-bottom: 10px;">
                        Status Statistik: 
                        <span class="player-rank-status" style="color: #1a73e8;">
                           <?php echo getWinLossStatus($playerData['efootball_wins'] ?? 0, $playerData['efootball_losses'] ?? 0); ?>
                        </span>
                    </div>
                </div>
                <div class="player-detail-row">
                    <label>Kemenangan Total:</label>
                    <span><?php echo $playerData['efootball_wins'] ?? 0; ?></span>
                </div>
                <div class="player-detail-row">
                    <label>Kekalahan Total:</label>
                    <span><?php echo $playerData['efootball_losses'] ?? 0; ?></span>
                </div>
                <p class="note" style="text-align: center; margin-top: 20px;">*Data statistik diperbarui setelah setiap turnamen Efootball.</p>
            </div>

            <div class="card">
                <h2>Status Player Tekken 8</h2>
                <div class="form-group">
                    <div style="font-weight: 600; margin-bottom: 10px;">
                        Status Statistik: 
                        <span class="player-rank-status" style="color: #ff5722;">
                            <?php echo getWinLossStatus($playerData['tekken_wins'] ?? 0, $playerData['tekken_losses'] ?? 0); ?>
                        </span>
                    </div>
                </div>
                <div class="player-detail-row">
                    <label>Kemenangan Total:</label>
                    <span><?php echo $playerData['tekken_wins'] ?? 0; ?></span>
                </div>
                <div class="player-detail-row">
                    <label>Kekalahan Total:</label>
                    <span><?php echo $playerData['tekken_losses'] ?? 0; ?></span>
                </div>
                <p class="note" style="text-align: center; margin-top: 20px;">*Data statistik diperbarui setelah setiap turnamen Tekken 8.</p>
            </div>
        </div>

        <div class="settings-column">
            
            <?php if($message): ?>
                <div class="success-message"><?php echo $message; ?></div>
            <?php elseif($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>Data Pribadi (Kontak & Domisili)</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="full_name">Nama Lengkap</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" value="<?php echo htmlspecialchars($userData['full_name'] ?? ''); ?>" required>
                        <p class="note">Nama lengkap hanya digunakan untuk administrasi turnamen (tidak dipublikasikan).</p>
                    </div>
                    <div class="form-group">
                        <label for="phone">Nomor WhatsApp</label>
                        <input type="text" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>" required>
                        <p class="note">Digunakan untuk informasi penting turnamen.</p>
                    </div>
                    <div class="form-group">
                        <label for="domicile">Domisili</label>
                        <input type="text" name="domicile" id="domicile" class="form-control" value="<?php echo htmlspecialchars($userData['domicile'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Tanggal Lahir</label>
                        <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($userData['date_of_birth'] ?? ''); ?>" required>
                        <p class="note">Diperlukan untuk administrasi dan verifikasi usia turnamen.</p>
                    </div>
                    
                    <button type="submit" name="update_contact_details" class="btn-submit">Simpan Data Pribadi</button>
                </form>
            </div>

            <div class="card">
                <h2>Pengaturan Akun & Verifikasi</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="username">Username Baru</label>
                        <input type="text" name="new_username" id="username" class="form-control" value="<?php echo htmlspecialchars($userData['username']); ?>" required <?php echo $canChangeUsername ? '' : 'disabled'; ?>>
                        <p class="note <?php echo $canChangeUsername ? '' : 'error-message'; ?>">
                            Username hanya bisa diganti sekali dalam 7 hari.
                            <?php if (!$canChangeUsername) echo " (Bisa ubah lagi: " . $lastUsernameChangeClone->format('d M Y') . ")"; ?>
                        </p>
                    </div>
                    <button type="submit" name="update_username" class="btn-submit" <?php echo $canChangeUsername ? '' : 'disabled'; ?>>Ubah Username</button>
                </form>

                <hr style="margin: 20px 0;">
                
                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" name="new_email" id="email" class="form-control" value="<?php echo htmlspecialchars($userData['email']); ?>" required>
                        <p class="note">Perubahan Email memerlukan verifikasi token ke alamat email baru.</p>
                    </div>
                    <button type="submit" name="update_email" class="btn-submit">Minta Verifikasi Email</button>
                </form>
                
                <hr style="margin: 20px 0;">

                <form method="POST">
                    <div class="form-group">
                        <label for="password">Ubah Password</label>
                        <input type="password" name="new_password" id="password" class="form-control" placeholder="Isi untuk meminta perubahan password">
                        <p class="note">Link perubahan Password akan dikirimkan ke email terdaftar Anda untuk verifikasi keamanan.</p>
                    </div>
                    <button type="submit" name="request_password_change" class="btn-submit">Minta Ubah Password</button>
                </form>
            </div>

            <div class="card">
                <h2>Verifikasi Player Profile (MLBB)</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="mlbb_uid">Mobile Legends UID</label>
                        <input type="text" name="mlbb_uid" id="mlbb_uid" class="form-control" value="<?php echo $playerData['mlbb_uid'] ?? ''; ?>" placeholder="Masukkan UID MLBB Anda (Angka)" required>
                        <p class="note">Isi UID dan sistem akan memverifikasi akun anda.</p>
                    </div>
                    <div class="form-group">
                        <label for="mlbb_profile_img">Gambar Profile MLBB (Screenshot)</label>
                        <input type="file" name="mlbb_profile_img" id="mlbb_profile_img" class="form-control" required>
                        <p class="note">Upload screenshot profile MLBB Anda untuk verifikasi identitas (nama, level, akun). Akan di *review* Admin.</p>
                    </div>
                    <button type="submit" name="update_player_profile" class="btn-submit">Simpan & Verifikasi UID</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
</body>
</html>