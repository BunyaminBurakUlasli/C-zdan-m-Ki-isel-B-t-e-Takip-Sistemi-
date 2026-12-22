<?php
session_start();

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: ../frontend/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../frontend/index.php");
    exit;
}

try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $islem_tipi  = $_POST['islem_tipi'];
    $miktar      = floatval($_POST['miktar']);
    $kategori_id = intval($_POST['kategori_id']);
    $aciklama    = trim($_POST['aciklama']);

    // Kategori tipi tek doğruluk kaynağıdır: örn. "Burs" her zaman Gelir olmalı.
    // Formdan gelen tipe güvenme; kategorinin kendi tipini kullan.
    $katSorgu = $db->prepare("SELECT kategori_tipi FROM KATEGORI WHERE kategori_id = ?");
    $katSorgu->execute([$kategori_id]);
    $kategoriTipi = $katSorgu->fetchColumn();
    if (in_array($kategoriTipi, ['Gelir', 'Gider'], true)) {
        $islem_tipi = $kategoriTipi;
    }

    // EKLENDİ: 0 veya eksi tutar girilirse kaydetme
    if ($miktar <= 0) {
        header("Location: ../frontend/index.php");
        exit;
    }

    $cuzdan_id = $_SESSION['cuzdan_id'];

    $sorgu = $db->prepare("INSERT INTO ISLEM (cuzdan_id, kategori_id, miktar, islem_tipi, aciklama) VALUES (?, ?, ?, ?, ?)");
    $sorgu->execute([$cuzdan_id, $kategori_id, $miktar, $islem_tipi, $aciklama]);

    // DEĞİŞTİ: index.php'nin bütçe limitini kontrol etmesi için parametre eklendi
    header("Location: ../frontend/index.php?kontrol=eklendi");
    exit;

} catch (Exception $e) {
    echo "Hata oluştu: " . $e->getMessage();
}
?>