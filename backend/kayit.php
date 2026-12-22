<?php
session_start();

if (isset($_SESSION['kullanici_id'])) {
    header("Location: index.php");
    exit;
}

$hata = "";
$basari = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ad = trim($_POST['ad']);
    $soyad = trim($_POST['soyad']);
    $eposta = trim($_POST['eposta']); 
    $sifre = trim($_POST['sifre']);

    try {
        $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $kontrol = $db->prepare("SELECT COUNT(*) FROM KULLANICI WHERE eposta = ?");
        $kontrol->execute([$eposta]);
        
        if ($kontrol->fetchColumn() > 0) {
            $hata = "Bu kullanıcı adı zaten alınmış! Lütfen başka bir tane deneyin.";
        } else {
            $hashli_sifre = password_hash($sifre, PASSWORD_DEFAULT);
$sorgu = $db->prepare("INSERT INTO KULLANICI (ad, soyad, eposta, sifre_hash) VALUES (?, ?, ?, ?)");
$sorgu->execute([$ad, $soyad, $eposta, $hashli_sifre]);
            
            $yeni_kullanici_id = $db->lastInsertId();

            $cuzdan_sorgu = $db->prepare("INSERT INTO CUZDAN (kullanici_id, cuzdan_adi, bakiye) VALUES (?, 'Ana Cüzdan', 0)");
            $cuzdan_sorgu->execute([$yeni_kullanici_id]);

            $basari = "Hesabınız başarıyla oluşturuldu! Şimdi giriş yapabilirsiniz.";
        }
    } catch (Exception $e) {
        $hata = "Veritabanı hatası: " . $e->getMessage();
    }
}
?>
