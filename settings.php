<?php
session_start();

// KRITIS: PROTEKSI ADMIN
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? 'user') !== 'admin') {
    header("Location: home.php");
    exit;
}

include 'db.php';

$message = '';
$error = '';
$menu_mode = $_GET['menu'] ?? 'input_tournament';
$game = $_GET['game'] ?? 'mlbb_tournaments'; // Default nested tab for games
$user_tab = $_GET['user_tab'] ?? 'pending_users'; // Default User tab

$game_prefix = '';
if (isset($game)) {
    if (strpos($game, 'mlbb_') === 0) $game_prefix = 'mlbb';
    elseif (strpos($game, 'efootball_') === 0) $game_prefix = 'efootball';
    elseif (strpos(strval($game), 'tekken_') === 0) $game_prefix = 'tekken';
}


// --- FUNGSI HELPER ---
function formatTime($time) { return date('d M Y H:i', strtotime($time)); }
function formatStatus($status) { return htmlspecialchars(ucfirst(str_replace('_', ' ', $status))); }
function formatRupiah($amount) { return 'Rp ' . number_format($amount, 0, ',', '.'); }
function safe_post($key) { return trim($_POST[$key] ?? ''); }
function getPlayerStatusColor($status) {
    if ($status === 'verified') return '#4CAF50';
    if ($status === 'pending') return '#FFC107';
    if ($status === 'rejected') return '#E60024';
    return '#888';
}

function getWinLossStatus($wins, $losses) {
    $total = $wins + $losses;
    if ($total == 0) return '0/0 (0%)';
    $percentage = round(($wins / $total) * 100, 1);
    return $wins . '/' . $losses . ' (' . $percentage . '%)';
}

// --- 1. LOGIKA POST ACTION (Approval/Rejection/CRUD) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    $action_type = $_POST['action_type'];
    $record_id = $_POST['record_id'] ?? null;
    $redirect_menu = $_POST['redirect_menu'] ?? $menu_mode;
    $redirect_game = $_POST['redirect_game'] ?? $game;
    $redirect_user_tab = $_POST['redirect_user_tab'] ?? $user_tab;
    $conn->begin_transaction();

    try {
        // Logika Persetujuan User (Verifikasi Akun)
        if ($action_type === 'approve_user') {
            $stmt = $conn->prepare("UPDATE users SET is_email_verified = TRUE WHERE id = ?");
            $stmt->bind_param("i", $record_id);
            if ($stmt->execute()) {
                // Hapus token verifikasi terkait (jika masih ada)
                $stmt_delete_token = $conn->prepare("DELETE FROM verification_tokens WHERE user_id = ? AND type = 'email'");
                $stmt_delete_token->bind_param("i", $record_id);
                $stmt_delete_token->execute();
                
                $message = "User ID $record_id berhasil diverifikasi dan diaktifkan!";
            } else {
                throw new Exception("Gagal mengaktifkan user.");
            }
        } 
        // Logika Penghapusan User Pending
        elseif ($action_type === 'delete_user_pending') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND is_email_verified = FALSE");
            $stmt->bind_param("i", $record_id);
            $stmt->execute();
            
            // Hapus token terkait
            $stmt_delete_token = $conn->prepare("DELETE FROM verification_tokens WHERE user_id = ? AND type = 'email'");
            $stmt_delete_token->bind_param("i", $record_id);
            $stmt_delete_token->execute();
            
            $message = "Akun pending ID $record_id berhasil dihapus.";
        } 
        elseif ($action_type === 'approve_player' || $action_type === 'reject_player') {
            $status_update = $action_type === 'approve_player' ? 'verified' : 'rejected';
            $stmt = $conn->prepare("UPDATE players SET verification_status=? WHERE id = ?");
            $stmt->bind_param("si", $status_update, $record_id);
            $stmt->execute();
            $message = "Player ID $record_id berhasil diubah status menjadi " . formatStatus($status_update) . "!";
        } 
        elseif ($action_type === 'delete_user_active') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $record_id);
            $stmt->execute();
            $message = "User ID $record_id berhasil dihapus secara permanen.";
        } 
        elseif ($action_type === 'update_user') {
            $user_id = (int)$_POST['record_id'];
            $username = safe_post('username');
            $full_name = safe_post('full_name');
            $email = safe_post('email');
            $role = safe_post('role');
            $phone = safe_post('phone');
            $domicile = safe_post('domicile');

            $stmt = $conn->prepare("UPDATE users SET username=?, full_name=?, email=?, role=?, phone=?, domicile=? WHERE id=?");
            $stmt->bind_param("ssssssi", $username, $full_name, $email, $role, $phone, $domicile, $user_id);
            $stmt->execute();

            // Update session variables if the updated user is the current logged-in user
            if ($user_id == $_SESSION['user_id']) {
                $_SESSION['username'] = $username;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;
                $_SESSION['phone'] = $phone;
                $_SESSION['domicile'] = $domicile;
            }

            $message = "User '$username' berhasil diperbarui!";
        }
        elseif ($action_type === 'add_tournament') {
            // Logika Input Turnamen
            $title = safe_post('title'); $game = safe_post('game_category'); $type = safe_post('type');
            $subtype = safe_post('subtype'); $start = safe_post('start_date'); $end = safe_post('end_date');
            $reg_deadline = safe_post('reg_deadline'); $location_type = safe_post('location_type');
            $venue = safe_post('location_venue'); $desc = safe_post('description');
            $cost_type = safe_post('cost_type'); $fee = $cost_type === 'paid' ? (float)safe_post('registration_fee') : 0.00;
            $prize_1st = (float)safe_post('prize_1st'); $prize_2nd = (float)safe_post('prize_2nd');
            $prize_3rd_4th = (float)safe_post('prize_3rd_4th'); $prize_pool_playoff = (float)safe_post('prize_pool_playoff'); $max_teams = (int)safe_post('max_teams_per_day');
            $banlist_pros = isset($_POST['banlist_pros']) ? 1 : 0;
            $user_id_creator = $_SESSION['user_id']; $status = 'upcoming'; $is_offline = $location_type === 'Offline' ? 1 : 0;

            $db_path = NULL;
            if (isset($_FILES['banner_file']) && $_FILES['banner_file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['banner_file']; $target_dir = "assets/images/turnamen/";
                if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
                $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_file_name = 'tournament_' . time() . '.' . $file_ext;
                $target_file = $target_dir . $new_file_name;
                $db_path = '/RRQArena/' . $target_file;
                if (!move_uploaded_file($file['tmp_name'], $target_file)) throw new Exception("Gagal memindahkan file banner.");
            }

            $banned_players_json = isset($_POST['banned_players']) && !empty($_POST['banned_players']) ? json_encode(array_map('intval', json_decode($_POST['banned_players'], true))) : null;

            // Query SQL: 22 kolom (TERMASUK prize_pool_playoff)
            $sql = "INSERT INTO tournaments (title, game_category, type, subtype, start_date, end_date, reg_deadline, is_offline, location_venue, description, cost_type, registration_fee, prize_pool_playoff, prize_1st, prize_2nd, prize_3rd_4th, max_teams_per_day, banlist_pros, banned_players, status, banner_url, created_by_user_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; // Total 22 placeholders

            $stmt = $conn->prepare($sql);   
            
            // PERBAIKAN BIND PARAM: 22 karakter (s x 13, d x 5, i x 4)
            $stmt->bind_param("sssssssisssdddddiisssi",
                $title, $game, $type, $subtype, $start, $end, $reg_deadline,
                $is_offline, $venue, $desc, $cost_type, $fee, $prize_pool_playoff, $prize_1st, $prize_2nd,
                $prize_3rd_4th, $max_teams, $banlist_pros, $banned_players_json, $status, $db_path, $user_id_creator
            );

            if (!$stmt->execute()) throw new Exception("Gagal menambahkan turnamen: " . $stmt->error);
            $message = "Turnamen '$title' berhasil ditambahkan dan siap tayang!";
        }
        
        // Logika Hapus Turnamen Baru
        elseif ($action_type === 'delete_tournament') {
            $stmt = $conn->prepare("DELETE FROM tournaments WHERE id = ?");
            $stmt->bind_param("i", $record_id);
            $stmt->execute();
            $message = "Turnamen ID $record_id berhasil dihapus secara permanen!";
        }

        $conn->commit();
        header("Location: settings.php?menu=$redirect_menu&game=$redirect_game&user_tab=$redirect_user_tab&msg=".urlencode($message));
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Aksi gagal: " . $e->getMessage();
        header("Location: settings.php?menu=$menu_mode&game_tab=$game_tab&user_tab=$user_tab&error=".urlencode($error));
        exit;
    }
}


// --- 3. AMBIL DATA DARI DB UNTUK TAMPILAN ---

$dbData = ['tournaments' => [], 'pendingUsers' => [], 'players' => [], 'activeUsers' => [], 'allPlayers' => []];

if (isset($conn) && $conn->connect_error === null) {
    // 1. Tournaments List
    $result = $conn->query("SELECT id, title, game_category, status, type, subtype, registration_fee, start_date FROM tournaments ORDER BY start_date ASC");
    if ($result) $dbData['tournaments'] = $result->fetch_all(MYSQLI_ASSOC);

    // 2. Pending User Registration (Email Verification) - MENGAMBIL USER is_email_verified = FALSE
    $query_pending = "SELECT id, username, email, created_at FROM users WHERE is_email_verified = FALSE ORDER BY created_at ASC";
    $result = $conn->query($query_pending);
    if ($result) $dbData['pendingUsers'] = $result->fetch_all(MYSQLI_ASSOC);

    // 3. Player Data (Minimalis untuk Verifikasi)
    $query = "
        SELECT
            p.id, u.username, u.full_name, u.email, p.mlbb_uid, p.mlbb_profile_img, p.verification_status,
            p.mlbb_wins, p.mlbb_losses, p.efootball_wins, p.efootball_losses, p.tekken_wins, p.tekken_losses
        FROM players p
        JOIN users u ON p.user_id = u.id
        ORDER BY p.verification_status DESC, u.created_at ASC
    ";
    $result = $conn->query($query);
    if ($result) $dbData['players'] = $result->fetch_all(MYSQLI_ASSOC);

    // 4. User & Player Lists (Kelola User)
    // Mengambil user yang sudah terverifikasi email (ACTIVE USERS)
    $query = "SELECT id, username, email, role, created_at, full_name, phone, domicile FROM users WHERE is_email_verified = TRUE ORDER BY created_at ASC";
    $result = $conn->query($query);
    if ($result) $dbData['activeUsers'] = $result->fetch_all(MYSQLI_ASSOC);
    
    // 5. All Users for Banlist
    // Mengambil semua user yang sudah terverifikasi email
    $result = $conn->query("SELECT id, username, full_name FROM users WHERE is_email_verified = TRUE ORDER BY username ASC");
    if ($result) $dbData['allPlayers'] = $result->fetch_all(MYSQLI_ASSOC);
}


if (isset($_GET['msg'])) $message = htmlspecialchars($_GET['msg']);
if (isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);

?>

<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard | RRQ Arena Manado</title>
  <link rel="stylesheet" href="assets/css/home.css"> 
  <link rel="stylesheet" href="assets/css/settings.css"> 
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700&family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <script>
    function showNestedTab(tabId, element, redirectMenu) {
        document.querySelectorAll('#' + redirectMenu + ' .nested-tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.querySelectorAll('#' + redirectMenu + ' .nested-tab-button').forEach(button => {
            button.classList.remove('active');
        });

        document.getElementById(tabId).classList.add('active');
        element.classList.add('active');
        
        // KRITIS: Update URL untuk Game Mode atau User Tab
        const urlParams = new URLSearchParams(window.location.search);
        if (redirectMenu === 'games') {
            urlParams.set('game', tabId);
        } else if (redirectMenu === 'verif_management') {
            urlParams.set('user_tab', tabId);
        }
        
        // Ensure menu param is set
        urlParams.set('menu', redirectMenu);
        history.pushState(null, null, '?' + urlParams.toString());
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const initialMenu = urlParams.get('menu') || 'input_tournament';
        let initialGameTab = urlParams.get('game');
        if (initialGameTab === 'mlbb') initialGameTab = 'mlbb_tournaments';
        else if (initialGameTab === 'efootball') initialGameTab = 'efootball_tournaments';
        else if (initialGameTab === 'tekken') initialGameTab = 'tekken_tournaments';
        else initialGameTab = initialGameTab || 'mlbb_tournaments';
        const initialUserTab = urlParams.get('user_tab') || 'pending_users';

        // Logika Kondisional Pembayaran (Pindah ke sini)
        const costType = document.getElementById('cost_type');
        const feeGroup = document.getElementById('fee_group');
        function toggleFee() {
            if (feeGroup && costType) {
                feeGroup.style.display = costType.value === 'paid' ? 'block' : 'none';
            }
        }
        if (costType) {
            costType.addEventListener('change', toggleFee);
            toggleFee();
        }

        // Logika Banlist
        const banlistPros = document.getElementById('banlist_pros');
        const banlistSection = document.getElementById('banlist_section');
        const banlistSearch = document.getElementById('banlist_search');
        const banlistContainer = document.getElementById('banlist_container');
        const bannedPlayersInput = document.getElementById('banned_players');
        function toggleBanlist() {
            if (banlistSection && banlistPros) {
                banlistSection.style.display = banlistPros.checked ? 'block' : 'none';
            }
        }
        if (banlistPros) {
            banlistPros.addEventListener('change', toggleBanlist);
            toggleBanlist();
        }
        function updateBannedPlayers() {
            const checkedBoxes = document.querySelectorAll('.banlist-checkbox:checked');
            const selected = Array.from(checkedBoxes).map(cb => cb.value);
            bannedPlayersInput.value = JSON.stringify(selected);
        }
        if (banlistContainer) {
            banlistContainer.addEventListener('change', function(e) {
                if (e.target.classList.contains('banlist-checkbox')) {
                    updateBannedPlayers();
                }
            });
        }
        if (banlistSearch) {
            banlistSearch.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                const rows = banlistContainer.querySelectorAll('#banlist_table tbody tr');
                rows.forEach(row => {
                    const username = row.cells[1].textContent.toLowerCase();
                    const fullName = row.cells[2].textContent.toLowerCase();
                    const text = username + ' ' + fullName;
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            });
        }

        // Atur status aktif pada sidebar
        const currentQuery = window.location.search;
        const activeSidebarLink = document.querySelector(`.sidebar-link[href*="${currentQuery}"]`);
        if (activeSidebarLink) {
             activeSidebarLink.classList.add('active');
        }

        // Tampilkan konten utama
        const mainContentElement = document.getElementById(initialMenu);
        if (mainContentElement) {
             mainContentElement.classList.add('active');
        }

        // Atur status aktif pada tab NESTED (Games)
        if (initialMenu === 'games') {
            const activeNestedTab = document.getElementById(initialGameTab);
            const activeNestedBtn = document.querySelector('#games .nested-tab-button[onclick*="' + initialGameTab + '"]');
            if (activeNestedTab && activeNestedBtn) {
                activeNestedTab.classList.add('active');
                activeNestedBtn.classList.add('active');
            } else {
                // Fallback Game Management
                document.getElementById('mlbb_tournaments').classList.add('active');
                document.querySelector('#games .nested-tab-button[onclick*="' + 'mlbb_tournaments' + '"]').classList.add('active');
            }

            // Show the appropriate controls
            let gamePrefix = 'mlbb'; // default
            if (initialGameTab.startsWith('efootball')) gamePrefix = 'efootball';
            else if (initialGameTab.startsWith('tekken')) gamePrefix = 'tekken';
            const controlsDiv = document.getElementById(gamePrefix + '-controls');
            if (controlsDiv) controlsDiv.style.display = 'block';
        }
    });

    // Fungsi untuk modal Edit User
    function openEditModal(button) {
        const id = button.getAttribute('data-id');
        const username = button.getAttribute('data-username');
        const full_name = button.getAttribute('data-fullname');
        const email = button.getAttribute('data-email');
        const role = button.getAttribute('data-role');
        const phone = button.getAttribute('data-phone');
        const domicile = button.getAttribute('data-domicile');

        document.getElementById('edit_user_id').value = id;
        document.getElementById('edit_username').value = username;
        document.getElementById('edit_full_name').value = full_name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_role').value = role;
        document.getElementById('edit_phone').value = phone;
        document.getElementById('edit_domicile').value = domicile;
        document.getElementById('editUserModal').style.display = 'block';
    }

    function closeEditModal() {
        document.getElementById('editUserModal').style.display = 'none';
    }
  </script>
</head>
<body>

<?php include 'includes/header.php'; ?>

<section class="settings-section">
    <aside class="admin-sidebar">
        <h3 class="menu-group-title">ADMIN TOOLS</h3>
        <a href="?menu=input_tournament" class="sidebar-link">Input Turnamen</a>

        <h3 class="menu-group-title">VERIFIKASI & DATA</h3>
        <a href="?menu=user_verification" class="sidebar-link">Verifikasi Akun</a>
        <a href="?menu=verif_management&user_tab=pending_users" class="sidebar-link">Kelola User</a>

        <h3 class="menu-group-title">GAMES MANAGEMENT</h3>
        <a href="?menu=games&game=mlbb" class="sidebar-link">Mobile Legends</a>
        <a href="?menu=games&game=efootball" class="sidebar-link">Efootball</a>
        <a href="?menu=games&game=tekken" class="sidebar-link">Tekken 8</a>

    </aside>

    <div class="admin-content">
        <div class="settings-header">
            <h1>ADMIN CONTROL MATRIX</h1>
            <p>Kelola data, verifikasi akun, dan turnamen RRQ Arena Manado.</p>
        </div>
        
        <?php if($message): ?>
            <div class="success-message" style="margin-bottom: 20px;"><?php echo $message; ?></div>
        <?php elseif($error): ?>
            <div class="error-message" style="margin-bottom: 20px;"><?php echo $error; ?></div>
        <?php endif; ?>

        <div id="input_tournament" class="tab-content">
            <div class="form-card">
                <h3>Input Turnamen Baru</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action_type" value="add_tournament">
                    <div class="form-grid">
                        
                        <div class="form-group">
                            <label>1. Judul Turnamen (Wajib)</label>
                            <input type="text" name="title" required>
                        </div>
                        <div class="form-group">
                            <label>2. Pilih Game</label>
                            <select name="game_category" required>
                                <option value="">-- Pilih Game --</option>
                                <option value="mlbb">Mobile Legends</option>
                                <option value="efootball">Efootball</option>
                                <option value="tekken">Tekken 8</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>3. Tipe Turnamen</label>
                            <select name="type" required>
                                <option value="">-- Tipe --</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>4. Sub Tipe</label>
                            <select name="subtype" id="subtype" required>
                                <option value="">-- Sub Tipe --</option>
                                <option value="rookie">Rookie</option>
                                <option value="semipro">Semi Pro</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>5. Tanggal & Waktu Mulai</label>
                            <input type="datetime-local" name="start_date" required>
                            <small>Tanggal Mulai (dd/mm/yyyy hh:mm)</small>
                        </div>
                        <div class="form-group">
                            <label>6. Tanggal & Waktu Selesai</label>
                            <input type="datetime-local" name="end_date" required>
                            <small>Tanggal Selesai (dd/mm/yyyy hh:mm)</small>
                        </div>
                        <div class="form-group">
                            <label>7. Batas Akhir Pendaftaran</label>
                            <input type="datetime-local" name="reg_deadline" required>
                            <small>Pendaftaran Ditutup (dd/mm/yyyy hh:mm)</small>
                        </div>
                        <div class="form-group">
                            <label>8. Lokasi</label>
                            <select name="location_type" required>
                                <option value="">-- Lokasi (Offline/Online) --</option>
                                <option value="Offline">Offline</option>
                                <option value="Online">Online</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>9. Detail Lokasi/Venue</label>
                            <input type="text" name="location_venue" placeholder="RRQ Arena / Via Discord / Online" required>
                        </div>
                        <div class="form-group">
                            <label>10. Max Tim per Hari</label>
                            <input type="number" name="max_teams_per_day" value="4" required>
                        </div>

                        <div class="form-group form-group-full">
                            <label>11. Deskripsi Singkat Turnamen</label>
                            <textarea name="description" rows="3"></textarea>
                        </div>

                        <div class="form-group">
                            <label>12. Biaya Pendaftaran</label>
                            <select name="cost_type" id="cost_type" required>
                                <option value="free">Gratis</option>
                                <option value="paid">Berbayar</option>
                            </select>
                        </div>
                        <div class="form-group" id="fee_group" style="display:none;">
                            <label>13. Nominal Biaya Pendaftaran (Rp)</label>
                            <input type="number" step="0.01" name="registration_fee" placeholder="0.00">
                        </div>

                        <div class="form-group" id="prize_1st_group">
                            <label>14. Hadiah Juara 1 (Rp)</label>
                            <input type="number" step="0.01" name="prize_1st" required>
                        </div>
                        <div class="form-group" id="prize_2nd_group">
                            <label>15. Hadiah Juara 2 (Rp)</label>
                            <input type="number" step="0.01" name="prize_2nd" required>
                        </div>
                        <div class="form-group" id="prize_3rd_4th_group">
                            <label>16. Hadiah Juara 3/4 (Rp)</label>
                            <input type="number" step="0.01" name="prize_3rd_4th" required>
                        </div>

                        <div class="form-group" id="prize_pool_playoff_group">
                            <label>17. Hadiah Playoff (Rp)</label>
                            <input type="number" step="0.01" name="prize_pool_playoff" value="0.00" required>
                        </div>

                        <div class="form-group">
                            <label style="color:var(--text-light); display:flex; gap:10px; align-items:center;">
                                <input type="checkbox" name="banlist_pros" id="banlist_pros" value="1" checked> 18. Terapkan Banlist Pemain Pro
                            </label>
                            <input type="hidden" name="banned_players" id="banned_players" value="[]">
                        </div>

                        <div class="form-group form-group-full" id="banlist_section" style="display:none;">
                            <label>18. Pilih Pemain yang Dilarang (Banlist)</label>
                            <input type="text" id="banlist_search" placeholder="Cari username atau nama lengkap..." style="width:100%; margin-bottom:10px; padding:8px;">
                            <div id="banlist_container" style="max-height:250px; overflow-y:auto; border:1px solid #ccc;">
                                <table id="banlist_table" style="width:100%; border-collapse:collapse; font-size:12px; background-color:black; color:white;">
                                    <thead>
                                        <tr style="background-color:black;">
                                            <th style="padding:4px 6px; text-align:left; border-bottom:1px solid #ddd; font-weight:bold;">Pilih</th>
                                            <th style="padding:4px 6px; text-align:left; border-bottom:1px solid #ddd; font-weight:bold;">Username</th>
                                            <th style="padding:4px 6px; text-align:left; border-bottom:1px solid #ddd; font-weight:bold;">Nama Lengkap</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dbData['allPlayers'] as $player): ?>
                                            <tr>
                                                <td style="padding:4px 6px; border-bottom:1px solid #eee;">
                                                    <input type="checkbox" value="<?php echo $player['id']; ?>" class="banlist-checkbox">
                                                </td>
                                                <td style="padding:4px 6px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($player['username']); ?></td>
                                                <td style="padding:4px 6px; border-bottom:1px solid #eee;"><?php echo htmlspecialchars($player['full_name'] ?? '--'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <small>Pilih pemain yang tidak boleh ikut turnamen ini. Gunakan kotak centang untuk memilih.</small>
                        </div>

                        <div class="form-group form-group-full">
                            <label for="banner_file">19. Upload Banner Turnamen (.jpg/.png)</label>
                            <input type="file" name="banner_file" id="banner_file" accept="image/*" required>
                        </div>

                        <input type="hidden" name="created_by_user_id" value="<?php echo $_SESSION['user_id']; ?>">
                        <input type="hidden" name="status" value="upcoming">
                    </div>
                    <button type="submit" class="btn-action btn-primary-action" style="margin-top: 20px;">Tambahkan Turnamen</button>
                </form>
            </div>
        </div>

        <div id="user_verification" class="tab-content">
            <h3>Verifikasi Akun Baru (Pending Email)</h3>
            <div class="list-table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>USERNAME</th>
                            <th>EMAIL</th>
                            <th>TANGGAL DAFTAR</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($dbData['pendingUsers']) > 0): ?>
                            <?php $counter = 1; foreach ($dbData['pendingUsers'] as $user): ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo formatTime($user['created_at']); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <form method="POST" onsubmit="return confirm('Yakin ingin menyetujui akun ini? Ini akan mengaktifkan akun tanpa kode OTP. Gunakan hanya jika kode OTP hilang.');">
                                                <input type="hidden" name="action_type" value="approve_user">
                                                <input type="hidden" name="record_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="redirect_menu" value="user_verification">
                                                <button type="submit" class="btn-action btn-approve">Setujui & Aktifkan</button>
                                            </form>
                                            <form method="POST" onsubmit="return confirm('Yakin ingin menghapus/menolak akun pending ini? Ini akan menghapus data user secara permanen.');">
                                                <input type="hidden" name="action_type" value="delete_user_pending">
                                                <input type="hidden" name="record_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="redirect_menu" value="user_verification">
                                                <button type="submit" class="btn-action btn-reject">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="no-data" style="text-align: center;">Tidak ada akun baru yang menunggu verifikasi email.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div id="verif_management" class="tab-content">
            <h3>Kelola User Aktif (<?php echo count($dbData['activeUsers']); ?> Total)</h3>
            <div class="list-table-container" style="max-height:400px; overflow-y:auto;">
                <table class="data-table" style="font-size:12px;">
                    <thead>
                        <tr>
                            <th style="padding:6px;">NO</th>
                            <th style="padding:6px;">USERNAME</th>
                            <th style="padding:6px;">NAMA LENGKAP</th>
                            <th style="padding:6px;">EMAIL</th>
                            <th style="padding:6px;">ROLE</th>
                            <th style="padding:6px;">KONTAK/DOMISILI</th>
                            <th style="padding:6px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($dbData['activeUsers']) > 0): ?>
                            <?php $counter = 1; foreach ($dbData['activeUsers'] as $user): ?>
                                <tr>
                                    <td style="padding:6px;"><?php echo $counter++; ?></td>
                                    <td style="padding:6px;"><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                    <td style="padding:6px;"><?php echo htmlspecialchars($user['full_name'] ?? '--'); ?></td>
                                    <td style="padding:6px;"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td style="padding:6px;"><?php echo formatStatus($user['role']); ?></td>
                                    <td style="padding:6px;"><?php echo htmlspecialchars($user['phone'] ?? '--'); ?><br><small><?php echo htmlspecialchars($user['domicile'] ?? 'N/A'); ?></small></td>
                                    <td style="padding:6px;">
                                        <div class="btn-group">
                                            <button class="btn-action btn-view-details" data-id="<?php echo $user['id']; ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>" data-fullname="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" data-email="<?php echo htmlspecialchars($user['email']); ?>" data-role="<?php echo htmlspecialchars($user['role']); ?>" data-phone="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" data-domicile="<?php echo htmlspecialchars($user['domicile'] ?? ''); ?>" onclick="openEditModal(this)">Edit User</button>
                                            <form method="POST" onsubmit="return confirm('PERINGATAN: Yakin ingin menghapus user aktif ini? Ini akan menghapus semua data terkait.');">
                                                <input type="hidden" name="action_type" value="delete_user_active">
                                                <input type="hidden" name="record_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="redirect_menu" value="verif_management">
                                                <button type="submit" class="btn-action btn-reject">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="no-data" style="text-align: center;">Tidak ada user aktif.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div id="editUserModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background-color:rgba(0,0,0,0.5); z-index:1000;">
                <div class="modal-content" style="background-color:white; color:black; margin:5% auto; padding:20px; border-radius:8px; width:90%; max-width:600px;">
                    <span class="close" onclick="closeEditModal()" style="float:right; font-size:28px; cursor:pointer;">&times;</span>
                    <h3>Edit User Details</h3>
                    <form method="POST">
                        <input type="hidden" name="action_type" value="update_user">
                        <input type="hidden" name="record_id" id="edit_user_id">
                        <input type="hidden" name="redirect_menu" value="verif_management">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" name="username" id="edit_username" required>
                            </div>
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="full_name" id="edit_full_name">
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" id="edit_email" required>
                            </div>
                            <div class="form-group">
                                <label>Role</label>
                                <select name="role" id="edit_role" required>
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" id="edit_phone">
                            </div>
                            <div class="form-group">
                                <label>Domisili</label>
                                <input type="text" name="domicile" id="edit_domicile">
                            </div>
                        </div>
                        <button type="submit" class="btn-action btn-primary-action" style="margin-top:20px;">Update User</button>
                    </form>
                </div>
            </div>
        </div>

        <div id="games" class="tab-content">
            <h3>Manajemen Game & Verifikasi Pemain</h3>

            <div id="mlbb-controls" class="nested-tab-controls" style="display:none;">
                <button class="nested-tab-button" onclick="showNestedTab('mlbb_tournaments', this, 'games')">List Turnamen MLBB</button>
                <button class="nested-tab-button" onclick="showNestedTab('mlbb_rosters_verif', this, 'games')">Verifikasi Pemain MLBB</button>
                <button class="nested-tab-button" onclick="showNestedTab('mlbb_verified_players', this, 'games')">List Pemain Terverifikasi MLBB</button>
            </div>
            <div id="efootball-controls" class="nested-tab-controls" style="display:none;">
                <button class="nested-tab-button" onclick="showNestedTab('efootball_tournaments', this, 'games')">List Turnamen Efootball</button>
                <button class="nested-tab-button" onclick="showNestedTab('efootball_rosters_verif', this, 'games')">Verifikasi Pemain Efootball</button>
                <button class="nested-tab-button" onclick="showNestedTab('efootball_verified_players', this, 'games')">List Pemain Terverifikasi Efootball</button>
            </div>
            <div id="tekken-controls" class="nested-tab-controls" style="display:none;">
                <button class="nested-tab-button" onclick="showNestedTab('tekken_tournaments', this, 'games')">List Turnamen Tekken</button>
                <button class="nested-tab-button" onclick="showNestedTab('tekken_rosters_verif', this, 'games')">Verifikasi Pemain Tekken</button>
                <button class="nested-tab-button" onclick="showNestedTab('tekken_verified_players', this, 'games')">List Pemain Terverifikasi Tekken</button>
            </div>

            <div id="mlbb_tournaments" class="nested-tab-content">
                <h4>Kelola Turnamen & Peserta (MLBB)</h4>
                <div class="list-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>TITLE</th>
                                <th>SLOT JOIN</th>
                                <th>STATUS</th>
                                <th>BIAYA</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $mlbbTournaments = array_filter($dbData['tournaments'], fn($t) => $t['game_category'] === 'mlbb');
                            if (count($mlbbTournaments) > 0):
                                $counter = 1;
                                foreach ($mlbbTournaments as $t): ?>
                                    <tr>
                                        <td><?php echo $t['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($t['title']); ?></strong><br><small><?php echo htmlspecialchars(ucfirst($t['type'])); ?> (<?php echo htmlspecialchars(ucfirst($t['subtype'])); ?>)</small></td>
                                        <td>N/A</td>
                                        <td><span style="color: <?php echo $t['status'] === 'ongoing' ? '#4CAF50' : '#FFC107'; ?>;"><?php echo htmlspecialchars(ucfirst($t['status'])); ?></span></td>
                                        <td><?php echo $t['registration_fee'] > 0 ? formatRupiah($t['registration_fee']) : 'Gratis'; ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn-action btn-view-details">Edit</button>
                                                <button class="btn-action btn-approve">Kelola Peserta & Bracket</button>
                                                <form method="POST" onsubmit="return confirm('Yakin ingin menghapus turnamen ini secara permanen?');">
                                                    <input type="hidden" name="action_type" value="delete_tournament">
                                                    <input type="hidden" name="record_id" value="<?php echo $t['id']; ?>">
                                                    <input type="hidden" name="redirect_menu" value="games">
                                                    <input type="hidden" name="redirect_game" value="mlbb_tournaments">
                                                    <button type="submit" class="btn-action btn-reject">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="no-data" style="text-align: center;">Belum ada turnamen Mobile Legends yang terdaftar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div id="mlbb_rosters_verif" class="nested-tab-content">
                <h4>Verifikasi Player Individu (MLBB UID & Screenshot)</h4>
                <?php $mlbbPlayersPending = array_filter($dbData['players'], fn($p) => $p['mlbb_uid'] !== null && ($p['verification_status'] === 'pending' || $p['verification_status'] === 'rejected')); ?>

                <?php if (count($mlbbPlayersPending) > 0): ?>
                <div class="list-table-container">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>MLBB UID</th>
                                <th>STATUS</th>
                                <th>W/L TOTAL</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mlbbPlayersPending as $player): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($player['username']); ?></strong><br><small><?php echo htmlspecialchars($player['full_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($player['mlbb_uid']); ?></td>
                                <td><span class="status-<?php echo $player['verification_status']; ?>" style="color:<?php echo getPlayerStatusColor($player['verification_status']); ?>"><?php echo formatStatus($player['verification_status']); ?></span></td>
                                <td><?php echo getWinLossStatus($player['mlbb_wins'], $player['mlbb_losses']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn-action btn-view-details" onclick="window.open('<?php echo htmlspecialchars($player['mlbb_profile_img']); ?>', '_blank')">Lihat Bukti</button>
                                        <form method="POST"><input type="hidden" name="action_type" value="approve_player"><input type="hidden" name="record_id" value="<?php echo $player['id']; ?>"><input type="hidden" name="redirect_menu" value="games"><input type="hidden" name="redirect_game" value="mlbb_rosters_verif"><button type="submit" class="btn-action btn-approve" <?php echo $player['verification_status'] === 'verified' ? 'disabled' : ''; ?>>Setujui</button></form>
                                        <form method="POST"><input type="hidden" name="action_type" value="reject_player"><input type="hidden" name="record_id" value="<?php echo $player['id']; ?>"><input type="hidden" name="redirect_menu" value="games"><input type="hidden" name="redirect_game" value="mlbb_rosters_verif"><button type="submit" class="btn-action btn-reject">Tolak</button></form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">Tidak ada permintaan verifikasi MLBB UID yang menunggu.</div>
                <?php endif; ?>

                <div class="card" style="margin-top: 30px;">
                    <h5>Manajemen Roster Tim MLBB</h5>
                    <div class="no-data">Fitur Roster Tim (mlbb_rosters) belum diimplementasikan.</div>
                </div>
            </div>

            <div id="mlbb_verified_players" class="nested-tab-content">
                <h4>List Pemain Terverifikasi (MLBB)</h4>
                <?php $mlbbPlayersPending = array_filter($dbData['players'], fn($p) => $p['verification_status'] === 'verified'); ?>

                <?php if (count($mlbbPlayersPending) > 0): ?>
                <div class="list-table-container">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>MLBB UID</th>
                                <th>STATUS</th>
                                <th>W/L TOTAL</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mlbbPlayersPending as $player): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($player['username']); ?></strong><br><small><?php echo htmlspecialchars($player['full_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($player['mlbb_uid']); ?></td>
                                <td><span class="status-<?php echo $player['verification_status']; ?>" style="color:<?php echo getPlayerStatusColor($player['verification_status']); ?>"><?php echo formatStatus($player['verification_status']); ?></span></td>
                                <td><?php echo getWinLossStatus($player['mlbb_wins'], $player['mlbb_losses']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn-action btn-view-details" onclick="window.open('<?php echo htmlspecialchars($player['mlbb_profile_img']); ?>', '_blank')">Lihat Bukti</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">Belum ada pemain MLBB yang terverifikasi.</div>
                <?php endif; ?>
            </div>

            <div id="efootball_rosters_verif" class="nested-tab-content">
                <h4>Verifikasi Player Individu (Efootball UID & Screenshot)</h4>
                <?php $efootballPlayersPending = array_filter($dbData['players'], fn($p) => $p['efootball_uid'] !== null && ($p['verification_status'] === 'pending' || $p['verification_status'] === 'rejected')); ?>

                <?php if (count($efootballPlayersPending) > 0): ?>
                <div class="list-table-container">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>EFOOTBALL UID</th>
                                <th>STATUS</th>
                                <th>W/L TOTAL</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($efootballPlayersPending as $player): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($player['username']); ?></strong><br><small><?php echo htmlspecialchars($player['full_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($player['efootball_uid']); ?></td>
                                <td><span class="status-<?php echo $player['verification_status']; ?>" style="color:<?php echo getPlayerStatusColor($player['verification_status']); ?>"><?php echo formatStatus($player['verification_status']); ?></span></td>
                                <td><?php echo getWinLossStatus($player['efootball_wins'], $player['efootball_losses']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn-action btn-view-details" onclick="window.open('<?php echo htmlspecialchars($player['efootball_profile_img']); ?>', '_blank')">Lihat Bukti</button>
                                        <form method="POST"><input type="hidden" name="action_type" value="approve_player"><input type="hidden" name="record_id" value="<?php echo $player['id']; ?>"><input type="hidden" name="redirect_menu" value="games"><input type="hidden" name="redirect_game" value="efootball_rosters_verif"><button type="submit" class="btn-action btn-approve" <?php echo $player['verification_status'] === 'verified' ? 'disabled' : ''; ?>>Setujui</button></form>
                                        <form method="POST"><input type="hidden" name="action_type" value="reject_player"><input type="hidden" name="record_id" value="<?php echo $player['id']; ?>"><input type="hidden" name="redirect_menu" value="games"><input type="hidden" name="redirect_game" value="efootball_rosters_verif"><button type="submit" class="btn-action btn-reject">Tolak</button></form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">Tidak ada permintaan verifikasi Efootball UID yang menunggu.</div>
                <?php endif; ?>

                <div class="card" style="margin-top: 30px;">
                    <h5>Manajemen Roster Tim Efootball</h5>
                    <div class="no-data">Fitur Roster Tim (efootball_rosters) belum diimplementasikan.</div>
                </div>
            </div>

            <div id="efootball_verified_players" class="nested-tab-content">
                <h4>List Pemain Terverifikasi (Efootball)</h4>
                <?php $efootballPlayersPending = array_filter($dbData['players'], fn($p) => $p['verification_status'] === 'verified' && $p['efootball_uid'] !== null); ?>

                <?php if (count($efootballPlayersPending) > 0): ?>
                <div class="list-table-container">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>EFOOTBALL UID</th>
                                <th>STATUS</th>
                                <th>W/L TOTAL</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($efootballPlayersPending as $player): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($player['username']); ?></strong><br><small><?php echo htmlspecialchars($player['full_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($player['efootball_uid']); ?></td>
                                <td><span class="status-<?php echo $player['verification_status']; ?>" style="color:<?php echo getPlayerStatusColor($player['verification_status']); ?>"><?php echo formatStatus($player['verification_status']); ?></span></td>
                                <td><?php echo getWinLossStatus($player['efootball_wins'], $player['efootball_losses']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn-action btn-view-details" onclick="window.open('<?php echo htmlspecialchars($player['efootball_profile_img']); ?>', '_blank')">Lihat Bukti</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">Belum ada pemain Efootball yang terverifikasi.</div>
                <?php endif; ?>
            </div>

            <div id="efootball_tournaments" class="nested-tab-content">
                <h4>Kelola Turnamen & Peserta (Efootball)</h4>
                <div class="list-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NO</th>
                                <th>TITLE</th>
                                <th>SLOT JOIN</th>
                                <th>STATUS</th>
                                <th>BIAYA</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $efootballTournaments = array_filter($dbData['tournaments'], fn($t) => $t['game_category'] === 'efootball');
                            if (count($efootballTournaments) > 0):
                                $counter = 1;
                                foreach ($efootballTournaments as $t): ?>
                                    <tr>
                                        <td><?php echo $counter++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($t['title']); ?></strong><br><small><?php echo htmlspecialchars(ucfirst($t['type'])); ?> (<?php echo htmlspecialchars(ucfirst($t['subtype'])); ?>)</small></td>
                                        <td>N/A</td>
                                        <td><span style="color: <?php echo $t['status'] === 'ongoing' ? '#4CAF50' : '#FFC107'; ?>;"><?php echo htmlspecialchars(ucfirst($t['status'])); ?></span></td>
                                        <td><?php echo $t['registration_fee'] > 0 ? formatRupiah($t['registration_fee']) : 'Gratis'; ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn-action btn-view-details">Edit</button>
                                                <button class="btn-action btn-approve">Kelola Peserta & Bracket</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="no-data" style="text-align: center;">Belum ada turnamen Efootball yang terdaftar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tekken_rosters_verif" class="nested-tab-content">
                <h4>Verifikasi Player Individu (Tekken UID & Screenshot)</h4>
                <?php $tekkenPlayersPending = array_filter($dbData['players'], fn($p) => $p['tekken_uid'] !== null && ($p['verification_status'] === 'pending' || $p['verification_status'] === 'rejected')); ?>

                <?php if (count($tekkenPlayersPending) > 0): ?>
                <div class="list-table-container">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>TEKKEN UID</th>
                                <th>STATUS</th>
                                <th>W/L TOTAL</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tekkenPlayersPending as $player): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($player['username']); ?></strong><br><small><?php echo htmlspecialchars($player['full_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($player['tekken_uid']); ?></td>
                                <td><span class="status-<?php echo $player['verification_status']; ?>" style="color:<?php echo getPlayerStatusColor($player['verification_status']); ?>"><?php echo formatStatus($player['verification_status']); ?></span></td>
                                <td><?php echo getWinLossStatus($player['tekken_wins'], $player['tekken_losses']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn-action btn-view-details" onclick="window.open('<?php echo htmlspecialchars($player['tekken_profile_img']); ?>', '_blank')">Lihat Bukti</button>
                                        <form method="POST"><input type="hidden" name="action_type" value="approve_player"><input type="hidden" name="record_id" value="<?php echo $player['id']; ?>"><input type="hidden" name="redirect_menu" value="games"><input type="hidden" name="redirect_game" value="tekken_rosters_verif"><button type="submit" class="btn-action btn-approve" <?php echo $player['verification_status'] === 'verified' ? 'disabled' : ''; ?>>Setujui</button></form>
                                        <form method="POST"><input type="hidden" name="action_type" value="reject_player"><input type="hidden" name="record_id" value="<?php echo $player['id']; ?>"><input type="hidden" name="redirect_menu" value="games"><input type="hidden" name="redirect_game" value="tekken_rosters_verif"><button type="submit" class="btn-action btn-reject">Tolak</button></form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">Tidak ada permintaan verifikasi Tekken UID yang menunggu.</div>
                <?php endif; ?>

                <div class="card" style="margin-top: 30px;">
                    <h5>Manajemen Roster Tim Tekken</h5>
                    <div class="no-data">Fitur Roster Tim (tekken_rosters) belum diimplementasikan.</div>
                </div>
            </div>

            <div id="tekken_verified_players" class="nested-tab-content">
                <h4>List Pemain Terverifikasi (Tekken)</h4>
                <?php $tekkenPlayersPending = array_filter($dbData['players'], fn($p) => $p['verification_status'] === 'verified' && $p['tekken_uid'] !== null); ?>

                <?php if (count($tekkenPlayersPending) > 0): ?>
                <div class="list-table-container">
                     <table class="data-table">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>TEKKEN UID</th>
                                <th>STATUS</th>
                                <th>W/L TOTAL</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tekkenPlayersPending as $player): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($player['username']); ?></strong><br><small><?php echo htmlspecialchars($player['full_name']); ?></small></td>
                                <td><?php echo htmlspecialchars($player['tekken_uid']); ?></td>
                                <td><span class="status-<?php echo $player['verification_status']; ?>" style="color:<?php echo getPlayerStatusColor($player['verification_status']); ?>"><?php echo formatStatus($player['verification_status']); ?></span></td>
                                <td><?php echo getWinLossStatus($player['tekken_wins'], $player['tekken_losses']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn-action btn-view-details" onclick="window.open('<?php echo htmlspecialchars($player['tekken_profile_img']); ?>', '_blank')">Lihat Bukti</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">Belum ada pemain Tekken yang terverifikasi.</div>
                <?php endif; ?>
            </div>

            <div id="tekken_tournaments" class="nested-tab-content">
                <h4>Kelola Turnamen & Peserta (Tekken 8)</h4>
                <div class="list-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NO</th>
                                <th>TITLE</th>
                                <th>SLOT JOIN</th>
                                <th>STATUS</th>
                                <th>BIAYA</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tekkenTournaments = array_filter($dbData['tournaments'], fn($t) => $t['game_category'] === 'tekken');
                            if (count($tekkenTournaments) > 0):
                                $counter = 1;
                                foreach ($tekkenTournaments as $t): ?>
                                    <tr>
                                        <td><?php echo $counter++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($t['title']); ?></strong><br><small><?php echo htmlspecialchars(ucfirst($t['type'])); ?> (<?php echo htmlspecialchars(ucfirst($t['subtype'])); ?>)</small></td>
                                        <td>N/A</td>
                                        <td><span style="color: <?php echo $t['status'] === 'ongoing' ? '#4CAF50' : '#FFC107'; ?>;"><?php echo htmlspecialchars(ucfirst($t['status'])); ?></span></td>
                                        <td><?php echo $t['registration_fee'] > 0 ? formatRupiah($t['registration_fee']) : 'Gratis'; ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn-action btn-view-details">Edit</button>
                                                <button class="btn-action btn-approve">Kelola Peserta & Bracket</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="no-data" style="text-align: center;">Belum ada turnamen Tekken 8 yang terdaftar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</section>

</body>
</html>