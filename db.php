<?php
$host = "localhost";
$user = "root";
$pass = "Stalin44";
$db   = "rrq_arena";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
?>
