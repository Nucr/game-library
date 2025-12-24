<?php
$host = "sql204.infinityfree.com";
$user = "if0_40754662";
$pass = "Korana800kOrcun";
$db   = "if0_40754662_gamelibrary";

date_default_timezone_set('Europe/Istanbul');

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Bağlantı hatası: " . $conn->connect_error);
}
?>