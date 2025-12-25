<?php
session_start();
require '../conn/baglan.php';

// Güvenlik: Sadece Admin girebilir
if (!isset($_SESSION['user_id'])) exit("Giriş yapmalısın.");
$my_id = $_SESSION['user_id'];
$me = $conn->query("SELECT role FROM users WHERE id = $my_id")->fetch_assoc();
if ($me['role'] != 'admin') exit("Yetkin yok!");

// --- KULLANICI SİLME ---
if (isset($_GET['del_user'])) {
    $del_id = intval($_GET['del_user']);
    if($del_id != $my_id) { // Kendini silemez
        // Kullanıcının oyunlarını, yorumlarını, favorilerini sil
        $conn->query("DELETE FROM games WHERE user_id = $del_id");
        $conn->query("DELETE FROM comments WHERE user_id = $del_id");
        $conn->query("DELETE FROM favorites WHERE user_id = $del_id");
        // Son olarak kullanıcıyı sil
        $conn->query("DELETE FROM users WHERE id = $del_id");
    }
    header("Location: admin_panel.php");
    exit;
}

// --- OYUN SİLME ---
if (isset($_GET['del_game'])) {
    $del_id = intval($_GET['del_game']);
    // Önce oyuna ait yorumları ve favorileri sil
    $conn->query("DELETE FROM comments WHERE game_id = $del_id");
    $conn->query("DELETE FROM favorites WHERE game_id = $del_id");
    // Sonra oyunu sil
    $conn->query("DELETE FROM games WHERE id = $del_id");
    header("Location: admin_panel.php");
    exit;
}
?>