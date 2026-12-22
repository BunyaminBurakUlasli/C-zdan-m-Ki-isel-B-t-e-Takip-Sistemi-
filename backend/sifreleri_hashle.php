<?php
try {
    $db = new PDO('sqlite:' . __DIR__ . '/cuzdanim.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $kullanicilar = $db->query("SELECT kullanici_id, sifre_hash FROM KULLANICI")->fetchAll(PDO::FETCH_ASSOC);
    $guncelle = $db->prepare("UPDATE KULLANICI SET sifre_hash = ? WHERE kullanici_id = ?");

    $sayac = 0;
    foreach ($kullanicilar as $k) {
        $bilgi = password_get_info($k['sifre_hash']);
        // Sadece henüz hash'lenmemiş düz metin şifreleri dönüştür
        if (empty($bilgi['algo'])) {
            $yeni_hash = password_hash($k['sifre_hash'], PASSWORD_DEFAULT);
            $guncelle->execute([$yeni_hash, $k['kullanici_id']]);
            $sayac++;
        }
    }

    echo "<h2>Tamam! {$sayac} kullanıcının şifresi güvenli hash formatına çevrildi.</h2>";
    echo "<p>Artık bu dosyayı (sifreleri_hashle.php) silebilir ve <a href='../frontend/login.php'>Giriş Sayfasından</a> eski şifrenle giriş yapabilirsin.</p>";

} catch (Exception $e) {
    echo "Hata oluştu: " . $e->getMessage();
}
?>