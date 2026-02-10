<?php
// contact.php
include 'db.php'; 

// Import PHPMailer classes (Sesuai dengan auth.php Anda)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load composer autoload (Sesuai dengan path di auth.php Anda)
require 'vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$statusMsg = ''; 

// LOGIKA PROSES FORM
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_message'])) {
    $name = strip_tags(trim($_POST["name"]));
    $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    $subject_input = strip_tags(trim($_POST["subject"]));
    $message_content = trim($_POST["message"]);

    $mail = new PHPMailer(true);

    try {
        // --- KONFIGURASI SERVER SMTP (Disamakan dengan auth.php Anda) ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'NanaseChifuyu@gmail.com'; 
        $mail->Password   = 'ctwb nphw nkla ejqh'; // App Password Anda
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
        $mail->Port       = 465; 

        // --- PENGIRIM DAN PENERIMA ---
        // Kita gunakan email pengirim sebagai Reply-To agar Anda bisa membalas langsung
        $mail->setFrom('noreply@rrqarena.com', 'RRQ Arena Contact Form');
        $mail->addAddress('aseppritaya@gmail.com'); // Email tujuan (RRQ Arena Manado)
        $mail->addReplyTo($email, $name);

        // --- KONTEN EMAIL ---
        $mail->isHTML(true);
        $mail->Subject = "Contact Hub: $subject_input";
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px;'>
                <h2 style='color: #E60024;'>Pesan Baru dari Website</h2>
                <p><b>Nama Pengirim:</b> $name</p>
                <p><b>Email Pengirim:</b> $email</p>
                <p><b>Subjek:</b> $subject_input</p>
                <hr>
                <p><b>Isi Pesan:</b></p>
                <p style='white-space: pre-wrap;'>$message_content</p>
            </div>";
        $mail->AltBody = "Nama: $name\nEmail: $email\nSubjek: $subject_input\n\nPesan:\n$message_content";

        $mail->send();
        $statusMsg = "<div class='alert-success'>Pesan Anda telah berhasil dikirim ke RRQ Arena Manado!</div>";
        
    } catch (Exception $e) {
        $statusMsg = "<div class='alert-error'>Gagal mengirim pesan. Harap coba lagi. (Error: {$mail->ErrorInfo})</div>";
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Contact Us - RRQ Arena Manado</title>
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

        .contact-header { padding: 140px 0 60px; text-align: center; }

        .contact-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 50px;
            margin-bottom: 80px;
            align-items: start;
        }

        /* Alert Notifications */
        .alert-success { background: rgba(0, 255, 0, 0.1); border: 1px solid #00ff00; color: #00ff00; padding: 15px; border-radius: 10px; margin-bottom: 25px; text-align: center; font-family: 'Orbitron'; font-size: 0.8em; }
        .alert-error { background: rgba(230, 0, 36, 0.1); border: 1px solid #E60024; color: #E60024; padding: 15px; border-radius: 10px; margin-bottom: 25px; text-align: center; font-family: 'Orbitron'; font-size: 0.8em; }

        /* Info Cards */
        .info-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.1);
            padding: 35px;
            border-radius: 20px;
            margin-bottom: 30px;
        }

        .info-card h4 {
            font-family: 'Orbitron', sans-serif;
            color: var(--accent-yellow);
            margin-bottom: 25px;
            letter-spacing: 2px;
            display: flex;
            align-items: center;
        }

        .info-card h4 i { margin-right: 15px; color: var(--rrq-red); }

        .info-item {
            display: flex;
            margin-bottom: 18px;
            color: #ccc;
            font-size: 0.95em;
        }

        .info-item i { width: 30px; color: var(--rrq-red); flex-shrink: 0; margin-top: 3px; }

        /* Contact Form */
        .contact-form-box {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 50px 40px;
            border-radius: 20px;
        }

        .form-group { margin-bottom: 25px; }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.75em;
            letter-spacing: 2px;
            color: var(--accent-yellow);
        }

        .form-control {
            width: 100%;
            background: rgba(0, 0, 0, 0.4);
            border: 2px solid #2a2a2a;
            padding: 15px;
            border-radius: 10px;
            color: #fff;
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
            transition: 0.3s;
        }

        textarea.form-control { resize: none; }

        .form-control:focus {
            border-color: var(--rrq-red);
            outline: none;
            box-shadow: 0 0 15px rgba(230, 0, 36, 0.3);
        }

        .submit-btn {
            width: 100%;
            background: var(--rrq-red);
            color: #fff;
            padding: 18px;
            border: none;
            border-radius: 12px;
            font-family: 'Orbitron', sans-serif;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 3px;
            cursor: pointer;
            transition: 0.4s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .submit-btn:hover {
            background: #fff;
            color: var(--rrq-red);
            transform: translateY(-5px);
        }

        @media (max-width: 992px) {
            .contact-wrapper { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<header class="contact-header">
    <div class="container">
        <h1 class="divisions-title" style="margin:0;"><span class="highlight-text">CONTACT</span> HUB</h1>
        <p style="color: #ffffff; margin-top: 10px; font-family: 'Orbitron'; letter-spacing: 2px;">GET IN TOUCH WITH THE KINGS</p>
    </div>
</header>

<div class="container">
    <div class="contact-wrapper">
        
        <div class="contact-info">
            <div class="info-card">
                <h4><i class="fas fa-map-marked-alt"></i> OFFICE LOCATION</h4>
                <div class="info-item">
                    <i class="fas fa-location-dot"></i>
                    <span>Jl. Babe Palar No.75, Tj. Batu, Kec. Wanea, Kota Manado, Sulawesi Utara.</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-phone-volume"></i>
                    <span>+62 811-XXXX-XXXX (General)</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-fax"></i>
                    <span>+62 431-XXXX-XX (Fax)</span>
                </div>
            </div>

            <div class="info-card">
                <h4><i class="fas fa-user-shield"></i> BRANCH MANAGER</h4>
                <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
                    <div class="info-item">
                        <i class="fas fa-id-badge"></i>
                        <span style="color: #fff; font-weight: 600;">Full Name of Manager</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-mobile-screen"></i>
                        <span>+62 812-XXXX-XXXX</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-envelope-open-text"></i>
                        <span>manager.manado@teamrrq.com</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="contact-form-box">
            <?php echo $statusMsg; ?>
            <h3 style="font-family: 'Orbitron'; color: #fff; margin-bottom: 40px; text-align: center; letter-spacing: 3px;">
                <span class="highlight-text">SEND</span> MESSAGE
            </h3>
            
            <form action="" method="POST">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> FULL NAME</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> EMAIL ADDRESS</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> SUBJECT</label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-pen-nib"></i> YOUR MESSAGE</label>
                    <textarea name="message" class="form-control" rows="6" required></textarea>
                </div>
                <button type="submit" name="send_message" class="submit-btn">
                    DISPATCH MESSAGE <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>

</body>
</html>