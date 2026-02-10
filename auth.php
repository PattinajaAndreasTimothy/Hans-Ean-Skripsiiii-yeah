<?php
session_start();
include 'db.php';

// --- MASUKKAN PHPMailer ---
// Pastikan path ini sesuai dengan lokasi file PHPMailer di project Anda
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$message = '';
$successMessage = '';
$errorMessage = '';
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'login'; 

// Cek jika ada user ID yang menunggu verifikasi di sesi
if (isset($_SESSION['otp_user_id'])) {
    $mode = 'verify';
    $user_id = $_SESSION['otp_user_id'];
    
    $expires_at_timestamp = $_SESSION['otp_expires_at'] ?? 0;

    // LOGIKA AUTO-LOGOUT/RESET SESI (untuk mencegah stuck setelah 1 hari)
    if (time() > ($_SESSION['otp_session_start'] ?? 0) + (24 * 3600)) {
        unset($_SESSION['otp_user_id']);
        unset($_SESSION['otp_expires_at']);
        unset($_SESSION['otp_session_start']);
        $mode = 'login';
        $_SESSION['login_error'] = "Sesi verifikasi Anda telah kedaluwarsa. Silakan login ulang untuk mencoba lagi.";
        header("Location: auth.php"); 
        exit;
    }

} else {
    $user_id = null;
    $expires_at_timestamp = 0;
}


if(isset($_GET['back']) || ($mode === 'verify' && $user_id === null)){ 
    $mode = 'login';
    unset($_SESSION['login_error']);
    unset($_SESSION['register_error']);
    unset($_SESSION['verify_error']);
    
    unset($_SESSION['otp_user_id']);
    unset($_SESSION['otp_expires_at']);
    unset($_SESSION['otp_session_start']);
    
    header("Location: auth.php");
    exit;
}

// --- FUNGSI HELPER: MENGIRIM ULANG/BARU OTP (DIREVISI MENGGUNAKAN PHPMailer) ---
function send_new_otp($conn, $user_id) {
    // 1. Ambil email user
    $user_q = $conn->prepare("SELECT email FROM users WHERE id = ?");
    $user_q->bind_param("i", $user_id);
    $user_q->execute();
    $email_data = $user_q->get_result()->fetch_assoc();
    $email = $email_data['email'] ?? 'N/A';
    
    if($email === 'N/A') return "Gagal mengirim OTP: Email tidak ditemukan.";

    $conn->begin_transaction();
    try {
        // 2. Hapus token lama
        $stmt_delete = $conn->prepare("DELETE FROM verification_tokens WHERE user_id = ? AND type = 'email'");
        $stmt_delete->bind_param("i", $user_id);
        $stmt_delete->execute();

        // 3. Generate OTP 6 digit baru
        $otp = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        $now = date("Y-m-d H:i:s");
        $expires_at = date("Y-m-d H:i:s", strtotime('+1 minute')); 
        
        // 4. Simpan token baru
        $insert = $conn->prepare("INSERT INTO verification_tokens (user_id, token, type, created_at, expires_at) VALUES (?, ?, 'email', ?, ?)");
        $insert->bind_param("isss", $user_id, $otp, $now, $expires_at);
        if(!$insert->execute()) throw new Exception("Gagal menyimpan token di database.");

        $conn->commit();
        
        // 5. Kirim email MENGGUNAKAN PHPMailer
        $mail = new PHPMailer(true);
        
        try {
            // Konfigurasi Server SMTP
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com'; // GANTI: Server SMTP Anda
            $mail->SMTPAuth   = true;
            $mail->Username   = 'NanaseChifuyu@gmail.com'; // Ganti dengan email kamu
            $mail->Password   = 'ctwb nphw nkla ejqh';     // Ganti dengan App Password Gmail kamu
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Gunakan SMTPS
            $mail->Port       = 465; // Port standar SMTPS

            // Pengirim dan Penerima
            $mail->setFrom('noreply@rrqarena.com', 'RRQ Arena Verifikasi');
            $mail->addAddress($email);

            // Konten Email
            $mail->isHTML(true);
            $mail->Subject = "Kode Verifikasi OTP RRQ Arena";
            $mail->Body    = "Kode OTP Anda adalah: <b>$otp</b><br><br>Kode ini berlaku 1 menit.";
            $mail->AltBody = "Kode OTP Anda adalah: $otp. Kode ini berlaku 1 menit.";

            $mail->send();

            $_SESSION['otp_expires_at'] = strtotime($expires_at); 
            return "Kode OTP baru berhasil dikirim ke email: " . htmlspecialchars($email);
            
        } catch (Exception $e) {
            // Jika pengiriman gagal, lemparkan Exception agar tertangkap di blok catch luar
            // NOTE: OTP telah disimpan di DB, namun pengiriman gagal.
            throw new Exception("Gagal mengirim email. Harap periksa konfigurasi SMTP Anda. (OTP $otp disimpan di DB). Mailer Error: {$mail->ErrorInfo}");
        }

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['verify_error'] = "Aksi gagal: " . $e->getMessage();
        return false;
    }
}


// ========================== LOGIN ==========================
if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = $conn->prepare("SELECT id, password, role, profile_img, is_email_verified FROM users WHERE username = ?");
    $query->bind_param("s", $username);
    $query->execute();
    $result = $query->get_result();

    if($result->num_rows === 1){
        $user = $result->fetch_assoc();
        
        // Cek apakah akun sudah diverifikasi
        if(!$user['is_email_verified']){
            // Jika belum terverifikasi, siapkan data untuk mode 'verify'
            $_SESSION['otp_user_id'] = $user['id'];
            $_SESSION['otp_session_start'] = time(); // Mulai timer sesi 24 jam
            
            // Kirim token baru dan dapatkan pesan sukses
            $res_msg = send_new_otp($conn, $user['id']);
            
            // Periksa apakah send_new_otp sukses sebelum redirect
            if($res_msg === false){
                // Error sudah di-set di $_SESSION['verify_error']
                header("Location: auth.php");
                exit;
            }
            
            $_SESSION['login_error'] = "Akun belum diverifikasi! Silakan masukkan kode OTP yang dikirimkan ke email Anda. " . $res_msg;
            header("Location: auth.php");
            exit;
        }
        
        if(password_verify($password, $user['password'])){
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];
            $_SESSION['profile_img'] = $user['profile_img'];
            header("Location: home.php");
            exit;
        } else {
            $_SESSION['login_error'] = "Password salah!";
        }
    } else {
        $_SESSION['login_error'] = "Username tidak ditemukan!";
    }
    header("Location: auth.php");
    exit;
}

// ========================== REGISTER ==========================
if(isset($_POST['register'])){
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'user';
    $now = date("Y-m-d H:i:s");

    // 1. Cek duplikasi di tabel users
    $checkUser = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $checkUser->bind_param("ss",$username,$email);
    $checkUser->execute();
    $resUser = $checkUser->get_result();

    if($resUser->num_rows > 0){
        $_SESSION['register_error'] = "Username atau email sudah digunakan!";
        header("Location: auth.php?mode=register");
        exit;
    } else {
        $conn->begin_transaction();
        $new_user_id = null;
        
        try {
            // 2. INSERT data ke tabel users (is_email_verified = FALSE by default)
            $insertUser = $conn->prepare("INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, ?, ?)");
            $insertUser->bind_param("sssss", $username, $email, $password, $role, $now);
            if(!$insertUser->execute()) throw new Exception("Gagal mendaftarkan user.");
            
            $new_user_id = $conn->insert_id;

            // 3. Buat dan simpan token (menggunakan fungsi helper)
            $res_msg = send_new_otp($conn, $new_user_id);
            
            if (!$res_msg) {
                // Jika send_new_otp gagal (return false), throw exception untuk rollback
                throw new Exception("Gagal mengirimkan kode verifikasi. Coba lagi.");
            }
            
            $conn->commit();

            // 4. Simpan data user di SESSION untuk mode 'verify'
            $_SESSION['otp_user_id'] = $new_user_id;
            $_SESSION['otp_session_start'] = time(); // Mulai timer sesi 24 jam

            // 5. Ubah mode tampilan ke 'verify'
            $_SESSION['reg_success'] = "Registrasi berhasil! Silakan masukkan kode OTP yang dikirim ke email Anda. " . $res_msg;
            header("Location: auth.php");
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $final_error = $_SESSION['verify_error'] ?? $e->getMessage();
            unset($_SESSION['verify_error']);
            
            // Hapus user yang gagal terdaftar jika sudah terlanjur ter-insert
            if (isset($new_user_id)) {
                $conn->query("DELETE FROM users WHERE id = $new_user_id");
            }
            
            $_SESSION['register_error'] = "Terjadi kesalahan: " . $final_error . " Coba lagi!";
            header("Location: auth.php?mode=register");
            exit;
        }
    }
}

// ========================== VERIFIKASI OTP (TRIGGER DARI FORM) ==========================
if (isset($_POST['verify_otp']) && $mode === 'verify' && $user_id !== null) {
    // Logika Verifikasi OTP
    // ... (Tidak diubah dari kode sebelumnya karena logika DB sudah benar)
    
    $input_otp = trim($_POST['otp']);
    
    $query = $conn->prepare("SELECT token, expires_at FROM verification_tokens WHERE user_id = ? AND type = 'email'");
    $query->bind_param("i", $user_id);
    $query->execute();
    $result = $query->get_result();

    $conn->begin_transaction();
    try {
        if ($result->num_rows === 0) {
            $errorMessage = "Kode verifikasi tidak ditemukan. Mungkin sudah kedaluwarsa. Silakan kirim ulang.";
        } else {
            $token_data = $result->fetch_assoc();
            
            if (strtotime($token_data['expires_at']) < time()) {
                $errorMessage = "Kode OTP sudah kedaluwarsa (berlaku 1 menit). Silakan klik Kirim Ulang Kode.";
            } 
            else if ($token_data['token'] === $input_otp) {
                // BERHASIL VERIFIKASI
                $update = $conn->prepare("UPDATE users SET is_email_verified = TRUE WHERE id = ?");
                $update->bind_param("i", $user_id);
                if (!$update->execute()) throw new Exception("Gagal update status.");
                
                $delete_token = $conn->prepare("DELETE FROM verification_tokens WHERE user_id = ? AND type = 'email'");
                $delete_token->bind_param("i", $user_id);
                $delete_token->execute();
                
                $conn->commit();
                
                // Hapus sesi pendaftaran dan redirect ke login
                unset($_SESSION['otp_user_id']);
                unset($_SESSION['otp_expires_at']);
                unset($_SESSION['otp_session_start']);
                
                $_SESSION['login_success'] = "Akun berhasil diverifikasi! Silakan login.";
                header("Location: auth.php");
                exit;

            } else {
                $errorMessage = "Kode OTP salah. Cek kembali 6 digit kode yang Anda masukkan.";
            }
        }
    } catch (Exception $e) {
        $conn->rollback();
        $errorMessage = "Terjadi kesalahan sistem saat memproses verifikasi.";
    }
}

// ========================== KIRIM ULANG TOKEN (TRIGGER VIA POST) ==========================
if (isset($_POST['resend_otp']) && $mode === 'verify' && $user_id !== null) {
    $res_msg = send_new_otp($conn, $user_id);
    
    if ($res_msg) {
        $successMessage = $res_msg;
    } else {
        $errorMessage = $_SESSION['verify_error'] ?? "Gagal mengirim ulang kode.";
        unset($_SESSION['verify_error']);
    }
}


// Ambil pesan dari SESSION
$loginError = $_SESSION['login_error'] ?? false;
$registerError = $_SESSION['register_error'] ?? false;
$regSuccess = $_SESSION['reg_success'] ?? false;
$loginSuccess = $_SESSION['login_success'] ?? false;
$verifyError = $_SESSION['verify_error'] ?? false;

unset($_SESSION['login_error']);
unset($_SESSION['register_error']);
unset($_SESSION['reg_success']);
unset($_SESSION['login_success']);
unset($_SESSION['verify_error']);

// Ambil pesan sukses/error untuk ditampilkan
if (isset($_GET['msg'])) {
    $successMessage = htmlspecialchars($_GET['msg']);
} elseif($loginSuccess) {
    $successMessage = $loginSuccess;
} elseif($regSuccess) {
    $successMessage = $regSuccess;
} elseif($verifyError) {
    $errorMessage = $verifyError;
}

if ($mode === 'verify' && $loginError) {
    $errorMessage = $loginError;
    $loginError = false; 
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RRQ Arena - Login/Register</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
/* CSS Styling (Tidak Diubah) */
/* ... (Tetap sama seperti kode sebelumnya) ... */
body { 
    font-family:'Poppins',sans-serif; 
    background: url('assets/images/backgroundauth.png') no-repeat center center fixed;
    background-size: cover; 
    display:flex; 
    justify-content:center; 
    align-items:center; 
    min-height:100vh; 
    margin:0;
    position: relative;
}
body::before {
    content: '';
    position: absolute;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background: rgba(0,0,0,0.5);
    z-index: 0;
}
.auth-card {
    position: relative;
    z-index: 1;
    background: rgba(255,255,255,0.95);
    border-radius:12px;
    width:380px;
    max-width:90%;
    padding:40px 30px;
    box-shadow:0 8px 30px rgba(0,0,0,0.15);
    text-align:center;
    transition: all .3s ease;
}
.auth-card h2 { 
    margin-bottom:24px; 
    font-size:1.8rem; 
    font-weight:700; 
    color:#f3b233; 
    text-shadow:0 0 4px rgba(243,178,51,0.7); 
}
.auth-card p { 
    margin-bottom:20px; 
    font-size:1rem;
    color:#121212; 
}
.auth-card form { 
    display:flex; 
    flex-direction:column; 
    gap:16px; 
    transition: opacity .3s ease; 
}
.auth-card input[type="text"], .auth-card input[type="password"], .auth-card input[type="email"] { 
    padding:12px 14px; 
    font-size:1rem; 
    border-radius:8px; 
    border:1px solid #ddd; 
    outline:none; 
    transition:all .3s ease; 
}
.auth-card input:focus { 
    border-color:#f3b233; 
    box-shadow:0 0 6px rgba(243,178,51,0.4); 
}
.auth-card button, .back-login-btn { 
    padding:12px; 
    font-size:1rem; 
    font-weight:700; 
    border-radius:999px; 
    border:none; 
    background:#f3b233; 
    color:#121212; 
    cursor:pointer; 
    transition:all .3s ease; 
}
.auth-card button:hover:not(:disabled), .back-login-btn:hover { 
    background:#e6a925; 
    transform:translateY(-2px); 
    box-shadow:0 6px 12px rgba(0,0,0,0.15); 
}
.auth-card button:disabled { 
    background: #ccc; 
    cursor: not-allowed; 
}
.back-login-btn { 
    display: inline-block; 
    text-decoration: none; 
}
.auth-card .links { 
    margin-top:12px; 
    font-size:0.9rem; 
}
.auth-card .links a { 
    color:#121212; 
    text-decoration:none; 
    font-weight:600; 
    cursor:pointer; 
}
.auth-card .links a:hover { 
    color:#f3b233; 
}
.error-message { 
    color:red; 
    font-weight:600; 
    margin-bottom:12px; 
}
.success-message { 
    color:green; 
    font-weight:600; 
    margin-bottom:12px; 
}
/* switch form */
.auth-card.register form.login-form, .auth-card.verify form.login-form, .auth-card.verify form.register-form { 
    display:none; 
    opacity:0; 
    height:0; 
    overflow:hidden; 
}
.auth-card.login form.register-form, .auth-card.login form.verify-form, .auth-card.register form.verify-form { 
    display:none; 
    opacity:0; 
    height:0; 
    overflow:hidden; 
}
/* Hanya tampilkan form yang aktif */
.auth-card.register form.register-form, 
.auth-card.login form.login-form,
.auth-card.verify form.verify-form { 
    display:flex; 
    opacity:1; 
    height:auto; 
}
.auth-logo { 
    display: inline-block; 
    cursor: pointer; 
    transition: transform .3s ease; 
}
.auth-logo img { 
    width: 100px; 
    height: auto; 
}
.auth-logo:hover { 
    transform: scale(1.05); 
}

/* Styling untuk OTP */
.otp-input { 
    text-align: center; 
    letter-spacing: 15px; 
    font-size: 1.5rem; 
    padding: 20px 14px !important; 
}
#timer-display { 
    font-size: 1.2rem; 
    font-weight: 700; 
    color: #E60024; 
    margin-top: 15px; 
    margin-bottom: 5px; 
}

@media (max-width: 480px) { .auth-card { padding:30px 20px; width:90%; } }
</style>
</head>
<body>

<div class="auth-card <?php echo $mode; ?>">
    <a href="home.php" class="auth-logo">
        <img src="assets/images/rrq-logo.png" alt="RRQ Logo">
    </a>

    <h2 id="auth-title">
        <?php 
        if ($mode === 'verify') {
            echo 'Verifikasi Akun (OTP)';
        } elseif ($mode === 'register') {
            echo 'Register RRQ Arena';
        } else {
            echo 'Login RRQ Arena';
        }
        ?>
    </h2>

    <?php if($loginError): ?>
        <div class="error-message"><?php echo $loginError; ?></div>
    <?php elseif($registerError): ?>
        <div class="error-message"><?php echo $registerError; ?></div>
    <?php elseif($errorMessage): ?>
        <div class="error-message"><?php echo $errorMessage; ?></div>
    <?php elseif($successMessage): ?>
        <div class="success-message"><?php echo $successMessage; ?></div>
    <?php endif; ?>

    <form method="POST" class="login-form">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>

    <form method="POST" class="register-form">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="register">Daftar</button>
    </form>

    <form method="POST" class="verify-form" id="otp-form">
        <p style="margin-top: -10px; font-size: 0.9em;">
            Masukkan 6 digit kode OTP yang dikirimkan.
            <a href="auth.php?back=1" style="font-size: 0.9em; font-weight: 500;">(Batal/Kembali ke Login)</a>
        </p>
        <input type="text" name="otp" placeholder="_ _ _ _ _ _" maxlength="6" required class="otp-input">
        
        <div id="timer-display"></div>

        <button type="submit" name="verify_otp">Verifikasi Kode</button>
        
        <button type="submit" name="resend_otp" id="resend-button" style="margin-top: 10px; background: #E60024; color: white;">
            Kirim Ulang Kode
        </button>
        <p style="font-size: 0.75em; margin-top: 5px; color: #777;">Kode lama akan terhapus saat kode baru dikirim.</p>
    </form>

    <div class="links" id="auth-links" <?php echo $mode === 'verify' ? 'style="display:none;"' : ''; ?>>
        <?php if($mode==='login'): ?>
            Belum punya akun? <a id="show-register" href="auth.php?mode=register">Daftar</a>
        <?php elseif($mode==='register'): ?>
            Sudah punya akun? <a id="show-login" href="auth.php">Login</a>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const card = document.querySelector('.auth-card');
    const title = document.getElementById('auth-title');
    const links = document.getElementById('auth-links');
    const resendButton = document.getElementById('resend-button');
    const timerDisplay = document.getElementById('timer-display');
    
    const currentMode = "<?php echo $mode; ?>";
    let expiresAt = <?php echo $expires_at_timestamp; ?>;
    
    function updateTimer() {
        const now = Math.floor(Date.now() / 1000);
        const timeLeft = expiresAt - now;

        if (timeLeft <= 0) {
            timerDisplay.textContent = "Waktu habis. Kirim ulang kode.";
            resendButton.disabled = false;
        } else {
            const seconds = timeLeft % 60;
            timerDisplay.textContent = `Waktu tersisa: ${seconds} detik`;
            resendButton.disabled = true;
            setTimeout(updateTimer, 1000);
        }
    }

    if (currentMode === 'verify') {
        if (expiresAt > Math.floor(Date.now() / 1000)) {
            updateTimer();
        } else {
            resendButton.disabled = false;
            timerDisplay.textContent = "Waktu habis. Kirim ulang kode.";
        }
        
        if (resendButton && "<?php echo $successMessage; ?>".includes("berhasil dikirim")) {
             expiresAt = <?php echo $_SESSION['otp_expires_at'] ?? $expires_at_timestamp; ?>;
             updateTimer();
        }
    }

    function attachRegisterLink(){
        const showRegister = document.getElementById('show-register');
        if(showRegister){
            showRegister.addEventListener('click', (e) => {
                e.preventDefault();
                card.classList.remove('login');
                card.classList.add('register');
                if(title) title.textContent = 'Register RRQ Arena';
                if(links) links.innerHTML = 'Sudah punya akun? <a id="show-login" href="auth.php">Login</a>';
                history.pushState(null, null, 'auth.php?mode=register');
                attachLoginLink();
            });
        }
    }

    function attachLoginLink(){
        const showLogin = document.getElementById('show-login');
        if(showLogin){
            showLogin.addEventListener('click', (e) => {
                e.preventDefault();
                card.classList.remove('register');
                card.classList.add('login');
                if(title) title.textContent = 'Login RRQ Arena';
                if(links) links.innerHTML = 'Belum punya akun? <a id="show-register" href="auth.php?mode=register">Daftar</a>';
                history.pushState(null, null, 'auth.php');
                attachRegisterLink();
            });
        }
    }

    if(currentMode !== 'verify') {
        attachRegisterLink();
        attachLoginLink();
    }
});
</script>

</body>
</html>