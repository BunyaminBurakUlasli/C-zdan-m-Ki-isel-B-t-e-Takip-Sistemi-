<?php
session_start();

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: ../frontend/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frontend/index.php");
    exit;
}

$aylik_limit = floatval($_POST['aylik_limit'] ?? 0);
if ($aylik_limit < 0) {
    $aylik_limit = 0;
}

$cuzdan_id    = $_SESSION['cuzdan_id'];
$kullanici_id = $_SESSION['kullanici_id'];

try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sorgu = $db->prepare("
        UPDATE CUZDAN
        SET aylik_limit = ?
        WHERE cuzdan_id = ? AND kullanici_id = ?
    ");
    $sorgu->execute([$aylik_limit, $cuzdan_id, $kullanici_id]);

    header("Location: ../frontend/index.php?kontrol=limit");
    exit;
} catch (Exception $e) {
    die("Bütçe limiti kaydedilirken hata oluştu.");
}
?>