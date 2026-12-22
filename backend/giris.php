<?php
session_start();

if (isset($_SESSION['kullanici_id'])) {
    header("Location: index.php");
    exit;
}

$hata = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $eposta = $_POST['eposta']; 
    $sifre = $_POST['sifre'];

    try {
        $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sorgu = $db->prepare("SELECT * FROM KULLANICI WHERE eposta = ?");
$sorgu->execute([$eposta]);
$kullanici = $sorgu->fetch(PDO::FETCH_ASSOC);

if ($kullanici && password_verify($sifre, $kullanici['sifre_hash'])) {
            $_SESSION['kullanici_id'] = $kullanici['kullanici_id'];
            $_SESSION['ad_soyad'] = $kullanici['ad'] . ' ' . $kullanici['soyad'];

            $cuzdan_sorgu = $db->prepare("SELECT cuzdan_id FROM CUZDAN WHERE kullanici_id = ?");
            $cuzdan_sorgu->execute([$kullanici['kullanici_id']]);
            $cuzdan = $cuzdan_sorgu->fetch(PDO::FETCH_ASSOC);
            
            $_SESSION['cuzdan_id'] = $cuzdan ? $cuzdan['cuzdan_id'] : 1;

            header("Location: index.php");
            exit;
        } else {
            $hata = "Hatalı kullanıcı adı veya şifre!";
        }
    } catch (Exception $e) {
        $hata = "Bağlantı hatası: " . $e->getMessage();
    }
}
?>
