<?php
session_start();
require '../conn/baglan.php';

if (!isset($_SESSION['loggedin'])) { header("location: login.php"); exit; }

$my_id = $_SESSION['user_id'];

if (isset($_GET['id'])) {
    $game_id = intval($_GET['id']);

    $sql_check = "SELECT image_path FROM games WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("ii", $game_id, $my_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $file = "../style/" . $row['image_path'];
        if (file_exists($file)) { unlink($file); }

        $sql_del = "DELETE FROM games WHERE id = ? AND user_id = ?";
        $stmt_del = $conn->prepare($sql_del);
        $stmt_del->bind_param("ii", $game_id, $my_id);
        $stmt_del->execute();
    }
}

header("location: ../Proje/index.php");
exit;
?>