<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "game_library_db";

date_default_timezone_set('Europe/Istanbul');

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Bağlantı hatası: " . $conn->connect_error);
}
?>