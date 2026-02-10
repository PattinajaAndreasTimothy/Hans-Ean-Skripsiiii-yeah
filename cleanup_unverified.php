<?php
// cleanup_unverified.php

// PENTING: File ini harus diakses melalui Cron Job, BUKAN melalui browser
// Ambil file koneksi database
include 'db.php'; 

// Batas waktu: 1 hari (24 jam)
$time_limit = date("Y-m-d H:i:s", strtotime("-1 day"));

// 1. Ambil ID user yang belum terverifikasi dan dibuat lebih dari 1 hari yang lalu
$query = $conn->prepare("
    SELECT id 
    FROM users 
    WHERE is_email_verified = FALSE 
    AND created_at < ?
");
$query->bind_param("s", $time_limit);
$query->execute();
$result = $query->get_result();

$users_to_delete = [];
while ($row = $result->fetch_assoc()) {
    $users_to_delete[] = $row['id'];
}

$deleted_count = 0;

if (count($users_to_delete) > 0) {
    // Ubah array ID menjadi string format SQL: 1,2,3
    $id_list = implode(',', $users_to_delete);
    
    // Mulai transaksi
    $conn->begin_transaction();
    try {
        // Hapus token verifikasi terkait (karena foreign key on delete cascade)
        // Walaupun tidak wajib karena token harusnya sudah expire/dihapus, ini adalah best practice
        $conn->query("DELETE FROM verification_tokens WHERE user_id IN ($id_list)");

        // Hapus user yang tidak terverifikasi
        $delete_query = $conn->query("DELETE FROM users WHERE id IN ($id_list)");
        $deleted_count = $conn->affected_rows;
        
        $conn->commit();
        echo "Sukses: $deleted_count user non-aktif (> 1 hari) telah dihapus.\n";
    } catch (Exception $e) {
        $conn->rollback();
        echo "Gagal menghapus user: " . $e->getMessage() . "\n";
    }
} else {
    echo "Tidak ada user non-aktif yang perlu dihapus.\n";
}

$conn->close();
?>