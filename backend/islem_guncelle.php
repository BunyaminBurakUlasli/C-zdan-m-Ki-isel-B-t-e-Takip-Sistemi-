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

$islem_id    = intval($_POST['islem_id'] ?? 0);
$islem_tipi  = $_POST['islem_tipi'] ?? '';
$miktar      = floatval($_POST['miktar'] ?? 0);
$kategori_id = intval($_POST['kategori_id'] ?? 0);
$aciklama    = trim($_POST['aciklama'] ?? '');
$cuzdan_id   = $_SESSION['cuzdan_id'];

if ($islem_id <= 0 || $miktar <= 0 || !in_array($islem_tipi, ['Gelir', 'Gider'], true)) {
    header("Location: ../frontend/index.php");
    exit;
}

try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Kategori tipi tek doğruluk kaynağıdır: örn. "Burs" her zaman Gelir olmalı.
    $katSorgu = $db->prepare("SELECT kategori_tipi FROM KATEGORI WHERE kategori_id = ?");
    $katSorgu->execute([$kategori_id]);
    $kategoriTipi = $katSorgu->fetchColumn();
    if (in_array($kategoriTipi, ['Gelir', 'Gider'], true)) {
        $islem_tipi = $kategoriTipi;
    }

    // Sadece oturumdaki kullanıcının kendi cüzdanındaki kaydı güncelle (IDOR koruması)
    $sorgu = $db->prepare("
        UPDATE ISLEM
        SET islem_tipi = ?, miktar = ?, kategori_id = ?, aciklama = ?
        WHERE islem_id = ? AND cuzdan_id = ?
    ");
    $sorgu->execute([$islem_tipi, $miktar, $kategori_id, $aciklama, $islem_id, $cuzdan_id]);

    header("Location: ../frontend/index.php?kontrol=guncellendi");
    exit;
} catch (Exception $e) {
    die("Güncelleme sırasında bir hata oluştu.");
}
?>